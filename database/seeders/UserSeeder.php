<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Admin LAPAK',
                'email' => 'admin@lapak.id',
                'role' => UserRole::Admin,
                'roles' => ['admin', 'buyer', 'seller'],
                'phone' => '08110000001',
                'location' => 'Jakarta',
                'bio' => 'Tim verifikasi LAPAK.',
                'verified_at' => now(),
            ],
            [
                'name' => 'Raka Pradana',
                'email' => 'seller@lapak.id',
                'role' => UserRole::Seller,
                'roles' => ['seller', 'buyer'],
                'phone' => '081234567801',
                'location' => 'Jakarta Selatan',
                'bio' => 'Kolektor sneakers, semua item ori & dijamin.',
                'verified_at' => now()->subDays(30),
            ],
            [
                'name' => 'Dimas Saputra',
                'email' => 'dimas@example.com',
                'role' => UserRole::Seller,
                'roles' => ['seller', 'buyer'],
                'phone' => '081234567802',
                'location' => 'Bandung',
                'bio' => 'Thrifting streetwear Indonesia.',
                'verified_at' => now()->subDays(14),
            ],
            [
                'name' => 'Sinta Kusuma',
                'email' => 'buyer@lapak.id',
                'role' => UserRole::Buyer,
                'roles' => ['buyer'],
                'phone' => '081234567803',
                'location' => 'Tangerang',
                'bio' => 'Hunting preloved sneakers.',
                'verified_at' => null,
            ],
            [
                'name' => 'Fajar Nugroho',
                'email' => 'fajar@example.com',
                'role' => UserRole::Buyer,
                'roles' => ['buyer'],
                'phone' => '081234567804',
                'location' => 'Surabaya',
                'bio' => null,
                'verified_at' => null,
            ],
        ];

        foreach ($users as $user) {
            $roles = $user['roles'];
            unset($user['roles']);

            $created = User::updateOrCreate(
                ['email' => $user['email']],
                [
                    ...$user,
                    'password' => Hash::make('password'),
                    'avatar' => null,
                    'email_verified_at' => now(),
                ],
            );

            $created->roles()->sync(Role::whereIn('slug', $roles)->pluck('id')->all());
        }
    }
}
