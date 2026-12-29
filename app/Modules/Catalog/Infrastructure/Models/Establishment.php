<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $name
 * @property string|null $address
 * @property string $timezone
 */
class Establishment extends Model
{
    use HasUuids;

    protected $fillable = ['name', 'address', 'timezone', 'email', 'phone'];
}
