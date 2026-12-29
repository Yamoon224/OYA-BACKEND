<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::get('docs', function () {
    abort_unless((bool) config('docs.enabled'), 404);

    $nonce = Str::random(32);

    return response()->view('docs', ['nonce' => $nonce])->withHeaders([
        'Content-Security-Policy' => "default-src 'none'; script-src 'nonce-{$nonce}'; "
            ."style-src https://cdn.jsdelivr.net 'unsafe-inline'; img-src 'self' data:; "
            ."connect-src 'self'; frame-ancestors 'none'",
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'no-referrer',
    ]);
});

Route::get('docs/openapi.yaml', function () {
    abort_unless((bool) config('docs.enabled'), 404);

    return response()->file(base_path('contracts/openapi.yaml'), [
        'Content-Type' => 'application/yaml',
        'X-Content-Type-Options' => 'nosniff',
    ]);
});
