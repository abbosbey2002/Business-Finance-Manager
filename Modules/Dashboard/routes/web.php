<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Dashboard\Http\Controllers\AnalyticsController;
use Modules\Dashboard\Http\Controllers\CategoriesController;
use Modules\Dashboard\Http\Controllers\OverviewController;
use Modules\Dashboard\Http\Controllers\SettingsController;
use Modules\Dashboard\Http\Controllers\TransactionsController;
use Modules\Dashboard\Http\Middleware\SetLocaleFromUser;

Route::middleware(['web', 'auth', SetLocaleFromUser::class])
    ->prefix('dashboard')
    ->name('dashboard.')
    ->group(function (): void {
        Route::get('/', OverviewController::class)->name('overview');

        Route::get('/transactions', [TransactionsController::class, 'index'])
            ->name('transactions.index');

        Route::get('/analytics', AnalyticsController::class)->name('analytics');
        Route::get('/categories', CategoriesController::class)->name('categories');
        Route::get('/settings', SettingsController::class)->name('settings');
    });
