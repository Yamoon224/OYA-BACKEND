<?php

declare(strict_types=1);

namespace App\Modules\Transport\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $driver_name
 * @property string $phone
 * @property string $vehicle
 * @property string $plate
 * @property int $seats
 * @property float $base_latitude
 * @property float $base_longitude
 * @property float|null $live_latitude
 * @property float|null $live_longitude
 * @property Carbon|null $live_at
 * @property bool $available
 * @property bool $active
 * @property int $link_version
 */
class Taxi extends Model
{
    use HasUuids;

    protected $fillable = ['driver_name', 'phone', 'vehicle', 'plate', 'seats', 'base_latitude', 'base_longitude', 'available', 'active'];

    protected $attributes = ['available' => true, 'active' => true, 'seats' => 4, 'link_version' => 1];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'base_latitude' => 'float', 'base_longitude' => 'float', 'live_latitude' => 'float', 'live_longitude' => 'float',
            'live_at' => 'datetime', 'available' => 'boolean', 'active' => 'boolean', 'seats' => 'integer', 'link_version' => 'integer',
        ];
    }
}
