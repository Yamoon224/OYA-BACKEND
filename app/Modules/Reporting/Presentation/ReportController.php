<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Presentation;

use App\Modules\Identity\Contracts\CurrentActor;
use App\Modules\Reporting\Application\OccupancyReport;
use App\Modules\Shared\Presentation\ListQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class ReportController
{
    public function __invoke(Request $request, OccupancyReport $report, CurrentActor $actor): JsonResponse|Response
    {
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from', 'before:'.date('Y-m-d', strtotime($request->string('from').' +1 year') ?: time())],
            'establishment_id' => ['uuid'],
            'format' => ['in:json,csv'],
        ]);
        $scope = $actor->get()->establishmentScope();

        if (isset($data['establishment_id'])) {
            $requested = (string) $data['establishment_id'];
            $scope = $scope === null || in_array($requested, $scope, true) ? [$requested] : [];
        }

        $rows = $report->handle($data['from'], $data['to'], $scope);

        if (($data['format'] ?? 'json') === 'csv') {
            return new Response($report->csv($rows), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"occupation-{$data['from']}-{$data['to']}.csv\"",
            ]);
        }

        $list = ListQuery::from($request, ['resource_name', 'bookings', 'cancelled', 'no_show', 'occupancy_rate', 'revenue']);

        return $list->respond($rows);
    }
}
