<?php

use App\Http\Controllers\Member\MembershipController;
use App\Http\Controllers\Settings\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('member')->name('member.')
    ->middleware(['auth', 'can:access-member', 'verified'])
    ->group(function () {
        Route::get('/', fn () => to_route('member.dashboard'))->name('home');
        Route::get('/dashboard', [MembershipController::class, 'dashboard'])->name('dashboard');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
        Route::get('/membership', [MembershipController::class, 'index'])->name('membership.index');
        Route::get('/membership/offerings/{offering}', [MembershipController::class, 'offering'])->name('membership.offering');
        Route::post('/membership/offerings/{offering}/requests', [MembershipController::class, 'purchase'])->name('membership.purchase');
        Route::post('/membership/eligibility/{category}', [MembershipController::class, 'eligibility'])->name('membership.eligibility');
    });
