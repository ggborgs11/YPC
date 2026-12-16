<?php
declare(strict_types=1);

/*
 * Copy to config.php and keep config.php out of Git.
 * Use a dedicated database/user for YPC identity. Do not point this at either app database.
 */
return [
    'db' => [
        'host' => 'localhost',
        'name' => 'ypc_identity',
        'user' => 'ypc_identity_user',
        'pass' => 'CHANGE_THIS_DATABASE_PASSWORD',
        'charset' => 'utf8mb4',
    ],
    'app_url' => 'https://portal.example.com',
    'timezone' => 'Asia/Manila',
    'session_name' => 'YPCSESSID',
    'session_secure' => true,
    'setup_link_minutes' => 30,
    'sso_code_seconds' => 60,
    // Set the real HTTPS application URLs after deployment.
    'apps' => [
        'carpass' => 'https://carpass.example.com',
        'mis' => 'https://mis.example.com',
    ],
    // Set to true only after HTTPS is active.
    'https_required' => true,
];
