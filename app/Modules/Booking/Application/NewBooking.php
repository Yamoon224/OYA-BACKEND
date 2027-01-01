<?php

declare(strict_types=1);

namespace App\Modules\Booking\Application;

use DateTimeImmutable;

final readonly class NewBooking
{
    public function __construct(
        public string $resourceId,
        public int $partySize,
        public string $idempotencyKey,
        public ?DateTimeImmutable $startsAt = null,
        public ?string $startDate = null,
        public ?string $endDate = null,
        public ?string $clientId = null,
        public ?string $customerName = null,
        public ?string $customerPhone = null,
        public ?string $customerEmail = null,
    ) {}

    public function fingerprint(): string
    {
        return hash('sha256', (string) json_encode([
            $this->resourceId, $this->partySize, $this->startsAt?->getTimestamp(), $this->startDate,
            $this->endDate, $this->clientId, $this->customerName, $this->customerPhone,
            // Appended only when present, so that the fingerprints already stored keep matching.
            ...($this->customerEmail === null ? [] : [$this->customerEmail]),
        ]));
    }
}
