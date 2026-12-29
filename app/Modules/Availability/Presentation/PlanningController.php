<?php

declare(strict_types=1);

namespace App\Modules\Availability\Presentation;

use App\Modules\Availability\Application\PlanningStore;
use App\Modules\Availability\Contracts\AvailabilityChanged;
use App\Modules\Availability\Contracts\ClosureImpact;
use App\Modules\Availability\Contracts\SlotAllocator;
use App\Modules\Catalog\Contracts\ResourceCatalog;
use App\Modules\Catalog\Contracts\ResourceData;
use App\Modules\Identity\Contracts\CurrentActor;
use App\Modules\Shared\Domain\DomainException;
use App\Modules\Shared\Presentation\ListQuery;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** BO-09 and RG-10. */
final class PlanningController
{
    public function __construct(
        private readonly PlanningStore $store,
        private readonly ResourceCatalog $catalog,
        private readonly CurrentActor $actor,
        private readonly Dispatcher $events,
    ) {}

    public function schedule(string $id): JsonResponse
    {
        $this->resource($id);

        return new JsonResponse(['data' => $this->store->schedule($id)]);
    }

    public function updateSchedule(Request $request, string $id): JsonResponse
    {
        $this->resource($id);
        $data = $request->validate([
            'windows' => ['present', 'array', 'max:50'],
            'windows.*.weekday' => ['required', 'integer', 'between:1,7'],
            'windows.*.opens_at_minute' => ['required', 'integer', 'between:0,1439'],
            'windows.*.closes_at_minute' => ['required', 'integer', 'between:1,1440'],
        ]);
        /** @var list<array{weekday: int, opens_at_minute: int, closes_at_minute: int}> $windows */
        $windows = array_map(fn (array $w): array => array_map(intval(...), [
            'weekday' => $w['weekday'], 'opens_at_minute' => $w['opens_at_minute'], 'closes_at_minute' => $w['closes_at_minute'],
        ]), array_values($data['windows']));

        foreach ($windows as $i => $a) {
            $overlap = array_filter($windows, fn (array $b, int $j): bool => $j !== $i && $a['weekday'] === $b['weekday']
                && $a['opens_at_minute'] < $b['closes_at_minute'] && $b['opens_at_minute'] < $a['closes_at_minute'], ARRAY_FILTER_USE_BOTH);

            if ($a['closes_at_minute'] <= $a['opens_at_minute'] || $overlap !== []) {
                throw new DomainException('invalid_period');
            }
        }

        $this->store->replaceSchedule($id, $windows);
        $this->announce('schedule.updated', 'resource', $id);

        return new JsonResponse(['data' => $this->store->schedule($id)]);
    }

    public function closures(Request $request): JsonResponse
    {
        $list = ListQuery::from($request, ['starts_at', 'ends_at', 'reason']);
        $closures = $this->store->upcomingClosures($this->actor->get()->establishmentScope(), CarbonImmutable::now());

        // Rows may be objects: sorting reads them as arrays.
        return $list->respond(array_values(json_decode((string) json_encode($closures), true)));
    }

    public function storeClosure(Request $request, ClosureImpact $impact, SlotAllocator $allocator, ConnectionInterface $db): JsonResponse
    {
        $data = $request->validate([
            'establishment_id' => ['required', 'uuid'],
            'resource_id' => ['nullable', 'uuid'],
            'starts_at' => ['required', 'date_format:Y-m-d\TH:i:sP'],
            'ends_at' => ['required', 'date_format:Y-m-d\TH:i:sP', 'after:starts_at'],
            'reason' => ['nullable', 'string', 'max:255'],
            'acknowledge' => ['boolean'],
        ]);
        $establishment = (string) $data['establishment_id'];
        $resourceId = isset($data['resource_id']) ? (string) $data['resource_id'] : null;

        if (! $this->actor->get()->worksAt($establishment)
            || ($resourceId !== null && $this->resource($resourceId)->establishmentId !== $establishment)) {
            throw DomainException::notFound();
        }

        $from = new DateTimeImmutable($data['starts_at']);
        $to = new DateTimeImmutable($data['ends_at']);

        $result = $db->transaction(function () use ($data, $establishment, $resourceId, $from, $to, $impact, $allocator): array {
            // Blocks concurrent bookings of the affected resources until the closure is saved.
            $ids = $resourceId !== null ? [$resourceId] : array_map(
                fn (ResourceData $r): string => $r->id, $this->catalog->published($establishment, null, 1, 1000));
            sort($ids);
            array_map($allocator->lock(...), $ids);

            $affected = $impact->affected($establishment, $resourceId, $from, $to);

            if ($affected !== [] && ! ($data['acknowledge'] ?? false)) {
                return ['id' => null, 'affected' => $affected];
            }

            return [
                'id' => $this->store->addClosure($establishment, $resourceId, $from, $to, $data['reason'] ?? null),
                'affected' => $affected,
            ];
        }, 3);

        if ($result['id'] === null) {
            return new JsonResponse([
                'type' => 'about:blank', 'title' => trans('errors.closure_has_bookings'), 'status' => 409,
                'code' => 'closure_has_bookings', 'affected' => $result['affected'],
            ], 409, ['Content-Type' => 'application/problem+json']);
        }

        $this->announce('closure.created', 'closure', $result['id']);

        return new JsonResponse(['data' => ['id' => $result['id'], 'affected' => $result['affected']]], 201);
    }

    public function destroyClosure(string $id): Response
    {
        $establishment = $this->store->closureEstablishment($id);

        if ($establishment === null || ! $this->actor->get()->worksAt($establishment)) {
            throw DomainException::notFound();
        }

        $this->store->deleteClosure($id);
        $this->announce('closure.deleted', 'closure', $id);

        return response()->noContent();
    }

    private function resource(string $id): ResourceData
    {
        $resource = $this->catalog->find($id);

        if ($resource === null || ! $this->actor->get()->worksAt($resource->establishmentId)) {
            throw DomainException::notFound();
        }

        return $resource;
    }

    private function announce(string $action, string $type, string $id): void
    {
        $this->events->dispatch(new AvailabilityChanged($this->actor->get()->userId, $action, $type, $id));
    }
}
