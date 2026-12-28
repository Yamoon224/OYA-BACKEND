<?php

declare(strict_types=1);

namespace App\Modules\Audit\Presentation;

use App\Modules\Audit\Application\AuditTrail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AuditController
{
    public function __invoke(Request $request, AuditTrail $trail): JsonResponse
    {
        $page = max(1, $request->integer('page', 1));
        $result = $trail->paginate($page, 50);

        return new JsonResponse([
            'data' => $result['items'],
            'meta' => ['page' => $page, 'per_page' => 50, 'total' => $result['total']],
        ]);
    }
}
