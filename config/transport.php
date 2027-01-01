<?php

return [
    // 'log' only writes the call in the logs. 'twilio' places a real, paid voice call.
    'call_driver' => env('TRANSPORT_CALL_DRIVER', 'log'),

    'twilio' => [
        'sid' => env('TWILIO_SID'),
        'token' => env('TWILIO_TOKEN'),
        'from' => env('TWILIO_FROM'),
    ],

    // Minutes a driver has to answer before the request lapses and the taxi is free again.
    'answer_minutes' => (int) env('TRANSPORT_ANSWER_MINUTES', 5),

    // A position shared longer ago than this is no longer trusted: the base position is used.
    'live_position_minutes' => (int) env('TRANSPORT_LIVE_MINUTES', 10),

    'radius_km' => (int) env('TRANSPORT_RADIUS_KM', 30),
];
