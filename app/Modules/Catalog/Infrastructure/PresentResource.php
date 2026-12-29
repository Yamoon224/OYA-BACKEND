<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Infrastructure;

use App\Modules\Catalog\Infrastructure\Models\Establishment;
use App\Modules\Catalog\Infrastructure\Models\Resource;
use App\Modules\Catalog\Infrastructure\Models\ResourcePhoto;
use App\Modules\Catalog\Infrastructure\Models\ResourceView;

final class PresentResource
{
    /** @return array<string, mixed> */
    public static function public(Resource $resource): array
    {
        return [
            'id' => $resource->id,
            'name' => $resource->name,
            'type' => $resource->type,
            'description' => $resource->description,
            'amenities' => $resource->amenities ?? [],
            'bedrooms' => $resource->bedrooms ?? [],
            'mode' => $resource->mode->value,
            'capacity' => $resource->capacity,
            'duration_minutes' => $resource->duration_minutes,
            'price' => ['amount' => $resource->price_amount, 'currency' => $resource->currency],
            'auto_confirm' => $resource->auto_confirm,
            'cancellation_hours' => $resource->cancellation_hours,
            'photos' => array_values($resource->photos->map(fn (ResourcePhoto $p): array => ['id' => $p->id, 'url' => $p->url()])->all()),
            'views' => array_values($resource->views->map(self::view(...))->all()),
            'establishment' => self::establishment($resource->establishment),
        ];
    }

    /** @return array<string, mixed> */
    public static function admin(Resource $resource): array
    {
        return [
            ...self::public($resource),
            'establishment_id' => $resource->establishment_id,
            'is_exclusive' => $resource->is_exclusive,
            'buffer_minutes' => $resource->buffer_minutes,
            'min_notice_minutes' => $resource->min_notice_minutes,
            'max_horizon_days' => $resource->max_horizon_days,
            'published' => $resource->published,
        ];
    }

    /** @return array{id: string, kind: string, label: string|null, url: string} */
    public static function view(ResourceView $view): array
    {
        return ['id' => $view->id, 'kind' => $view->kind, 'label' => $view->label, 'url' => $view->url()];
    }

    /** @return array<string, mixed> */
    public static function establishment(Establishment $e): array
    {
        return [
            'id' => $e->id,
            'name' => $e->name,
            'address' => $e->address,
            'timezone' => $e->timezone,
            'email' => $e->getAttribute('email'),
            'phone' => $e->getAttribute('phone'),
        ];
    }
}
