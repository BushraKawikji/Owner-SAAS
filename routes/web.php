<?php

 use App\Http\Controllers\BusinessSearchController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified', 'onboarding'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware('auth')->group(function () {
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding.select');
    Route::post('/onboarding', [OnboardingController::class, 'store'])->name('onboarding.store');
});

Route::get('/business-search', [BusinessSearchController::class, 'show'])
    ->middleware(['auth', 'onboarding'])
    ->name('business-search.show');

Route::get('/api/places/autocomplete', [PlaceController::class, 'autocomplete'])
    ->name('places.autocomplete');

Route::get('/api/places/{placeId}/details', [PlaceController::class, 'details'])
    ->name('places.details');

Route::post('/api/places/store', [PlaceController::class, 'store'])
    ->middleware('auth')
    ->name('places.store');

require __DIR__ . '/auth.php';
