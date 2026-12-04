<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\CmsImageController;
use App\Http\Controllers\HomepageController;
use App\Http\Controllers\PatientInformationController;
use App\Http\Controllers\PatientPortalController;
use App\Http\Controllers\ServiceController;
use App\Support\PracticePolicyCatalog;
use Illuminate\Support\Facades\Route;

Route::get('/', HomepageController::class)->name('home');

Route::get('/cms-media/{media}', [CmsImageController::class, 'show'])->whereNumber('media')->name('cms-media.show');

Route::get('/about', AboutController::class)->name('about');

Route::get('/services', [ServiceController::class, 'index'])->name('services.index');

Route::get('/services/{service}', [ServiceController::class, 'show'])
    ->where('service', '[a-z0-9-]+')
    ->name('services.show');

Route::view('/telepsychiatry', 'telepsychiatry')->name('telepsychiatry');

Route::get('/patient-information', [PatientInformationController::class, 'index'])
    ->name('patient-information');

Route::view('/office-fees-policies', 'office-fees-policies', [
    'officeFees' => PracticePolicyCatalog::officeFees(),
    'policies' => PracticePolicyCatalog::all(),
])->name('office-fees-policies');

Route::get('/appointments', [AppointmentController::class, 'index'])
    ->name('appointments');

Route::get('/patient-portal', [PatientPortalController::class, 'index'])
    ->name('patient-portal');

Route::view('/contact', 'contact')->name('contact');

require __DIR__.'/admin.php';
