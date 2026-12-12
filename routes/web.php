<?php

use App\Http\Controllers\ContactVerificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('home');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->middleware('verified')->name('dashboard');

    Route::prefix('email/verify')->name('verification.')->group(function () {
        Route::get('/', [ContactVerificationController::class, 'show'])->name('notice');
        Route::post('/', [ContactVerificationController::class, 'verify'])->middleware('throttle:verify-contact')->name('verify');
        Route::post('/resend', [ContactVerificationController::class, 'send'])->middleware('throttle:resend-contact')->name('send');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/admin.php';
require __DIR__.'/member.php';
