<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $name
 * @property string|null $address
 * @property string $timezone
 */
class Establishment extends Model
{
    protected $fillable = ['name', 'address', 'timezone', 'email', 'phone'];
}
