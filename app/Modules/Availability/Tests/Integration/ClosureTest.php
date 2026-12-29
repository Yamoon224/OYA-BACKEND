<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

it('refuses a booking during an exceptional closure', function () {
    $this->travelTo(NOW.' UTC');
    $resource = makeResource();
    DB::table('closures')->insert([
        'id' => (string) Str::uuid7(),
        'establishment_id' => $resource->establishment_id,
        'starts_at' => '2027-01-05 00:00:00', 'ends_at' => '2027-01-06 00:00:00',
    ]);
    actingAsUser(makeUser());

    book($resource)->assertStatus(409);
});
