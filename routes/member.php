<?php

use Illuminate\Support\Facades\Route;

Route::prefix('member')->name('member.')
    ->middleware(['auth', 'verified'])
    ->group(function () {
        Route::inertia('/', 'member/home')->name('home');
    });
