<?php

return [
    // RG-03: an unanswered pending request expires after this delay, or at the slot start.
    'pending_hold_hours' => (int) env('BOOKING_PENDING_HOLD_HOURS', 24),
];
