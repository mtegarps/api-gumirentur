<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $locations = [
            [
                'name'         => 'Cabang Jakarta Pusat',
                'address'      => 'Jl. Sudirman No. 123',
                'city'         => 'Jakarta',
                'province'     => 'DKI Jakarta',
                'postal_code'  => '10220',
                'latitude'     => -6.208763,
                'longitude'    => 106.845599,
                'phone'        => '021-5551234',
                'opening_time' => '08:00:00',
                'closing_time' => '20:00:00',
                'is_active'    => true,
            ],
            [
                'name'         => 'Cabang Jakarta Selatan',
                'address'      => 'Jl. TB Simatupang No. 45',
                'city'         => 'Jakarta',
                'province'     => 'DKI Jakarta',
                'postal_code'  => '12430',
                'latitude'     => -6.300641,
                'longitude'    => 106.823547,
                'phone'        => '021-5551235',
                'opening_time' => '08:00:00',
                'closing_time' => '20:00:00',
                'is_active'    => true,
            ],
            [
                'name'         => 'Cabang Bandung',
                'address'      => 'Jl. Dago No. 67',
                'city'         => 'Bandung',
                'province'     => 'Jawa Barat',
                'postal_code'  => '40135',
                'latitude'     => -6.870104,
                'longitude'    => 107.613144,
                'phone'        => '022-5551236',
                'opening_time' => '08:00:00',
                'closing_time' => '20:00:00',
                'is_active'    => true,
            ],
            [
                'name'         => 'Cabang Surabaya',
                'address'      => 'Jl. HR Muhammad No. 89',
                'city'         => 'Surabaya',
                'province'     => 'Jawa Timur',
                'postal_code'  => '60189',
                'latitude'     => -7.289464,
                'longitude'    => 112.734146,
                'phone'        => '031-5551237',
                'opening_time' => '08:00:00',
                'closing_time' => '20:00:00',
                'is_active'    => true,
            ],
            [
                'name'         => 'Cabang Bali',
                'address'      => 'Jl. Sunset Road No. 101',
                'city'         => 'Denpasar',
                'province'     => 'Bali',
                'postal_code'  => '80361',
                'latitude'     => -8.688898,
                'longitude'    => 115.176544,
                'phone'        => '0361-5551238',
                'opening_time' => '07:00:00',
                'closing_time' => '21:00:00',
                'is_active'    => true,
            ],
        ];

        foreach ($locations as $location) {
            Location::create($location);
        }
    }
}
