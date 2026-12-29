<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Catalog\Application\CatalogAdmin;
use App\Modules\Catalog\Application\ViewEncoder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Gives every demonstration resource without a view a sample panorama and a sample 3D model.
 * Both are drawn from the same imaginary room: they show how the viewer works, not the real place.
 */
final class DemoViewSeeder extends Seeder
{
    private const LABEL = 'Exemple de démonstration';

    /**
     * Axis aligned boxes [min x, y, z, max x, y, z, colour], in metres.
     *
     * @return list<array{float, float, float, float, float, float, array{int, int, int}}>
     */
    private function furniture(): array
    {
        $wood = [150, 105, 66];
        $dark = [52, 58, 70];
        $boxes = [[-1.6, 0.72, -1.5, 1.6, 0.80, -0.3, $wood]];

        foreach ([[-1.45, -1.38], [1.35, -1.38], [-1.45, -0.52], [1.35, -0.52]] as [$x, $z]) {
            $boxes[] = [$x, 0.0, $z, $x + 0.1, 0.72, $z + 0.1, $dark];
        }

        foreach ([-1.2, -0.25, 0.7] as $x) {
            foreach ([[-2.15, -2.15], [-0.15, 0.27]] as [$seat, $back]) {
                $boxes[] = [$x, 0.42, $seat, $x + 0.5, 0.50, $seat + 0.5, [196, 21, 79]];
                $boxes[] = [$x, 0.50, $back, $x + 0.5, 1.05, $back + 0.08, [196, 21, 79]];
                $boxes[] = [$x + 0.22, 0.0, $seat + 0.22, $x + 0.28, 0.42, $seat + 0.28, $dark];
            }
        }

        $boxes[] = [-1.0, 1.1, -3.0, 1.0, 2.2, -2.95, $dark];
        $boxes[] = [3.2, 0.0, 2.2, 3.6, 0.5, 2.6, [170, 120, 90]];
        $boxes[] = [3.1, 0.5, 2.1, 3.7, 1.4, 2.7, [58, 128, 82]];

        return $boxes;
    }

    public function run(CatalogAdmin $admin, ViewEncoder $encoder): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Demonstration data can only be seeded locally.');
        }

        $ids = DB::table('resources')
            ->whereNotIn('id', DB::table('resource_views')->select('resource_id'))
            ->pluck('id');

        if ($ids->isEmpty()) {
            return;
        }

        $panorama = $encoder->panorama($this->panorama(2048, 1024));
        $model = $encoder->model($this->model());

        foreach ($ids as $id) {
            $admin->addView((string) $id, 'panorama', $panorama, self::LABEL);
            $admin->addView((string) $id, 'model', $model, self::LABEL);
        }
    }

    /**
     * Equirectangular picture of the room, one ray per pixel.
     *
     * @param  int<1, max>  $width
     * @param  int<1, max>  $height
     */
    private function panorama(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        $eye = [0.0, 1.55, 1.3];
        $room = [-4.0, 0.0, -3.0, 4.0, 3.0, 3.0];
        $boxes = $this->furniture();

        for ($py = 0; $py < $height; $py++) {
            $latitude = M_PI / 2 - M_PI * ($py + 0.5) / $height;
            for ($px = 0; $px < $width; $px++) {
                // The centre of the picture looks towards the screen wall (negative z).
                $longitude = 2 * M_PI * ($px + 0.5) / $width - M_PI;
                $ray = [cos($latitude) * sin($longitude) ?: 1e-9, sin($latitude) ?: 1e-9, -cos($latitude) * cos($longitude) ?: 1e-9];

                // The room is seen from inside: the nearest of the exit planes.
                $distance = INF;
                $face = 0;
                for ($axis = 0; $axis < 3; $axis++) {
                    $t = (($ray[$axis] > 0 ? $room[$axis + 3] : $room[$axis]) - $eye[$axis]) / $ray[$axis];
                    if ($t < $distance) {
                        [$distance, $face] = [$t, $axis];
                    }
                }
                $colour = null;

                foreach ($boxes as $box) {
                    $near = -INF;
                    $far = INF;
                    $side = 0;
                    for ($axis = 0; $axis < 3; $axis++) {
                        $a = ($box[$axis] - $eye[$axis]) / $ray[$axis];
                        $b = ($box[$axis + 3] - $eye[$axis]) / $ray[$axis];
                        if (min($a, $b) > $near) {
                            [$near, $side] = [min($a, $b), $axis];
                        }
                        $far = min($far, max($a, $b));
                        if ($near > $far) {
                            continue 2;
                        }
                    }
                    if ($near > 0 && $near < $distance) {
                        $distance = $near;
                        $shade = [0.8, 1.0, 0.9][$side];
                        $colour = [$box[6][0] * $shade, $box[6][1] * $shade, $box[6][2] * $shade];
                    }
                }

                $colour ??= $this->surface($face, $ray, $eye, $distance);
                imagesetpixel($image, $px, $py, ((int) $colour[0] << 16) | ((int) $colour[1] << 8) | (int) $colour[2]);
            }
        }

        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    /**
     * Colour of the floor, the ceiling or a wall where the ray hits it.
     *
     * @param  array{float, float, float}  $ray
     * @param  array{float, float, float}  $eye
     * @return array{float|int, float|int, float|int}
     */
    private function surface(int $face, array $ray, array $eye, float $distance): array
    {
        $x = $eye[0] + $ray[0] * $distance;
        $y = $eye[1] + $ray[1] * $distance;
        $z = $eye[2] + $ray[2] * $distance;

        if ($face === 1) {
            if ($ray[1] > 0) {
                return abs(fmod($x + 8, 2.6) - 1.3) < 0.35 && abs($z) < 1.6 ? [255, 250, 230] : [232, 232, 228];
            }
            $plank = ((int) floor(($x + 8) / 0.25)) % 3;

            return [[178, 140, 100], [166, 128, 90], [188, 150, 110]][$plank];
        }

        // Windows on the right wall, a door on the left one.
        if ($face === 0 && $ray[0] > 0 && $y > 0.9 && $y < 2.4 && abs(fmod($z + 9, 2.0) - 1.0) < 0.7) {
            return [150, 196 + (int) (20 * $y), 240];
        }
        if ($face === 0 && $ray[0] < 0 && $y < 2.15 && abs($z - 0.8) < 0.55) {
            return [120, 84, 58];
        }

        $base = $face === 0 ? [214, 208, 198] : [226, 221, 212];

        return $y < 0.12 ? [120, 112, 104] : $base;
    }

    /** The furniture, a floor and two walls as a binary glTF 2.0 file. */
    private function model(): string
    {
        $boxes = [
            ...$this->furniture(),
            [-4.0, -0.1, -3.0, 4.0, 0.0, 3.0, [178, 140, 100]],
            [-4.0, 0.0, -3.1, 4.0, 2.4, -3.0, [226, 221, 212]],
            [-4.1, 0.0, -3.0, -4.0, 2.4, 3.0, [214, 208, 198]],
        ];
        $binary = '';
        $views = $accessors = $materials = $primitives = [];
        $add = function (string $bytes, array $accessor) use (&$binary, &$views, &$accessors): int {
            $views[] = ['buffer' => 0, 'byteOffset' => strlen($binary), 'byteLength' => strlen($bytes)];
            $accessors[] = ['bufferView' => count($views) - 1] + $accessor;
            $binary .= $bytes.str_repeat("\0", (4 - strlen($bytes) % 4) % 4);

            return count($accessors) - 1;
        };

        foreach ($boxes as $box) {
            $positions = $normals = $indices = [];
            $count = 0;
            for ($axis = 0; $axis < 3; $axis++) {
                foreach ([0, 1] as $end) {
                    [$u, $v] = [($axis + 1) % 3, ($axis + 2) % 3];
                    // Counter clockwise seen from outside, so the order flips between both ends.
                    $corners = $end === 1 ? [[0, 0], [1, 0], [1, 1], [0, 1]] : [[0, 0], [0, 1], [1, 1], [1, 0]];
                    foreach ($corners as [$i, $j]) {
                        $point = [0.0, 0.0, 0.0];
                        $point[$axis] = $box[$axis + 3 * $end];
                        $point[$u] = $box[$u + 3 * $i];
                        $point[$v] = $box[$v + 3 * $j];
                        $normal = [0, 0, 0];
                        $normal[$axis] = $end === 1 ? 1 : -1;
                        array_push($positions, $point[0], $point[1], $point[2]);
                        array_push($normals, ...$normal);
                    }
                    array_push($indices, $count, $count + 1, $count + 2, $count, $count + 2, $count + 3);
                    $count += 4;
                }
            }

            $materials[] = ['pbrMetallicRoughness' => [
                // glTF colours are linear, the palette above is sRGB.
                'baseColorFactor' => [...array_map(fn (int $c): float => round(($c / 255) ** 2.2, 4), $box[6]), 1],
                'metallicFactor' => 0,
                'roughnessFactor' => 0.85,
            ]];
            $primitives[] = [
                'attributes' => [
                    'POSITION' => $add(pack('g*', ...$positions), [
                        'componentType' => 5126, 'count' => $count, 'type' => 'VEC3',
                        'min' => array_slice($box, 0, 3), 'max' => array_slice($box, 3, 3),
                    ]),
                    'NORMAL' => $add(pack('g*', ...$normals), ['componentType' => 5126, 'count' => $count, 'type' => 'VEC3']),
                ],
                'indices' => $add(pack('v*', ...$indices), ['componentType' => 5123, 'count' => count($indices), 'type' => 'SCALAR']),
                'material' => count($materials) - 1,
            ];
        }

        $json = (string) json_encode([
            'asset' => ['version' => '2.0'],
            'scene' => 0,
            'scenes' => [['nodes' => [0]]],
            'nodes' => [['mesh' => 0]],
            'meshes' => [['primitives' => $primitives]],
            'materials' => $materials,
            'accessors' => $accessors,
            'bufferViews' => $views,
            'buffers' => [['byteLength' => strlen($binary)]],
        ]);
        $json .= str_repeat(' ', (4 - strlen($json) % 4) % 4);

        return 'glTF'.pack('VV', 2, 28 + strlen($json) + strlen($binary))
            .pack('V', strlen($json)).'JSON'.$json
            .pack('V', strlen($binary))."BIN\0".$binary;
    }
}
