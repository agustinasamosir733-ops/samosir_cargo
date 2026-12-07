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
                'name' => 'Port of Tanjung Priok',
                'code' => 'IDJKT',
                'type' => Location::TYPE_PORT,
                'city' => 'Jakarta',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'latitude' => -6.1025000,
                'longitude' => 106.8806000,
                'timezone' => 'Asia/Jakarta',
            ],
            [
                'name' => 'Port of Tanjung Perak',
                'code' => 'IDSUB',
                'type' => Location::TYPE_PORT,
                'city' => 'Surabaya',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'latitude' => -7.1972000,
                'longitude' => 112.7336000,
                'timezone' => 'Asia/Jakarta',
            ],
            [
                'name' => 'Soekarno-Hatta Cargo Terminal',
                'code' => 'CGK-AIR',
                'type' => Location::TYPE_AIRPORT,
                'city' => 'Tangerang',
                'country' => 'Indonesia',
                'country_code' => 'ID',
                'latitude' => -6.1256000,
                'longitude' => 106.6558000,
                'timezone' => 'Asia/Jakarta',
            ],
            [
                'name' => 'PSA Singapore Mega Terminal',
                'code' => 'SGSIN',
                'type' => Location::TYPE_PORT,
                'city' => 'Singapore',
                'country' => 'Singapore',
                'country_code' => 'SG',
                'latitude' => 1.2644000,
                'longitude' => 103.8220000,
                'timezone' => 'Asia/Singapore',
            ],
            [
                'name' => 'Port of Colombo South Hub',
                'code' => 'LKCMB',
                'type' => Location::TYPE_HUB,
                'city' => 'Colombo',
                'country' => 'Sri Lanka',
                'country_code' => 'LK',
                'latitude' => 6.9497000,
                'longitude' => 79.8428000,
                'timezone' => 'Asia/Colombo',
            ],
            [
                'name' => 'Jebel Ali Logistics Hub',
                'code' => 'AEJEA',
                'type' => Location::TYPE_PORT,
                'city' => 'Dubai',
                'country' => 'United Arab Emirates',
                'country_code' => 'AE',
                'latitude' => 24.9857000,
                'longitude' => 55.0273000,
                'timezone' => 'Asia/Dubai',
            ],
            [
                'name' => 'Suez Canal Transit Checkpoint',
                'code' => 'EGPSD',
                'type' => Location::TYPE_HUB,
                'city' => 'Port Said',
                'country' => 'Egypt',
                'country_code' => 'EG',
                'latitude' => 31.2653000,
                'longitude' => 32.3019000,
                'timezone' => 'Africa/Cairo',
            ],
            [
                'name' => 'Port of Rotterdam Maasvlakte',
                'code' => 'NLRTM',
                'type' => Location::TYPE_PORT,
                'city' => 'Rotterdam',
                'country' => 'Netherlands',
                'country_code' => 'NL',
                'latitude' => 51.9244000,
                'longitude' => 4.4777000,
                'timezone' => 'Europe/Amsterdam',
            ],
            [
                'name' => 'Port of Hamburg Terminal',
                'code' => 'DEHAM',
                'type' => Location::TYPE_PORT,
                'city' => 'Hamburg',
                'country' => 'Germany',
                'country_code' => 'DE',
                'latitude' => 53.5413000,
                'longitude' => 9.9841000,
                'timezone' => 'Europe/Berlin',
            ],
            [
                'name' => 'Port of Los Angeles Gateway',
                'code' => 'USLAX',
                'type' => Location::TYPE_PORT,
                'city' => 'Los Angeles',
                'country' => 'United States',
                'country_code' => 'US',
                'latitude' => 33.7406000,
                'longitude' => -118.2706000,
                'timezone' => 'America/Los_Angeles',
            ],
            [
                'name' => 'Port Botany Sydney',
                'code' => 'AUSYD',
                'type' => Location::TYPE_PORT,
                'city' => 'Sydney',
                'country' => 'Australia',
                'country_code' => 'AU',
                'latitude' => -33.9715000,
                'longitude' => 151.2093000,
                'timezone' => 'Australia/Sydney',
            ],
        ];

        foreach ($locations as $location) {
            Location::updateOrCreate(['code' => $location['code']], $location);
        }
    }
}
