<?php

namespace App\Http\Controllers\Admin;

use App\Support\IndividualServiceContent;
use App\Support\ServicesConfiguration;
use App\Support\ServicesContent;

class ServicesOverviewController extends CmsEditorController
{
    protected const EDITOR = 'services';

    protected const PUBLIC_ROUTE = 'services.index';

    protected const SUMMARY = 'Edit the introduction, service listings and calls to action on the Services page.';

    public function __construct(ServicesContent $content, ServicesConfiguration $configuration)
    {
        parent::__construct($content, $configuration);
    }

    protected function fields(): array
    {
        return ['serviceNames' => array_replace(ServicesContent::names(), array_map(
            fn (array $listing): string => $listing['name'],
            IndividualServiceContent::publishedListingDetails(),
        ))];
    }
}
