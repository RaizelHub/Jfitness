<?php

use App\Http\Controllers\Settings\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('member')->name('member.')
    ->middleware(['auth', 'can:access-member', 'verified'])
    ->group(function () {
        Route::get('/', fn () => to_route('member.dashboard'))->name('home');
        Route::inertia('/dashboard', 'member/home')->name('dashboard');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
    });
