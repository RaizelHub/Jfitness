<?php

use App\Http\Controllers\Member\MembershipController;
use App\Http\Controllers\Member\PaymentController;
use App\Http\Controllers\Payments\EvidenceController;
use App\Http\Controllers\Payments\ReceiptController;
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
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/requests/{purchase}', [PaymentController::class, 'create'])->name('payments.create');
        Route::post('/payments/requests/{purchase}', [PaymentController::class, 'store'])->name('payments.store');
        Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::get('/payments/{payment}/evidence', EvidenceController::class)->name('payments.evidence');
        Route::get('/receipts', [ReceiptController::class, 'index'])->name('receipts.index');
        Route::get('/receipts/{receipt}', [ReceiptController::class, 'show'])->name('receipts.show');
    });
