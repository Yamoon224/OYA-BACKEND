<?php

declare(strict_types=1);

namespace App\Modules\Review\Application;

use App\Modules\Booking\Contracts\BookingDirectory;
use App\Modules\Catalog\Contracts\ResourceCatalog;
use App\Modules\Identity\Contracts\Actor;
use App\Modules\Shared\Domain\DomainException;

/** Who may give an opinion on a resource. */
final class ReviewPolicy
{
    public function __construct(
        private readonly ResourceCatalog $catalog,
        private readonly BookingDirectory $bookings,
        private readonly bool $requireStay,
    ) {}

    public function assertPublished(string $resourceId): void
    {
        if ($this->catalog->find($resourceId)?->published !== true) {
            throw DomainException::notFound();
        }
    }

    /** The reason why this person may not write a review, or null when they may. */
    public function refusal(Actor $actor, string $resourceId): ?string
    {
        if (! $actor->emailVerified) {
            return 'review_email_not_verified';
        }

        // An opinion is worth something when its author has actually been there.
        if ($this->requireStay && ! $this->bookings->hasStayed($actor->userId, $resourceId)) {
            return 'review_without_stay';
        }

        return null;
    }
}
