<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\CmsMedia;
use App\Support\MediaDeletion;
use App\Support\MediaUsage;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaLibraryController extends Controller
{
    private const STATES = [
        'published' => 'Published', 'draft' => 'Draft only', 'historical' => 'Historical only',
        'retained' => 'Protected reference', 'unused' => 'Unused',
    ];

    public function index(): View
    {
        return view('admin.media.index', [
            'states' => self::STATES,
            'endpoints' => collect(['catalog', 'report', 'store'])->mapWithKeys(fn (string $name): array => [
                $name => route('admin.media.'.$name, absolute: false),
            ])->all(),
        ]);
    }

    public function catalog(Request $request, MediaUsage $usage): JsonResponse
    {
        $filter = $request->validate([
            'query' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', Rule::in(['all', 'images', 'used', 'unused', 'bundled', 'uploaded'])],
            'type' => ['nullable', Rule::in(array_keys(CmsMedia::IMAGE_TYPES))],
            'usage' => ['nullable', Rule::in(array_keys(self::STATES))],
            'source' => ['nullable', Rule::in(['bundled', 'uploaded'])],
            'uploaded_on' => ['nullable', 'date_format:Y-m-d'],
            'sort' => ['nullable', Rule::in(['newest', 'oldest', 'name', 'size'])],
            'size' => ['nullable', Rule::in([12, 24, 48])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $assets = $this->assets();
        $locations = $usage->locations($assets);
        $counts = ['all' => $assets->count(), 'images' => $assets->count(), 'used' => 0, 'unused' => 0, 'bundled' => 0, 'uploaded' => 0];
        $query = Str::lower($filter['query'] ?? '');

        $results = $assets->filter(function (CmsMedia $asset) use ($filter, $locations, $query, &$counts): bool {
            $source = $asset->disk === 'bundled' ? 'bundled' : 'uploaded';
            $status = $this->status($locations[$asset->id] ?? []);
            $used = $status === 'unused' ? 'unused' : 'used';
            $counts[$source]++;
            $counts[$used]++;
            $category = $filter['category'] ?? 'all';

            return in_array($category, ['all', 'images', $source, $used], true)
                && (! isset($filter['type']) || $filter['type'] === $asset->mime_type)
                && (! isset($filter['usage']) || $filter['usage'] === $status)
                && (! isset($filter['source']) || $filter['source'] === $source)
                && (! isset($filter['uploaded_on']) || ($source === 'uploaded' && $this->uploadDate($asset)?->format('Y-m-d') === $filter['uploaded_on']))
                && ($query === '' || Str::contains(Str::lower($asset->displayName().' '.$asset->alt_text), $query));
        });

        $results = match ($filter['sort'] ?? 'newest') {
            'oldest' => $results->sortBy([['created_at', 'asc'], ['id', 'asc']]),
            'name' => $results->sortBy(fn (CmsMedia $asset): array => [Str::lower($asset->displayName()), $asset->id]),
            'size' => $results->sortBy([['byte_size', 'desc'], ['id', 'desc']]),
            default => $results->sortBy([['created_at', 'desc'], ['id', 'desc']]),
        };
        $size = (int) ($filter['size'] ?? 12);
        $page = min((int) ($filter['page'] ?? 1), max(1, (int) ceil($results->count() / $size)));
        $items = $results->forPage($page, $size)->values()
            ->map(fn (CmsMedia $asset): array => $this->card($asset, $locations[$asset->id] ?? []));

        return response()->json([
            'counts' => $counts,
            'results' => new LengthAwarePaginator($items, $results->count(), $size, $page),
        ]);
    }

    public function details(CmsMedia $media, Request $request, MediaUsage $usage): JsonResponse
    {
        $locations = $usage->locations($this->assets())[$media->id] ?? [];
        $available = $media->hasStoredFile();
        $reason = match (true) {
            $media->disk === 'bundled' => 'Bundled website assets are protected.',
            ! $media->isPrivateUpload() => 'This storage source is protected.',
            $locations !== [] => 'A CMS revision or website placement still references this asset.',
            ! $available => 'The file is unavailable. Its record is protected.',
            ! $request->user('admin')->can('manage-administrators') => 'Only Owners can delete uploaded media.',
            default => null,
        };

        return response()->json($this->card($media, $locations, $available) + [
            'alt' => $media->alt_text,
            'available' => $available,
            'uploaded' => $this->uploadDate($media)?->format('M j, Y, g:i a T'),
            'uploader' => $media->uploader?->name,
            'preview' => $media->url(preview: true),
            'download' => route('admin.media.download', $media, absolute: false),
            'update' => route('admin.media.update', $media, absolute: false),
            'delete' => route('admin.media.destroy', $media, absolute: false),
            'deleteReason' => $reason,
            'locations' => $locations,
        ]);
    }

    public function report(Request $request, MediaUsage $usage): JsonResponse
    {
        $assets = $this->assets();
        $locations = $usage->locations($assets);
        $summary = [
            'total' => $assets->count(), 'bundled' => $assets->where('disk', 'bundled')->count(),
            'uploaded' => $assets->where('disk', '!=', 'bundled')->count(),
            'published' => 0, 'draft' => 0, 'historical' => 0, 'retained' => 0, 'unused' => 0,
            'bytes' => 0, 'measured' => 0, 'counts' => ['published' => 0, 'draft' => 0, 'historical' => 0, 'retained' => 0],
        ];
        $missing = [];
        foreach ($assets as $asset) {
            $references = $locations[$asset->id] ?? [];
            $summary[$this->status($references)]++;
            foreach (array_column($references, 'state') as $state) {
                $summary['counts'][$state]++;
            }
            if (! $asset->hasStoredFile()) {
                $missing[] = $this->card($asset, $references, false);

                continue;
            }
            $bytes = $asset->disk === 'bundled' ? filesize(public_path($asset->path)) : Storage::disk($asset->disk)->size($asset->path);
            if ($bytes !== false) {
                $summary['measured']++;
                $summary['bytes'] += $bytes;
            }
        }

        $pending = [];
        if ($request->user('admin')->can('manage-administrators')) {
            $pending = DB::table('cms_media_deletions')->orderBy('requested_at')->get(['media_id', 'name'])
                ->map(fn (object $item): array => [
                    'name' => $item->name,
                    'retry' => route('admin.media.retry', $item->media_id, absolute: false),
                ])->all();
        }

        return response()->json(compact('summary', 'missing', 'pending'));
    }

    public function update(CmsMedia $media, Request $request): JsonResponse
    {
        $alt = $request->validate(['alt' => ['present', 'nullable', 'string', 'max:250']])['alt'];
        DB::transaction(function () use ($media, $request, $alt): void {
            $changed = CmsMedia::query()->whereKey($media->id)->update(['alt_text' => $alt]);
            abort_unless($changed || CmsMedia::query()->whereKey($media->id)->exists(), 404);
            AdminActivity::record('Updated default image alt text', 'Media asset #'.$media->id, $request->user('admin'), isContent: true);
        });

        return response()->json(['alt' => $alt]);
    }

    public function thumbnail(CmsMedia $media): StreamedResponse
    {
        abort_unless($media->hasStoredFile(), 404);
        $bytes = $media->disk === 'bundled' ? file_get_contents(public_path($media->path)) : Storage::disk($media->disk)->get($media->path);
        $image = $bytes ? @imagecreatefromstring($bytes) : false;
        abort_if($image === false, 404);
        $scale = min(1, 480 / imagesx($image), 280 / imagesy($image));
        $thumbnail = imagescale($image, max(1, (int) round(imagesx($image) * $scale)), max(1, (int) round(imagesy($image) * $scale)));
        abort_if($thumbnail === false, 503);

        return response()->stream(
            fn (): bool => imagewebp($thumbnail, null, 80),
            headers: ['Content-Type' => 'image/webp', 'X-Content-Type-Options' => 'nosniff'],
        );
    }

    public function download(CmsMedia $media): BinaryFileResponse|StreamedResponse
    {
        abort_unless($media->hasStoredFile(), 404);
        $extension = CmsMedia::IMAGE_TYPES[$media->mime_type];
        $name = Str::slug(pathinfo($media->displayName(), PATHINFO_FILENAME)) ?: 'website-image';
        $headers = ['Content-Type' => $media->mime_type, 'X-Content-Type-Options' => 'nosniff'];

        return $media->disk === 'bundled'
            ? response()->download(public_path($media->path), $name.'.'.$extension, $headers)
            : Storage::disk($media->disk)->download($media->path, $name.'.'.$extension, $headers);
    }

    public function destroy(CmsMedia $media, Request $request, MediaDeletion $deletion): JsonResponse
    {
        $request->validate(['confirmed' => ['required', 'accepted']]);
        $complete = $deletion->delete($media, $request->user('admin'));

        return response()->json(['pending' => ! $complete], $complete ? 200 : 202);
    }

    public function retry(int $mediaId, Request $request, MediaDeletion $deletion): JsonResponse
    {
        $complete = $deletion->finish($mediaId, $request->user('admin'));

        return response()->json(['pending' => ! $complete], $complete ? 200 : 202);
    }

    /** @return Collection<int, CmsMedia> */
    private function assets(): Collection
    {
        return CmsMedia::query()->whereIn('mime_type', array_keys(CmsMedia::IMAGE_TYPES))->get();
    }

    private function status(array $references): string
    {
        $states = array_column($references, 'state');
        foreach (['published', 'draft', 'retained', 'historical'] as $state) {
            if (in_array($state, $states, true)) {
                return $state;
            }
        }

        return 'unused';
    }

    private function card(CmsMedia $asset, array $references, ?bool $available = null): array
    {
        $status = $this->status($references);

        return [
            'id' => $asset->id, 'name' => $asset->displayName(), 'mime' => $asset->mime_type,
            'source' => $asset->disk === 'bundled' ? 'Bundled' : 'Uploaded',
            'width' => $asset->width, 'height' => $asset->height, 'bytes' => $asset->byte_size,
            'status' => $status, 'statusLabel' => self::STATES[$status],
            'thumbnail' => ($available ?? $asset->hasStoredFile()) ? route('admin.media.thumbnail', $asset, absolute: false) : null,
            'details' => route('admin.media.details', $asset, absolute: false),
        ];
    }

    private function uploadDate(CmsMedia $asset): ?DateTimeInterface
    {
        return $asset->disk === 'bundled' ? null : $asset->created_at?->copy()->timezone(config('admin.timezone'));
    }
}
