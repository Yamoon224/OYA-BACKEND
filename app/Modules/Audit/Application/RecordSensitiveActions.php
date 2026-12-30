<?php

declare(strict_types=1);

namespace App\Modules\Audit\Application;

use App\Modules\Availability\Contracts\AvailabilityChanged;
use App\Modules\Booking\Contracts\BookingCreated;
use App\Modules\Booking\Contracts\BookingRescheduled;
use App\Modules\Booking\Contracts\BookingStatusChanged;
use App\Modules\Catalog\Contracts\CatalogChanged;
use App\Modules\Identity\Contracts\AccountDeleting;
use App\Modules\Identity\Contracts\UserAccessChanged;
use App\Modules\Identity\Contracts\UserLoggedIn;
use App\Modules\Review\Contracts\ReviewRemoved;
use Illuminate\Contracts\Events\Dispatcher;

final class RecordSensitiveActions
{
    public function __construct(private readonly AuditTrail $trail) {}

    public function subscribe(Dispatcher $events): void
    {
        $events->listen(UserLoggedIn::class, function (UserLoggedIn $e): void {
            $this->trail->record($e->userId, 'user.logged_in', 'user', $e->userId);
        });
        $events->listen(BookingCreated::class, function (BookingCreated $e): void {
            $this->trail->record($e->actorId, 'booking.created', 'booking', $e->bookingId, ['status' => $e->status->value]);
        });
        $events->listen(BookingStatusChanged::class, function (BookingStatusChanged $e): void {
            $this->trail->record($e->actorId, 'booking.status_changed', 'booking', $e->bookingId, [
                'from' => $e->from->value, 'to' => $e->to->value, 'reason' => $e->reason,
            ]);
        });
        $events->listen(BookingRescheduled::class, function (BookingRescheduled $e): void {
            $this->trail->record($e->actorId, 'booking.rescheduled', 'booking', $e->bookingId);
        });
        $events->listen([CatalogChanged::class, AvailabilityChanged::class], function (CatalogChanged|AvailabilityChanged $e): void {
            $this->trail->record($e->actorId, $e->action, $e->subjectType, $e->subjectId);
        });
        $events->listen(ReviewRemoved::class, function (ReviewRemoved $e): void {
            $this->trail->record($e->actorId, 'review.removed', 'review', $e->reviewId, [
                'resource_id' => $e->resourceId, 'rating' => $e->rating,
            ]);
        });
        $events->listen(UserAccessChanged::class, function (UserAccessChanged $e): void {
            $this->trail->record($e->actorId, 'user.access_changed', 'user', $e->userId, [
                'role' => $e->role->value, 'establishment_ids' => $e->establishmentIds, 'disabled' => $e->disabled,
            ]);
        });
        $events->listen(AccountDeleting::class, function (AccountDeleting $e): void {
            $this->trail->record($e->userId, 'user.deleted', 'user', $e->userId);
        });
    }
}
