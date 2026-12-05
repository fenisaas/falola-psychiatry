<?php

use App\Support\AppointmentIntegrationContent;
use App\Support\ContactInformationContent;
use App\Support\IndividualServiceContent;
use App\Support\InsuranceCollection;
use App\Support\PracticePageContent;
use App\Support\ServicePageCatalog;
use App\Support\TestimonialCollection;
use App\Support\WebsiteSettingsContent;

return [
    'media_disk' => env('CMS_MEDIA_DISK', 'local'),
    'initializers' => [
        'home' => 'cms:initialize-homepage',
        'about' => 'cms:initialize-about',
        'services' => 'cms:initialize-services',
        ...array_combine(
            array_map(IndividualServiceContent::pageSlug(...), ServicePageCatalog::slugs()),
            array_map(fn (string $service): array => ['cms:initialize-individual-service', ['service' => $service]], ServicePageCatalog::slugs()),
        ),
        ...array_combine(
            PracticePageContent::slugs(),
            array_map(fn (string $page): array => ['cms:initialize-practice-page', ['page' => $page]], PracticePageContent::slugs()),
        ),
        TestimonialCollection::SLUG => 'cms:initialize-testimonials',
        InsuranceCollection::SLUG => 'cms:initialize-insurance',
        WebsiteSettingsContent::SLUG => 'cms:initialize-website-settings',
        AppointmentIntegrationContent::SLUG => 'cms:initialize-appointment-integration',
        ContactInformationContent::SLUG => 'cms:initialize-contact-information',
    ],
];
