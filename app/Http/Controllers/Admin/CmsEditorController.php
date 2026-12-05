<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use App\Support\CmsPageConfiguration;
use App\Support\CmsPageContent;
use App\Support\CmsRevisions;
use Closure;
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
        private readonly CmsPageContent|Closure $content,
        private readonly CmsPageConfiguration|Closure $configuration,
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
                'initialSection' => array_key_first($this->content()->sections()),
                'pageTitle' => $this->content()->title(),
                'anchorPrefix' => static::EDITOR.'-',
                'media' => $revision->media->map(fn (CmsMedia $image): array => $image->pickerDetails())->keyBy('id'),
                ...$this->additionalEditorState($page),
                'urls' => [
                    'draft' => route($this->route('draft'), $this->routeParameters(), absolute: false),
                    'publish' => route($this->route('publish'), $this->routeParameters(), absolute: false),
                    'preview' => route($this->route('preview'), $this->routeParameters(), absolute: false),
                    'workingPreview' => route($this->route('preview.store'), $this->routeParameters(), absolute: false),
                ],
            ],
            'sections' => $this->content()->sections(),
        ]);
    }

    public function draft(Request $request, CmsRevisions $revisions): JsonResponse
    {
        $version = $this->requestVersion($request);
        $content = $this->configuration()->validate($request->input('content'));
        $revision = $revisions->saveDraft($this->editingPage(), $request->user('admin'), $this->content()->pack($content), $version);

        return response()->json($this->revisionState($revision));
    }

    public function publish(Request $request, CmsRevisions $revisions): JsonResponse
    {
        $version = $this->requestVersion($request);
        $content = $this->configuration()->validate($request->input('content'), publishing: true);
        $revision = $revisions->publishChanges($this->editingPage(), $request->user('admin'), $this->content()->pack($content), $version);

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

            return $this->content()->render(null, preview: true, editor: true, workingCopy: $content);
        }

        $page = $this->page();
        if (isset($input['revision'])) {
            abort_if($page === null, 404);
            $revision = $page->revisions()->with('media')->findOrFail($input['revision']);

            return $this->renderRevisionPreview($revision, $request);
        }

        return $this->content()->render($page?->currentDraft ?? $page?->publishedRevision, preview: true, editor: true);
    }

    protected function renderRevisionPreview(CmsRevision $revision, Request $request): View
    {
        return $this->content()->render($revision, preview: true, editor: true);
    }

    public function workingPreview(Request $request): JsonResponse
    {
        $this->editingPage();
        $content = $this->configuration()->validate($request->input('content'));
        $token = Str::random(40);
        Cache::put($this->previewKey($request, $token), $content, now()->addMinutes(15));

        return response()->json(['url' => route($this->route('preview'), $this->routeParameters() + ['working' => $token], absolute: false)]);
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

    public function restore(Request $request, CmsRevisions $revisions): RedirectResponse
    {
        $page = $this->editingPage();
        $source = $page->revisions()->findOrFail($request->route('revision'));
        $revisions->restoreAsDraft($page, $source, $request->user('admin'), $this->requestVersion($request), $this->restoredSections($source));

        return redirect()->route($this->route('edit'), $this->routeParameters() + $this->restoreDestination())->with('status', 'Revision '.$source->number.' was restored as a new draft.');
    }

    /** @return array<string, string> */
    protected function routeParameters(): array
    {
        return [];
    }

    /** @return array<string, string> */
    protected function restoreDestination(): array
    {
        return [];
    }

    /** @return array<string, mixed> */
    protected function additionalEditorState(CmsPage $page): array
    {
        return [];
    }

    /** @return list<array<string, mixed>>|null */
    protected function restoredSections(CmsRevision $source): ?array
    {
        return null;
    }

    /** @return array<string, mixed> */
    private function pageDetails(): array
    {
        return [
            'editor' => static::EDITOR,
            'editorRoute' => $this->editorRoute(),
            'routeParameters' => $this->routeParameters(),
            'pageTitle' => $this->content()->title(),
            'publicRoute' => static::PUBLIC_ROUTE ?? $this->content()->slug(),
            'editorSummary' => static::SUMMARY,
        ];
    }

    private function content(): CmsPageContent
    {
        return $this->content instanceof Closure ? ($this->content)() : $this->content;
    }

    private function configuration(): CmsPageConfiguration
    {
        return $this->configuration instanceof Closure ? ($this->configuration)() : $this->configuration;
    }

    protected function editorRoute(): string
    {
        return 'admin.'.static::EDITOR;
    }

    private function route(string $name): string
    {
        return $this->editorRoute().'.'.$name;
    }

    protected function page(): ?CmsPage
    {
        return CmsPage::query()->where('slug', $this->content()->slug())
            ->with(['currentDraft.media', 'publishedRevision.media'])->first();
    }

    protected function editingPage(): CmsPage
    {
        $page = $this->page();
        abort_if($page === null || ($page->currentDraft === null && $page->publishedRevision === null), 409, 'Initialize the '.$this->content()->title().' CMS first.');

        return $page;
    }

    protected function requestVersion(Request $request): string
    {
        return $request->validate(['version' => ['required', 'string', 'regex:/\A[0-9]+:(draft|published)\z/']])['version'];
    }

    /** @return array{content: array<string, array<string, mixed>>, version: string, status: string, number: int} */
    protected function revisionState(CmsRevision $revision): array
    {
        return [
            'content' => $this->content()->unpack($revision),
            'version' => $revision->version(),
            'status' => $revision->status,
            'number' => $revision->number,
        ];
    }

    private function previewKey(Request $request, string $token): string
    {
        return $this->content()->slug().'-preview:'.hash('sha256', $request->session()->getId().':'.$request->user('admin')->id.':'.$token);
    }
}
