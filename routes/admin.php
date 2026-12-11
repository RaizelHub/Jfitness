<?php

use App\Http\Controllers\Admin\EligibilityController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\OfferingController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\RateController;
use App\Http\Controllers\Settings\ProfileController;
use App\Models\MembershipTerm;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'can:access-admin', 'verified'])
    ->group(function () {
        Route::get('/', fn () => to_route('admin.dashboard'))->name('home');
        Route::get('/dashboard', fn () => Inertia::render('admin/home', [
            'businessDate' => now(config('app.business_timezone'))->format('l, j F Y'),
            'activeMemberships' => MembershipTerm::query()->activeAt(now())->distinct()->count('member_id'),
        ]))->name('dashboard');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
        Route::resource('members', MemberController::class)->only(['index', 'show', 'update']);
        Route::post('/members/{member}/archive', [MemberController::class, 'archive'])->name('members.archive');
        Route::resource('offerings', OfferingController::class)->except(['destroy']);
        Route::post('/offerings/{offering}/archive', [OfferingController::class, 'archive'])->name('offerings.archive');
        Route::put('/offerings/{offering}/rates', [OfferingController::class, 'saveRate'])->name('offerings.rates.save');
        Route::delete('/offerings/{offering}/rates/{category}', [OfferingController::class, 'removeRate'])->name('offerings.rates.remove');
        Route::resource('rates', RateController::class)->except(['show', 'destroy']);
        Route::resource('promotions', PromotionController::class)->except(['show', 'destroy']);
        Route::get('/eligibility', [EligibilityController::class, 'index'])->name('eligibility.index');
        Route::get('/eligibility/{verification}', [EligibilityController::class, 'show'])->name('eligibility.show');
        Route::patch('/eligibility/{verification}', [EligibilityController::class, 'update'])->name('eligibility.update');
    });
