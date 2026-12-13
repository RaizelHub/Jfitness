<?php

use App\Http\Controllers\Mobile\AuthController;
use App\Http\Controllers\Mobile\MembershipController;
use App\Http\Controllers\Mobile\PaymentController;
use App\Http\Controllers\Mobile\ProfileController;
use App\Http\Controllers\Mobile\QrCardController;
use App\Http\Controllers\Mobile\TrainingController;
use App\Http\Middleware\MobileTransport;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->middleware(MobileTransport::class)->group(function (): void {
    Route::prefix('auth')->name('auth.')->controller(AuthController::class)->group(function (): void {
        Route::middleware('throttle:mobile-identity')->group(function (): void {
            Route::post('register', 'register')->name('register');
            Route::post('login', 'login')->name('login');
        });

        Route::middleware('throttle:password-recovery')->group(function (): void {
            Route::post('forgot-password', 'forgotPassword')->name('forgot-password');
            Route::post('reset-password', 'resetPassword')->name('reset-password');
        });

        Route::middleware('auth:sanctum')->group(function (): void {
            Route::post('logout', 'logout')->middleware('mobile.member:any')->name('logout');
            Route::middleware('mobile.member:verification')->group(function (): void {
                Route::post('verify-email', 'verifyEmail')->middleware('throttle:verify-contact')->name('verify-email');
                Route::post('resend-otp', 'resendOtp')->middleware('throttle:resend-contact')->name('resend-otp');
            });
        });
    });

    Route::middleware(['auth:sanctum', 'mobile.member', 'throttle:90,1,mobile-member'])->group(function (): void {
        Route::get('auth/me', [ProfileController::class, 'profile'])->name('auth.me');
        Route::get('profile', [ProfileController::class, 'profile'])->name('profile');
        Route::get('dashboard', [ProfileController::class, 'dashboard'])->name('dashboard');

        Route::controller(MembershipController::class)->group(function (): void {
            Route::get('gym-rates', 'rates')->name('gym-rates');
            Route::get('offerings', 'offerings')->name('offerings.index');
            Route::get('offerings/{offering}', 'offering')->whereNumber('offering')->name('offerings.show');
            Route::get('membership', 'membership')->name('membership.show');
            Route::get('membership/history', 'history')->name('membership.history');
            Route::get('membership/requests', 'requests')->name('membership.requests');
            Route::post('offerings/{offering}/requests', 'purchase')->whereNumber('offering')
                ->middleware('throttle:20,1,mobile-purchases')->name('offerings.requests.store');
        });

        Route::get('qr-card', [QrCardController::class, 'show'])->name('qr-card.show');
        Route::get('qr-card/image', [QrCardController::class, 'image'])->name('qr-card.image');
        Route::get('visits', [QrCardController::class, 'visits'])->name('visits.index');
        Route::get('visits/recent', [QrCardController::class, 'recentVisits'])->name('visits.recent');

        Route::controller(PaymentController::class)->group(function (): void {
            Route::get('payment-methods', 'methods')->name('payment-methods');
            Route::get('payments', 'payments')->name('payments.index');
            Route::get('payments/{payment}', 'payment')->whereNumber('payment')->name('payments.show');
            Route::post('purchases/{purchase}/payments', 'submit')->whereNumber('purchase')
                ->middleware('throttle:15,1,mobile-payments')->name('payments.store');
            Route::get('receipts', 'receipts')->name('receipts.index');
            Route::get('receipts/{receipt}', 'receipt')->whereNumber('receipt')->name('receipts.show');
        });

        Route::prefix('training')->controller(TrainingController::class)->group(function (): void {
            Route::get('sessions', 'sessions')->name('training.sessions');
            Route::get('sessions/{session}', 'session')->whereNumber('session')->name('training.sessions.show');
            Route::post('sessions/{session}/bookings', 'book')->whereNumber('session')
                ->middleware('throttle:30,1,training-reservations')->name('training.bookings.store');
            Route::get('bookings', 'bookings')->name('training.bookings.index');
            Route::get('bookings/{booking}', 'booking')->whereNumber('booking')->name('training.bookings.show');
            Route::post('bookings/{booking}/cancel', 'cancel')->whereNumber('booking')
                ->middleware('throttle:30,1,training-cancellations')->name('training.bookings.cancel');
            Route::get('attendance', 'attendance')->name('training.attendance');
            Route::get('prepaid-balances', 'balances')->name('training.prepaid-balances');
        });
    });
});
