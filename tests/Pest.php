<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

require_once __DIR__.'/Support/fixtures.php';

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in(
    '../app/Modules/Availability/Tests/Integration',
    '../app/Modules/Booking/Tests/Integration/Api',
    '../app/Modules/Identity/Tests/Integration',
);

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Contract');

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in(
    '../app/Modules/Catalog/Tests/Integration',
    '../app/Modules/Notification/Tests/Integration',
    '../app/Modules/Reporting/Tests/Integration',
    '../app/Modules/Review/Tests/Integration',
    '../app/Modules/Transport/Tests/Integration',
);
