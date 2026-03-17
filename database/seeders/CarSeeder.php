<?php

namespace Database\Seeders;

use App\Models\Car;
use Illuminate\Database\Seeder;

class CarSeeder extends Seeder
{
    public function run(): void
    {
        $cars = [
            [
                'name' => 'Toyota Fortuner 2023', 'brand' => 'Toyota', 'model' => 'Fortuner',
                'year' => 2023, 'license_plate' => 'B1234XYZ', 'type' => 'SUV',
                'transmission' => 'Automatic', 'passenger_capacity' => 7, 'price_per_day' => 750000,
                'description' => 'SUV mewah dengan kapasitas 7 penumpang, fitur keselamatan terkini.',
                'status' => 'available', 'color' => 'Putih', 'fuel_type' => 'Diesel',
                'has_ac' => true, 'has_gps' => true, 'rating' => 4.8, 'total_reviews' => 25,
                'features' => json_encode(['Sunroof', 'Leather Seats', 'Parking Sensor', 'Cruise Control']),
                'facilities' => [1, 2, 3, 4, 5],
            ],
            [
                'name' => 'Mitsubishi Pajero Sport 2023', 'brand' => 'Mitsubishi', 'model' => 'Pajero Sport',
                'year' => 2023, 'license_plate' => 'B5678ABC', 'type' => 'SUV',
                'transmission' => 'Automatic', 'passenger_capacity' => 7, 'price_per_day' => 700000,
                'description' => 'SUV tangguh dengan performa off-road yang handal.',
                'status' => 'available', 'color' => 'Hitam', 'fuel_type' => 'Diesel',
                'has_ac' => true, 'has_gps' => true, 'rating' => 4.7, 'total_reviews' => 18,
                'features' => json_encode(['4WD', 'Hill Descent Control', 'Leather Seats']),
                'facilities' => [1, 2, 4, 6],
            ],
            [
                'name' => 'Honda CR-V 2022', 'brand' => 'Honda', 'model' => 'CR-V',
                'year' => 2022, 'license_plate' => 'B9012DEF', 'type' => 'SUV',
                'transmission' => 'Automatic', 'passenger_capacity' => 5, 'price_per_day' => 650000,
                'description' => 'SUV kompak dengan efisiensi bahan bakar yang baik.',
                'status' => 'available', 'color' => 'Silver', 'fuel_type' => 'Bensin',
                'has_ac' => true, 'has_gps' => false, 'rating' => 4.6, 'total_reviews' => 22,
                'features' => json_encode(['Sunroof', 'Panoramic Camera', 'Auto Start-Stop']),
                'facilities' => [1, 3, 5, 7],
            ],
            [
                'name' => 'Toyota Alphard 2023', 'brand' => 'Toyota', 'model' => 'Alphard',
                'year' => 2023, 'license_plate' => 'B3456GHI', 'type' => 'MPV',
                'transmission' => 'Automatic', 'passenger_capacity' => 7, 'price_per_day' => 1200000,
                'description' => 'MPV premium dengan interior mewah dan kenyamanan kelas bisnis.',
                'status' => 'available', 'color' => 'Hitam', 'fuel_type' => 'Bensin',
                'has_ac' => true, 'has_gps' => true, 'rating' => 4.9, 'total_reviews' => 35,
                'features' => json_encode(['Electric Sliding Door', 'Captain Seats', 'Entertainment System', 'Premium Sound']),
                'facilities' => [1, 2, 3, 4, 5, 6],
            ],
            [
                'name' => 'Toyota Innova Reborn 2022', 'brand' => 'Toyota', 'model' => 'Innova Reborn',
                'year' => 2022, 'license_plate' => 'B7890JKL', 'type' => 'MPV',
                'transmission' => 'Automatic', 'passenger_capacity' => 7, 'price_per_day' => 500000,
                'description' => 'MPV keluarga yang nyaman dan ekonomis.',
                'status' => 'available', 'color' => 'Putih', 'fuel_type' => 'Diesel',
                'has_ac' => true, 'has_gps' => false, 'rating' => 4.5, 'total_reviews' => 42,
                'features' => json_encode(['USB Charging Ports', 'Foldable Seats']),
                'facilities' => [1, 3, 7, 8],
            ],
            [
                'name' => 'Honda Odyssey 2022', 'brand' => 'Honda', 'model' => 'Odyssey',
                'year' => 2022, 'license_plate' => 'B2345MNO', 'type' => 'MPV',
                'transmission' => 'Automatic', 'passenger_capacity' => 7, 'price_per_day' => 800000,
                'description' => 'MPV modern dengan teknologi canggih.',
                'status' => 'booked', 'color' => 'Abu-abu', 'fuel_type' => 'Bensin',
                'has_ac' => true, 'has_gps' => true, 'rating' => 4.7, 'total_reviews' => 28,
                'features' => json_encode(['Power Sliding Doors', 'Rear Entertainment', 'Magic Seats']),
                'facilities' => [2, 3, 4, 5],
            ],
            [
                'name' => 'Toyota Camry 2023', 'brand' => 'Toyota', 'model' => 'Camry',
                'year' => 2023, 'license_plate' => 'B6789PQR', 'type' => 'Sedan',
                'transmission' => 'Automatic', 'passenger_capacity' => 5, 'price_per_day' => 600000,
                'description' => 'Sedan mewah dengan performa dan kenyamanan premium.',
                'status' => 'available', 'color' => 'Merah', 'fuel_type' => 'Hybrid',
                'has_ac' => true, 'has_gps' => true, 'rating' => 4.8, 'total_reviews' => 31,
                'features' => json_encode(['Hybrid Engine', 'Leather Interior', 'Advanced Safety']),
                'facilities' => [2, 4, 6, 8],
            ],
            [
                'name' => 'Honda Accord 2022', 'brand' => 'Honda', 'model' => 'Accord',
                'year' => 2022, 'license_plate' => 'B1357STU', 'type' => 'Sedan',
                'transmission' => 'Automatic', 'passenger_capacity' => 5, 'price_per_day' => 550000,
                'description' => 'Sedan sporty dengan teknologi terkini.',
                'status' => 'available', 'color' => 'Biru', 'fuel_type' => 'Hybrid',
                'has_ac' => true, 'has_gps' => false, 'rating' => 4.6, 'total_reviews' => 19,
                'features' => json_encode(['Turbo Engine', 'Sport Mode', 'Honda Sensing']),
                'facilities' => [3, 5, 7],
            ],
            [
                'name' => 'Honda Jazz 2022', 'brand' => 'Honda', 'model' => 'Jazz',
                'year' => 2022, 'license_plate' => 'B2468VWX', 'type' => 'Hatchback',
                'transmission' => 'Automatic', 'passenger_capacity' => 5, 'price_per_day' => 350000,
                'description' => 'City car yang praktis dan irit bahan bakar.',
                'status' => 'available', 'color' => 'Kuning', 'fuel_type' => 'Bensin',
                'has_ac' => true, 'has_gps' => false, 'rating' => 4.4, 'total_reviews' => 15,
                'features' => json_encode(['Magic Seats', 'Compact Size', 'Fuel Efficient']),
                'facilities' => [1, 7, 8],
            ],
            [
                'name' => 'Toyota Yaris 2022', 'brand' => 'Toyota', 'model' => 'Yaris',
                'year' => 2022, 'license_plate' => 'B1111YZA', 'type' => 'Hatchback',
                'transmission' => 'Manual', 'passenger_capacity' => 5, 'price_per_day' => 300000,
                'description' => 'Hatchback kompak yang cocok untuk perkotaan.',
                'status' => 'maintenance', 'color' => 'Putih', 'fuel_type' => 'Bensin',
                'has_ac' => true, 'has_gps' => false, 'rating' => 4.3, 'total_reviews' => 12,
                'features' => json_encode(['Eco Mode', 'Compact Design']),
                'facilities' => [7, 8],
                'next_maintenance_date' => '2024-02-15',
            ],
        ];

        foreach ($cars as $carData) {
            $facilityIds = $carData['facilities'];
            unset($carData['facilities']);
            $car = Car::create($carData);
            $car->facilities()->attach($facilityIds);
        }
    }
}
