<?php

use App\Http\Controllers\Admin\CheckInController;
use App\Http\Controllers\Admin\CoachController;
use App\Http\Controllers\Admin\EligibilityController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\OfferingController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Admin\PromotionController;
use App\Http\Controllers\Admin\RateController;
use App\Http\Controllers\Admin\TrainingController;
use App\Http\Controllers\Admin\TrainingPackageController;
use App\Http\Controllers\Admin\VisitController;
use App\Http\Controllers\Payments\EvidenceController;
use App\Http\Controllers\Payments\ReceiptController;
use App\Http\Controllers\Settings\ProfileController;
use App\Http\Controllers\TrainingPhotoController;
use App\Models\GymVisit;
use App\Models\MembershipTerm;
use App\Models\Payment;
use App\Services\GymEntry;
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
            'todayVisits' => GymVisit::query()->where('business_date', GymEntry::reportingDate(now()))->count(),
        ]))->name('dashboard');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
        Route::resource('members', MemberController::class)->only(['index', 'show', 'update']);
        Route::post('/members/{member}/archive', [MemberController::class, 'archive'])->name('members.archive');
        Route::post('/members/{member}/qr/replace', [MemberController::class, 'replaceQr'])->middleware('throttle:10,1,qr-admin')->name('members.qr.replace');
        Route::post('/members/{member}/qr/revoke', [MemberController::class, 'revokeQr'])->middleware('throttle:10,1,qr-admin')->name('members.qr.revoke');
        Route::get('/check-in', [CheckInController::class, 'index'])->name('check-in.index');
        Route::post('/check-in/preview', [CheckInController::class, 'preview'])->middleware('throttle:60,1,entry-preview')->name('check-in.preview');
        Route::post('/check-in', [CheckInController::class, 'store'])->middleware('throttle:30,1,entry-check-in')->name('check-in.store');
        Route::get('/check-in/attempts', [CheckInController::class, 'attempts'])->name('check-in.attempts');
        Route::get('/visits', [VisitController::class, 'index'])->name('visits.index');
        Route::prefix('training')->name('training.')->group(function () {
            Route::get('/', [TrainingController::class, 'calendar'])->name('calendar');
            Route::resource('coaches', CoachController::class)->except(['show', 'destroy']);
            Route::get('/coaches/{coach}/photo', TrainingPhotoController::class)->name('coaches.photo');
            Route::get('/services', [CoachController::class, 'services'])->name('services');
            Route::post('/services', [CoachController::class, 'saveService'])->name('services.store');
            Route::put('/services/{service}', [CoachController::class, 'saveService'])->name('services.update');
            Route::resource('packages', TrainingPackageController::class)->except(['show', 'destroy']);
            Route::get('/sessions/create', [TrainingController::class, 'create'])->name('sessions.create');
            Route::post('/sessions', [TrainingController::class, 'store'])->name('sessions.store');
            Route::get('/sessions/{session}', [TrainingController::class, 'show'])->name('sessions.show');
            Route::get('/sessions/{session}/edit', [TrainingController::class, 'edit'])->name('sessions.edit');
            Route::put('/sessions/{session}', [TrainingController::class, 'update'])->name('sessions.update');
            Route::patch('/sessions/{session}/availability', [TrainingController::class, 'availability'])->name('sessions.availability');
            Route::get('/bookings', [TrainingController::class, 'bookings'])->name('bookings.index');
            Route::post('/bookings/{booking}/cancel', [TrainingController::class, 'cancel'])->name('bookings.cancel');
            Route::post('/bookings/{booking}/attendance', [TrainingController::class, 'attendance'])->name('bookings.attendance');
            Route::get('/balances', [TrainingController::class, 'balances'])->name('balances.index');
            Route::get('/balances/{balance}', [TrainingController::class, 'balance'])->name('balances.show');
        });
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
