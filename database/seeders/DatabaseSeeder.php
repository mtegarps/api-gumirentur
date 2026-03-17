<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            LocationSeeder::class,
            CarFacilitySeeder::class,
            CarSeeder::class,
            PromotionSeeder::class,
            SettingSeeder::class,
        ]);

        $this->command->info('✅ Database seeded successfully!');
        $this->command->info('👤 Admin: admin@carrental.com / password123');
        $this->command->info('👤 User:  john@example.com / password123');
    }
}
