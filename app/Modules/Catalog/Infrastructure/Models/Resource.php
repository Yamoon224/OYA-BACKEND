<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure\Models;

use App\Modules\Catalog\Contracts\BookingMode;
use App\Modules\Catalog\Contracts\ResourceData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $id
 * @property string $establishment_id
 * @property string $name
 * @property string $type
 * @property string|null $description
 * @property list<string>|null $amenities
 * @property list<array{name: string, beds: string}>|null $bedrooms
 * @property BookingMode $mode
 * @property int $capacity
 * @property bool $is_exclusive
 * @property int $duration_minutes
 * @property int $buffer_minutes
 * @property int $price_amount
 * @property string $currency
 * @property bool $auto_confirm
 * @property int $min_notice_minutes
 * @property int $max_horizon_days
 * @property int $cancellation_hours
 * @property bool $published
 * @property-read Establishment $establishment
 * @property-read Collection<int, ResourcePhoto> $photos
 * @property-read Collection<int, ResourceView> $views
 */
class Resource extends Model
{
    use HasUuids;

    protected $fillable = [
        'establishment_id', 'name', 'type', 'description', 'amenities', 'bedrooms', 'mode', 'capacity', 'is_exclusive',
        'duration_minutes', 'buffer_minutes', 'price_amount', 'currency', 'auto_confirm',
        'min_notice_minutes', 'max_horizon_days', 'cancellation_hours', 'published',
    ];

    protected function casts(): array
    {
        return [
            'mode' => BookingMode::class,
            'amenities' => 'array',
            'bedrooms' => 'array',
            'is_exclusive' => 'boolean',
            'auto_confirm' => 'boolean',
            'published' => 'boolean',
        ];
    }

    /** @return BelongsTo<Establishment, $this> */
    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }

    /** @return HasMany<ResourcePhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(ResourcePhoto::class)->orderBy('id');
    }

    /** @return HasMany<ResourceView, $this> */
    public function views(): HasMany
    {
        return $this->hasMany(ResourceView::class)->orderBy('id');
    }

    public function toData(): ResourceData
    {
        return new ResourceData(
            id: $this->id,
            establishmentId: $this->establishment_id,
            name: $this->name,
            mode: $this->mode,
            capacity: $this->capacity,
            isExclusive: $this->is_exclusive,
            durationMinutes: $this->duration_minutes,
            bufferMinutes: $this->buffer_minutes,
            priceAmount: $this->price_amount,
            currency: $this->currency,
            autoConfirm: $this->auto_confirm,
            minNoticeMinutes: $this->min_notice_minutes,
            maxHorizonDays: $this->max_horizon_days,
            cancellationHours: $this->cancellation_hours,
            timezone: $this->establishment->timezone,
            published: $this->published,
        );
    }
}
