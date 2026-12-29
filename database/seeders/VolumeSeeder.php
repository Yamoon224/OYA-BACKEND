<?php

namespace Database\Seeders;

use App\Modules\Booking\Domain\BookingNumber;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * 500 bookings to see the screens under load, on top of the demonstration data:
 * php artisan db:seed --class=VolumeSeeder
 * Running it twice does nothing.
 */
class VolumeSeeder extends Seeder
{
    private const BOOKINGS = 500;

    private const MAX_PENDING = 30;

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demonstration data can only be seeded locally.');
        }

        $this->call(DatabaseSeeder::class);

        if (DB::table('bookings')->where('idempotency_key', 'like', 'volume-%')->exists()) {
            $this->command?->warn('Volume data is already there.');

            return;
        }

        mt_srand(500);

        DB::transaction(function (): void {
            $this->catalogue();
            $this->bookings($this->clients());
        });

        $this->call(DemoPhotoSeeder::class);
        $this->call(DemoReviewSeeder::class);
    }

    private function catalogue(): void
    {
        $rooms = [
            'Espace Démo' => ['Africa/Abidjan', [
                ['Salle Iroko', 'room', 12, 15000, false],
                ['Bureau Acacia', 'office', 1, 3000, true],
            ]],
            'Centre Plateau' => ['Africa/Abidjan', [
                ['Salle Teck', 'room', 20, 25000, false],
                ['Salle Ébène', 'room', 6, 8000, true],
                ['Bureau Kola', 'office', 2, 4000, true],
                ['Studio Photo', 'studio', 5, 20000, false],
            ]],
            'Annexe Dakar' => ['Africa/Dakar', [
                ['Salle Filao', 'room', 10, 12000, true],
                ['Salle Cèdre', 'room', 30, 40000, false],
                ['Studio Son', 'studio', 4, 18000, false],
            ]],
        ];

        foreach ($rooms as $establishment => [$timezone, $resources]) {
            $establishmentId = DB::table('establishments')->where('name', $establishment)->value('id')
                ?? $this->establishment($establishment, $timezone);

            foreach (DB::table('users')->whereIn('role', ['agent', 'manager'])->pluck('id') as $staff) {
                DB::table('establishment_user')->insertOrIgnore(['user_id' => $staff, 'establishment_id' => $establishmentId]);
            }

            foreach ($resources as [$name, $type, $capacity, $price, $auto]) {
                $this->resource($establishmentId, $name, $type, 'slot', $capacity, $price, $auto);
            }
        }

        $first = DB::table('establishments')->where('name', 'Espace Démo')->value('id');
        $this->resource($first, 'Appartement Palmier', 'apartment', 'period', 4, 35000, false);
    }

    private function establishment(string $name, string $timezone): string
    {
        $id = (string) Str::uuid7();
        DB::table('establishments')->insert([
            'id' => $id, 'name' => $name, 'address' => 'Adresse à compléter', 'timezone' => $timezone,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        return $id;
    }

    private function resource(string $establishmentId, string $name, string $type, string $mode, int $capacity, int $price, bool $auto): void
    {
        $id = (string) Str::uuid7();
        DB::table('resources')->insert([
            'id' => $id, 'establishment_id' => $establishmentId, 'name' => $name, 'type' => $type, 'mode' => $mode,
            'description' => "{$name} : espace de démonstration, équipé et climatisé.",
            'capacity' => $capacity, 'duration_minutes' => 60, 'price_amount' => $price,
            'auto_confirm' => $auto, 'published' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);

        $hours = $mode === 'period' ? [[0, 1440]] : [[9 * 60, 12 * 60], [14 * 60, 17 * 60]];

        foreach (range(1, $mode === 'period' ? 7 : 6) as $weekday) {
            foreach ($hours as [$opens, $closes]) {
                DB::table('schedules')->insert([
                    'id' => (string) Str::uuid7(), 'resource_id' => $id, 'weekday' => $weekday, 'opens_at_minute' => $opens, 'closes_at_minute' => $closes,
                ]);
            }
        }
    }

    /** @return list<\stdClass> */
    private function clients(): array
    {
        $first = ['Awa', 'Moussa', 'Fatou', 'Yao', 'Aïcha', 'Koffi', 'Mariam', 'Ibrahim', 'Aya', 'Cheikh', 'Adjoa', 'Seydou'];
        $last = ['Koné', 'Diallo', 'Traoré', 'Kouassi', 'Ndiaye', 'Ouattara', 'Bamba', 'Sow', 'Yapo', 'Cissé'];
        $password = Hash::make('mot-de-passe-demo');

        foreach (range(1, 60) as $n) {
            DB::table('users')->insert([
                'id' => (string) Str::uuid7(), 'name' => $first[$n % count($first)].' '.$last[$n * 7 % count($last)], 'email' => "client{$n}@example.com",
                'phone' => sprintf('+225 07 %02d %02d %02d %02d', $n, ($n * 3) % 100, ($n * 7) % 100, ($n * 11) % 100),
                'role' => 'client', 'password' => $password, 'email_verified_at' => now(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // The demonstration client gets some bookings too.
        return array_values(DB::table('users')->where('role', 'client')->get(['id', 'name', 'email', 'phone'])->all());
    }

    /** @param list<\stdClass> $clients */
    private function bookings(array $clients): void
    {
        $now = CarbonImmutable::now('UTC');
        $resources = DB::table('resources')->join('establishments', 'establishments.id', '=', 'resources.establishment_id')
            ->get(['resources.*', 'establishments.timezone'])->keyBy('id');
        $agent = DB::table('users')->where('email', 'agent@example.com')->value('id');
        $demo = current(array_filter($clients, fn (object $c) => $c->email === 'client@example.com'));
        $pending = 0;

        foreach ($this->periods($resources->all(), $now) as $i => [$resourceId, $start, $end]) {
            $resource = $resources[$resourceId];
            $status = $this->status($start < $now, (bool) $resource->auto_confirm, $pending);
            $pending += $status === 'pending' ? 1 : 0;

            // One in eight is taken over the phone by reception.
            $byPhone = $i % 8 === 0;
            $client = $i % 25 === 1 && $demo ? $demo : $clients[mt_rand(0, count($clients) - 1)];
            $createdAt = min($start, $now)->subHours(mt_rand(3, 240));
            $expiresAt = $status === 'pending' ? min($now->addHours(mt_rand(2, 24)), $start) : null;
            $released = in_array($status, ['cancelled', 'rejected', 'expired'], true);
            $party = mt_rand(1, (int) $resource->capacity);
            $units = $resource->mode === 'period' ? (int) $start->diffInDays($end) : 1;

            $allocationId = (string) Str::uuid7();
            DB::table('allocations')->insert([
                'id' => $allocationId, 'resource_id' => $resourceId, 'starts_at' => $start, 'ends_at' => $end, 'quantity' => $party,
                'is_exclusive' => $resource->is_exclusive, 'expires_at' => $expiresAt,
                'released_at' => $released ? $createdAt->addHour() : null,
            ]);

            $author = $byPhone ? $agent : $client->id;
            $bookingId = (string) Str::uuid7();
            DB::table('bookings')->insert([
                'id' => $bookingId, 'number' => BookingNumber::generate(),
                'client_id' => $byPhone ? null : $client->id,
                'customer_name' => $byPhone ? $client->name : null,
                'customer_phone' => $byPhone ? $client->phone : null,
                'resource_id' => $resourceId, 'resource_name' => $resource->name,
                'establishment_id' => $resource->establishment_id, 'timezone' => $resource->timezone,
                'allocation_id' => $allocationId, 'starts_at' => $start, 'ends_at' => $end,
                'party_size' => $party, 'status' => $status,
                'price_amount' => $resource->price_amount * $units, 'unit_price_amount' => $resource->price_amount,
                'currency' => $resource->currency, 'cancellation_hours' => $resource->cancellation_hours,
                'auto_confirm' => $resource->auto_confirm, 'expires_at' => $expiresAt, 'created_by' => $author,
                'idempotency_key' => "volume-{$i}", 'request_hash' => hash('sha256', "volume-{$i}"),
                'created_at' => $createdAt, 'updated_at' => $createdAt,
            ]);

            $first = $byPhone || $resource->auto_confirm ? 'confirmed' : 'pending';
            DB::table('booking_transitions')->insert([
                'id' => (string) Str::uuid7(),
                'booking_id' => $bookingId, 'from_status' => null, 'to_status' => $first,
                'actor_id' => $author, 'reason' => null, 'created_at' => $createdAt,
            ]);

            if ($status !== $first) {
                DB::table('booking_transitions')->insert([
                    'id' => (string) Str::uuid7(),
                    'booking_id' => $bookingId, 'from_status' => $first, 'to_status' => $status,
                    'actor_id' => $status === 'expired' ? null : $agent,
                    'reason' => $released && $status !== 'expired' ? 'Donnée de démonstration' : null,
                    'created_at' => $createdAt->addHour(),
                ]);
            }
        }
    }

    /**
     * Free periods, none overlapping another: a third around today, the rest over four months.
     *
     * @param  array<string, \stdClass>  $resources
     * @return list<array{string, CarbonImmutable, CarbonImmutable}>
     */
    private function periods(array $resources, CarbonImmutable $now): array
    {
        $taken = DB::table('allocations')->whereNull('released_at')->get(['resource_id', 'starts_at'])
            ->mapWithKeys(fn (object $a) => ["{$a->resource_id} {$a->starts_at}" => true]);
        $near = $far = $stays = [];

        foreach ($resources as $resource) {
            if ($resource->mode === 'period') {
                for ($day = $now->startOfDay()->subDays(60); $day < $now->addDays(60); $day = $end->addDays(mt_rand(1, 4))) {
                    $end = $day->addDays(mt_rand(1, 4));
                    $stays[] = [(string) $resource->id, $day, $end];
                }

                continue;
            }

            for ($offset = -60; $offset <= 60; $offset++) {
                $day = $now->startOfDay()->addDays($offset);

                if ($day->isSunday()) {
                    continue;
                }

                foreach ([9, 10, 11, 14, 15, 16] as $hour) {
                    $start = $day->setTime($hour, 0);

                    if ($taken->has("{$resource->id} {$start->toDateTimeString()}")) {
                        continue;
                    }

                    $period = [(string) $resource->id, $start, $start->addHour()];
                    abs($offset) <= 7 ? $near[] = $period : $far[] = $period;
                }
            }
        }

        shuffle($near);
        shuffle($far);
        $third = intdiv(self::BOOKINGS, 3);
        $chosen = [...$stays, ...array_slice($near, 0, $third)];

        return [...$chosen, ...array_slice($far, 0, self::BOOKINGS - count($chosen))];
    }

    private function status(bool $past, bool $auto, int $pending): string
    {
        $draw = mt_rand(1, 100);

        if ($past) {
            return match (true) {
                $draw <= 72 => 'completed',
                $draw <= 80 => 'no_show',
                $draw <= 92 => 'cancelled',
                $draw <= 96 => $auto ? 'cancelled' : 'rejected',
                default => $auto ? 'completed' : 'expired',
            };
        }

        if (! $auto && $pending < self::MAX_PENDING && $draw <= 30) {
            return 'pending';
        }

        return match (true) {
            $draw <= 88 => 'confirmed',
            $draw <= 95 => 'cancelled',
            default => $auto ? 'confirmed' : 'rejected',
        };
    }
}
