<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

/** Major world ports (idempotent: existing codes are left untouched). Run: php artisan db:seed --class=PortsSeeder */
class PortsSeeder extends Seeder
{
    private const PORTS = [
        ['CNSHA', 'Port of Shanghai', 'Shanghai', 'CN', 31.3600, 121.6200],
        ['CNNGB', 'Ningbo-Zhoushan Port', 'Ningbo', 'CN', 29.9400, 121.8500],
        ['CNSZX', 'Yantian Port', 'Shenzhen', 'CN', 22.5667, 114.2833],
        ['HKHKG', 'Port of Hong Kong', 'Hong Kong', 'HK', 22.3000, 114.1700],
        ['KRPUS', 'Port of Busan', 'Busan', 'KR', 35.1000, 129.0400],
        ['JPYOK', 'Port of Yokohama', 'Yokohama', 'JP', 35.4437, 139.6380],
        ['TWKHH', 'Port of Kaohsiung', 'Kaohsiung', 'TW', 22.5600, 120.3100],
        ['VNSGN', 'Cat Lai Port', 'Ho Chi Minh City', 'VN', 10.7600, 106.7900],
        ['THLCH', 'Laem Chabang Port', 'Laem Chabang', 'TH', 13.0800, 100.8800],
        ['INNSA', 'Nhava Sheva Port', 'Mumbai', 'IN', 18.9500, 72.9500],
        ['LKCMB', 'Port of Colombo', 'Colombo', 'LK', 6.9400, 79.8400],
        ['AEJEA', 'Jebel Ali Port', 'Dubai', 'AE', 25.0100, 55.0600],
        ['SAJED', 'Jeddah Islamic Port', 'Jeddah', 'SA', 21.4800, 39.1700],
        ['EGPSD', 'Port Said', 'Port Said', 'EG', 31.2600, 32.3000],
        ['ZADUR', 'Port of Durban', 'Durban', 'ZA', -29.8700, 31.0300],
        ['KEMBA', 'Port of Mombasa', 'Mombasa', 'KE', -4.0500, 39.6700],
        ['NGLOS', 'Apapa Port', 'Lagos', 'NG', 6.4500, 3.3900],
        ['MAPTM', 'Tanger Med', 'Tangier', 'MA', 35.8900, -5.5000],
        ['ESVLC', 'Port of Valencia', 'Valencia', 'ES', 39.4400, -0.3200],
        ['DEHAM', 'Port of Hamburg', 'Hamburg', 'DE', 53.5400, 9.9700],
        ['BEANR', 'Port of Antwerp', 'Antwerp', 'BE', 51.2700, 4.3500],
        ['GBFXT', 'Port of Felixstowe', 'Felixstowe', 'GB', 51.9600, 1.3500],
        ['USLAX', 'Port of Los Angeles', 'Los Angeles', 'US', 33.7300, -118.2600],
        ['USNYC', 'Port of New York and New Jersey', 'New York', 'US', 40.6700, -74.0400],
        ['USSAV', 'Port of Savannah', 'Savannah', 'US', 32.0800, -81.0900],
        ['PAPTY', 'Balboa Port', 'Panama City', 'PA', 8.9500, -79.5700],
        ['BRSSZ', 'Port of Santos', 'Santos', 'BR', -23.9600, -46.3000],
        ['CLVAP', 'Port of Valparaiso', 'Valparaiso', 'CL', -33.0300, -71.6300],
        ['NZAKL', 'Port of Auckland', 'Auckland', 'NZ', -36.8400, 174.7700],
        ['AUMEL', 'Port of Melbourne', 'Melbourne', 'AU', -37.8300, 144.9200],
        ['CAVAN', 'Port of Vancouver', 'Vancouver', 'CA', 49.2900, -123.1000],
    ];

    public function run(): void
    {
        foreach (self::PORTS as [$code, $name, $city, $country, $lat, $lng]) {
            Location::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'city' => $city, 'country_code' => $country, 'latitude' => $lat, 'longitude' => $lng]
            );
        }
    }
}
