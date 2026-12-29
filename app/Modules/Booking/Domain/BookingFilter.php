<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

use App\Modules\Booking\Contracts\BookingStatus;
use DateTimeImmutable;

final readonly class BookingFilter
{
    /** @param list<string>|null $establishmentIds scope of the reader, null means unrestricted */
    public function __construct(
        public ?string $clientId = null,
        public ?array $establishmentIds = null,
        public ?BookingStatus $status = null,
        public ?string $establishmentId = null,
        public ?string $resourceId = null,
        public ?DateTimeImmutable $startsFrom = null,
        public ?DateTimeImmutable $startsBefore = null,
        public ?string $search = null,
    ) {}
}
