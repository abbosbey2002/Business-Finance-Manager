<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard.overview')
        : redirect()->route('auth.login');
});

Route::get('/test', function () {
    return User::all()->toArray();
});
