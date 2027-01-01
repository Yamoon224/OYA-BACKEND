<?php

declare(strict_types=1);

namespace App\Modules\Transport\Infrastructure\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $origin
 * @property string $destination
 * @property int $price_amount
 * @property string $currency
 * @property bool $active
 */
class TransferFare extends Model
{
    use HasUuids;

    protected $fillable = ['origin', 'destination', 'price_amount', 'currency', 'active'];

    protected $attributes = ['currency' => 'XOF', 'active' => true];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['price_amount' => 'integer', 'active' => 'boolean'];
    }
}
