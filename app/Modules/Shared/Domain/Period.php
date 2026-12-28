<?php

declare(strict_types=1);

namespace App\Modules\Shared\Domain;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Half-open interval [start, end) in UTC: 10:00-11:00 and 11:00-12:00 do not overlap.
 */
final readonly class Period
{
    public DateTimeImmutable $start;

    public DateTimeImmutable $end;

    public function __construct(DateTimeImmutable $start, DateTimeImmutable $end)
    {
        if ($end <= $start) {
            throw new DomainException('invalid_period');
        }

        $this->start = $start->setTimezone(new DateTimeZone('UTC'));
        $this->end = $end->setTimezone(new DateTimeZone('UTC'));
    }

    public function overlaps(self $other): bool
    {
        return $this->start < $other->end && $other->start < $this->end;
    }

    public function extendedBy(int $minutes): self
    {
        return new self($this->start, $this->end->modify("+{$minutes} minutes"));
    }
}
