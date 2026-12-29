<?php

declare(strict_types=1);

namespace App\Modules\Audit\Infrastructure;

use App\Modules\Audit\Application\AuditTrail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class DatabaseAuditTrail implements AuditTrail
{
    public function record(?string $actorId, string $action, string $subjectType, string $subjectId, array $context = []): void
    {
        DB::table('audit_logs')->insert([
            'id' => (string) Str::uuid7(),
            'actor_id' => $actorId,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'context' => $context === [] ? null : json_encode($context),
            'ip_address' => app()->runningInConsole() && ! app()->runningUnitTests() ? null : request()->ip(),
            'created_at' => now(),
        ]);
    }

    public function paginate(int $page, int $perPage, ?string $sort = null, bool $descending = true): array
    {
        return [
            // Identifiers are ordered in time: they stand for the date, and settle ties.
            'items' => array_values(DB::table('audit_logs')
                ->when($sort !== null && $sort !== 'created_at', fn ($q) => $q->orderBy((string) $sort, $descending ? 'desc' : 'asc'))
                ->orderBy('id', $descending ? 'desc' : 'asc')->forPage($page, $perPage)->get()
                ->map(fn (object $row): array => (array) $row)->all()),
            'total' => DB::table('audit_logs')->count(),
        ];
    }
}
