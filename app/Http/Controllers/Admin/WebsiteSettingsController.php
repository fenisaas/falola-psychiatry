<?php

namespace App\Http\Controllers\Admin;

use App\Models\CmsPage;
use App\Models\CmsRevision;
use App\Support\WebsiteSettingsConfiguration;
use App\Support\WebsiteSettingsContent;
use Illuminate\View\View;

class WebsiteSettingsController extends CmsEditorController
{
    protected const EDITOR = 'website-settings';

    protected const SUMMARY = 'Manage website-wide settings, branding and appearance.';

    protected const PUBLIC_ROUTE = 'home';

    public function __construct(
        private readonly WebsiteSettingsContent $settings,
        private readonly WebsiteSettingsConfiguration $settingsConfiguration,
    ) {
        parent::__construct($settings, $settingsConfiguration);
    }

    protected function additionalEditorState(CmsPage $page): array
    {
        $section = request()->query('section');
        $published = $page->publishedRevision;

        return [
            'initialSection' => is_string($section) && array_key_exists($section, WebsiteSettingsContent::SECTIONS) ? $section : 'general',
            'published' => $published ? $this->settings->unpack($published) : $this->settings->approved(),
            'publishedNumber' => $published?->number,
            'publishedId' => $published?->id,
            'sectionLabels' => array_map(fn (array $section): string => $section[0], WebsiteSettingsContent::SECTIONS),
            'destinationLabels' => WebsiteSettingsContent::ROUTES,
        ];
    }

    protected function restoredSections(CmsRevision $source): array
    {
        return $this->settings->pack($this->settingsConfiguration->validate($this->settings->unpack($source)));
    }

    public function history(): View
    {
        $view = parent::history();
        $revisions = $view->getData()['revisions'];
        $previous = $this->page()->revisions()
            ->whereIn('number', $revisions->getCollection()->map(fn (CmsRevision $revision): int => $revision->number - 1))
            ->get()->keyBy('number');
        $summaries = [];
        foreach ($revisions as $revision) {
            $prior = $previous->get($revision->number - 1);
            if ($prior === null) {
                $summaries[$revision->id] = 'Imported the approved website settings.';

                continue;
            }

            $old = $this->settings->unpack($prior);
            $new = $this->settings->unpack($revision);
            $changed = [];
            foreach (WebsiteSettingsContent::SECTIONS as $key => [$label]) {
                if (($old[$key] ?? null) != ($new[$key] ?? null)) {
                    $changed[] = $label;
                }
            }
            $summaries[$revision->id] = $changed === [] ? 'No field changes from the preceding revision.' : implode(', ', $changed);
        }

        return $view->with('settingsSummaries', $summaries);
    }
}
