<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CmsPage;
use App\Support\IndividualServiceContent;
use App\Support\ServicesConfiguration;
use App\Support\ServicesContent;
use Illuminate\View\View;

class ServicesManagementController extends Controller
{
    public function index(ServicesContent $services, ServicesConfiguration $configuration): View
    {
        $page = CmsPage::query()->where('slug', ServicesContent::SLUG)->with(['publishedRevision', 'currentDraft'])->first();
        $published = $page?->publishedRevision;
        $working = $page?->currentDraft ?? $published;
        $publicContent = $published ? $services->unpack($published) : $services->approved();
        $workingContent = $working ? $services->unpack($working) : $publicContent;
        $slugs = ServicesContent::slugs();
        $individualPages = CmsPage::query()->whereIn('slug', array_map(IndividualServiceContent::pageSlug(...), $slugs))
            ->with(['currentDraft.creator', 'publishedRevision.creator'])->get()->keyBy('slug');
        $publishedCount = $individualPages->filter(fn (CmsPage $individual): bool => $individual->publishedRevision !== null)->count();
        $orderConfigured = $published !== null && count($publicContent['listing']['order']) === count($slugs)
            && array_diff($slugs, $publicContent['listing']['order']) === [];
        $complete = $published !== null && $configuration->isComplete($publicContent);
        $checklist = [
            ['Services overview', $published !== null, $published ? 'Published' : 'Public default'],
            ['Service pages', $publishedCount === count($slugs), $publishedCount.' published'],
            ['Service order', $orderConfigured, $orderConfigured ? 'Configured' : 'Default order'],
            ['Required content', $complete, $complete ? 'Complete' : 'Awaiting setup or review'],
        ];
        $updates = $page ? $this->serviceUpdates($page, $services, $slugs) : [];
        $cards = [];

        foreach (ServicesContent::cards($workingContent['listing'], preview: true) as $service) {
            $slug = $service['slug'];
            $individual = $individualPages->get(IndividualServiceContent::pageSlug($slug));
            $lastRevision = $individual?->currentDraft ?? $individual?->publishedRevision;
            $cards[$slug] = [
                'name' => $service['name'],
                'thumbnail' => $service['imageUrl'] ?? asset('images/home/'.$service['image']),
                'url' => route('services.show', ['service' => $slug]),
                'editorUrl' => route('admin.service.edit', ['service' => $slug]),
                'historyUrl' => route('admin.service.edit', ['service' => $slug, 'workspace' => 'history']),
                'metadataUrl' => route('admin.services.edit', ['section' => 'listing', 'service' => $slug]).'#service-'.$slug,
                'date' => $lastRevision?->created_at->copy()->timezone(config('admin.timezone'))->format('M j, Y') ?? $updates[$slug]['date'] ?? null,
                'actor' => $lastRevision ? $lastRevision->creator?->name : ($updates[$slug]['actor'] ?? null),
                'listingDate' => $updates[$slug]['date'] ?? null,
                'listingActor' => $updates[$slug]['actor'] ?? null,
                'revision' => $updates[$slug]['revision'] ?? $published?->number,
                'live' => $individual?->publishedRevision !== null,
                'draft' => $individual?->currentDraft !== null,
            ];
        }

        return view('admin.services.index', [
            'published' => $published,
            'working' => $working,
            'checklist' => $checklist,
            'completion' => (int) round(100 * count(array_filter(array_column($checklist, 1))) / count($checklist)),
            'publishedCount' => $publishedCount,
            'total' => count($slugs),
            'managementState' => [
                'content' => $workingContent,
                'version' => $working?->version(),
                'number' => $working?->number,
                'status' => $working?->status,
                'publicListing' => $publicContent['listing'],
                'initialized' => $working !== null,
                'cards' => $cards,
                'urls' => ['draft' => route('admin.services.draft', absolute: false)],
            ],
        ]);
    }

    public function preview(ServicesContent $services): View
    {
        return $services->render($services->published(), preview: true);
    }

    /**
     * Use changes between consecutive published snapshots for listing attribution.
     * Initialization records the approved baseline, with no historical author or edit date.
     *
     * @param  list<string>  $slugs
     * @return array<string, array{date: string, actor: string, revision: int}>
     */
    private function serviceUpdates(CmsPage $page, ServicesContent $services, array $slugs): array
    {
        $updates = [];
        $newerRevision = null;
        $newerListing = null;

        foreach ($page->revisions()->whereNotNull('published_at')->with('creator')->latest('number')->lazy(30) as $revision) {
            $listing = $services->unpack($revision)['listing'];
            if ($newerRevision !== null) {
                foreach (array_diff($slugs, array_keys($updates)) as $slug) {
                    $changed = $listing['metadata'][$slug]['summary'] !== $newerListing['metadata'][$slug]['summary']
                        || $listing['metadata'][$slug]['alt'] !== $newerListing['metadata'][$slug]['alt']
                        || array_search($slug, $listing['order'], true) !== array_search($slug, $newerListing['order'], true);
                    if ($changed) {
                        $updates[$slug] = [
                            'date' => $newerRevision->created_at->copy()->timezone(config('admin.timezone'))->format('M j, Y'),
                            'actor' => $newerRevision->creator?->name ?? 'Author unavailable',
                            'revision' => $newerRevision->number,
                        ];
                    }
                }
            }

            if (count($updates) === count($slugs)) {
                break;
            }

            $newerRevision = $revision;
            $newerListing = $listing;
        }

        return $updates;
    }
}
