<?php

use App\Modules\Identity\Contracts\Role;
use Illuminate\Testing\TestResponse;
use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;
use Symfony\Component\Yaml\Yaml;

/** Checks a real response against the schema published for it. */
function assertMatchesContract(TestResponse $response, string $method, string $path): void
{
    static $spec = null;
    $spec ??= Yaml::parseFile(base_path('contracts/openapi.yaml'));

    $status = (string) $response->getStatusCode();
    $documented = $spec['paths'][$path][strtolower($method)]['responses'][$status] ?? null;
    $schema = $documented['content']['application/json']['schema']
        ?? ($status >= '400' ? ['$ref' => '#/components/schemas/Problem'] : null);

    expect($schema)->not->toBeNull("No schema for {$method} {$path} {$status}");

    $root = json_decode((string) json_encode([...$schema, 'components' => $spec['components']]));
    $result = (new Validator)->validate(json_decode((string) $response->getContent()), $root);

    expect($result->isValid())->toBeTrue($result->isValid() ? '' : "{$method} {$path}: ".json_encode((new ErrorFormatter)->format($result->error())));
}

it('returns what the contract describes', function () {
    $this->travelTo(NOW.' UTC');
    $resource = makeResource();
    $admin = makeUser(Role::Admin);
    $client = makeUser();

    assertMatchesContract($this->getJson('/api/v1/filters'), 'GET', '/filters');
    assertMatchesContract($this->getJson('/api/v1/resources'), 'GET', '/resources');
    assertMatchesContract($this->getJson("/api/v1/resources/{$resource->id}"), 'GET', '/resources/{id}');
    assertMatchesContract($this->getJson("/api/v1/resources/{$resource->id}/availability?from=2027-01-05&to=2027-01-05"), 'GET', '/resources/{id}/availability');
    assertMatchesContract($this->getJson('/api/v1/search?date=2027-01-05'), 'GET', '/search');
    assertMatchesContract($this->postJson('/api/v1/auth/login', ['email' => $client->email, 'password' => 'un-mot-de-passe-long']), 'POST', '/auth/login');

    actingAsUser($client);
    assertMatchesContract($this->getJson('/api/v1/me'), 'GET', '/me');
    $created = book($resource);
    assertMatchesContract($created, 'POST', '/bookings');
    assertMatchesContract(book($resource), 'POST', '/bookings');
    assertMatchesContract($this->getJson('/api/v1/me/bookings'), 'GET', '/me/bookings');
    assertMatchesContract($this->getJson('/api/v1/me/notification-preferences'), 'GET', '/me/notification-preferences');

    actingAsUser($admin);
    $id = $created->json('data.id');
    assertMatchesContract($this->getJson('/api/v1/admin/bookings'), 'GET', '/admin/bookings');
    assertMatchesContract($this->getJson("/api/v1/admin/bookings/{$id}"), 'GET', '/admin/bookings/{id}');
    assertMatchesContract($this->getJson('/api/v1/admin/resources'), 'GET', '/admin/resources');
    assertMatchesContract($this->getJson('/api/v1/admin/establishments'), 'GET', '/admin/establishments');
    assertMatchesContract($this->getJson("/api/v1/admin/resources/{$resource->id}/schedule"), 'GET', '/admin/resources/{id}/schedule');
    assertMatchesContract($this->getJson('/api/v1/admin/users'), 'GET', '/admin/users');
    assertMatchesContract($this->getJson('/api/v1/admin/audit-logs'), 'GET', '/admin/audit-logs');
    assertMatchesContract($this->getJson('/api/v1/admin/notification-templates'), 'GET', '/admin/notification-templates');
    assertMatchesContract($this->getJson('/api/v1/admin/reports/occupancy?from=2027-01-01&to=2027-01-31'), 'GET', '/admin/reports/occupancy');
});
