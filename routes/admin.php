<?php

use App\Http\Controllers\Admin\EligibilityController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\OfferingController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\RateController;
use App\Http\Controllers\Payments\EvidenceController;
use App\Http\Controllers\Payments\ReceiptController;
use App\Http\Controllers\Settings\ProfileController;
use App\Models\MembershipTerm;
use App\Models\Payment;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'can:access-admin', 'verified'])
    ->group(function () {
        Route::get('/', fn () => to_route('admin.dashboard'))->name('home');
        Route::get('/dashboard', fn () => Inertia::render('admin/home', [
            'businessDate' => now(config('app.business_timezone'))->format('l, j F Y'),
            'activeMemberships' => MembershipTerm::query()->where('service_type', 'membership')->activeAt(now())->distinct()->count('member_id'),
            'pendingPayments' => Payment::query()->where('status', 'pending')->count(),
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
        Route::resource('payment-methods', PaymentMethodController::class)->except(['show', 'destroy']);
        Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/payments/cash', [PaymentController::class, 'cash'])->name('payments.cash.index');
        Route::get('/payments/cash/{purchase}', [PaymentController::class, 'createCash'])->name('payments.cash.create');
        Route::post('/payments/cash/{purchase}', [PaymentController::class, 'storeCash'])->name('payments.cash.store');
        Route::get('/payments/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::get('/payments/{payment}/evidence', EvidenceController::class)->name('payments.evidence');
        Route::post('/payments/{payment}/confirm', [PaymentController::class, 'confirm'])->name('payments.confirm');
        Route::post('/payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');
        Route::get('/receipts', [ReceiptController::class, 'index'])->name('receipts.index');
        Route::get('/receipts/{receipt}', [ReceiptController::class, 'show'])->name('receipts.show');
    });
