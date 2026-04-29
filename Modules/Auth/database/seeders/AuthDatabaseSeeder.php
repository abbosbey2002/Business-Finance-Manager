<?php

declare(strict_types=1);

namespace Modules\Auth\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AuthDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'language' => 'uz',
            'timezone' => 'Asia/Tashkent',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
        ];

        User::query()->updateOrCreate(
            ['email' => ''],
            [
                ...$defaults,
                'name' => 'Demo Owner',
                'phone' => '+998994288038',
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'accountant@demo.uz'],
            [
                ...$defaults,
                'name' => 'Demo Accountant',
                'phone' => '+998901234567',
            ],
        );
    }
}
