<?php

declare(strict_types=1);

namespace App\Modules\Transport\Infrastructure\Models;

use App\Modules\Transport\Domain\RideStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $id
 * @property string $number
 * @property string $taxi_id
 * @property string|null $client_id
 * @property string $passenger_name
 * @property string $passenger_phone
 * @property float $pickup_latitude
 * @property float $pickup_longitude
 * @property string|null $pickup_note
 * @property string $destination
 * @property string|null $fare_label
 * @property int|null $price_amount
 * @property string|null $currency
 * @property RideStatus $status
 * @property string $call_status
 * @property string $idempotency_key
 * @property string $request_hash
 * @property Carbon $created_at
 * @property-read Taxi|null $taxi
 */
class Ride extends Model
{
    use HasUuids;

    protected $guarded = [];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['status' => RideStatus::class, 'pickup_latitude' => 'float', 'pickup_longitude' => 'float', 'price_amount' => 'integer'];
    }

    /** @return BelongsTo<Taxi, $this> */
    public function taxi(): BelongsTo
    {
        return $this->belongsTo(Taxi::class);
    }
}
