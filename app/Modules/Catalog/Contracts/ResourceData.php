<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Contracts;

final readonly class ResourceData
{
    public function __construct(
        public string $id,
        public string $establishmentId,
        public string $name,
        public BookingMode $mode,
        public int $capacity,
        public bool $isExclusive,
        public int $durationMinutes,
        public int $bufferMinutes,
        public int $priceAmount,
        public string $currency,
        public bool $autoConfirm,
        public int $minNoticeMinutes,
        public int $maxHorizonDays,
        public int $cancellationHours,
        public string $timezone,
        public bool $published,
    ) {}
}
