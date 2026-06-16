<?php

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
$dotenv->load();

require_once __DIR__ . '/../src/config/cors.php';

require_once __DIR__ . '/../src/routes/status.php';
require_once __DIR__ . '/../src/routes/auth.php';
require_once __DIR__ . '/../src/routes/runes.php';
require_once __DIR__ . '/../src/routes/dailyDrawRoutes.php';
require_once __DIR__ . '/../src/routes/draw.php';
require_once __DIR__ . '/../src/routes/memberResultRoutes.php';
require_once __DIR__ . '/../src/routes/adminResultRoutes.php';

Flight::start();