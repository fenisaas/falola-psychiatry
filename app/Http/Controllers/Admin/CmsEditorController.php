<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use App\Support\CmsPageConfiguration;
use App\Support\CmsPageContent;
use App\Support\CmsRevisions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;

abstract class CmsEditorController extends Controller
{
    protected const EDITOR = '';

    protected const SUMMARY = '';

    protected const PUBLIC_ROUTE = null;

    protected function __construct(
        private readonly CmsPageContent $content,
        private readonly CmsPageConfiguration $configuration,
    ) {}

    /** @return array<string, mixed> */
    protected function fields(): array
    {
        return [];
    }

    public function edit(): View
    {
        $page = $this->page();
        $revision = $page?->currentDraft ?? $page?->publishedRevision;

        if ($revision === null) {
            return view('admin.cms.uninitialized', $this->pageDetails());
        }

        return view('admin.'.static::EDITOR.'.edit', [
            ...$this->pageDetails(),
            ...$this->fields(),
            'editorState' => [
                ...$this->revisionState($revision),
                'initialSection' => array_key_first($this->content::SECTIONS),
                'pageTitle' => $this->content::TITLE,
                'anchorPrefix' => static::EDITOR.'-',
                'media' => $revision->media->map(fn (CmsMedia $image): array => $image->pickerDetails())->keyBy('id'),
                'urls' => [
                    'draft' => route($this->route('draft'), absolute: false),
                    'publish' => route($this->route('publish'), absolute: false),
                    'preview' => route($this->route('preview'), absolute: false),
                    'workingPreview' => route($this->route('preview.store'), absolute: false),
                ],
            ],
            'sections' => $this->content::SECTIONS,
        ]);
    }

    public function draft(Request $request, CmsRevisions $revisions): JsonResponse
    {
        $version = $this->requestVersion($request);
        $content = $this->configuration->validate($request->input('content'));
        $revision = $revisions->saveDraft($this->editingPage(), $request->user('admin'), $this->content->pack($content), $version);

        return response()->json($this->revisionState($revision));
    }

    public function publish(Request $request, CmsRevisions $revisions): JsonResponse
    {
        $version = $this->requestVersion($request);
        $content = $this->configuration->validate($request->input('content'), publishing: true);
        $revision = $revisions->publishChanges($this->editingPage(), $request->user('admin'), $this->content->pack($content), $version);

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

            return $this->content->render(null, preview: true, editor: true, workingCopy: $content);
        }

        $page = $this->page();
        if (isset($input['revision'])) {
            abort_if($page === null, 404);
            $revision = $page->revisions()->with('media')->findOrFail($input['revision']);

            return $this->content->render($revision, preview: true, editor: true);
        }

        return $this->content->render($page?->currentDraft ?? $page?->publishedRevision, preview: true, editor: true);
    }

    public function workingPreview(Request $request): JsonResponse
    {
        $this->editingPage();
        $content = $this->configuration->validate($request->input('content'));
        $token = Str::random(40);
        Cache::put($this->previewKey($request, $token), $content, now()->addMinutes(15));

        return response()->json(['url' => route($this->route('preview'), ['working' => $token], absolute: false)]);
    }

    public function history(): View
    {
        $page = $this->editingPage();

        return view('admin.cms.history', [
            ...$this->pageDetails(),
            'currentVersion' => ($page->currentDraft ?? $page->publishedRevision)->version(),
            'revisions' => $page->revisions()->with('creator')->latest('number')->paginate(20),
        ]);
    }

    public function restore(Request $request, int $revision, CmsRevisions $revisions): RedirectResponse
    {
        $page = $this->editingPage();
        $source = $page->revisions()->findOrFail($revision);
        $revisions->restoreAsDraft($page, $source, $request->user('admin'), $this->requestVersion($request));

        return redirect()->route($this->route('edit'))->with('status', 'Revision '.$source->number.' was restored as a new draft.');
    }

    /** @return array<string, string> */
    private function pageDetails(): array
    {
        return [
            'editor' => static::EDITOR,
            'editorRoute' => 'admin.'.static::EDITOR,
            'pageTitle' => $this->content::TITLE,
            'publicRoute' => static::PUBLIC_ROUTE ?? $this->content::SLUG,
            'editorSummary' => static::SUMMARY,
        ];
    }

    private function route(string $name): string
    {
        return 'admin.'.static::EDITOR.'.'.$name;
    }

    private function page(): ?CmsPage
    {
        return CmsPage::query()->where('slug', $this->content::SLUG)
            ->with(['currentDraft.media', 'publishedRevision.media'])->first();
    }

    private function editingPage(): CmsPage
    {
        $page = $this->page();
        abort_if($page === null || ($page->currentDraft === null && $page->publishedRevision === null), 409, 'Initialize the '.$this->content::TITLE.' CMS first.');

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
            'content' => $this->content->unpack($revision),
            'version' => $revision->version(),
            'status' => $revision->status,
            'number' => $revision->number,
        ];
    }

    private function previewKey(Request $request, string $token): string
    {
        return static::EDITOR.'-preview:'.hash('sha256', $request->session()->getId().':'.$request->user('admin')->id.':'.$token);
    }
}
