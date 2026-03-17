<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name'              => 'Admin Car Rental',
            'email'             => 'admin@carrental.com',
            'phone'             => '081234567890',
            'address'           => 'Jl. Admin No. 1, Jakarta',
            'password'          => Hash::make('password123'),
            'role'              => 'admin',
            'status'            => 'active',
            'email_verified_at' => now(),
        ]);

        User::create([
            'name'              => 'John Doe',
            'email'             => 'john@example.com',
            'phone'             => '081234567891',
            'address'           => 'Jl. User No. 1, Jakarta',
            'password'          => Hash::make('password123'),
            'role'              => 'user',
            'status'            => 'active',
            'email_verified_at' => now(),
        ]);

        User::create([
            'name'              => 'Jane Smith',
            'email'             => 'jane@example.com',
            'phone'             => '081234567892',
            'address'           => 'Jl. User No. 2, Bandung',
            'password'          => Hash::make('password123'),
            'role'              => 'user',
            'status'            => 'active',
            'email_verified_at' => now(),
        ]);

        User::create([
            'name'              => 'Bob Wilson',
            'email'             => 'bob@example.com',
            'phone'             => '081234567893',
            'address'           => 'Jl. User No. 3, Surabaya',
            'password'          => Hash::make('password123'),
            'role'              => 'user',
            'status'            => 'active',
            'email_verified_at' => now(),
        ]);
    }
}
