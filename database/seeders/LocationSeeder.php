<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locations = [
            // Southeast Asia (Main origin corridor)
            [
                'code' => 'IDTPP',
                'name' => 'Port of Tanjung Priok',
                'country_code' => 'ID',
                'city' => 'Jakarta',
                'type' => 'PORT',
                'latitude' => -6.1038890,
                'longitude' => 106.8822220,
                'timezone' => 'Asia/Jakarta',
            ],
            [
                'code' => 'IDCGK',
                'name' => 'Soekarno-Hatta Cargo Terminal',
                'country_code' => 'ID',
                'city' => 'Tangerang / Jakarta',
                'type' => 'AIRPORT',
                'latitude' => -6.1255560,
                'longitude' => 106.6558330,
                'timezone' => 'Asia/Jakarta',
            ],
            [
                'code' => 'SGSIN',
                'name' => 'Port of Singapore (PSA Hub)',
                'country_code' => 'SG',
                'city' => 'Singapore',
                'type' => 'PORT',
                'latitude' => 1.2644440,
                'longitude' => 103.8222220,
                'timezone' => 'Asia/Singapore',
            ],
            [
                'code' => 'SGSIN-A',
                'name' => 'Singapore Changi Airfreight Centre',
                'country_code' => 'SG',
                'city' => 'Singapore',
                'type' => 'AIRPORT',
                'latitude' => 1.3644200,
                'longitude' => 103.9915300,
                'timezone' => 'Asia/Singapore',
            ],

            // Europe (Main destination corridor)
            [
                'code' => 'NLRTM',
                'name' => 'Port of Rotterdam (Maasvlakte)',
                'country_code' => 'NL',
                'city' => 'Rotterdam',
                'type' => 'PORT',
                'latitude' => 51.9500000,
                'longitude' => 4.1333330,
                'timezone' => 'Europe/Amsterdam',
            ],
            [
                'code' => 'NLAMS',
                'name' => 'Amsterdam Schiphol Cargo City',
                'country_code' => 'NL',
                'city' => 'Amsterdam',
                'type' => 'AIRPORT',
                'latitude' => 52.3105390,
                'longitude' => 4.7682740,
                'timezone' => 'Europe/Amsterdam',
            ],
            [
                'code' => 'DEHAM',
                'name' => 'Port of Hamburg (Burchardkai)',
                'country_code' => 'DE',
                'city' => 'Hamburg',
                'type' => 'PORT',
                'latitude' => 53.5350000,
                'longitude' => 9.9700000,
                'timezone' => 'Europe/Berlin',
            ],
            [
                'code' => 'BEANR',
                'name' => 'Port of Antwerp-Bruges',
                'country_code' => 'BE',
                'city' => 'Antwerp',
                'type' => 'PORT',
                'latitude' => 51.2700000,
                'longitude' => 4.3400000,
                'timezone' => 'Europe/Brussels',
            ],

            // East Asia
            [
                'code' => 'CNSHA',
                'name' => 'Port of Shanghai (Yangshan Deep-Water)',
                'country_code' => 'CN',
                'city' => 'Shanghai',
                'type' => 'PORT',
                'latitude' => 30.6288890,
                'longitude' => 122.0625000,
                'timezone' => 'Asia/Shanghai',
            ],
            [
                'code' => 'HKHKG',
                'name' => 'Port of Hong Kong (Kwai Tsing)',
                'country_code' => 'HK',
                'city' => 'Hong Kong',
                'type' => 'PORT',
                'latitude' => 22.3300000,
                'longitude' => 114.1200000,
                'timezone' => 'Asia/Hong_Kong',
            ],

            // Middle East Hub
            [
                'code' => 'AEJEA',
                'name' => 'Jebel Ali Port Terminal 1',
                'country_code' => 'AE',
                'city' => 'Dubai',
                'type' => 'PORT',
                'latitude' => 25.0116670,
                'longitude' => 55.0600000,
                'timezone' => 'Asia/Dubai',
            ],
            [
                'code' => 'AEDXB',
                'name' => 'Dubai International Cargo Village',
                'country_code' => 'AE',
                'city' => 'Dubai',
                'type' => 'AIRPORT',
                'latitude' => 25.2531750,
                'longitude' => 55.3656730,
                'timezone' => 'Asia/Dubai',
            ],

            // North America
            [
                'code' => 'USLAX',
                'name' => 'Port of Los Angeles (San Pedro)',
                'country_code' => 'US',
                'city' => 'Los Angeles',
                'type' => 'PORT',
                'latitude' => 33.7430560,
                'longitude' => -118.2672220,
                'timezone' => 'America/Los_Angeles',
            ],
            [
                'code' => 'USLGB',
                'name' => 'Port of Long Beach',
                'country_code' => 'US',
                'city' => 'Long Beach',
                'type' => 'PORT',
                'latitude' => 33.7541670,
                'longitude' => -118.2163890,
                'timezone' => 'America/Los_Angeles',
            ],

            // Oceania
            [
                'code' => 'AUBNE',
                'name' => 'Port Botany Sydney Terminal',
                'country_code' => 'AU',
                'city' => 'Sydney',
                'type' => 'PORT',
                'latitude' => -33.9780000,
                'longitude' => 151.2180000,
                'timezone' => 'Australia/Sydney',
            ],
            [
                'code' => 'AUMEL',
                'name' => 'Port of Melbourne (Webb Dock)',
                'country_code' => 'AU',
                'city' => 'Melbourne',
                'type' => 'PORT',
                'latitude' => -37.8288890,
                'longitude' => 144.9200000,
                'timezone' => 'Australia/Melbourne',
            ],
        ];

        foreach ($locations as $data) {
            Location::firstOrCreate(['code' => $data['code']], $data);
        }
    }
}

