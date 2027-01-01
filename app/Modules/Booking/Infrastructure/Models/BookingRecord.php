<?php

declare(strict_types=1);

namespace App\Modules\Booking\Infrastructure\Models;

use App\Modules\Booking\Contracts\BookingStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $id
 * @property string $number
 * @property string|null $client_id
 * @property string|null $customer_name
 * @property string|null $customer_email
 * @property string|null $customer_phone
 * @property string $resource_id
 * @property string $resource_name
 * @property string $establishment_id
 * @property string $timezone
 * @property string $allocation_id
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
 * @property string $created_by
 * @property string $idempotency_key
 * @property string $request_hash
 */
class BookingRecord extends Model
{
    use HasUuids;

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
