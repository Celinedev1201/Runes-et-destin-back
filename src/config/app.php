<?php

return [
    'app_env' => $_ENV['APP_ENV'] ?? 'local',
    'frontend_url' => $_ENV['FRONTEND_URL'] ?? '',
    'jwt_secret' => $_ENV['JWT_SECRET'] ?? ''
];