<?php

namespace Database\Seeders;

use App\Models\Promotion;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class PromotionSeeder extends Seeder
{
    public function run(): void
    {
        $promotions = [
            [
                'name' => 'Diskon Tahun Baru', 'code' => 'NEWYEAR2024',
                'description' => 'Diskon 20% untuk semua mobil di awal tahun',
                'type' => 'percentage', 'value' => 20, 'min_transaction' => 500000,
                'max_discount' => 500000, 'usage_limit' => 100, 'usage_count' => 15,
                'start_date' => '2024-01-01', 'end_date' => '2024-12-31', 'is_active' => true,
            ],
            [
                'name' => 'Weekend Special', 'code' => 'WEEKEND50',
                'description' => 'Potongan Rp 50.000 untuk sewa weekend',
                'type' => 'fixed', 'value' => 50000, 'min_transaction' => 300000,
                'max_discount' => null, 'usage_limit' => 50, 'usage_count' => 8,
                'start_date' => Carbon::now()->startOfMonth()->format('Y-m-d'),
                'end_date'   => Carbon::now()->addMonths(3)->endOfMonth()->format('Y-m-d'),
                'is_active'  => true,
            ],
            [
                'name' => 'First Timer', 'code' => 'FIRST100',
                'description' => 'Potongan Rp 100.000 untuk pelanggan baru',
                'type' => 'fixed', 'value' => 100000, 'min_transaction' => 500000,
                'max_discount' => null, 'usage_limit' => null, 'usage_count' => 42,
                'start_date' => '2024-01-01', 'end_date' => '2024-12-31', 'is_active' => true,
            ],
            [
                'name' => 'Long Rental Bonus', 'code' => 'LONGRENT25',
                'description' => 'Diskon 25% untuk sewa lebih dari 7 hari',
                'type' => 'percentage', 'value' => 25, 'min_transaction' => 2000000,
                'max_discount' => 1000000, 'usage_limit' => 30, 'usage_count' => 3,
                'start_date' => Carbon::now()->format('Y-m-d'),
                'end_date'   => Carbon::now()->addMonths(3)->format('Y-m-d'),
                'is_active'  => true,
            ],
        ];

        foreach ($promotions as $promotion) {
            Promotion::create($promotion);
        }
    }
}
