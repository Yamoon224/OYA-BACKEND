<?php

declare(strict_types=1);

namespace App\Modules\Review\Contracts;

/** A member of staff took an opinion off line. */
final readonly class ReviewRemoved
{
    public function __construct(
        public string $actorId,
        public string $reviewId,
        public string $resourceId,
        public int $rating,
    ) {}
}
