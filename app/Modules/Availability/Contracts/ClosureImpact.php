<?php

declare(strict_types=1);

namespace App\Modules\Availability\Contracts;

use DateTimeImmutable;

/** Implemented by the module that holds bookings (RG-10). */
interface ClosureImpact
{
    /** @return list<array{id: string, number: string, resource_name: string, starts_at: string, status: string}> */
    public function affected(string $establishmentId, ?string $resourceId, DateTimeImmutable $from, DateTimeImmutable $to): array;
}
