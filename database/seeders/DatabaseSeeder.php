<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/** Demonstration data for local development only: the passwords are public. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demonstration data can only be seeded locally.');
        }

        if (DB::table('establishments')->exists()) {
            return;
        }

        $now = now();
        $establishment = (string) Str::uuid7();
        DB::table('establishments')->insert([
            'id' => $establishment, 'name' => 'Espace Démo', 'address' => 'Adresse à compléter', 'timezone' => 'Africa/Abidjan',
            'created_at' => $now, 'updated_at' => $now,
        ]);

        foreach ([['Salle Baobab', 8, false], ['Salle Karité', 4, true]] as [$name, $capacity, $auto]) {
            $resource = (string) Str::uuid7();
            DB::table('resources')->insert([
                'id' => $resource, 'establishment_id' => $establishment, 'name' => $name, 'type' => 'room', 'mode' => 'slot',
                'capacity' => $capacity, 'duration_minutes' => 60, 'price_amount' => 10000,
                'auto_confirm' => $auto, 'published' => true, 'created_at' => $now, 'updated_at' => $now,
            ]);

            foreach (range(1, 6) as $weekday) {
                foreach ([[9 * 60, 12 * 60], [14 * 60, 17 * 60]] as [$opens, $closes]) {
                    DB::table('schedules')->insert([
                        'id' => (string) Str::uuid7(), 'resource_id' => $resource, 'weekday' => $weekday,
                        'opens_at_minute' => $opens, 'closes_at_minute' => $closes,
                    ]);
                }
            }
        }

        foreach (['admin', 'manager', 'agent', 'client'] as $role) {
            $user = (string) Str::uuid7();
            DB::table('users')->insert([
                'id' => $user, 'name' => ucfirst($role).' Démo', 'email' => "{$role}@example.com", 'role' => $role,
                'password' => Hash::make('mot-de-passe-demo'), 'email_verified_at' => $now,
                'created_at' => $now, 'updated_at' => $now,
            ]);

            if ($role === 'agent' || $role === 'manager') {
                DB::table('establishment_user')->insert(['user_id' => $user, 'establishment_id' => $establishment]);
            }
        }
    }
}
