<?php

namespace App\Support;

use App\Models\CmsRevision;
use Illuminate\View\View;

final class HomepageContent extends CmsPageContent
{
    public const SLUG = 'home';

    public const TITLE = 'Homepage';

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

    /** @return array<string, mixed> */
    protected function publicViewData(array $content, bool $preview): array
    {
        return [
            'services' => $this->services($preview),
        ];
    }

    /** @return array<string, array<string, mixed>> */
    public function render(?CmsRevision $revision, bool $preview = false, bool $editor = false, ?array $workingCopy = null): View
    {
        return parent::render($revision, $preview, $editor, $workingCopy)
            ->with('testimonials', app(TestimonialCollection::class)->published($revision))
            ->with('insurers', app(InsuranceCollection::class)->published($revision, $preview));
    }

    public function historicalPreview(CmsRevision $revision): View
    {
        return parent::render($revision, preview: true, editor: true)
            ->with('testimonials', app(TestimonialCollection::class)->historical($revision))
            ->with('insurers', app(InsuranceCollection::class)->historical($revision));
    }

    public function pack(array $content): array
    {
        $reference = app(TestimonialCollection::class)->page(working: false)?->publishedRevision?->getKey();
        if ($reference !== null) {
            $content['testimonials']['collection_revision'] = $reference;
        }

        $insurance = app(InsuranceCollection::class)->page(working: false)?->publishedRevision?->getKey();
        if ($insurance !== null) {
            $content['insurance']['collection_revision'] = $insurance;
        }

        return parent::pack($content);
    }

    public function unpack(CmsRevision $revision): array
    {
        $content = parent::unpack($revision);
        $approved = $this->approved();
        $content['testimonials'] = array_intersect_key($content['testimonials'], $approved['testimonials']);
        $content['insurance'] = array_intersect_key($content['insurance'], $approved['insurance']);

        return $content;
    }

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
    public function services(bool $preview = false): array
    {
        $services = app(ServicesContent::class);
        $published = $services->published();
        $listing = ($published ? $services->unpack($published) : $services->approved())['listing'];

        return ServicesContent::cards($listing, $preview);
    }
}
