<?php

use App\Modules\Identity\Contracts\Role;

it('reports occupancy and cancellations, and exports them as CSV', function () {
    $this->travelTo(NOW.' UTC');
    $resource = makeResource(['name' => '=cmd', 'min_notice_minutes' => 0]);
    actingAsUser(makeUser());
    book($resource)->assertCreated();
    $id = book($resource, ['starts_at' => '2027-01-05T14:00:00+00:00'])->json('data.id');
    $this->postJson("/api/v1/bookings/{$id}/cancel")->assertOk();

    actingAsUser(makeUser(Role::Manager, [$resource->establishment_id]));
    $url = '/api/v1/admin/reports/occupancy?from=2027-01-05&to=2027-01-05';

    $this->getJson($url)->assertOk()
        ->assertJsonPath('data.0.bookings', 2)
        ->assertJsonPath('data.0.cancelled', 1)
        ->assertJsonPath('data.0.occupancy_rate', 0.125)
        ->assertJsonPath('data.0.revenue', 10000);

    expect($this->get($url.'&format=csv')->assertOk()->getContent())->toContain('"\'=cmd"');
});
