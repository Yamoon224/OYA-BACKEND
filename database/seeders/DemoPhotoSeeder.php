<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalog\Application\CatalogAdmin;
use App\Modules\Catalog\Application\PhotoEncoder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Gives the demonstration resources real photos (public domain, see photos/CREDITS.md) and a
 * description. Only fills what is empty, so it never replaces what an administrator added.
 */
final class DemoPhotoSeeder extends Seeder
{
    /** Name of the resource => [description, photos]. The first photo is the cover. */
    private const RESOURCES = [
        'Salle Baobab' => ['Salle de réunion lumineuse, avec une grande table et des fauteuils confortables. Idéale pour les réunions d’équipe et les rendez-vous clients.', ['conference-3', 'conference-9', 'conference-7', 'conference-11']],
        'Salle Karité' => ['Petit espace calme pour un entretien, un point d’équipe ou un atelier à quatre.', ['conference-4', 'conference-1', 'conference-9']],
        'Salle Iroko' => ['Grande table de travail et lumière naturelle, pour les ateliers et les formations.', ['conference-9', 'conference-11', 'conference-3', 'meeting-6']],
        'Salle Teck' => ['Salle de conseil avec vue dégagée, adaptée aux comités de direction et aux présentations.', ['conference-0', 'conference-5', 'conference-7', 'meeting-6']],
        'Salle Ébène' => ['Salle à taille humaine, avec un mobilier clair, pour travailler en petit groupe.', ['conference-7', 'conference-1', 'conference-3', 'conference-4']],
        'Salle Filao' => ['Salle modulable pour les réunions, les formations et les séances de travail.', ['conference-11', 'meeting-6', 'conference-9', 'conference-5']],
        'Salle Cèdre' => ['Notre plus grand espace, pour les conférences, les lancements et les réceptions.', ['meeting-9', 'meeting-6', 'conference-5', 'conference-0']],
        'Bureau Acacia' => ['Bureau individuel au calme, avec poste de travail et grande fenêtre.', ['office-6', 'office-4', 'office-5']],
        'Bureau Kola' => ['Bureau pour deux, équipé pour travailler à la journée ou à l’heure.', ['office-10', 'office-8', 'office-5']],
        'Studio Photo' => ['Studio équipé d’un fond blanc et d’éclairages, pour vos portraits et photos de produits.', ['photo-5', 'camera-0', 'camera-6', 'photo-4']],
        'Studio Son' => ['Studio d’enregistrement avec micros et table de mixage, pour la voix, le podcast et la musique.', ['mic-0', 'sound-1', 'mic-2', 'sound-2', 'mic-9']],
        'Appartement Palmier' => ['Appartement meublé avec séjour, cuisine équipée et chambre, réservable à la journée.', ['living-4', 'bed-3', 'living-11', 'living-5', 'bed-6', 'living-10']],
    ];

    /** @return array{amenities: list<string>, bedrooms: list<array{name: string, beds: string}>} */
    private function features(string $type): array
    {
        $amenities = match ($type) {
            'apartment' => ['wifi', 'air_conditioning', 'kitchen', 'tv', 'washing_machine', 'parking', 'security'],
            'office' => ['wifi', 'air_conditioning', 'desk', 'screen', 'coffee', 'security'],
            'studio' => ['wifi', 'air_conditioning', 'sound_system', 'lighting', 'coffee', 'parking'],
            default => ['wifi', 'air_conditioning', 'projector', 'screen', 'whiteboard', 'coffee', 'parking', 'accessible'],
        };
        $bedrooms = $type !== 'apartment' ? [] : [
            ['name' => 'Chambre', 'beds' => '1 lit double'],
            ['name' => 'Séjour', 'beds' => '1 canapé-lit'],
        ];

        return ['amenities' => $amenities, 'bedrooms' => $bedrooms];
    }

    public function run(CatalogAdmin $admin, PhotoEncoder $encoder): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demonstration data can only be seeded locally.');
        }

        foreach (self::RESOURCES as $name => [$description, $photos]) {
            foreach (DB::table('resources')->where('name', $name)->get(['id', 'type', 'description', 'amenities']) as $resource) {
                if ($resource->amenities === null) {
                    DB::table('resources')->where('id', $resource->id)->update(array_map(json_encode(...), $this->features((string) $resource->type)));
                }

                if ($resource->description === null || str_contains((string) $resource->description, 'espace de démonstration')) {
                    DB::table('resources')->where('id', $resource->id)->update(['description' => $description]);
                }

                if (DB::table('resource_photos')->where('resource_id', $resource->id)->exists()) {
                    continue;
                }

                foreach ($photos as $photo) {
                    // A photo absent from the selection is skipped rather than failing the seed.
                    $file = __DIR__."/photos/{$photo}.webp";

                    if (is_file($file)) {
                        $admin->addPhoto((string) $resource->id, $encoder->encode((string) file_get_contents($file)));
                    }
                }
            }
        }
    }
}
