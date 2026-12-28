<?php

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Symfony\Component\Yaml\Yaml;

it('documents exactly the routes that exist', function () {
    $routes = collect(Router::getRoutes()->getRoutes())
        ->filter(fn (Route $r) => str_starts_with($r->uri(), 'api/v1/') && ! str_contains($r->uri(), 'broadcasting'))
        ->flatMap(fn (Route $r) => collect($r->methods())->reject(fn (string $m) => $m === 'HEAD')
            ->map(fn (string $m) => $m.' /'.substr($r->uri(), strlen('api/v1/'))))
        ->sort()->values()->all();

    $documented = collect(Yaml::parseFile(base_path('contracts/openapi.yaml'))['paths'])
        ->flatMap(fn (array $item, string $path) => collect($item)->except('parameters')->keys()
            ->map(fn (string $m) => strtoupper($m).' '.$path))
        ->sort()->values()->all();

    expect($documented)->toBe($routes);
});
