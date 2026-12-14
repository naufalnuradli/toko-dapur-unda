<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed admin and customer accounts idempotently without relying on Faker.
     */
    public function run(): void
    {
        $adminPassword = (string) env('SEED_ADMIN_PASSWORD', 'AdminDapurUnda123!');
        $customerPassword = (string) env('SEED_CUSTOMER_PASSWORD', 'CustomerDapurUnda123!');

        $accounts = [
            [
                'name' => 'Admin Dapur Unda',
                'email' => 'admin@dapurunda.com',
                'whatsapp' => '+6281234567890',
                'role' => 'admin',
                'is_active' => true,
                'password' => $adminPassword,
            ],
            [
                'name' => 'naufal nur',
                'email' => 'naufalnuradli@gmail.com',
                'whatsapp' => '+62895806315757',
                'role' => 'admin',
                'is_active' => true,
                'password' => $adminPassword,
            ],
            [
                'name' => 'Pelanggan Dapur Unda',
                'email' => 'customer@dapurunda.com',
                'whatsapp' => '+6281234567891',
                'role' => 'customer',
                'is_active' => true,
                'password' => $customerPassword,
            ],
            [
                'name' => 'Keizya',
                'email' => 'keizya@gmail.com',
                'whatsapp' => '+6287861626457',
                'role' => 'customer',
                'is_active' => true,
                'password' => $customerPassword,
            ],
            [
                'name' => 'fardip',
                'email' => 'fardip@gmail.com',
                'whatsapp' => '+62895806315757',
                'role' => 'customer',
                'is_active' => true,
                'password' => $customerPassword,
            ],
            [
                'name' => 'nopal',
                'email' => 'chatgptpro242@gmail.com',
                'whatsapp' => '+62895806315757',
                'role' => 'customer',
                'is_active' => true,
                'password' => $customerPassword,
            ],
        ];

        foreach ($accounts as $account) {
            $user = User::query()->firstOrNew(['email' => $account['email']]);

            if (! $user->exists) {
                $user->forceFill([
                    'name' => $account['name'],
                    'email' => $account['email'],
                    'whatsapp' => $account['whatsapp'],
                    'role' => $account['role'],
                    'is_active' => $account['is_active'],
                    'password' => Hash::make($account['password']),
                    'email_verified_at' => now(),
                ])->save();

                continue;
            }

            if ($account['role'] === 'admin' && $user->role !== 'admin') {
                $user->forceFill(['role' => 'admin'])->save();
            }
        }
    }
}
