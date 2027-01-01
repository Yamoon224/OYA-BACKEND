<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/** Taxis around Abidjan airport and a few flat rates. The numbers are fictitious. */
class DemoTransportSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demonstration data can only be seeded locally.');
        }

        if (DB::table('taxis')->exists()) {
            return;
        }

        $now = now();

        foreach ([
            ['Koffi Yao', '+225 00 00 00 00 01', 'Toyota Corolla grise', 'DEMO-001', 4, 5.2560, -3.9300],
            ['Awa Traoré', '+225 00 00 00 00 02', 'Hyundai Accent blanche', 'DEMO-002', 4, 5.2700, -3.9350],
            ['Serge Kouassi', '+225 00 00 00 00 03', 'Toyota Hiace', 'DEMO-003', 8, 5.3000, -3.9800],
        ] as [$name, $phone, $vehicle, $plate, $seats, $latitude, $longitude]) {
            DB::table('taxis')->insert([
                'id' => (string) Str::uuid7(), 'driver_name' => $name, 'phone' => $phone, 'vehicle' => $vehicle, 'plate' => $plate,
                'seats' => $seats, 'base_latitude' => $latitude, 'base_longitude' => $longitude, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach ([['Cocody', 8000], ['Plateau', 7000], ['Marcory', 5000], ['Yopougon', 10000]] as [$district, $price]) {
            DB::table('transfer_fares')->insert([
                'id' => (string) Str::uuid7(), 'origin' => 'Aéroport Félix-Houphouët-Boigny', 'destination' => $district,
                'price_amount' => $price, 'currency' => 'XOF', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }
}
