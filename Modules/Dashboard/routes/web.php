<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Modules\Dashboard\Http\Controllers\AnalyticsController;
use Modules\Dashboard\Http\Controllers\CategoriesController;
use Modules\Dashboard\Http\Controllers\ForecastController;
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
        Route::post('/transactions', [TransactionsController::class, 'store'])
            ->name('transactions.store');
        Route::delete('/transactions/{id}', [TransactionsController::class, 'destroy'])
            ->whereNumber('id')
            ->name('transactions.destroy');
        Route::post('/transactions/{id}/restore', [TransactionsController::class, 'restore'])
            ->whereNumber('id')
            ->name('transactions.restore');

        Route::get('/analytics', AnalyticsController::class)->name('analytics');
        Route::get('/categories', CategoriesController::class)->name('categories');
        Route::get('/settings', SettingsController::class)->name('settings');

        Route::get('/forecast', [ForecastController::class, 'index'])->name('forecast');
        Route::post('/forecast', [ForecastController::class, 'update'])->name('forecast.update');
    });
