<?php

declare(strict_types=1);

namespace App\Modules\Booking\Presentation;

use App\Modules\Booking\Application\CancelBooking;
use App\Modules\Booking\Application\CreateBooking;
use App\Modules\Booking\Application\LockedBooking;
use App\Modules\Booking\Application\RescheduleBooking;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingFilter;
use App\Modules\Booking\Domain\BookingRepository;
use App\Modules\Identity\Contracts\CurrentActor;
use App\Modules\Shared\Domain\DomainException;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ClientBookingController
{
    public function __construct(
        private readonly CurrentActor $actor,
        private readonly BookingRepository $bookings,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $page = max(1, $request->integer('page', 1));
        $result = $this->bookings->paginate(new BookingFilter(clientId: $this->actor->get()->userId), $page, 20);

        return new JsonResponse([
            'data' => array_map(fn (Booking $b): array => PresentBooking::one($b), $result['items']),
            'meta' => ['page' => $page, 'per_page' => 20, 'total' => $result['total']],
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $booking = $this->bookings->find($id) ?? throw DomainException::notFound();
        LockedBooking::assertAccess($this->actor->get(), $booking, asStaff: false);

        return new JsonResponse(['data' => PresentBooking::one($booking)]);
    }

    public function store(Request $request, CreateBooking $create): JsonResponse
    {
        $result = $create->handle($this->actor->get(), BookingInput::newBooking($request, byStaff: false));

        return new JsonResponse(['data' => PresentBooking::one($result['booking'])], $result['replayed'] ? 200 : 201);
    }

    public function cancel(Request $request, CancelBooking $cancel, string $id): JsonResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);
        $booking = $cancel->handle($this->actor->get(), $id, $data['reason'] ?? null, asStaff: false);

        return new JsonResponse(['data' => PresentBooking::one($booking)]);
    }

    public function reschedule(Request $request, RescheduleBooking $reschedule, string $id): JsonResponse
    {
        $data = $request->validate(BookingInput::periodRules());
        $booking = $reschedule->handle(
            $this->actor->get(),
            $id,
            isset($data['starts_at']) ? new DateTimeImmutable($data['starts_at']) : null,
            $data['start_date'] ?? null,
            $data['end_date'] ?? null,
            asStaff: false,
        );

        return new JsonResponse(['data' => PresentBooking::one($booking)]);
    }
}
