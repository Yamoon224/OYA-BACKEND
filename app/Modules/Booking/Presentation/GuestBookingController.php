<?php

declare(strict_types=1);

namespace App\Modules\Booking\Presentation;

use App\Modules\Booking\Application\CancelBooking;
use App\Modules\Booking\Application\CreateBooking;
use App\Modules\Booking\Application\GuestAccess;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingRepository;
use App\Modules\Shared\Domain\DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Booking without an account. The secret travels in a header, out of reach of access logs. */
final class GuestBookingController
{
    public function __construct(
        private readonly BookingRepository $bookings,
        private readonly GuestAccess $guests,
    ) {}

    public function store(Request $request, CreateBooking $create): JsonResponse
    {
        $result = $create->handle(null, BookingInput::guestBooking($request));
        $booking = $result['booking'];

        return new JsonResponse([
            'data' => PresentBooking::one($booking),
            'access_token' => $this->guests->token((string) $booking->id),
        ], $result['replayed'] ? 200 : 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return new JsonResponse(['data' => PresentBooking::one($this->owned($request, $id))]);
    }

    public function cancel(Request $request, CancelBooking $cancel, string $id): JsonResponse
    {
        $this->owned($request, $id);
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        return new JsonResponse(['data' => PresentBooking::one($cancel->handleGuest($id, $data['reason'] ?? null))]);
    }

    /** A wrong secret and an unknown booking look the same. */
    private function owned(Request $request, string $id): Booking
    {
        if (! $this->guests->accepts($id, (string) $request->header('X-Booking-Token'))) {
            throw DomainException::notFound();
        }

        $booking = $this->bookings->find($id);

        if ($booking === null || $booking->customerEmail === null) {
            throw DomainException::notFound();
        }

        return $booking;
    }
}
