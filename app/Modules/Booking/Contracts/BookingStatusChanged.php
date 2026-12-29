<?php

declare(strict_types=1);

namespace App\Modules\Booking\Contracts;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class BookingStatusChanged implements ShouldDispatchAfterCommit
{
    public function __construct(
        public string $bookingId,
        public ?string $actorId,
        public BookingStatus $from,
        public BookingStatus $to,
        public ?string $reason = null,
    ) {}
}
