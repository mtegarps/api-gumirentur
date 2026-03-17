<?php

namespace Database\Seeders;

use App\Models\CarFacility;
use Illuminate\Database\Seeder;

class CarFacilitySeeder extends Seeder
{
    public function run(): void
    {
        $facilities = [
            ['name' => 'Baby Seat',        'description' => 'Kursi bayi untuk keamanan anak',          'price' => 50000,  'is_active' => true],
            ['name' => 'GPS Navigation',   'description' => 'Sistem navigasi GPS',                     'price' => 30000,  'is_active' => true],
            ['name' => 'Additional Driver','description' => 'Supir tambahan untuk perjalanan',          'price' => 200000, 'is_active' => true],
            ['name' => 'Full Insurance',   'description' => 'Asuransi penuh untuk mobil',              'price' => 150000, 'is_active' => true],
            ['name' => 'WiFi Hotspot',     'description' => 'WiFi portable untuk perjalanan',          'price' => 40000,  'is_active' => true],
            ['name' => 'Dashcam',          'description' => 'Kamera dashboard untuk keamanan',         'price' => 35000,  'is_active' => true],
            ['name' => 'Phone Holder',     'description' => 'Holder untuk smartphone',                 'price' => 10000,  'is_active' => true],
            ['name' => 'Car Charger',      'description' => 'Charger mobil untuk perangkat elektronik','price' => 15000,  'is_active' => true],
        ];

        foreach ($facilities as $facility) {
            CarFacility::create($facility);
        }
    }
}
