<?php

require_once __DIR__ . '/app.php';

function getJwtSecret(): string
{
    $config = require __DIR__ . '/app.php';
    $secret = trim($config['jwt_secret'] ?? '');

    if ($secret === '') {
        throw new RuntimeException('JWT secret missing.');
    }

    if (($config['app_env'] ?? 'local') === 'production' && !preg_match('/\A[0-9a-f]{64,}\z/i', $secret)) {
        throw new RuntimeException('JWT_SECRET must be a hexadecimal string of at least 64 characters in production.');
    }

    return $secret;
}