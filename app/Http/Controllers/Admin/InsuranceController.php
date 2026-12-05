<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivity;
use App\Models\Administrator;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use App\Support\CmsRevisions;
use App\Support\HomepageContent;
use App\Support\InsuranceCollection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InsuranceController extends Controller
{
    public function __construct(private readonly InsuranceCollection $collection, private readonly CmsRevisions $revisions) {}

    public function index(): View
    {
        $page = $this->collection->page();
        $revision = $page?->currentDraft ?? $page?->publishedRevision;

        if ($revision === null) {
            return view('admin.insurance.uninitialized');
        }

        return view('admin.insurance.index', [
            'badges' => InsuranceCollection::BADGES,
            'verificationStates' => InsuranceCollection::VERIFICATION_STATES,
            'state' => $this->state($page, $revision) + [
                'urls' => collect(['draft', 'publish', 'preview', 'preview.store', 'history', 'restore'])
                    ->mapWithKeys(fn (string $name): array => [$name => route('admin.insurance.'.$name, absolute: false)])->all(),
            ],
        ]);
    }

    public function draft(Request $request): JsonResponse
    {
        return $this->change($request, publish: false);
    }

    public function publish(Request $request): JsonResponse
    {
        return $this->change($request, publish: true);
    }

    public function history(): JsonResponse
    {
        $page = $this->page();
        $history = $page->revisions()->with('creator')->latest('number')->paginate(15);
        $prior = $page->revisions()->whereIn('number', $history->getCollection()->map(fn (CmsRevision $revision): int => $revision->number - 1))
            ->get()->keyBy('number');
        $history->through(fn (CmsRevision $revision): array => [
            'id' => $revision->id,
            'number' => $revision->number,
            'status' => $revision->status,
            'author' => $revision->creator?->name ?? ($revision->number === 1 ? 'Approved website import' : 'Author unavailable'),
            'created' => $revision->created_at->copy()->timezone(config('admin.timezone'))->format('M j, Y, g:i a'),
            'published' => $revision->published_at?->copy()->timezone(config('admin.timezone'))->format('M j, Y, g:i a'),
            'restored' => $revision->restored_from_id !== null,
            'entries' => array_column($this->collection->rows($revision), 'id'),
            'summary' => $this->revisionSummary($revision, $prior->get($revision->number - 1)),
        ]);

        return response()->json($history);
    }

    public function restore(Request $request): JsonResponse
    {
        $input = $request->validate([
            'revision' => ['required', 'integer', 'min:1'],
            'entry' => ['required_without:order', 'nullable', 'string', 'max:40'],
            'order' => ['sometimes', 'boolean:strict'],
        ]);
        [$page, $working, $version] = $this->editable($request);
        $revision = $page->revisions()->findOrFail($input['revision']);
        $historical = $this->collection->rows($revision);

        if ($input['order'] ?? false) {
            $rows = $this->reordered($working, $historical);
        } else {
            $id = $input['entry'];
            $before = array_column($historical, null, 'id')[$id] ?? abort(404);
            abort_unless(in_array($id, array_column($working, 'id'), true), 404);
            $live = array_column($this->collection->rows($page->publishedRevision), null, 'id');
            $rows = array_map(function (array $row) use ($id, $before, $live): array {
                if ($row['id'] !== $id) {
                    return $row;
                }
                $restored = $this->collection->restoreEntry($row, $before);
                if ($row['ever_visible'] && ! ($live[$id]['visible'] ?? false)) {
                    $restored['visible'] = false;
                }

                return $restored;
            }, $working);
        }

        $draft = $this->revisions->restoreAsDraft($page, $revision, $request->user('admin'), $version, $this->collection->pack($rows));

        return response()->json($this->state($page, $draft));
    }

    public function workingPreview(Request $request): JsonResponse
    {
        $page = $this->page();
        $working = $this->collection->rows($page->currentDraft ?? $page->publishedRevision);
        $rows = $this->collection->validate($request->input('content'), $working, $request->user('admin'), recordConfirmation: false);

        $token = Str::random(40);
        $previewRows = array_map(fn (array $row): array => array_diff_key($row, ['verification' => true, 'ever_visible' => true, 'notes' => true, 'reference' => true, 'review_on' => true, 'verification_status' => true]), $rows);
        Cache::put($this->previewKey($request, $token), $previewRows, now()->addMinutes(15));

        return response()->json(['url' => route('admin.insurance.preview', ['working' => $token], absolute: false)]);
    }

    public function preview(Request $request, HomepageContent $homepage): View
    {
        $input = $request->validate([
            'working' => ['sometimes', 'string', 'size:40', 'alpha_num:ascii'],
            'revision' => ['sometimes', 'integer', 'min:1'],
            'selected' => ['sometimes', 'string', 'max:40'],
            'published' => ['sometimes', 'boolean'],
        ]);
        $page = $this->page();

        if (isset($input['working'])) {
            $rows = Cache::get($this->previewKey($request, $input['working']));
            abort_unless(is_array($rows), 404);
        } else {
            $revision = match (true) {
                isset($input['revision']) => $page->revisions()->findOrFail($input['revision']),
                (bool) ($input['published'] ?? false) => $page->publishedRevision,
                default => $page->currentDraft ?? $page->publishedRevision,
            };
            $rows = $this->collection->rows($revision);
        }

        $published = (bool) ($input['published'] ?? false);
        $selected = $published ? null : ($input['selected'] ?? null);
        $shown = array_values(array_filter($rows, fn (array $row): bool => $row['visible'] || $row['id'] === $selected));
        $settings = $homepage->published();
        $section = ($settings ? $homepage->unpack($settings) : $homepage->approved())['insurance'];

        return view('admin.insurance.preview', [
            'section' => $section,
            'providers' => $this->collection->publicEntries($shown, preview: true, selected: $selected),
            'homepageHidden' => ! $section['visible'],
        ]);
    }

    private function change(Request $request, bool $publish): JsonResponse
    {
        [$page, $working, $version] = $this->editable($request);
        $actor = $request->user('admin');
        $rows = $this->collection->validate($request->input('content'), $working, $actor);
        $live = $this->collection->rows($page->publishedRevision);
        if ($publish) {
            $rows = $this->collection->forPublication($rows, $live);
        }

        $revision = DB::transaction(function () use ($page, $actor, $rows, $working, $live, $version, $publish): CmsRevision {
            $sections = $this->collection->pack($rows);
            $revision = $publish
                ? $this->revisions->publishChanges($page, $actor, $sections, $version)
                : $this->revisions->saveDraft($page, $actor, $sections, $version);
            $before = $publish ? $live : $working;
            $beforeIds = array_column($before, 'id');
            $ids = array_column($rows, 'id');
            if (array_diff($ids, $beforeIds) !== []) {
                AdminActivity::record($publish ? 'Published new insurance providers' : 'Created insurance provider drafts', $page->title, $actor, $publish ? 'published' : 'draft', isContent: true);
            }
            if (array_values(array_intersect($ids, $beforeIds)) !== $beforeIds) {
                AdminActivity::record('Reordered insurance providers', $page->title, $actor, $publish ? 'published' : 'draft', isContent: true);
            }
            $visible = array_column(array_filter($rows, fn (array $row): bool => $row['visible']), 'id');
            if ($publish && array_diff(array_column(array_filter($live, fn (array $row): bool => $row['visible']), 'id'), $visible) !== []) {
                AdminActivity::record('Withdrew insurance providers', $page->title, $actor, 'published', isContent: true);
            }

            $prior = array_column($before, null, 'id');
            foreach ($rows as $row) {
                if ($row['verification'] && ($prior[$row['id']]['verification'] ?? null) != $row['verification']) {
                    AdminActivity::record('Recorded practice confirmation', $page->title, $actor, $publish ? 'published' : 'draft', isContent: true);
                    break;
                }
            }

            return $revision;
        }, attempts: 3);

        return response()->json($this->state($page, $revision));
    }

    private function page(): CmsPage
    {
        $page = $this->collection->page();
        abort_if($page === null || $page->publishedRevision === null, 409, 'Accepted Insurance setup is pending.');

        return $page;
    }

    /** @return array{CmsPage, array, string} */
    private function editable(Request $request): array
    {
        $version = $request->validate(['version' => ['required', 'string', 'regex:/\A[0-9]+:(draft|published)\z/']])['version'];
        $page = $this->page();
        $working = $page->currentDraft ?? $page->publishedRevision;

        if ($working->version() !== $version) {
            throw ValidationException::withMessages(['version' => 'Another administrator changed the insurance collection. Reload before continuing.'])->status(409);
        }

        return [$page, $this->collection->rows($working), $version];
    }

    private function state(CmsPage $page, CmsRevision $revision): array
    {
        $rows = $this->collection->rows($revision);
        $live = array_column($this->collection->rows($revision->status === 'published' ? $revision : $page->publishedRevision), null, 'id');
        $actors = Administrator::query()->whereKey(array_values(array_unique(array_filter(array_map(
            fn (array $row): ?int => $row['verification']['administrator_id'] ?? null,
            $rows,
        )))))->pluck('name', 'id');
        $media = CmsMedia::query()->findMany(array_filter(array_column($rows, 'media_id')))->keyBy('id');
        $metadata = [];
        foreach ($rows as $row) {
            $published = $live[$row['id']] ?? null;
            $status = match (true) {
                $published && $published['visible'] => 'Published',
                $published && $published['ever_visible'] => 'Withdrawn',
                default => 'Draft',
            };
            $record = $row['verification'];
            $metadata[$row['id']] = [
                'status' => $status,
                'badge' => $row['badge'],
                'image' => $media->get($row['media_id'])?->pickerDetails(),
                'changed' => $published != $row,
                'recorded' => $record !== null,
                'recorded_at' => $record ? $record['recorded_at'] : null,
                'recorded_by' => $record ? ($actors[$record['administrator_id']] ?? 'Author unavailable') : null,
            ];
        }

        return [
            'content' => ['items' => $this->collection->editable($rows)],
            'metadata' => $metadata,
            'status' => $revision->status,
            'number' => $revision->number,
            'version' => $revision->version(),
        ];
    }

    private function reordered(array $working, array $historical): array
    {
        $byId = array_column($working, null, 'id');
        $ordered = [];
        foreach ($historical as $row) {
            if (isset($byId[$row['id']])) {
                $ordered[] = $byId[$row['id']];
                unset($byId[$row['id']]);
            }
        }

        return [...$ordered, ...array_values($byId)];
    }

    private function revisionSummary(CmsRevision $revision, ?CmsRevision $previous): string
    {
        if ($previous === null) {
            return 'Imported the approved collection';
        }

        $before = array_column($this->collection->rows($previous), null, 'id');
        $after = array_column($this->collection->rows($revision), null, 'id');
        $added = count(array_diff_key($after, $before));
        $updated = count(array_filter($after, fn (array $entry): bool => isset($before[$entry['id']]) && $before[$entry['id']] != $entry));
        $summary = [];
        if ($revision->restored_from_id) {
            $summary[] = 'Restored as a draft';
        }
        if ($added > 0) {
            $summary[] = $added.' added';
        }
        if ($updated > 0) {
            $summary[] = $updated.' updated';
        }
        if (array_keys(array_intersect_key($after, $before)) !== array_keys($before)) {
            $summary[] = 'Order changed';
        }

        return $summary === [] ? 'Published collection' : implode(' · ', $summary);
    }

    private function previewKey(Request $request, string $token): string
    {
        return 'insurance-preview:'.hash('sha256', $request->session()->getId().':'.$request->user('admin')->id.':'.$token);
    }
}
