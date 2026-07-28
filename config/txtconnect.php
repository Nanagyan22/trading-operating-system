<?php

// config/txtconnect.php

return [
    /*
    |--------------------------------------------------------------------------
    | TxtConnect SMS API Configuration
    |--------------------------------------------------------------------------
    | Never hardcode secrets. All values come from .env
    */

    'api_key'    => env('TXTCONNECT_API_KEY'),
    'api_secret' => env('TXTCONNECT_API_SECRET'),
    'sender_id'  => env('TXTCONNECT_SENDER_ID', 'TOS'),
    'base_url'   => env('TXTCONNECT_BASE_URL', 'https://api.txtconnect.net/dev/api/sms/send'),
];

