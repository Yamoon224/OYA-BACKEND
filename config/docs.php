<?php

return [
    // Swagger UI at /docs. Hidden in production unless explicitly enabled.
    'enabled' => (bool) env('API_DOCS_ENABLED', env('APP_ENV', 'production') !== 'production'),
];
