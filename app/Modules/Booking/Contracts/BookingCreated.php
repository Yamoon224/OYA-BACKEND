<?php

declare(strict_types=1);

namespace App\Modules\Booking\Contracts;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

final readonly class BookingCreated implements ShouldDispatchAfterCommit
{
    public function __construct(
        public int $bookingId,
        public ?int $actorId,
        public BookingStatus $status,
    ) {}
}
