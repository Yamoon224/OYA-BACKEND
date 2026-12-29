<?php

declare(strict_types=1);

namespace App\Modules\Availability\Contracts;

interface AvailabilityReader
{
    /**
     * Every slot (or day) of the range, taken ones included so interfaces can show them.
     *
     * @return list<SlotView>
     */
    public function slots(string $resourceId, string $fromDate, string $toDate, int $partySize): array;
}
