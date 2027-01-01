<?php

use App\Modules\Audit\AuditServiceProvider;
use App\Modules\Availability\AvailabilityServiceProvider;
use App\Modules\Booking\BookingServiceProvider;
use App\Modules\Catalog\CatalogServiceProvider;
use App\Modules\Identity\IdentityServiceProvider;
use App\Modules\Notification\NotificationServiceProvider;
use App\Modules\Reporting\ReportingServiceProvider;
use App\Modules\Review\ReviewServiceProvider;
use App\Modules\Transport\TransportServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    IdentityServiceProvider::class,
    CatalogServiceProvider::class,
    AvailabilityServiceProvider::class,
    BookingServiceProvider::class,
    AuditServiceProvider::class,
    NotificationServiceProvider::class,
    ReportingServiceProvider::class,
    ReviewServiceProvider::class,
    TransportServiceProvider::class,
];
