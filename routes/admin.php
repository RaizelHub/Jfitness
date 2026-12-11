<?php

use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')
    ->middleware(['auth', 'verified', 'can:access-admin'])
    ->group(function () {
        Route::inertia('/', 'admin/home')->name('home');
    });
