<?php

namespace App\Support;

use App\Models\CmsRevision;
use Illuminate\View\View;

final class AppointmentIntegrationContent extends CmsPageContent
{
    public const SLUG = 'appointment-integration';

    public const TITLE = 'Appointment Integration';

    public const SECTIONS = [
        'overview' => ['Integration Overview', 'calendar'],
        'scheduling' => ['Appointment Scheduling', 'calendar'],
        'portal' => ['Patient Portal', 'lock'],
        'embed' => ['Embed Settings', 'monitor'],
        'fallback' => ['Fallback Settings', 'external'],
        'verification' => ['Connection Verification', 'shield'],
    ];

    public function __construct(private readonly AppointmentIntegrationConfiguration $configuration) {}

    public function approved(): array
    {
        $legacy = new TebraIntegration(app('config'));

        return [
            'scheduling' => ['url' => $this->configuration->destination($legacy->schedulerUrl(), portal: false)],
            'portal' => ['url' => $this->configuration->destination($legacy->portalUrl(), portal: true)],
            'embed' => ['mode' => $legacy->schedulerMode(), 'timeout_ms' => $legacy->schedulerTimeoutMs()],
            'fallback' => ['url' => null],
        ];
    }

    public function pack(array $content): array
    {
        return array_map(fn (string $key): array => ['key' => $key, 'fields' => $content[$key]], array_keys($this->approved()));
    }

    public function render(?CmsRevision $revision, bool $preview = false, bool $editor = false, ?array $workingCopy = null): View
    {
        $content = $workingCopy ?? ($revision ? $this->unpack($revision) : $this->approved());
        $scheduler = $this->configuration->destination($content['scheduling']['url'], portal: false);
        $portal = $this->configuration->destination($content['portal']['url'], portal: true);
        $view = request()->query('section') === 'portal' ? 'patient-portal' : 'appointments';

        return view($view, [
            'integrationPreview' => true,
            'previewPageTitle' => $view === 'patient-portal' ? 'patient portal' : 'appointments',
            'cmsEditorPreview' => true,
            'previewMenuOpen' => request()->boolean('menu'),
            'patientPortalUrl' => $portal,
            'schedulerUrl' => $scheduler,
            'fallbackUrl' => $this->configuration->destination($content['fallback']['url'], portal: false) ?? $scheduler,
            'schedulerTimeoutMs' => $content['embed']['timeout_ms'],
            'iframeEnabled' => $scheduler !== null && $content['embed']['mode'] === 'iframe',
        ]);
    }
}
