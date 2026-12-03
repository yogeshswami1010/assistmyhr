<?php

return [
    'api_token' => env('HELCIM_API_TOKEN'),
    'webhook_verifier_token' => env('HELCIM_WEBHOOK_VERIFIER_TOKEN'),
    'auto_renewal' => env('HELCIM_AUTO_RENEWAL', false),
];
