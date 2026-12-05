<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\CmsImageController;
use App\Http\Controllers\HomepageController;
use App\Http\Controllers\PatientPortalController;
use App\Http\Controllers\PracticePageController;
use App\Http\Controllers\ServiceController;
use App\Http\Middleware\UseWebsiteSettings;
use App\Support\PracticePageContent;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::withoutMiddleware([StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class])->group(function (): void {
    Route::get('/cms-media/{media}', [CmsImageController::class, 'show'])->whereNumber('media')->name('cms-media.show');

    Route::middleware(UseWebsiteSettings::class)->group(function (): void {
        Route::get('/', HomepageController::class)->name('home');
        Route::get('/about', AboutController::class)->name('about');

        Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
        Route::get('/services/{service}', [ServiceController::class, 'show'])
            ->where('service', '[a-z0-9-]+')
            ->name('services.show');

        foreach (PracticePageContent::slugs() as $page) {
            Route::get('/'.$page, PracticePageController::class)->name($page);
        }

        Route::get('/appointments', [AppointmentController::class, 'index'])->name('appointments');
        Route::get('/patient-portal', [PatientPortalController::class, 'index'])->name('patient-portal');
        Route::view('/contact', 'contact')->name('contact');
    });
});

require __DIR__.'/admin.php';
