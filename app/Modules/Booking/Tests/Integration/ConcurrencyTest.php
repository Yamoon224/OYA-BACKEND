<?php

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\TestCase;

// Real commits are required: other processes cannot see an open test transaction.
uses(TestCase::class, DatabaseTruncation::class);

afterEach(function () {
    $this->truncateDatabaseTables();
});

/**
 * @param  list<array{string, string}>  $requests  [token, idempotency key]
 * @return array<int|string, int> number of responses per HTTP status
 */
function sendTogether(string $resourceId, array $requests): array
{
    $barrier = sys_get_temp_dir().'/barrier-'.bin2hex(random_bytes(6));
    mkdir($barrier);
    $env = ['APP_ENV' => 'testing', 'DB_DATABASE' => DB::connection()->getDatabaseName(), 'CACHE_STORE' => 'array', 'QUEUE_CONNECTION' => 'sync'];

    $processes = array_map(function (array $request) use ($resourceId, $barrier, $env): Process {
        $process = new Process(
            [PHP_BINARY, base_path('tests/Support/concurrent_booking.php'), $request[0], (string) $resourceId, $request[1], $barrier],
            base_path(), $env, timeout: 120,
        );
        $process->start();

        return $process;
    }, $requests);

    // Release everyone at once, only when every process has booted.
    $deadline = microtime(true) + 90;

    while (count(glob("{$barrier}/ready-*") ?: []) < count($processes) && microtime(true) < $deadline) {
        usleep(20_000);
    }

    expect(glob("{$barrier}/ready-*"))->toHaveCount(count($processes));
    touch("{$barrier}/go");

    $statuses = array_map(function (Process $process): string {
        $process->wait();

        return trim($process->getOutput()) ?: $process->getErrorOutput();
    }, $processes);

    array_map(unlink(...), glob("{$barrier}/*") ?: []);
    rmdir($barrier);

    return array_count_values($statuses);
}

it('gives an exclusive slot to exactly one of fifty simultaneous requests', function () {
    $resource = makeResource();
    $requests = array_map(fn (int $i): array => [makeUser()->createToken('t')->plainTextToken, "key-{$i}"], range(1, 50));

    $statuses = sendTogether($resource->id, $requests);
    ksort($statuses);

    expect($statuses)->toBe([201 => 1, 409 => 49])
        ->and(DB::table('bookings')->count())->toBe(1)
        ->and(DB::table('allocations')->whereNull('released_at')->count())->toBe(1);
});

it('never exceeds a shared capacity', function () {
    $resource = makeResource(['is_exclusive' => false, 'capacity' => 5]);
    $requests = array_map(fn (int $i): array => [makeUser()->createToken('t')->plainTextToken, "key-{$i}"], range(1, 20));

    $statuses = sendTogether($resource->id, $requests);
    ksort($statuses);

    expect($statuses)->toBe([201 => 5, 409 => 15]);
});

it('creates one booking when the same request arrives several times at once', function () {
    $resource = makeResource();
    $token = makeUser()->createToken('t')->plainTextToken;

    $statuses = sendTogether($resource->id, array_fill(0, 10, [$token, 'double-tap']));
    ksort($statuses);

    expect($statuses)->toBe([200 => 9, 201 => 1])
        ->and(DB::table('bookings')->count())->toBe(1);
});
