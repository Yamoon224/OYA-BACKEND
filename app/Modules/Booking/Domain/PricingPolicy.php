<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

interface PricingPolicy
{
    /** Amount in the minor currency unit. */
    public function total(int $unitAmount, int $units): int;
}
