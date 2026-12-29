<?php

declare(strict_types=1);

namespace App\Modules\Booking\Presentation;

use App\Modules\Booking\Application\CancelBooking;
use App\Modules\Booking\Application\CloseBooking;
use App\Modules\Booking\Application\ConfirmBooking;
use App\Modules\Booking\Application\CreateBooking;
use App\Modules\Booking\Application\LockedBooking;
use App\Modules\Booking\Application\RejectBooking;
use App\Modules\Booking\Application\RescheduleBooking;
use App\Modules\Booking\Contracts\BookingStatus;
use App\Modules\Booking\Domain\Booking;
use App\Modules\Booking\Domain\BookingFilter;
use App\Modules\Booking\Domain\BookingRepository;
use App\Modules\Identity\Contracts\CurrentActor;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Shared\Domain\DomainException;
use DateTimeImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class AdminBookingController
{
    public function __construct(
        private readonly CurrentActor $actor,
        private readonly BookingRepository $bookings,
        private readonly UserDirectory $users,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => [Rule::enum(BookingStatus::class)],
            'establishment_id' => ['uuid'],
            'resource_id' => ['uuid'],
            'from' => ['date'],
            'to' => ['date'],
            'search' => ['string', 'max:100'],
            'page' => ['integer', 'min:1'],
            'per_page' => ['integer', 'min:1', 'max:200'],
        ]);
        $perPage = (int) ($data['per_page'] ?? 30);
        $page = (int) ($data['page'] ?? 1);

        $result = $this->bookings->paginate(new BookingFilter(
            establishmentIds: $this->actor->get()->establishmentScope(),
            status: isset($data['status']) ? BookingStatus::from($data['status']) : null,
            establishmentId: isset($data['establishment_id']) ? (string) $data['establishment_id'] : null,
            resourceId: isset($data['resource_id']) ? (string) $data['resource_id'] : null,
            startsFrom: isset($data['from']) ? new DateTimeImmutable($data['from']) : null,
            startsBefore: isset($data['to']) ? new DateTimeImmutable($data['to']) : null,
            search: $data['search'] ?? null,
        ), $page, $perPage);

        return new JsonResponse([
            'data' => $this->present($result['items']),
            'meta' => ['page' => $page, 'per_page' => $perPage, 'total' => $result['total']],
        ]);
    }

    public function show(string $id): JsonResponse
    {
        $booking = $this->bookings->find($id) ?? throw DomainException::notFound();
        LockedBooking::assertAccess($this->actor->get(), $booking, asStaff: true);

        return $this->respond($booking);
    }

    public function store(Request $request, CreateBooking $create): JsonResponse
    {
        $result = $create->handle($this->actor->get(), BookingInput::newBooking($request, byStaff: true), byStaff: true);

        return $this->respond($result['booking'], $result['replayed'] ? 200 : 201);
    }

    public function confirm(ConfirmBooking $confirm, string $id): JsonResponse
    {
        return $this->respond($confirm->handle($this->actor->get(), $id));
    }

    public function reject(Request $request, RejectBooking $reject, string $id): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return $this->respond($reject->handle($this->actor->get(), $id, $data['reason']));
    }

    public function cancel(Request $request, CancelBooking $cancel, string $id): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);

        return $this->respond($cancel->handle($this->actor->get(), $id, $data['reason'], asStaff: true));
    }

    public function reschedule(Request $request, RescheduleBooking $reschedule, string $id): JsonResponse
    {
        $data = $request->validate([...BookingInput::periodRules(), 'reason' => ['required', 'string', 'max:500']]);

        return $this->respond($reschedule->handle(
            $this->actor->get(),
            $id,
            isset($data['starts_at']) ? new DateTimeImmutable($data['starts_at']) : null,
            $data['start_date'] ?? null,
            $data['end_date'] ?? null,
            asStaff: true,
            reason: $data['reason'],
        ));
    }

    public function complete(CloseBooking $close, string $id): JsonResponse
    {
        return $this->respond($close->complete($this->actor->get(), $id));
    }

    public function noShow(CloseBooking $close, string $id): JsonResponse
    {
        return $this->respond($close->noShow($this->actor->get(), $id));
    }

    private function respond(Booking $booking, int $status = 200): JsonResponse
    {
        return new JsonResponse(['data' => $this->present([$booking])[0]], $status);
    }

    /**
     * @param  list<Booking>  $bookings
     * @return list<array<string, mixed>>
     */
    private function present(array $bookings): array
    {
        $contacts = $this->users->contacts(array_values(array_unique(array_filter(array_map(fn (Booking $b): ?string => $b->clientId, $bookings)))));

        return array_map(function (Booking $b) use ($contacts): array {
            $contact = $b->clientId === null ? null : ($contacts[$b->clientId] ?? null);

            return [
                ...PresentBooking::one($b, forStaff: true),
                'client_name' => $contact?->name,
                'client_email' => $contact?->email,
            ];
        }, $bookings);
    }
}
