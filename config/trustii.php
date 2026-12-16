<?php

return [
    'tenant' => env('TRUSTII_TENANT_ID'),
    'users' => array_map('trim', explode(',', (string) env('TRUSTII_USER_IDS'))),
    'url' => env('TRUSTII_HR_BASE_URL'),
    'token' => env('TRUSTII_TOKEN'),
    'package' => env('TRUSTII_PACKAGE_ID'),
    'language' => env('TRUSTII_LANGUAGE', 'EN'),
];
