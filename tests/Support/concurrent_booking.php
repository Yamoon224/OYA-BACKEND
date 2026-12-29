<?php

// One simulated client in its own PHP process: boots the API, reports ready, waits for the
// common start signal, sends a booking request and prints the HTTP status.

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

require __DIR__.'/../../vendor/autoload.php';

[, $token, $resourceId, $key, $barrier] = $argv;

$app = require __DIR__.'/../../bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();
$app['db']->connection()->getPdo();

touch("{$barrier}/ready-".getmypid());

$deadline = microtime(true) + 120;

while (! file_exists("{$barrier}/go")) {
    if (microtime(true) > $deadline) {
        exit('no start signal');
    }

    usleep(1000);
    clearstatcache();
}

$response = $kernel->handle(Request::create('/api/v1/bookings', 'POST', server: [
    'HTTP_ACCEPT' => 'application/json',
    'HTTP_AUTHORIZATION' => "Bearer {$token}",
    'HTTP_IDEMPOTENCY_KEY' => $key,
    'CONTENT_TYPE' => 'application/json',
], content: json_encode([
    'resource_id' => (string) $resourceId,
    'party_size' => 1,
    'starts_at' => (new DateTimeImmutable('+2 days 10:00 UTC'))->format(DATE_ATOM),
])));

echo $response->getStatusCode();
