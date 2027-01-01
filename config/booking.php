<?php

return [
    // RG-03: an unanswered pending request expires after this delay, or at the slot start.
    'pending_hold_hours' => (int) env('BOOKING_PENDING_HOLD_HOURS', 24),

    // Bookings still to come that one e-mail address may hold without an account.
    'guest_active_limit' => (int) env('BOOKING_GUEST_ACTIVE_LIMIT', 3),
];
