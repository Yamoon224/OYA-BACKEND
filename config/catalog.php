<?php

return [
    // Disk of config/filesystems.php where the photos are written.
    'photo_disk' => 'public',
    // A review can only be written after a past booking of the resource.
    'reviews_require_stay' => (bool) env('REVIEWS_REQUIRE_STAY', true),
];
