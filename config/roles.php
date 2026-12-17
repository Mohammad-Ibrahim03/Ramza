<?php

return [
    'key' => env('ROLE_SIGNING_KEY'),
    'support_mfa' => env('APP_ENV') !== 'local' || env('SUPPORT_MFA_REQUIRED', true),
];
