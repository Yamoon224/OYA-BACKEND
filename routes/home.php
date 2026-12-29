<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

// The landing page of the API host: what it serves, and where the applications are.
Route::get('/', function () {
    try {
        DB::connection()->getPdo();
        $database = true;
    } catch (Throwable $error) {
        report($error);
        $database = false;
    }

    $nonce = Str::random(32);

    return response()->view('home', [
        'nonce' => $nonce,
        'database' => $database,
        'docs' => (bool) config('docs.enabled'),
        'siteUrl' => (string) config('app.web_url'),
        'backofficeUrl' => (string) config('app.backoffice_url'),
    ])->withHeaders([
        'Content-Security-Policy' => "default-src 'none'; style-src 'nonce-{$nonce}'; img-src 'self'; "
            ."base-uri 'none'; frame-ancestors 'none'",
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'no-referrer',
    ]);
});
