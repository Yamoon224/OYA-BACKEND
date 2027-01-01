<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

use App\Modules\Booking\Contracts\BookingStatus;
use App\Modules\Shared\Domain\DomainException;
use DateTimeImmutable;

/**
 * Name, price, conditions and timezone are copied at booking time (RG-08).
 */
final class Booking
{
    public function __construct(
        public ?string $id,
        public readonly string $number,
        public readonly ?string $clientId,
        public readonly ?string $customerName,
        public readonly ?string $customerPhone,
        public readonly string $resourceId,
        public readonly string $resourceName,
        public readonly string $establishmentId,
        public readonly string $timezone,
        public string $allocationId,
        public DateTimeImmutable $startsAt,
        public DateTimeImmutable $endsAt,
        public readonly int $partySize,
        private BookingStatus $status,
        public int $priceAmount,
        public readonly int $unitPriceAmount,
        public readonly string $currency,
        public readonly int $cancellationHours,
        public readonly bool $autoConfirm,
        public ?DateTimeImmutable $expiresAt,
        public readonly string $createdBy,
        public readonly string $idempotencyKey,
        public readonly string $requestHash,
        public readonly ?string $customerEmail = null,
    ) {}

    public function status(): BookingStatus
    {
        return $this->status;
    }

    public function transitionTo(BookingStatus $next): BookingStatus
    {
        if (! $this->status->canBecome($next)) {
            throw new DomainException('invalid_transition', 409);
        }

        $previous = $this->status;
        $this->status = $next;

        if ($next !== BookingStatus::Pending) {
            $this->expiresAt = null;
        }

        return $previous;
    }

    public function hasExpired(DateTimeImmutable $now): bool
    {
        return $this->status === BookingStatus::Pending
            && $this->expiresAt !== null
            && $this->expiresAt <= $now;
    }

    public function hasStarted(DateTimeImmutable $now): bool
    {
        return $this->startsAt <= $now;
    }
}
