<?php

declare(strict_types=1);

namespace App\Modules\Transport\Presentation;

use App\Modules\Shared\Presentation\ListQuery;
use App\Modules\Transport\Application\Taxis;
use App\Modules\Transport\Application\TransportRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AdminRideController
{
    public function index(Request $request, Taxis $taxis, TransportRepository $transport): JsonResponse
    {
        $list = ListQuery::from($request, ['number', 'passenger_name', 'destination', 'status', 'requested_at']);
        $taxis->expireUnanswered();
        $column = $list->sort === 'requested_at' || $list->sort === null ? 'created_at' : $list->sort;
        $result = $transport->ridePage($list->page, $list->perPage, $column, $list->sort === null || $list->descending);

        return new JsonResponse([
            'data' => array_map(Present::ride(...), $result['items']),
            'meta' => $list->meta($result['total']),
        ]);
    }
}
