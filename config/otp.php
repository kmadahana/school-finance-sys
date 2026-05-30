<?php

return [

    // How many digits the one-time code has.
    'length' => (int) env('OTP_LENGTH', 6),

    // How long a freshly issued code stays valid (minutes).
    'ttl_minutes' => (int) env('OTP_TTL_MINUTES', 10),

    // Wrong-code guesses allowed before the code is invalidated.
    'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 5),

    // Rate limit on "send code": max sends per email within the decay window.
    'max_sends' => (int) env('OTP_MAX_SENDS', 3),
    'send_decay_minutes' => (int) env('OTP_SEND_DECAY_MINUTES', 15),

];
