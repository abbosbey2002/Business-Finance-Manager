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
        User::query()->updateOrCreate(
            ['email' => 'owner@demo.uz'],
            [
                'name' => 'Demo Owner',
                'password' => Hash::make('password'),
                'language' => 'uz',
                'phone' => '+998994288038',
                'timezone' => 'Asia/Tashkent',
                'email_verified_at' => now(),
            ],
        );
    }
}
