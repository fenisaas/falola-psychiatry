<?php

namespace App\Http\Controllers\Admin;

use App\Support\PracticePageConfiguration;
use App\Support\PracticePageContent;

class PracticePageController extends CmsEditorController
{
    protected const EDITOR = 'practice-page';

    protected const SUMMARY = 'Update the content and sections on this public page.';

    public function __construct()
    {
        parent::__construct(
            $this->practicePage(...),
            fn (): PracticePageConfiguration => new PracticePageConfiguration($this->practicePage()),
        );
    }

    protected function editorRoute(): string
    {
        return 'admin.'.$this->practicePage()->slug();
    }

    protected function fields(): array
    {
        $page = $this->practicePage();

        return [
            'practicePageSlug' => $page->slug(),
            'approvedFields' => $page->approved(),
            'policyCatalog' => PracticePageContent::policyCatalog(),
        ];
    }

    private function practicePage(): PracticePageContent
    {
        return new PracticePageContent(explode('.', request()->route()->getName())[1]);
    }
}
