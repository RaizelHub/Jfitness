<?php

use App\Http\Controllers\Settings\ProfileController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'can:access-admin', 'verified'])
    ->group(function () {
        Route::get('/', fn () => to_route('admin.dashboard'))->name('home');
        Route::get('/dashboard', fn () => Inertia::render('admin/home', [
            'businessDate' => now(config('app.business_timezone'))->format('l, j F Y'),
        ]))->name('dashboard');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    });
