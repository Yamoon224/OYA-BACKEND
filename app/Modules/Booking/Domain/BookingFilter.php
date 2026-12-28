<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

use App\Modules\Booking\Contracts\BookingStatus;
use DateTimeImmutable;

final readonly class BookingFilter
{
    /** @param list<int>|null $establishmentIds scope of the reader, null means unrestricted */
    public function __construct(
        public ?int $clientId = null,
        public ?array $establishmentIds = null,
        public ?BookingStatus $status = null,
        public ?int $establishmentId = null,
        public ?int $resourceId = null,
        public ?DateTimeImmutable $startsFrom = null,
        public ?DateTimeImmutable $startsBefore = null,
        public ?string $search = null,
    ) {}
}
