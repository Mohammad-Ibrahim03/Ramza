<?php

return [
    'key' => env('ROLE_SIGNING_KEY'),
    'admin_web_mfa' => env('ADMIN_WEB_MFA_REQUIRED', true),
    'support_mfa' => env('APP_ENV') !== 'local' || env('SUPPORT_MFA_REQUIRED', true),
];
