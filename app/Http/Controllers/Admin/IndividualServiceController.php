<?php

namespace App\Http\Controllers\Admin;

use App\Models\CmsPage;
use App\Support\IndividualServiceConfiguration;
use App\Support\IndividualServiceContent;
use App\Support\ServicePageCatalog;
use App\Support\ServicesContent;

class IndividualServiceController extends CmsEditorController
{
    protected const EDITOR = 'service';

    protected const PUBLIC_ROUTE = 'services.show';

    protected const SUMMARY = 'Update the content, images and settings for this service page.';

    public function __construct()
    {
        parent::__construct(
            $this->service(...),
            fn (): IndividualServiceConfiguration => new IndividualServiceConfiguration($this->service()),
        );
    }

    private function service(): IndividualServiceContent
    {
        return new IndividualServiceContent(request()->route('service'));
    }

    protected function routeParameters(): array
    {
        return ['service' => $this->service()->serviceSlug];
    }

    protected function restoreDestination(): array
    {
        return ['workspace' => 'history'];
    }

    protected function fields(): array
    {
        $request = request();
        $service = $this->service();
        $request->session()->put('admin.individual-service', $service->serviceSlug);
        $slugs = ServicePageCatalog::slugs();
        $pages = CmsPage::query()->whereIn('slug', array_map(IndividualServiceContent::pageSlug(...), $slugs))
            ->with(['currentDraft', 'publishedRevision'])->get()->keyBy('slug');

        $overview = app(ServicesContent::class);
        $revision = $overview->published();
        $approvedListing = $overview->approved()['listing'];
        $listing = $revision ? $overview->unpack($revision)['listing'] : $approvedListing;
        $cards = array_column(ServicesContent::cards($listing, preview: true), null, 'slug');

        $navigation = [];
        foreach ($listing['order'] as $slug) {
            $page = $pages->get(IndividualServiceContent::pageSlug($slug));
            $card = $cards[$slug];
            $navigation[$slug] = [
                'name' => $card['name'],
                'thumbnail' => $card['imageUrl'] ?? asset('images/home/'.$card['image']),
                'status' => $page?->currentDraft ? 'Draft changes' : ($page?->publishedRevision ? 'Published' : 'Bundled content'),
                'url' => route('admin.service.edit', ['service' => $slug]),
            ];
        }

        $slug = $service->serviceSlug;
        $page = $pages->get($service->slug());
        $workspace = $request->query('workspace', 'content');

        return [
            'serviceSlug' => $slug,
            'serviceTitle' => $cards[$slug]['name'],
            'serviceNavigation' => $navigation,
            'defaultThumbnail' => asset('images/home/'.$cards[$slug]['image']),
            'approvedSources' => $service->approved()['education']['sources'],
            'hasCrisisNote' => array_key_exists('note', $service->approved()['help']),
            'initialWorkspace' => in_array($workspace, ['content', 'media', 'settings', 'history'], true) ? $workspace : 'content',
            'history' => $page->revisions()->with('creator')->latest('number')->paginate(12, pageName: 'history_page')->appends(['workspace' => 'history']),
        ];
    }
}
