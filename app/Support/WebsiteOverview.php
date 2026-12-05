<?php

namespace App\Support;

use App\Models\CmsMedia;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Symfony\Component\Finder\SplFileInfo;

final class WebsiteOverview
{
    private const PUBLISHED_ROUTES = [
        'home', 'about', 'services.index', 'telepsychiatry', 'patient-information',
        'office-fees-policies', 'appointments', 'patient-portal', 'contact',
    ];

    public function __construct(private readonly TebraIntegration $tebra, private readonly HomepageContent $homepage) {}

    public function publishedPages(): int
    {
        return count(array_filter(self::PUBLISHED_ROUTES, fn (string $route): bool => Route::has($route)))
            + (Route::has('services.show') ? count(ServicePageCatalog::slugs()) : 0);
    }

    public function mediaFiles(): int
    {
        $path = public_path('images');

        if (! File::isDirectory($path)) {
            return 0;
        }

        $bundled = count(array_filter(
            File::allFiles($path),
            fn (SplFileInfo $file): bool => in_array(strtolower($file->getExtension()), ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg', 'avif'], true),
        ));

        return $bundled + CmsMedia::query()->where('disk', '!=', 'bundled')->whereIn('mime_type', array_keys(CmsMedia::IMAGE_TYPES))->count();
    }

    /** @return list<array{label: string, complete: bool, state: string, tone: string}> */
    public function checklist(): array
    {
        $published = $this->homepage->published();
        $hasHomepage = $published !== null
            ? $published->media->isNotEmpty() && $published->media->every(fn ($image): bool => $image->isAvailable())
            : Route::has('home') && View::exists('home') && File::exists(public_path('images/home/hero-mountains.webp'));
        $hasServices = Route::has(['services.index', 'services.show']) && View::exists('services.show')
            && ServicePageCatalog::slugs() !== [];
        $hasAddress = Route::has('contact') && filled(app(ContactPublication::class)->current()['address']['full'] ?? null);
        $hasTebra = $this->tebra->schedulerUrl() !== null && $this->tebra->portalUrl() !== null;
        $hasInsurers = app(InsuranceCollection::class)->published($published) !== [];
        $hasTestimonials = app(TestimonialCollection::class)->published($published) !== [];

        return [
            $this->item('Homepage content', $hasHomepage, $published === null ? 'Available · CMS setup pending' : 'CMS published'),
            $this->item('Services and service pages', $hasServices),
            $this->item('Office information and address', $hasAddress),
            $this->item('Appointment and patient portal links', $hasTebra, 'Configured', 'Configuration needed'),
            $this->item('Insurance providers', $hasInsurers),
            [
                'label' => 'Testimonials',
                'complete' => false,
                'state' => $hasTestimonials ? 'Testimonials available · verify publication authorization' : 'No published testimonials',
                'tone' => 'pending',
            ],
        ];
    }

    /** @return array{label: string, complete: bool, state: string, tone: string} */
    private function item(string $label, bool $complete, string $success = 'Available', string $missing = 'Content missing'): array
    {
        return [
            'label' => $label,
            'complete' => $complete,
            'state' => $complete ? $success : $missing,
            'tone' => $complete ? 'success' : 'missing',
        ];
    }
}
