<?php

use App\Http\Controllers\Member\MembershipController;
use App\Http\Controllers\Member\PaymentController;
use App\Http\Controllers\Member\QrCardController;
use App\Http\Controllers\Member\TrainingController;
use App\Http\Controllers\Member\VisitController;
use App\Http\Controllers\Payments\EvidenceController;
use App\Http\Controllers\Payments\ReceiptController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\TrainingPhotoController;
use Illuminate\Support\Facades\Route;

Route::prefix('member')->name('member.')
    ->middleware(['auth', 'can:access-member', 'verified'])
    ->group(function () {
        Route::get('/', fn () => to_route('member.dashboard'))->name('home');
        Route::get('/dashboard', [MembershipController::class, 'dashboard'])->name('dashboard');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
        Route::get('/qr-card', [QrCardController::class, 'show'])->name('qr-card.show');
        Route::post('/qr-card/replace', [QrCardController::class, 'replace'])->middleware('throttle:5,1,qr-member')->name('qr-card.replace');
        Route::post('/qr-card/revoke', [QrCardController::class, 'revoke'])->middleware('throttle:5,1,qr-member')->name('qr-card.revoke');
        Route::get('/visits', [VisitController::class, 'index'])->name('visits.index');
        Route::prefix('training')->name('training.')->group(function () {
            Route::get('/', [TrainingController::class, 'index'])->name('index');
            Route::get('/coaches/{coach}/photo', TrainingPhotoController::class)->name('coaches.photo');
            Route::get('/sessions/{session}', [TrainingController::class, 'session'])->name('sessions.show');
            Route::post('/sessions/{session}', [TrainingController::class, 'reserve'])->middleware('throttle:30,1,training-reservations')->name('sessions.reserve');
            Route::get('/bookings/{booking}', [TrainingController::class, 'booking'])->name('bookings.show');
            Route::post('/bookings/{booking}/cancel', [TrainingController::class, 'cancel'])->middleware('throttle:30,1,training-cancellations')->name('bookings.cancel');
            Route::post('/packages/{package}', [TrainingController::class, 'purchase'])->middleware('throttle:30,1,training-purchases')->name('packages.purchase');
        });
        Route::get('/membership', [MembershipController::class, 'index'])->name('membership.index');
        Route::get('/membership/offerings/{offering}', [MembershipController::class, 'offering'])->name('membership.offering');
        Route::post('/membership/offerings/{offering}/requests', [MembershipController::class, 'purchase'])->name('membership.purchase');
        Route::post('/membership/eligibility/{category}', [MembershipController::class, 'eligibility'])->name('membership.eligibility');
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/requests/{purchase}', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('/payments/requests/{purchase}', [PaymentController::class, 'store'])->name('payments.store');
        Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::get('/payments/{payment}/evidence', EvidenceController::class)->name('payments.evidence');
        Route::get('/receipts', [ReceiptController::class, 'index'])->name('receipts.index');
        Route::get('/receipts/{receipt}', [ReceiptController::class, 'show'])->name('receipts.show');
    });
