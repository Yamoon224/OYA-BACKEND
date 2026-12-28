<?php

use App\Modules\Booking\Contracts\BookingStatus;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\FreeUntilDeadline;
use App\Modules\Shared\Domain\DomainException;

function aBooking(BookingStatus $status): Booking
{
    return new Booking(
        id: 1, number: 'RES-TEST', clientId: 1, customerName: null, customerPhone: null,
        resourceId: 1, resourceName: 'Salle', establishmentId: 1, timezone: 'UTC', allocationId: 1,
        startsAt: new DateTimeImmutable('2027-01-05 10:00 UTC'), endsAt: new DateTimeImmutable('2027-01-05 11:00 UTC'),
        partySize: 1, status: $status, priceAmount: 100, unitPriceAmount: 100, currency: 'XOF',
        cancellationHours: 24, autoConfirm: true, expiresAt: null, createdBy: 1, idempotencyKey: 'k', requestHash: 'h',
    );
}

it('allows exactly the transitions of the specification', function () {
    $allowed = [
        'pending' => ['confirmed', 'rejected', 'expired', 'cancelled'],
        'confirmed' => ['completed', 'no_show', 'cancelled'],
    ];

    foreach (BookingStatus::cases() as $from) {
        foreach (BookingStatus::cases() as $to) {
            expect($from->canBecome($to))->toBe(in_array($to->value, $allowed[$from->value] ?? [], true));
        }
    }
});

it('refuses a forbidden transition', function () {
    aBooking(BookingStatus::Cancelled)->transitionTo(BookingStatus::Confirmed);
})->throws(DomainException::class, 'invalid_transition');

it('lets the client cancel up to the deadline, not after', function () {
    $policy = new FreeUntilDeadline;
    $booking = aBooking(BookingStatus::Confirmed);

    expect($policy->allowsClient($booking, new DateTimeImmutable('2027-01-04 10:00 UTC')))->toBeTrue()
        ->and($policy->allowsClient($booking, new DateTimeImmutable('2027-01-04 10:00:01 UTC')))->toBeFalse();
});
