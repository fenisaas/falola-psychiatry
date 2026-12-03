<?php

namespace App\Support;

use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

final class HomepageContent
{
    public const SLUG = 'home';

    public const INSURANCE_NOTICE = 'Insurance participation varies by plan and must be confirmed directly with the practice and your insurer before scheduling.';

    public const ALABAMA_REQUIREMENT = 'patients who are physically located in Alabama during their appointment';

    public const POSITIONS = [
        'center' => 'Center',
        'mountains' => 'Right of center',
        'left' => 'Left',
        'right' => 'Right',
        'top' => 'Top',
        'bottom' => 'Bottom',
    ];

    public const DESTINATIONS = [
        'about' => 'About the Practice',
        'services.index' => 'Services',
        'telepsychiatry' => 'Telepsychiatry',
        'patient-information' => 'Patient Information',
        'office-fees-policies' => 'Office Fees & Policies',
        'contact' => 'Contact',
        'appointments' => 'Appointments',
    ];

    public const SECTIONS = [
        'hero' => ['Hero Section', 'image', 'Update the main banner at the top of your homepage.'],
        'insurance' => ['Accepted Insurance', 'shield', 'Edit the text around the shared insurance provider collection.'],
        'introduction' => ['Dr. Falola’s Introduction', 'person', 'Update the homepage introduction and profile photograph.'],
        'services' => ['Comprehensive Services', 'layers', 'Manage the heading and description above the existing service cards.'],
        'telepsychiatry' => ['Telepsychiatry', 'video', 'Edit the virtual care panel and retain the Alabama location requirement.'],
        'testimonials' => ['Testimonials', 'quote', 'Manage how the approved testimonials appear on the homepage.'],
        'office' => ['Office Location', 'pin', 'Edit the homepage presentation of the practice’s office information.'],
        'appointment' => ['Appointment CTA', 'calendar', 'Manage an optional appointment and contact banner after the office section.'],
    ];

    public function published(): ?CmsRevision
    {
        if (! Schema::hasTable('cms_pages')) {
            return null;
        }

        return CmsPage::query()->where('slug', self::SLUG)
            ->with('publishedRevision.media')->first()?->publishedRevision;
    }

    /** @param array<string, array<string, mixed>>|null $workingCopy */
    public function render(?CmsRevision $revision, bool $preview = false, bool $editor = false, ?array $workingCopy = null): View
    {
        $content = $workingCopy ?? ($revision === null ? $this->approved() : $this->unpack($revision));
        $media = $workingCopy !== null
            ? CmsMedia::query()->findMany($this->mediaIds($workingCopy))->keyBy('id')
            : $revision?->media->keyBy('id');

        $imageUrl = function (array $image) use ($media, $preview): string {
            if (isset($image['bundled_path'])) {
                return asset($image['bundled_path']);
            }

            return $media->get($image['media_id'])->url($preview);
        };

        return view('home', [
            'content' => $content,
            'services' => $this->services(),
            'testimonials' => TestimonialCatalog::all(),
            'insurers' => config('practice.insurance_providers', []),
            'imageUrl' => $imageUrl,
            'adminPreview' => $preview,
            'homepageEditorPreview' => $editor,
        ]);
    }

    /** @return array<string, array<string, mixed>> */
    public function unpack(CmsRevision $revision): array
    {
        return array_column($revision->sections, 'fields', 'key');
    }

    /** @return list<array{key: string, fields: array<string, mixed>, media_ids: list<int>}> */
    public function pack(array $content): array
    {
        $sections = [];

        foreach (self::SECTIONS as $key => $section) {
            $sections[] = ['key' => $key, 'fields' => $content[$key], 'media_ids' => $this->mediaIds([$content[$key]])];
        }

        return $sections;
    }

    /** @return list<int> */
    public function mediaIds(array $content): array
    {
        $ids = [];

        foreach ($content as $fields) {
            foreach ($fields['images'] ?? [$fields['image'] ?? []] as $image) {
                if (isset($image['media_id'])) {
                    $ids[] = (int) $image['media_id'];
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /** @return array<string, array<string, mixed>> */
    public function approved(): array
    {
        $officePath = config('practice.address.photo_path');
        $office = is_string($officePath) && is_file(public_path($officePath))
            ? $this->image($officePath, 'Falola Psychiatry Practice entrance at 3516 Vann Road in Trussville.')
            : null;

        return [
            'hero' => [
                'heading' => 'Personalized, Evidence-Based Psychiatric Care',
                'description' => 'Compassionate psychiatric evaluations and medication management for adults, with convenient telepsychiatry throughout Alabama and in-person appointments in Trussville.',
                'primary_label' => 'Book an Appointment',
                'secondary_label' => 'Explore Our Services',
                'secondary_route' => 'services.index',
                'secondary_visible' => true,
                'images' => [
                    [...$this->image('images/home/hero-mountains.webp'), 'position' => 'mountains'],
                    [...$this->image('images/home/service-anxiety.jpg'), 'position' => 'center'],
                    [...$this->image('images/home/service-trauma.jpg'), 'position' => 'center'],
                ],
            ],
            'insurance' => [
                'heading' => 'Accepted Insurance',
                'description' => 'The existing practice website identifies these eight insurance providers.',
                'disclaimer' => self::INSURANCE_NOTICE,
                'visible' => true,
            ],
            'introduction' => [
                'heading' => 'Dr. Michael Falola, M.D., M.P.H.',
                'description' => 'Dr. Falola is a psychiatrist and academic professional with extensive clinical, educational, and research experience. His work has included clinical care, academic psychiatry, and research.',
                'image' => $this->image('images/home/dr-falola.jpg', 'Dr. Michael Falola wearing a white physician coat.'),
                'button_label' => 'Learn More About Dr. Falola',
                'button_route' => 'about',
            ],
            'services' => [
                'heading' => 'Comprehensive Psychiatric Services',
                'description' => 'Explore the areas of care offered by Falola Psychiatry Practice.',
                'visible' => true,
            ],
            'telepsychiatry' => [
                'heading' => 'Convenient Virtual Care',
                'description' => 'Interactive video and audio care from the comfort of home for '.self::ALABAMA_REQUIREMENT.'.',
                'image' => $this->image('images/home/telepsychiatry.jpg', 'A woman participating in a video consultation from home.'),
                'button_label' => 'Learn More About Telepsychiatry',
                'button_route' => 'telepsychiatry',
                'visible' => true,
            ],
            'testimonials' => [
                'heading' => 'Testimonials',
                'visible' => true,
                'autoplay' => true,
                'interval' => 5500,
            ],
            'office' => [
                'heading' => 'Visit Our Trussville Office',
                'description' => '',
                'image' => $office,
                'button_label' => 'Get Directions on Google Maps',
                'visible' => true,
            ],
            'appointment' => [
                'heading' => 'Schedule an Appointment',
                'description' => 'Schedule an appointment or contact the office to learn more.',
                'image' => $this->image('images/home/appointment-office.webp'),
                'primary_label' => 'Book an Appointment',
                'secondary_label' => 'Contact Our Office',
                'secondary_visible' => true,
                'visible' => false,
            ],
        ];
    }

    /** @return list<array{name: string, slug: string, image: string, alt: string}> */
    public function services(): array
    {
        $cards = [
            ['ADHD', 'adhd', 'A person completing a written checklist.'],
            ['Anxiety', 'anxiety', 'Portrait of a thoughtful person.'],
            ['Depression', 'depression', 'A person sitting thoughtfully on a couch.'],
            ['Bipolar Disorders', 'bipolar-disorders', 'A conversation in a professional office.'],
            ['Trauma', 'trauma', 'Two people in a therapy conversation.'],
            ['OCD', 'ocd', 'A person completing a written form.'],
            ['Addiction', 'addiction', 'A quiet breakfast setting with coffee.'],
            ['Schizophrenia', 'schizophrenia', 'A quiet home in a green landscape.'],
            ['Brief Psychotherapies', 'brief-psychotherapies', 'Two people talking in a therapy setting.'],
            ['Academic Coaching', 'academic-coaching', 'A graduation cap and diploma.'],
        ];

        return array_map(fn (array $card): array => [
            'name' => $card[0],
            'slug' => $card[1],
            'image' => 'service-'.($card[1] === 'bipolar-disorders' ? 'bipolar' : $card[1]).'.jpg',
            'alt' => $card[2],
        ], $cards);
    }

    /** @return array{bundled_path: string, alt: string} */
    private function image(string $path, string $alt = ''): array
    {
        return ['bundled_path' => $path, 'alt' => $alt];
    }
}
