<?php

namespace App\Http\Controllers\Admin;

use App\Support\HomepageConfiguration;
use App\Support\HomepageContent;
use App\Support\TestimonialCatalog;

class HomepageController extends CmsEditorController
{
    protected const EDITOR = 'homepage';

    protected const SUMMARY = 'Manage the content and sections that appear on your homepage.';

    public function __construct(private readonly HomepageContent $homepage, HomepageConfiguration $configuration)
    {
        parent::__construct($homepage, $configuration);
    }

    protected function fields(): array
    {
        return [
            'destinations' => HomepageContent::DESTINATIONS,
            'positions' => HomepageContent::POSITIONS,
            'maxHeroImages' => HomepageConfiguration::MAX_HERO_IMAGES,
            'insurers' => config('practice.insurance_providers', []),
            'services' => $this->homepage->services(),
            'testimonials' => TestimonialCatalog::all(),
        ];
    }
}
