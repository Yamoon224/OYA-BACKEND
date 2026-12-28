<?php

return [
    // "public" locally; point it to an S3 compatible disk in production.
    'photo_disk' => env('CATALOG_PHOTO_DISK', 'public'),
];
