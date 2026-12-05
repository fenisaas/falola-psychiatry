<?php

namespace App\Support;

use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

final class IndividualServiceContent extends CmsPageContent
{
    public const SECTIONS = [
        'hero' => ['Service Information', 'file'],
        'overview' => ['Overview', 'file'],
        'concerns' => ['Common Concerns', 'list'],
        'care' => ['Evaluation and Care', 'file'],
        'help' => ['When to Seek Help', 'file'],
        'appointment' => ['Appointment Card', 'calendar'],
        'education' => ['Educational Information', 'file'],
        'closing' => ['Closing Call to Action', 'calendar'],
        'listing' => ['Listing Thumbnail', 'image'],
        'seo' => ['SEO & Settings', 'settings'],
    ];

    /** @var array<string, mixed> */
    private readonly array $service;

    public function __construct(public readonly string $serviceSlug)
    {
        $this->service = ServicePageCatalog::find($serviceSlug) ?? abort(404);
    }

    public static function pageSlug(string $service): string
    {
        return 'service-'.$service;
    }

    public function slug(): string
    {
        return self::pageSlug($this->serviceSlug);
    }

    public function title(): string
    {
        return $this->service['name'];
    }

    public function approved(): array
    {
        $service = $this->service;
        [$x, $y] = explode(' ', $service['hero_position']);

        return [
            'hero' => [
                'name' => $service['name'],
                'summary' => $service['hero_summary'],
                'image' => $this->image('images/services/details/'.$service['hero_image'], $service['hero_alt']),
                'position_x' => (int) $x,
                'position_y' => (int) $y,
            ],
            'overview' => ['heading' => $service['overview_heading'], 'body' => $service['introduction']],
            'concerns' => ['heading' => 'Common Concerns', 'body' => 'Experiences vary, but general concerns can include:', 'items' => $service['concerns']],
            'care' => ['heading' => $service['care_heading'], 'body' => $service['care']],
            'help' => [
                'heading' => 'When to Seek Help',
                'body' => $service['seek_help'],
                ...array_key_exists('crisis_note', $service) ? ['note' => $service['crisis_note']] : [],
            ],
            'appointment' => [
                'heading' => 'Start With a Conversation',
                'body' => $service['cta_text'],
                'primary_label' => 'Book an Appointment',
                'secondary_label' => 'Contact Our Office',
            ],
            'education' => [
                'heading' => 'Important Note',
                'body' => 'This page provides general educational information. It does not diagnose a condition or confirm that every assessment or treatment described is offered by Falola Psychiatry Practice.',
                'sources' => $service['sources'],
            ],
            'closing' => [
                'heading' => 'Ready to Take the Next Step?',
                'body' => 'Schedule an appointment or contact the office to learn more about current service availability.',
                'primary_label' => 'Book an Appointment',
                'secondary_label' => 'Contact Our Office',
            ],
            'listing' => ['image' => null],
            'seo' => [
                'title' => $service['name'].' | Services | Falola Psychiatry Practice',
                'description' => $service['meta_description'],
            ],
        ];
    }

    public function render(?CmsRevision $revision, bool $preview = false, bool $editor = false, ?array $workingCopy = null): View
    {
        $content = $workingCopy ?? ($revision ? $this->unpack($revision) : $this->approved());
        $hero = $content['hero'];
        $image = $hero['image'];
        $media = isset($image['media_id'])
            ? ($workingCopy !== null ? CmsMedia::query()->findOrFail($image['media_id']) : $revision->media->find($image['media_id']))
            : null;

        return view('services.show', [
            'serviceSlug' => $this->serviceSlug,
            'content' => $content,
            'heroUrl' => $media ? $media->url($preview) : (isset($image['bundled_path']) ? asset($image['bundled_path']) : null),
            'heroWidth' => $media?->width ?? $this->service['hero_width'],
            'heroHeight' => $media?->height ?? $this->service['hero_height'],
            'adminPreview' => $preview,
            'cmsEditorPreview' => $editor,
            'previewPageTitle' => $hero['name'],
        ]);
    }

    /** @return array<string, array{name: ?string, imageUrl?: string, mediaId?: int, alt?: string}> */
    public static function publishedListingDetails(bool $preview = false): array
    {
        if (! app()->isProduction() && ! Schema::hasTable('cms_pages')) {
            return [];
        }

        $slugs = array_combine(array_map(self::pageSlug(...), ServicePageCatalog::slugs()), ServicePageCatalog::slugs());
        $pages = CmsPage::query()->whereIn('slug', array_keys($slugs))->whereHas('publishedRevision')
            ->with('publishedRevision.media')->get();

        $details = [];
        foreach ($pages as $page) {
            $revision = $page->publishedRevision;
            if ($revision === null) {
                continue;
            }

            $fields = array_column($revision->sections, 'fields', 'key');
            $listing = ['name' => $fields['hero']['name']];
            if ($image = $fields['listing']['image']) {
                $media = $revision->media->find($image['media_id']);
                if ($media !== null) {
                    $listing['imageUrl'] = $media->url($preview);
                    $listing['mediaId'] = $media->id;
                    $listing['alt'] = $image['alt'];
                }
            }

            $details[$slugs[$page->slug]] = $listing;
        }

        return $details;
    }
}
