<?php

namespace App\Support;

use App\Models\CmsRevision;
use Illuminate\View\View;

final class ContactInformationContent extends CmsPageContent
{
    public const SLUG = 'contact-information';

    public const TITLE = 'Contact & Office Information';

    public const SECTIONS = [
        'contact' => ['Contact Information', 'person'],
        'location' => ['Office Location', 'pin'],
        'hours' => ['Office Hours', 'calendar'],
        'map' => ['Map & Directions', 'external'],
        'display' => ['Contact Display', 'settings'],
    ];

    public const DAYS = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'];

    public const PREVIEWS = [
        'contact' => 'Contact page',
        'office' => 'Homepage office location',
        'hours' => 'Office hours',
        'map' => 'Map and directions',
        'header' => 'Header',
        'footer' => 'Footer',
        'appointments' => 'Appointments fallback',
        'patient-portal' => 'Patient Portal fallback',
    ];

    public function approved(): array
    {
        return [
            'contact' => [
                'phone' => substr(config('practice.phone.href'), 4),
                'phone_label' => config('practice.phone.label'),
                'email' => 'contact@falolapsychiatry.com',
                'fax' => '(949) 703-8754',
            ],
            'location' => [
                'label' => 'Our Location',
                'street' => '3516 Vann Road',
                'suite' => 'Suite 114-A',
                'city' => 'Trussville',
                'region' => 'AL',
                'postal_code' => '35235',
                'country' => null,
                'guidance' => 'In-person appointments are scheduled in advance.',
            ],
            'hours' => [
                'guidance' => 'Please contact our office to confirm current office hours and appointment availability.',
                'timezone' => null,
                'days' => array_fill(0, count(self::DAYS), ['status' => 'unconfigured', 'opens' => null, 'closes' => null]),
            ],
            'map' => [
                'show_map' => true,
                'show_directions' => true,
                'confirmed_address' => config('practice.address.full'),
            ],
            'display' => [
                'show_email' => true,
                'show_fax' => true,
                'phone_heading' => 'Call Us',
                'email_heading' => 'Email Us',
                'visit_heading' => 'Visit Our Office',
                'directions_label' => 'Get Directions on Google Maps',
            ],
        ];
    }

    public static function address(array $location): array
    {
        $line = implode(' ', array_filter([$location['street'], $location['suite']], filled(...)));
        $city = $location['city'].', '.$location['region'].' '.$location['postal_code'];

        return [
            'line_1' => $line,
            'city_state_zip' => $city,
            'country' => $location['country'],
            'full' => implode(', ', array_filter([$line, $city, $location['country']], filled(...))),
        ];
    }

    public function presentation(array $content): array
    {
        $address = self::address($content['location']);
        $location = urlencode($address['full']);
        $email = $content['display']['show_email'] ? $content['contact']['email'] : null;
        $fax = $content['display']['show_fax'] ? $content['contact']['fax'] : null;

        return [
            'limited' => false,
            'phone' => ['href' => 'tel:'.$content['contact']['phone'], 'label' => $content['contact']['phone_label']],
            'email' => $email,
            'fax' => $fax,
            'address' => $address,
            'location' => $content['location'],
            'hours' => [
                ...$content['hours'],
                'days' => array_filter($content['hours']['days'], fn (array $day): bool => $day['status'] !== 'unconfigured'),
            ],
            'display' => $content['display'],
            'map_url' => $content['map']['show_map'] ? 'https://www.google.com/maps?q='.$location.'&output=embed' : null,
            'directions_url' => $content['map']['show_directions'] ? 'https://www.google.com/maps/dir/?api=1&destination='.$location : null,
        ];
    }

    /** @param array{number: string, label: string}|null $phone */
    public function unavailable(?array $phone = null): array
    {
        return [
            'limited' => true,
            'phone' => $phone === null ? null : ['href' => 'tel:'.$phone['number'], 'label' => $phone['label']],
            'address' => null,
            'email' => null,
            'fax' => null,
            'map_url' => null,
            'directions_url' => null,
        ];
    }

    public function render(?CmsRevision $revision, bool $preview = false, bool $editor = false, ?array $workingCopy = null): View
    {
        $content = $workingCopy ?? ($revision ? $this->unpack($revision) : $this->approved());
        $contactDetails = $this->presentation($content);
        $target = request()->query('target', 'contact');
        $common = [
            'contactDetails' => $contactDetails,
            'contactPreview' => true,
            'cmsEditorPreview' => true,
            'previewPageTitle' => self::TITLE,
            'previewMenuOpen' => $target === 'header',
        ];

        if ($target === 'office') {
            $homepage = app(HomepageContent::class);
            $publicHome = $homepage->render($homepage->published(), preview: true, editor: true);

            return $publicHome->with($common);
        }

        if ($target === 'appointments' || $target === 'patient-portal') {
            return view($target, $common + [
                'integrationPreview' => true,
                'patientPortalUrl' => null,
                'schedulerUrl' => null,
            ]);
        }

        return view('contact', $common);
    }
}
