<?php

declare(strict_types=1);

namespace App\Modules\Booking\Presentation;

use App\Modules\Booking\Domain\Booking;
use DateTimeImmutable;
use DateTimeZone;

final class PresentBooking
{
    /** @return array<string, mixed> */
    public static function one(Booking $booking, bool $forStaff = false): array
    {
        // RG-09: stored in UTC, shown in the timezone of the establishment.
        $local = fn (?DateTimeImmutable $date): ?string => $date?->setTimezone(new DateTimeZone($booking->timezone))->format(DATE_ATOM);

        $data = [
            'id' => $booking->id,
            'number' => $booking->number,
            'status' => $booking->status()->value,
            'resource' => ['id' => $booking->resourceId, 'name' => $booking->resourceName],
            'establishment_id' => $booking->establishmentId,
            'timezone' => $booking->timezone,
            'starts_at' => $local($booking->startsAt),
            'ends_at' => $local($booking->endsAt),
            'expires_at' => $local($booking->expiresAt),
            'party_size' => $booking->partySize,
            'price' => ['amount' => $booking->priceAmount, 'currency' => $booking->currency],
            'cancellation_hours' => $booking->cancellationHours,
        ];

        if ($forStaff) {
            $data['client_id'] = $booking->clientId;
            $data['customer_name'] = $booking->customerName;
            $data['customer_phone'] = $booking->customerPhone;
        }

        return $data;
    }
}
