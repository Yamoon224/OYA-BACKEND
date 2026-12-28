<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

use DateTimeImmutable;

interface CancellationPolicy
{
    /** Whether the client may still cancel on their own. The backoffice is not bound by it. */
    public function allowsClient(Booking $booking, DateTimeImmutable $now): bool;
}
