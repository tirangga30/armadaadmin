<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Armada Distribution Backend API Base URL
    |--------------------------------------------------------------------------
    |
    | Production / Development NestJS backend URL
    |
    */
    'api_base_url' => env('ARMADA_API_BASE_URL', 'https://armada-api.prizftm.my.id/v1'),

    /*
    |--------------------------------------------------------------------------
    | Request Timeout (seconds)
    |--------------------------------------------------------------------------
    */
    'timeout' => env('ARMADA_API_TIMEOUT', 15),

    /*
    |--------------------------------------------------------------------------
    | Test Credentials (For Dev Auto-fill and Smoke Testing)
    |--------------------------------------------------------------------------
    */
    'test_admin' => [
        'username' => env('ARMADA_TEST_ADMIN_USER', 'admin'),
        'password' => env('ARMADA_TEST_ADMIN_PASS', 'AdminPass123!'),
    ],
];
