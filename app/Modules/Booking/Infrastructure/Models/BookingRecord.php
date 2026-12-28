<?php

declare(strict_types=1);

namespace App\Modules\Booking\Infrastructure\Models;

use App\Modules\Booking\Contracts\BookingStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $number
 * @property int|null $client_id
 * @property string|null $customer_name
 * @property string|null $customer_phone
 * @property int $resource_id
 * @property string $resource_name
 * @property int $establishment_id
 * @property string $timezone
 * @property int $allocation_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 * @property int $party_size
 * @property BookingStatus $status
 * @property int $price_amount
 * @property int $unit_price_amount
 * @property string $currency
 * @property int $cancellation_hours
 * @property bool $auto_confirm
 * @property CarbonImmutable|null $expires_at
 * @property int $created_by
 * @property string $idempotency_key
 * @property string $request_hash
 */
class BookingRecord extends Model
{
    protected $table = 'bookings';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'auto_confirm' => 'boolean',
        ];
    }
}
