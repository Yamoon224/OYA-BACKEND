<?php

return [
    // Spec section 9: mandatory for the backoffice. Only disable it on a development machine.
    'require_two_factor' => (bool) env('BACKOFFICE_REQUIRE_2FA', true),
    'backoffice_idle_minutes' => (int) env('BACKOFFICE_IDLE_MINUTES', 30),
];
