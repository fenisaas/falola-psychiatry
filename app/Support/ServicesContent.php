<?php

namespace App\Support;

final class ServicesContent extends CmsPageContent
{
    public const SLUG = 'services';

    public const TITLE = 'Services Overview';

    public const SECTIONS = [
        'introduction' => ['Page Introduction', 'image', 'Update the opening text, photograph and buttons.'],
        'listing' => ['Areas of Care and Treatment', 'layers', 'Manage the listing text, order and service card details.'],
        'telepsychiatry' => ['Telepsychiatry', 'video', 'Update the virtual care section and its link.'],
        'appointment' => ['Appointment Call to Action', 'calendar', 'Manage the closing appointment and contact section.'],
    ];

    private const CARDS = [
        'adhd' => [
            'name' => 'ADHD',
            'slug' => 'adhd',
            'description' => 'Support for patterns of inattention, hyperactivity, and impulsivity that can affect daily life.',
            'image' => 'service-adhd.jpg',
            'alt' => 'A person completing a written checklist.',
            'position' => 'object-center',
        ],
        'anxiety' => [
            'name' => 'Anxiety',
            'slug' => 'anxiety',
            'description' => 'Care for persistent worry, fear, or dread that can interfere with everyday activities.',
            'image' => 'service-anxiety.jpg',
            'alt' => 'Portrait of a thoughtful person.',
            'position' => 'object-center',
        ],
        'depression' => [
            'name' => 'Depression',
            'slug' => 'depression',
            'description' => 'Care for symptoms that can affect mood, thinking, sleep, work, and other daily activities.',
            'image' => 'service-depression.jpg',
            'alt' => 'A person sitting thoughtfully on a couch.',
            'position' => 'object-center',
        ],
        'bipolar-disorders' => [
            'name' => 'Bipolar Disorders',
            'slug' => 'bipolar-disorders',
            'description' => 'Care related to significant changes in mood, energy, activity levels, and concentration.',
            'image' => 'service-bipolar.jpg',
            'alt' => 'A conversation in a professional office.',
            'position' => 'object-center',
        ],
        'trauma' => [
            'name' => 'Trauma',
            'slug' => 'trauma',
            'description' => 'Support for lasting emotional or functional effects of harmful or threatening experiences.',
            'image' => 'service-trauma.jpg',
            'alt' => 'Two people in a therapy conversation.',
            'position' => 'object-center',
        ],
        'ocd' => [
            'name' => 'OCD',
            'slug' => 'ocd',
            'description' => 'Care for recurring, unwanted thoughts and repetitive behaviors that may cause distress.',
            'image' => 'service-ocd.jpg',
            'alt' => 'A person completing a written form.',
            'position' => 'object-center',
        ],
        'addiction' => [
            'name' => 'Addiction',
            'slug' => 'addiction',
            'description' => 'Support for substance-use concerns that may continue despite harmful consequences.',
            'image' => 'service-addiction.jpg',
            'alt' => 'A quiet breakfast setting with coffee.',
            'position' => 'object-center',
        ],
        'schizophrenia' => [
            'name' => 'Schizophrenia',
            'slug' => 'schizophrenia',
            'description' => 'Care related to a serious mental illness that can affect thinking, feeling, and behavior.',
            'image' => 'service-schizophrenia.jpg',
            'alt' => 'A quiet home in a green landscape.',
            'position' => 'object-center',
        ],
        'brief-psychotherapies' => [
            'name' => 'Brief Psychotherapies',
            'slug' => 'brief-psychotherapies',
            'description' => 'Time-limited, focused psychotherapy intended to address defined concerns and goals.',
            'image' => 'service-brief-psychotherapies.jpg',
            'alt' => 'Two people talking in a therapy setting.',
            'position' => 'object-center',
        ],
        'academic-coaching' => [
            'name' => 'Academic Coaching',
            'slug' => 'academic-coaching',
            'description' => 'Support focused on study strategies, time management, organization, and academic goals.',
            'image' => 'service-academic-coaching.jpg',
            'alt' => 'A graduation cap and diploma.',
            'position' => 'object-center',
        ],
    ];

    public function approved(): array
    {
        return [
            'introduction' => [
                'heading' => 'Comprehensive Psychiatric Services',
                'description' => 'Comprehensive and compassionate care with a focus on empathy and respect. Flexible hours, anywhere in Alabama via telepsychiatry.',
                'image' => $this->image('images/services/hero-consultation-room.webp', 'A comfortable armchair beside a plant and side table in a calm consultation room.'),
                'position_x' => 58,
                'position_y' => 48,
                'primary_label' => 'Book an Appointment',
                'secondary_label' => 'About Our Practice',
            ],
            'listing' => [
                'heading' => 'Areas of Care and Treatment',
                'description' => 'Explore the areas of care listed by Falola Psychiatry Practice.',
                'order' => self::slugs(),
                'metadata' => array_map(fn (array $card): array => ['summary' => $card['description'], 'alt' => $card['alt']], self::CARDS),
            ],
            'telepsychiatry' => [
                'heading' => 'Convenient Virtual Care',
                'description' => 'Interactive video and audio care from the comfort of home for patients who are physically located in Alabama during their appointment.',
                'image' => $this->image('images/home/telepsychiatry.jpg', 'A woman participating in a video consultation from home.'),
                'position_x' => 50,
                'position_y' => 50,
                'primary_label' => 'Learn More About Telepsychiatry',
                'visible' => true,
            ],
            'appointment' => [
                'heading' => 'Schedule an Appointment',
                'description' => 'Schedule an appointment or contact the office to learn more.',
                'image' => $this->image('images/home/appointment-office.webp'),
                'position_x' => 50,
                'position_y' => 50,
                'primary_label' => 'Book an Appointment',
                'secondary_label' => 'Contact Our Office',
                'visible' => true,
            ],
        ];
    }

    /** @return list<string> */
    public static function slugs(): array
    {
        return array_keys(self::CARDS);
    }

    /** @return array<string, string> */
    public static function names(): array
    {
        return array_column(self::CARDS, 'name', 'slug');
    }

    /** @return list<string> */
    public function publishedOrder(): array
    {
        $published = $this->published();

        return $published ? $this->unpack($published)['listing']['order'] : self::slugs();
    }

    /** @return list<array{name: string, slug: string, description: ?string, image: string, alt: ?string, position: string}> */
    public static function cards(array $listing): array
    {
        return array_map(function (string $slug) use ($listing): array {
            return [
                ...self::CARDS[$slug],
                'description' => $listing['metadata'][$slug]['summary'],
                'alt' => $listing['metadata'][$slug]['alt'],
            ];
        }, $listing['order']);
    }
}
