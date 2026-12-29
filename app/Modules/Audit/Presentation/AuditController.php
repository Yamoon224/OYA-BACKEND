<?php

declare(strict_types=1);

namespace App\Modules\Audit\Presentation;

use App\Modules\Audit\Application\AuditTrail;
use App\Modules\Shared\Presentation\ListQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AuditController
{
    public function __invoke(Request $request, AuditTrail $trail): JsonResponse
    {
        $list = ListQuery::from($request, ['created_at', 'actor_id', 'action', 'subject_type', 'ip_address'], 50);
        $result = $trail->paginate($list->page, $list->perPage, $list->sort, $list->sort === null || $list->descending);

        return new JsonResponse(['data' => $result['items'], 'meta' => $list->meta($result['total'])]);
    }
}
