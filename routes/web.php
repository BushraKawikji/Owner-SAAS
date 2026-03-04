<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::group([
    'prefix' => '{locale?}',
    'where' => ['locale' => 'ar|en'],
    'middleware' => 'set-locale',
], function () {
    Route::get('/', function () {
        return view('template.pages.landing.landing');
    })->name('home');

    Route::get('/menu', function () {
        return view('template.pages.menu');
    })->name('menu');

    Route::get('/find-business', function () {
        return view('owner.onboarding.find-business');
    })->name('find-business');

    Route::get('/dashboard', function () {
        return view('template.pages.dashboard');
    })->middleware(['auth'])->name('dashboard');

    Route::middleware('auth')->group(function () {
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    });
});

require __DIR__.'/auth.php';
