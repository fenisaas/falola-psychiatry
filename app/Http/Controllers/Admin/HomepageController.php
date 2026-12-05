<?php

namespace App\Http\Controllers\Admin;

use App\Models\CmsRevision;
use App\Support\ContactPublication;
use App\Support\HomepageConfiguration;
use App\Support\HomepageContent;
use App\Support\InsuranceCollection;
use App\Support\TestimonialCollection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomepageController extends CmsEditorController
{
    protected const EDITOR = 'homepage';

    protected const SUMMARY = 'Manage the content and sections that appear on your homepage.';

    public function __construct(
        private readonly HomepageContent $homepage,
        HomepageConfiguration $configuration,
        private readonly ContactPublication $contact,
    ) {
        parent::__construct($homepage, $configuration);
    }

    protected function renderRevisionPreview(CmsRevision $revision, Request $request): View
    {
        return $request->boolean('history')
            ? $this->homepage->historicalPreview($revision)
            : parent::renderRevisionPreview($revision, $request);
    }

    protected function fields(): array
    {
        return [
            'publishedContactDetails' => $this->contact->current(),
            'destinations' => HomepageContent::DESTINATIONS,
            'positions' => HomepageContent::POSITIONS,
            'maxHeroImages' => HomepageConfiguration::MAX_HERO_IMAGES,
            'hasLegacyInsuranceDraft' => app(InsuranceCollection::class)->hasEmbeddedRows($this->page()?->currentDraft),
            'services' => $this->homepage->services(),
            'hasLegacyTestimonialDraft' => app(TestimonialCollection::class)->hasEmbeddedRows($this->page()?->currentDraft),
        ];
    }
}
