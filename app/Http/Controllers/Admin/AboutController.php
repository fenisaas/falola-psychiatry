<?php

namespace App\Http\Controllers\Admin;

use App\Support\AboutConfiguration;
use App\Support\AboutContent;

class AboutController extends CmsEditorController
{
    protected const EDITOR = 'about';

    protected const SUMMARY = 'Manage the content and sections for the About the Practice page.';

    public function __construct(AboutContent $content, AboutConfiguration $configuration)
    {
        parent::__construct($content, $configuration);
    }

    protected function fields(): array
    {
        return [
            'destinations' => AboutContent::DESTINATIONS,
            'paragraphStyles' => AboutContent::PARAGRAPH_STYLES,
            'linkStyles' => AboutContent::LINK_STYLES,
            'limits' => [
                'paragraphs' => AboutConfiguration::MAX_PARAGRAPHS,
                'education' => AboutConfiguration::MAX_EDUCATION_ENTRIES,
                'links' => AboutConfiguration::MAX_LINKS,
                'appointments' => AboutConfiguration::MAX_APPOINTMENTS,
            ],
        ];
    }
}
