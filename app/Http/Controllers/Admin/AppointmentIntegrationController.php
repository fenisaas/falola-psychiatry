<?php

namespace App\Http\Controllers\Admin;

use App\Models\AdminActivity;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use App\Support\AppointmentIntegrationConfiguration;
use App\Support\AppointmentIntegrationContent;
use App\Support\CmsRevisions;
use App\Support\ContactPublication;
use App\Support\TebraPublication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AppointmentIntegrationController extends CmsEditorController
{
    protected const EDITOR = 'appointment-integration';

    protected const SUMMARY = 'Manage how the website connects patients to Tebra scheduling and the patient portal.';

    protected const PUBLIC_ROUTE = 'appointments';

    public function __construct(
        private readonly AppointmentIntegrationContent $integration,
        private readonly AppointmentIntegrationConfiguration $configuration,
        private readonly TebraPublication $publication,
        private readonly ContactPublication $contact,
    ) {
        parent::__construct($integration, $configuration);
    }

    public function publish(Request $request, CmsRevisions $revisions): JsonResponse
    {
        $request->validate(['confirmed' => ['required', 'accepted']]);
        $version = $this->requestVersion($request);
        $content = $this->configuration->validate($request->input('content'), publishing: true);
        $result = $this->publication->publish($this->editingPage(), $request->user('admin'), $content, $version);

        return response()->json(
            $this->revisionState($result['revision']) + ['handoffConfirmed' => $result['confirmed']],
            $result['confirmed'] ? 200 : 202,
        );
    }

    protected function fields(): array
    {
        return ['publishedContactDetails' => $this->contact->current()];
    }

    protected function additionalEditorState(CmsPage $page): array
    {
        $section = request()->query('section');
        $published = $page->publishedRevision;

        return [
            'initialSection' => is_string($section) && array_key_exists($section, AppointmentIntegrationContent::SECTIONS) ? $section : 'overview',
            'published' => $published ? $this->integration->unpack($published) : [],
            'publishedNumber' => $published?->number,
            'publishedId' => $published?->id,
            'sectionLabels' => array_map(fn (array $values): string => $values[0], AppointmentIntegrationContent::SECTIONS),
            'verificationUrl' => route('admin.appointment-integration.verification', absolute: false),
        ];
    }

    protected function restoredSections(CmsRevision $source): array
    {
        return $this->integration->pack($this->configuration->validate($this->integration->unpack($source)));
    }

    public function verification(Request $request): JsonResponse
    {
        $revision = $this->revisionForVerification($request);
        $content = $this->integration->unpack($revision);
        $fingerprint = $this->fingerprint($content);
        $records = DB::table('appointment_integration_verifications')->where('cms_revision_id', $revision->id)
            ->where('fingerprint', $fingerprint)->orderByDesc('id');

        return response()->json([
            'policy' => $this->recordData((clone $records)->where('type', 'configuration')->first()),
            'manual' => $this->recordData((clone $records)->where('type', 'manual')->first()),
            'successful' => $this->recordData((clone $records)->where('type', 'manual')->where('result', 'passed')->first()),
            'destinations' => [
                'scheduling' => $this->configuration->destination($content['scheduling']['url'], portal: false),
                'portal' => $this->configuration->destination($content['portal']['url'], portal: true),
                'fallback' => $this->configuration->destination($content['fallback']['url'] ?? $content['scheduling']['url'], portal: false),
            ],
        ]);
    }

    public function recordVerification(Request $request): JsonResponse
    {
        $input = $request->validate([
            'type' => ['required', Rule::in(['configuration', 'manual'])],
            'result' => ['required_if:type,manual', 'prohibited_if:type,configuration', Rule::in(['passed', 'failed', 'inconclusive'])],
            'attested' => ['prohibited_if:type,configuration', 'accepted_if:type,manual'],
        ]);
        $revision = $this->revisionForVerification($request);
        $content = $this->integration->unpack($revision);
        $actor = $request->user('admin');
        $result = $input['result'] ?? 'passed';

        try {
            $this->configuration->validate($content, publishing: true);
        } catch (ValidationException $exception) {
            if ($input['type'] !== 'configuration') {
                throw $exception;
            }
            $result = 'failed';
        }

        DB::transaction(function () use ($revision, $content, $actor, $input, $result): void {
            DB::table('appointment_integration_verifications')->insert([
                'cms_revision_id' => $revision->id,
                'administrator_id' => $actor->id,
                'actor_name' => $actor->name,
                'fingerprint' => $this->fingerprint($content),
                'type' => $input['type'],
                'result' => $result,
                'created_at' => now(),
            ]);
            AdminActivity::record($input['type'] === 'manual' ? 'Recorded browser verification' : 'Checked destination configuration', AppointmentIntegrationContent::TITLE, $actor);
        });

        return $this->verification($request);
    }

    public function history(): View
    {
        $view = parent::history();
        $revisions = $view->getData()['revisions'];
        $prior = $this->page()->revisions()
            ->whereIn('number', $revisions->getCollection()->map(fn (CmsRevision $revision): int => $revision->number - 1))
            ->get()->keyBy('number');
        $summaries = [];
        foreach ($revisions as $revision) {
            $previous = $prior->get($revision->number - 1);
            if ($previous === null) {
                $summaries[$revision->id] = 'Imported the approved Tebra configuration.';

                continue;
            }

            $before = $this->integration->unpack($previous);
            $changed = [];
            foreach ($this->integration->unpack($revision) as $key => $fields) {
                if (($before[$key] ?? null) != $fields) {
                    $changed[] = AppointmentIntegrationContent::SECTIONS[$key][0];
                }
            }
            $summaries[$revision->id] = $changed === [] ? 'No configuration changes.' : implode(', ', $changed);
        }

        return $view->with('settingsSummaries', $summaries);
    }

    private function revisionForVerification(Request $request): CmsRevision
    {
        $version = $this->requestVersion($request);
        $page = $this->editingPage();
        foreach ([$page->currentDraft, $page->publishedRevision] as $revision) {
            if ($revision?->version() === $version) {
                return $revision;
            }
        }

        throw ValidationException::withMessages(['version' => 'The saved configuration changed. Reload the editor before verifying.'])->status(409);
    }

    private function fingerprint(array $content): string
    {
        return hash('sha256', json_encode([
            $content['scheduling']['url'], $content['portal']['url'], $content['fallback']['url'],
            $content['embed']['mode'], $content['embed']['timeout_ms'],
        ], JSON_THROW_ON_ERROR));
    }

    private function recordData(?object $record): ?array
    {
        return $record === null ? null : [
            'result' => $record->result,
            'actor' => $record->actor_name,
            'date' => Carbon::parse($record->created_at)->timezone(config('admin.timezone'))->format('M j, Y, g:i a T'),
        ];
    }
}
