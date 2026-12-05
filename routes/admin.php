<?php

use App\Http\Controllers\Admin\AboutController;
use App\Http\Controllers\Admin\ActivityController;
use App\Http\Controllers\Admin\AdministratorsController;
use App\Http\Controllers\Admin\AppointmentIntegrationController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CmsMediaController;
use App\Http\Controllers\Admin\ContactInformationController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HomepageController;
use App\Http\Controllers\Admin\IndividualServiceController;
use App\Http\Controllers\Admin\InitialOwnerRegistrationController;
use App\Http\Controllers\Admin\InsuranceController;
use App\Http\Controllers\Admin\MediaLibraryController;
use App\Http\Controllers\Admin\PasswordResetController;
use App\Http\Controllers\Admin\PracticePageController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ServicesManagementController;
use App\Http\Controllers\Admin\ServicesOverviewController;
use App\Http\Controllers\Admin\TestimonialsController;
use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\Admin\WebsiteSettingsController;
use App\Http\Controllers\CmsImageController;
use App\Http\Middleware\AdminResponseHeaders;
use App\Http\Middleware\EnsureAdministratorSession;
use App\Http\Middleware\UseWebsiteSettings;
use App\Support\PracticePageContent;
use App\Support\ServicePageCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->middleware(AdminResponseHeaders::class)->group(function (): void {
    Route::middleware('guest:admin')->group(function (): void {
        Route::get('login', [AuthController::class, 'create'])->name('login');
        Route::post('login', [AuthController::class, 'store'])->middleware('throttle:admin-login')->name('login.store');
        Route::get('register', [InitialOwnerRegistrationController::class, 'create'])->name('register');
        Route::post('register/verify', [InitialOwnerRegistrationController::class, 'verify'])->middleware('throttle:admin-registration')->name('register.verify');
        Route::post('register', [InitialOwnerRegistrationController::class, 'store'])->middleware('throttle:admin-registration')->name('register.store');
        Route::get('two-factor-challenge', [AuthController::class, 'challenge'])->name('challenge');
        Route::post('two-factor-challenge', [AuthController::class, 'verify'])->middleware('throttle:admin-challenge')->name('challenge.verify');

        Route::get('forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
        Route::post('forgot-password', [PasswordResetController::class, 'store'])->middleware('throttle:admin-reset')->name('password.email');
        Route::get('reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
        Route::post('reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:admin-reset')->name('password.update');
    });

    Route::middleware(['auth:admin', EnsureAdministratorSession::class])->group(function (): void {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('preview', [DashboardController::class, 'preview'])->middleware(['can:manage-website-content', UseWebsiteSettings::class])->name('preview');
        Route::post('logout', [AuthController::class, 'destroy'])->name('logout');

        Route::prefix('services')->name('services.')->middleware('can:manage-website-content')->group(function (): void {
            Route::get('/', [ServicesManagementController::class, 'index'])->name('index');
            Route::get('individual', function (): RedirectResponse {
                $slugs = ServicePageCatalog::slugs();
                $lastService = session('admin.individual-service');

                return redirect()->route('admin.service.edit', ['service' => in_array($lastService, $slugs, true) ? $lastService : $slugs[0]]);
            })->name('individual');
            Route::get('published-preview', [ServicesManagementController::class, 'preview'])->middleware(UseWebsiteSettings::class)->name('published-preview');
        });

        $editors = ['homepage' => HomepageController::class, 'about' => AboutController::class, 'services' => ServicesOverviewController::class, 'service' => IndividualServiceController::class, 'website-settings' => WebsiteSettingsController::class, 'appointment-integration' => AppointmentIntegrationController::class, 'contact-information' => ContactInformationController::class];
        $editors += array_fill_keys(PracticePageContent::slugs(), PracticePageController::class);
        foreach ($editors as $slug => $controller) {
            $prefix = match ($slug) {
                'services' => 'services/overview',
                'service' => 'services/individual/{service}',
                default => $slug,
            };
            Route::prefix($prefix)->where(['service' => implode('|', ServicePageCatalog::slugs())])->name($slug.'.')->middleware('can:manage-website-content')->group(function () use ($controller, $slug): void {
                Route::get('/', [$controller, 'edit'])->name('edit');
                Route::put('draft', [$controller, 'draft'])->name('draft');
                Route::post('publish', [$controller, 'publish'])->middleware('can:publish-website-content')->name('publish');
                Route::get('preview', [$controller, 'preview'])->middleware($slug === 'website-settings' ? [] : [UseWebsiteSettings::class])->name('preview');
                Route::post('preview', [$controller, 'workingPreview'])->middleware('throttle:homepage-preview')->name('preview.store');
                Route::get('revisions', [$controller, 'history'])->name('history');
                Route::post('revisions/{revision}/restore', [$controller, 'restore'])->whereNumber('revision')->name('restore');
                if ($slug === 'appointment-integration') {
                    Route::get('verification', [$controller, 'verification'])->name('verification');
                    Route::post('verification', [$controller, 'recordVerification'])->middleware('throttle:homepage-preview')->name('verification.store');

                    return;
                }
                if ($slug === 'contact-information') {
                    return;
                }
                Route::get('media', [CmsMediaController::class, 'index'])->name('media.index');
                Route::post('media', [CmsMediaController::class, 'store'])->middleware('throttle:homepage-upload')->name('media.store');
                Route::get('media/{media}', [CmsImageController::class, 'preview'])->whereNumber('media')->name('media.show');
            });
        }

        Route::prefix('testimonials')->name('testimonials.')->middleware('can:manage-website-content')->group(function (): void {
            Route::get('/', [TestimonialsController::class, 'index'])->name('index');
            Route::put('draft', [TestimonialsController::class, 'draft'])->name('draft');
            Route::post('publish', [TestimonialsController::class, 'publish'])->middleware('can:publish-website-content')->name('publish');
            Route::get('preview', [TestimonialsController::class, 'preview'])->name('preview');
            Route::post('preview', [TestimonialsController::class, 'workingPreview'])->middleware('throttle:homepage-preview')->name('preview.store');
            Route::get('history', [TestimonialsController::class, 'history'])->name('history');
            Route::post('restore', [TestimonialsController::class, 'restore'])->name('restore');
        });

        Route::prefix('accepted-insurance')->name('insurance.')->middleware('can:manage-website-content')->group(function (): void {
            Route::get('/', [InsuranceController::class, 'index'])->name('index');
            Route::put('draft', [InsuranceController::class, 'draft'])->name('draft');
            Route::post('publish', [InsuranceController::class, 'publish'])->middleware('can:publish-website-content')->name('publish');
            Route::get('preview', [InsuranceController::class, 'preview'])->name('preview');
            Route::post('preview', [InsuranceController::class, 'workingPreview'])->middleware('throttle:homepage-preview')->name('preview.store');
            Route::get('history', [InsuranceController::class, 'history'])->name('history');
            Route::post('restore', [InsuranceController::class, 'restore'])->name('restore');
            Route::get('media', [CmsMediaController::class, 'index'])->name('media.index');
            Route::post('media', [CmsMediaController::class, 'store'])->middleware('throttle:homepage-upload')->name('media.store');
        });

        Route::prefix('media-library')->name('media.')->middleware('can:manage-website-content')->group(function (): void {
            Route::get('/', [MediaLibraryController::class, 'index'])->name('index');
            Route::get('catalog', [MediaLibraryController::class, 'catalog'])->name('catalog');
            Route::get('usage', [MediaLibraryController::class, 'report'])->name('report');
            Route::post('/', [CmsMediaController::class, 'store'])->middleware('throttle:homepage-upload')->name('store');
            Route::post('deletions/{mediaId}/retry', [MediaLibraryController::class, 'retry'])
                ->whereNumber('mediaId')->middleware('can:manage-administrators')->name('retry');

            Route::prefix('{media}')->whereNumber('media')->group(function (): void {
                Route::get('/', [MediaLibraryController::class, 'details'])->name('details');
                Route::get('thumbnail', [MediaLibraryController::class, 'thumbnail'])->name('thumbnail');
                Route::get('download', [MediaLibraryController::class, 'download'])->name('download');
                Route::patch('/', [MediaLibraryController::class, 'update'])->name('update');
                Route::delete('/', [MediaLibraryController::class, 'destroy'])->middleware('can:manage-administrators')->name('destroy');
            });
        });

        Route::get('profile', [ProfileController::class, 'show'])->name('profile');
        Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('profile/password', [ProfileController::class, 'password'])->middleware('throttle:admin-security')->name('profile.password');

        Route::get('profile/two-factor', [TwoFactorController::class, 'show'])->name('two-factor.setup');
        Route::middleware('throttle:admin-security')->group(function (): void {
            Route::post('profile/two-factor', [TwoFactorController::class, 'setup'])->name('two-factor.start');
            Route::post('profile/two-factor/confirm', [TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
            Route::delete('profile/two-factor', [TwoFactorController::class, 'destroy'])->name('two-factor.destroy');
        });

        Route::middleware('can:manage-administrators')->group(function (): void {
            Route::resource('administrators', AdministratorsController::class)->except('show', 'destroy');
        });

        Route::get('activity', [ActivityController::class, 'index'])->middleware('can:view-admin-activity')->name('activity.index');
    });
});
