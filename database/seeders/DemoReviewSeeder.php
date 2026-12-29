<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/** Invented opinions to see the screens: never to be shown to real customers. */
class DemoReviewSeeder extends Seeder
{
    private const COMMENTS = [
        5 => ['Très propre et conforme aux photos. L’accueil était parfait.', 'Excellent séjour, tout était prêt à notre arrivée. Je reviendrai.', 'Calme, lumineux et bien équipé. Rien à redire.'],
        4 => ['Bel espace et bon équipement. Le stationnement pourrait être mieux indiqué.', 'Très bien dans l’ensemble, la climatisation est un peu bruyante.', 'Bon rapport qualité prix, réservation simple et rapide.'],
        3 => ['Correct, mais le Wi-Fi a été instable pendant une heure.', 'Espace agréable, un peu petit pour le nombre annoncé.'],
    ];

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demonstration data can only be seeded locally.');
        }

        if (DB::table('reviews')->exists()) {
            return;
        }

        $demo = DB::table('users')->where('email', 'client@example.com')->value('id');
        $stays = fn (string $resourceId) => DB::table('bookings')->where('resource_id', $resourceId)
            ->where('status', 'completed')->whereNotNull('client_id')->where('ends_at', '<', now());

        foreach (DB::table('resources')->get(['id', 'name']) as $index => $resource) {
            // The demonstration client needs a past stay to try writing a review.
            if ($resource->name === 'Appartement Palmier' && ! $stays($resource->id)->where('client_id', $demo)->exists()) {
                DB::table('bookings')->where('id', $stays($resource->id)->value('id'))->update(['client_id' => $demo]);
            }

            $clients = $stays($resource->id)->where('client_id', '!=', $demo)->distinct()->limit(9)->pluck('client_id');

            foreach ($clients as $n => $clientId) {
                $rating = [5, 4, 5, 4, 3, 5, 4, 5, 4][($n + $index) % 9];
                $texts = self::COMMENTS[$rating];
                $date = now()->subDays($n * 4 + $index + 1);

                DB::table('reviews')->insert([
                    'id' => (string) Str::uuid7(), 'resource_id' => $resource->id, 'user_id' => $clientId,
                    'rating' => $rating, 'comment' => $texts[($n + $index) % count($texts)],
                    'created_at' => $date, 'updated_at' => $date,
                ]);
            }
        }
    }
}
