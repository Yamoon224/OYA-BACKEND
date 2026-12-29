<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Presentation;

use App\Modules\Catalog\Application\CatalogAdmin;
use App\Modules\Catalog\Application\PhotoEncoder;
use App\Modules\Catalog\Application\ViewEncoder;
use App\Modules\Catalog\Contracts\Amenity;
use App\Modules\Catalog\Contracts\BookingMode;
use App\Modules\Catalog\Contracts\CatalogChanged;
use App\Modules\Identity\Contracts\CurrentActor;
use App\Modules\Shared\Domain\DomainException;
use App\Modules\Shared\Presentation\ListQuery;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

/** BO-08. Managers act on their establishments, only administrators create establishments. */
final class CatalogAdminController
{
    public function __construct(
        private readonly CatalogAdmin $admin,
        private readonly CurrentActor $actor,
        private readonly Dispatcher $events,
    ) {}

    public function establishments(): JsonResponse
    {
        return new JsonResponse(['data' => $this->admin->establishments($this->actor->get()->establishmentScope())]);
    }

    public function storeEstablishment(Request $request): JsonResponse
    {
        if ($this->actor->get()->establishmentScope() !== null) {
            throw DomainException::forbidden();
        }

        $saved = $this->admin->saveEstablishment(null, $this->establishmentData($request));
        $this->announce('establishment.created', 'establishment', (string) $saved['id']);

        return new JsonResponse(['data' => $saved], 201);
    }

    public function updateEstablishment(Request $request, string $id): JsonResponse
    {
        $this->assertWorksAt($id);
        $saved = $this->admin->saveEstablishment($id, $this->establishmentData($request));
        $this->announce('establishment.updated', 'establishment', $id);

        return new JsonResponse(['data' => $saved]);
    }

    public function resources(Request $request): JsonResponse
    {
        $list = ListQuery::from($request, ['name', 'establishment.name', 'capacity', 'price.amount', 'published']);

        return $list->respond(array_values($this->admin->resources($this->actor->get()->establishmentScope())));
    }

    public function resource(string $id): JsonResponse
    {
        $this->assertOwns($id);

        return new JsonResponse(['data' => $this->admin->resource($id)]);
    }

    public function storeResource(Request $request): JsonResponse
    {
        $data = $this->resourceData($request);
        $this->assertWorksAt((string) $data['establishment_id']);
        $saved = $this->admin->saveResource(null, $data);
        $this->announce('resource.created', 'resource', (string) $saved['id']);

        return new JsonResponse(['data' => $saved], 201);
    }

    public function updateResource(Request $request, string $id): JsonResponse
    {
        $establishment = $this->assertOwns($id);
        $data = $this->resourceData($request);

        // A resource never moves: its bookings belong to the establishment.
        if ((string) $data['establishment_id'] !== $establishment) {
            throw DomainException::forbidden();
        }

        $saved = $this->admin->saveResource($id, $data);
        $this->announce('resource.updated', 'resource', $id);

        return new JsonResponse(['data' => $saved]);
    }

    public function addPhoto(Request $request, PhotoEncoder $encoder, string $id): JsonResponse
    {
        $this->assertOwns($id);
        $request->validate(['photo' => ['required', 'file', 'max:5120']]);
        /** @var UploadedFile $file */
        $file = $request->file('photo');
        $photo = $this->admin->addPhoto($id, $encoder->encode((string) $file->get()));
        $this->announce('resource.photo_added', 'resource', $id);

        return new JsonResponse(['data' => $photo], 201);
    }

    public function deletePhoto(string $id, string $photo): Response
    {
        $this->assertOwns($id);

        if (! $this->admin->deletePhoto($id, $photo)) {
            throw DomainException::notFound();
        }

        $this->announce('resource.photo_deleted', 'resource', $id);

        return response()->noContent();
    }

    public function addView(Request $request, ViewEncoder $encoder, string $id): JsonResponse
    {
        $this->assertOwns($id);
        /** @var array{kind: string, label?: string|null} $data */
        $data = $request->validate([
            'kind' => ['required', 'in:panorama,model'],
            'label' => ['nullable', 'string', 'max:60'],
            'file' => ['required', 'file', 'max:20480'],
        ]);
        /** @var UploadedFile $file */
        $file = $request->file('file');
        $contents = (string) $file->get();
        $contents = $data['kind'] === 'model' ? $encoder->model($contents) : $encoder->panorama($contents);
        $view = $this->admin->addView($id, $data['kind'], $contents, $data['label'] ?? null);
        $this->announce('resource.view_added', 'resource', $id);

        return new JsonResponse(['data' => $view], 201);
    }

    public function deleteView(string $id, string $view): Response
    {
        $this->assertOwns($id);

        if (! $this->admin->deleteView($id, $view)) {
            throw DomainException::notFound();
        }

        $this->announce('resource.view_deleted', 'resource', $id);

        return response()->noContent();
    }

    /** @return array<string, mixed> */
    private function establishmentData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'timezone' => ['required', 'timezone:all'],
            'email' => ['nullable', 'email'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);
    }

    /** @return array<string, mixed> */
    private function resourceData(Request $request): array
    {
        return $request->validate([
            'establishment_id' => ['required', 'uuid', 'exists:establishments,id'],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:5000'],
            'amenities' => ['sometimes', 'array', 'list'],
            'amenities.*' => ['distinct', Rule::enum(Amenity::class)],
            'bedrooms' => ['sometimes', 'array', 'list', 'max:20'],
            'bedrooms.*' => ['array:name,beds'],
            'bedrooms.*.name' => ['required', 'string', 'max:60'],
            'bedrooms.*.beds' => ['required', 'string', 'max:100'],
            'mode' => ['required', Rule::enum(BookingMode::class)],
            'capacity' => ['required', 'integer', 'min:1', 'max:10000'],
            'is_exclusive' => ['required', 'boolean'],
            'duration_minutes' => ['required', 'integer', 'min:5', 'max:1440'],
            'buffer_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'price_amount' => ['required', 'integer', 'min:0'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],
            'auto_confirm' => ['required', 'boolean'],
            'min_notice_minutes' => ['required', 'integer', 'min:0'],
            'max_horizon_days' => ['required', 'integer', 'min:1', 'max:730'],
            'cancellation_hours' => ['required', 'integer', 'min:0'],
            'published' => ['required', 'boolean'],
        ]);
    }

    private function assertWorksAt(string $establishmentId): void
    {
        if (! $this->actor->get()->worksAt($establishmentId)) {
            throw DomainException::notFound();
        }
    }

    private function assertOwns(string $resourceId): string
    {
        $establishment = $this->admin->establishmentOf($resourceId) ?? throw DomainException::notFound();
        $this->assertWorksAt($establishment);

        return $establishment;
    }

    private function announce(string $action, string $type, string $id): void
    {
        $this->events->dispatch(new CatalogChanged($this->actor->get()->userId, $action, $type, $id));
    }
}
