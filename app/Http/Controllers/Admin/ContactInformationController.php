<?php

namespace App\Http\Controllers\Admin;

use App\Models\CmsPage;
use App\Models\CmsRevision;
use App\Support\CmsRevisions;
use App\Support\ContactInformationConfiguration;
use App\Support\ContactInformationContent;
use App\Support\ContactPublication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactInformationController extends CmsEditorController
{
    protected const EDITOR = 'contact-information';

    protected const SUMMARY = 'Manage the contact details, office information, and directions shared by your website.';

    protected const PUBLIC_ROUTE = 'contact';

    public function __construct(
        private readonly ContactInformationContent $contact,
        private readonly ContactInformationConfiguration $configuration,
        private readonly ContactPublication $publication,
    ) {
        parent::__construct($contact, $configuration);
    }

    public function publish(Request $request, CmsRevisions $revisions): JsonResponse
    {
        $request->validate(['confirmed' => ['required', 'accepted']]);
        $version = $this->requestVersion($request);
        $result = $this->publication->publish($this->editingPage(), $request->user('admin'), $request->input('content'), $version);

        return response()->json(
            $this->revisionState($result['revision']) + ['handoffConfirmed' => $result['confirmed']],
            $result['confirmed'] ? 200 : 202,
        );
    }

    public function preview(Request $request): View
    {
        $request->validate(['target' => ['sometimes', 'string', 'in:'.implode(',', array_keys(ContactInformationContent::PREVIEWS))]]);

        return parent::preview($request);
    }

    protected function additionalEditorState(CmsPage $page): array
    {
        $section = request()->query('section');
        $published = $page->publishedRevision;

        return [
            'initialSection' => is_string($section) && isset(ContactInformationContent::SECTIONS[$section]) ? $section : 'contact',
            'published' => $published ? $this->contact->unpack($published) : [],
            'publishedNumber' => $published?->number,
            'publishedId' => $published?->id,
            'sectionLabels' => array_map(fn (array $section): string => $section[0], ContactInformationContent::SECTIONS),
        ];
    }

    protected function restoredSections(CmsRevision $source): array
    {
        $content = $this->configuration->validate($this->contact->unpack($source));
        $content['map']['confirmed_address'] = null;

        return $this->contact->pack($content);
    }

    public function history(): View
    {
        $view = parent::history();
        $revisions = $view->getData()['revisions'];
        $prior = $this->page()->revisions()->whereIn('number', $revisions->getCollection()->map(fn (CmsRevision $revision): int => $revision->number - 1))
            ->get()->keyBy('number');

        $summaries = [];
        foreach ($revisions as $revision) {
            $previous = $prior->get($revision->number - 1);
            if ($previous === null) {
                $summaries[$revision->id] = 'Imported approved practice information.';

                continue;
            }
            $before = $this->contact->unpack($previous);
            $after = $this->contact->unpack($revision);
            $changed = array_keys(array_filter($after, fn (array $value, string $section): bool => $value != $before[$section], ARRAY_FILTER_USE_BOTH));
            $summaries[$revision->id] = $changed === [] ? 'No field changes.' : implode(', ', array_map(fn (string $section): string => ContactInformationContent::SECTIONS[$section][0], $changed));
        }

        return $view->with('settingsSummaries', $summaries);
    }
}
