<?php

return [
    'title' => 'Security',

    // Errors
    'errors' => [
        'anomaly_detected' => 'Suspicious activity detected. Your action has been flagged for review. Reason: :reason',
        'ip_blocked' => 'Your IP has been temporarily blocked due to suspicious activity.',
        'rate_limit_exceeded' => 'Too many requests. Please slow down.',
        'session_invalid' => 'Your session has expired. Please log in again.',
        'concurrent_sessions_exceeded' => 'You have too many active sessions. Please log out from other devices.',
    ],

    // Messages
    'messages' => [
        'anomaly_flagged' => 'Action flagged for security review.',
        'ip_unblocked' => 'Your IP has been unblocked.',
    ],
];
