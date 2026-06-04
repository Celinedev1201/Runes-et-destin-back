<?php

require_once __DIR__ . '/../src/config/cors.php';

require_once __DIR__ . '/../vendor/autoload.php';

require_once __DIR__ . '/../src/routes/status.php';
require_once __DIR__ . '/../src/routes/auth.php';

Flight::start();