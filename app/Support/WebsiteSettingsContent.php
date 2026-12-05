<?php

namespace App\Support;

use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use League\Flysystem\FilesystemException;

final class WebsiteSettingsContent extends CmsPageContent
{
    public const SLUG = 'website-settings';

    public const TITLE = 'Website Settings';

    public const SECTIONS = [
        'general' => ['General', 'settings'],
        'branding' => ['Branding', 'image'],
        'header' => ['Header & Navigation', 'menu'],
        'footer' => ['Footer', 'panel'],
        'social' => ['Social Media', 'link'],
        'preferences' => ['Website Preferences', 'settings'],
    ];

    public const ROUTES = [
        'home' => 'Home',
        'about' => 'About',
        'services' => 'Services',
        'telepsychiatry' => 'Telepsychiatry',
        'patient-information' => 'Patient Information',
        'office-fees-policies' => 'Office Fees & Policies',
        'contact' => 'Contact',
    ];

    public const PLATFORMS = [
        'facebook' => ['Facebook', ['facebook.com', 'www.facebook.com']],
        'instagram' => ['Instagram', ['instagram.com', 'www.instagram.com']],
        'linkedin' => ['LinkedIn', ['linkedin.com', 'www.linkedin.com']],
        'x' => ['X', ['x.com', 'www.x.com', 'twitter.com', 'www.twitter.com']],
        'youtube' => ['YouTube', ['youtube.com', 'www.youtube.com']],
    ];

    public const LOGO_PATH = 'images/home/logo-mark-transparent.png';

    public function approved(): array
    {
        $headerOrder = array_values(array_diff(array_keys(self::ROUTES), ['patient-information']));

        return [
            'general' => ['name' => 'Falola Psychiatry Practice'],
            'branding' => [
                'header_logo' => ['media_id' => null, 'alt' => null],
                'footer_logo' => ['media_id' => null, 'alt' => null],
                'favicon' => ['media_id' => null],
            ],
            'header' => [
                'order' => $headerOrder,
                'links' => array_map(fn (string $label): array => ['label' => $label, 'visible' => true], array_intersect_key(self::ROUTES, array_flip($headerOrder))),
                'appointment_label' => 'Book an Appointment',
                'portal_label' => 'Patient Portal',
            ],
            'footer' => [
                'heading' => 'Quick Links',
                'description' => 'Comprehensive and compassionate mental health care with a focus on empathy and respect.',
                'rights' => 'All rights reserved.',
                'order' => array_keys(self::ROUTES),
                'links' => array_map(fn (string $label): array => ['label' => $label], self::ROUTES),
            ],
            'social' => ['profiles' => []],
            'preferences' => ['sticky_header' => true],
        ];
    }

    public function pack(array $content): array
    {
        $sections = parent::pack($content);
        $assets = CmsMedia::query()->where('disk', 'bundled')->where('path', self::LOGO_PATH)->value('id');

        foreach ($sections as &$section) {
            if ($section['key'] === 'branding') {
                $section['media_ids'] = array_values(array_unique(array_filter(array_column($section['fields'], 'media_id'))));

                if ($assets !== null && ($section['fields']['header_logo']['media_id'] === null || $section['fields']['footer_logo']['media_id'] === null)) {
                    $section['media_ids'][] = $assets;
                    $section['media_ids'] = array_values(array_unique($section['media_ids']));
                }
            }
        }

        return $sections;
    }

    public function current(): array
    {
        if (! app()->isProduction() && ! Schema::hasTable('cms_pages')) {
            return $this->baseline();
        }

        $page = CmsPage::query()->where('slug', self::SLUG)->with('publishedRevision.media')->first();

        if ($page === null) {
            return $this->baseline();
        }

        if ($page->publishedRevision === null) {
            throw new ReleaseFailure('Website Settings publication is unavailable.');
        }

        return $this->presentation($this->unpack($page->publishedRevision), $page->publishedRevision->media);
    }

    public function baseline(): array
    {
        return $this->presentation($this->approved(), collect());
    }

    public function emergency(): array
    {
        $content = $this->approved();
        $content['header']['order'] = ['home', 'contact'];
        $content['footer']['order'] = ['home', 'contact'];
        $content['footer']['description'] = null;

        return array_replace($this->presentation($content, collect()), ['header_logo' => null, 'footer_logo' => null, 'degraded' => true]);
    }

    public function presentation(array $content, ?Collection $media = null, bool $preview = false): array
    {
        $media ??= CmsMedia::query()->findMany(array_filter(array_column($content['branding'], 'media_id')));
        $branding = [];
        foreach ($content['branding'] as $placement => $image) {
            $id = $image['media_id'];
            $asset = $id === null ? null : $media->firstWhere('id', $id);
            $alt = $image['alt'] ?? $content['general']['name'];

            try {
                $available = $asset?->hasStoredFile() ?? false;
            } catch (FilesystemException) {
                $available = false;
            }

            $branding[$placement] = match (true) {
                $available => ['url' => $asset->url($preview), 'alt' => $alt, 'width' => $asset->width, 'height' => $asset->height],
                $id === null && $placement !== 'favicon' => ['url' => asset(self::LOGO_PATH), 'alt' => $alt, 'width' => 260, 'height' => 260],
                default => null,
            };
        }

        $header = $content['header'];
        $footer = $content['footer'];

        return [
            ...$branding,
            'name' => $content['general']['name'],
            'sticky' => $content['preferences']['sticky_header'],
            'header_links' => $this->orderedLinks($header, allowHiding: true),
            'appointment_label' => $header['appointment_label'],
            'portal_label' => $header['portal_label'],
            'footer_links' => $this->orderedLinks($footer),
            'footer_heading' => $footer['heading'],
            'footer_description' => $footer['description'],
            'rights' => $footer['rights'],
            'social' => array_values(array_filter($content['social']['profiles'], fn (array $profile): bool => $profile['visible'] && WebsiteSettingsConfiguration::allowsProfile($profile['platform'], $profile['url']))),
            'degraded' => false,
        ];
    }

    public function render(?CmsRevision $revision, bool $preview = false, bool $editor = false, ?array $workingCopy = null): View
    {
        $settings = $workingCopy ?? ($revision ? $this->unpack($revision) : $this->approved());
        $homepage = app(HomepageContent::class);

        return $homepage->render($homepage->published(), preview: true, editor: true)->with([
            'siteSettings' => $this->presentation($settings, $revision?->media, preview: true),
            'settingsPreview' => true,
            'previewMenuOpen' => request()->boolean('menu'),
        ]);
    }

    private function orderedLinks(array $group, bool $allowHiding = false): array
    {
        $links = [];
        foreach ($group['order'] as $route) {
            if (! $allowHiding || $group['links'][$route]['visible']) {
                $links[$route === 'services' ? 'services.index' : $route] = $group['links'][$route]['label'];
            }
        }

        return $links;
    }
}
