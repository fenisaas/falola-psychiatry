<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use App\Support\CmsRevisions;
use App\Support\HomepageConfiguration;
use App\Support\HomepageContent;
use App\Support\TestimonialCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

class HomepageController extends Controller
{
    public function __construct(private readonly HomepageContent $homepage) {}

    public function edit(): View
    {
        $page = $this->page();
        $revision = $page?->currentDraft ?? $page?->publishedRevision;

        if ($revision === null) {
            return view('admin.homepage.uninitialized');
        }

        return view('admin.homepage.edit', [
            'editorState' => [
                ...$this->revisionState($revision),
                'media' => $revision->media->map(fn (CmsMedia $image): array => $image->pickerDetails())->keyBy('id'),
                'urls' => [
                    'draft' => route('admin.homepage.draft', absolute: false),
                    'publish' => route('admin.homepage.publish', absolute: false),
                    'preview' => route('admin.homepage.preview', absolute: false),
                    'workingPreview' => route('admin.homepage.preview.store', absolute: false),
                ],
            ],
            'sections' => HomepageContent::SECTIONS,
            'destinations' => HomepageContent::DESTINATIONS,
            'positions' => HomepageContent::POSITIONS,
            'maxHeroImages' => HomepageConfiguration::MAX_HERO_IMAGES,
            'insurers' => config('practice.insurance_providers', []),
            'services' => $this->homepage->services(),
            'testimonials' => TestimonialCatalog::all(),
        ]);
    }

    public function draft(Request $request, HomepageConfiguration $configuration, CmsRevisions $revisions): JsonResponse
    {
        $version = $this->requestVersion($request);
        $content = $configuration->validate($request->input('content'));
        $revision = $revisions->saveDraft($this->editingPage(), $request->user('admin'), $this->homepage->pack($content), $version);

        return response()->json($this->revisionState($revision));
    }

    public function publish(Request $request, HomepageConfiguration $configuration, CmsRevisions $revisions): JsonResponse
    {
        $version = $this->requestVersion($request);
        $content = $configuration->validate($request->input('content'), publishing: true);
        $revision = $revisions->publishChanges($this->editingPage(), $request->user('admin'), $this->homepage->pack($content), $version);

        return response()->json($this->revisionState($revision));
    }

    public function preview(Request $request): View
    {
        $input = $request->validate([
            'working' => ['sometimes', 'string', 'size:40', 'alpha_num:ascii'],
            'revision' => ['sometimes', 'integer', 'min:1'],
        ]);
        $token = $input['working'] ?? null;

        if ($token !== null) {
            $content = Cache::get($this->previewKey($request, $token));
            abort_unless(is_array($content), 404);

            return $this->homepage->render(null, preview: true, editor: true, workingCopy: $content);
        }

        $page = $this->page();
        if (isset($input['revision'])) {
            abort_if($page === null, 404);
            $revision = $page->revisions()->with('media')->findOrFail($input['revision']);

            return $this->homepage->render($revision, preview: true, editor: true);
        }

        return $this->homepage->render($page?->currentDraft ?? $page?->publishedRevision, preview: true, editor: true);
    }

    public function workingPreview(Request $request, HomepageConfiguration $configuration): JsonResponse
    {
        $this->editingPage();
        $content = $configuration->validate($request->input('content'));
        $token = Str::random(40);
        Cache::put($this->previewKey($request, $token), $content, now()->addMinutes(15));

        return response()->json(['url' => route('admin.homepage.preview', ['working' => $token], absolute: false)]);
    }

    public function history(): View
    {
        $page = $this->editingPage();

        return view('admin.homepage.history', [
            'currentVersion' => ($page->currentDraft ?? $page->publishedRevision)->version(),
            'revisions' => $page->revisions()->with('creator')->latest('number')->paginate(20),
        ]);
    }

    public function restore(Request $request, int $revision, CmsRevisions $revisions): RedirectResponse
    {
        $page = $this->editingPage();
        $source = $page->revisions()->findOrFail($revision);
        $revisions->restoreAsDraft($page, $source, $request->user('admin'), $this->requestVersion($request));

        return redirect()->route('admin.homepage.edit')->with('status', 'Revision '.$source->number.' was restored as a new draft.');
    }

    private function page(): ?CmsPage
    {
        return CmsPage::query()->where('slug', HomepageContent::SLUG)
            ->with(['currentDraft.media', 'publishedRevision.media'])->first();
    }

    private function editingPage(): CmsPage
    {
        $page = $this->page();
        abort_if($page === null || ($page->currentDraft === null && $page->publishedRevision === null), 409, 'Initialize the homepage CMS first.');

        return $page;
    }

    private function requestVersion(Request $request): string
    {
        return $request->validate(['version' => ['required', 'string', 'regex:/\A[0-9]+:(draft|published)\z/']])['version'];
    }

    /** @return array{content: array<string, array<string, mixed>>, version: string, status: string, number: int} */
    private function revisionState(CmsRevision $revision): array
    {
        return [
            'content' => $this->homepage->unpack($revision),
            'version' => $revision->version(),
            'status' => $revision->status,
            'number' => $revision->number,
        ];
    }

    private function previewKey(Request $request, string $token): string
    {
        return 'homepage-preview:'.hash('sha256', $request->session()->getId().':'.$request->user('admin')->id.':'.$token);
    }
}
