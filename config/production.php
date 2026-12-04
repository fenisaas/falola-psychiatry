<?php

return [
    'owner' => [
        'enabled' => env('PRODUCTION_OWNER_BOOTSTRAP', false),
        'name' => env('PRODUCTION_OWNER_NAME'),
        'email' => env('PRODUCTION_OWNER_EMAIL'),
    ],
];
