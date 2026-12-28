<?php

declare(strict_types=1);

namespace App\Modules\Booking\Domain;

/** One price per slot, or per day. */
final class PerUnitPricing implements PricingPolicy
{
    public function total(int $unitAmount, int $units): int
    {
        return $unitAmount * $units;
    }
}
