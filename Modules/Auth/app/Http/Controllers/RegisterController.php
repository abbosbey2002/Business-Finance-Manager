<?php

declare(strict_types=1);

namespace Modules\Auth\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\Auth\Services\Contracts\AuthService;
use Modules\Company\Services\Contracts\CompanyService;

final class RegisterController
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly CompanyService $companies,
    ) {}

    public function show(): View
    {
        return view('auth::register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'company_name' => ['required', 'string', 'max:160'],
            'email' => ['required', 'email', 'max:254', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $this->auth->registerUser($data['name'], $data['email'], $data['password']);
        $this->companies->createForOwner($user, $data['company_name']);

        Auth::login($user->refresh());

        return redirect()->route('dashboard.overview');
    }
}
