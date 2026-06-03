<?php

require_once __DIR__ . '/../src/Config/cors.php';

require_once __DIR__ . '/../vendor/autoload.php';

require_once __DIR__ . '/../src/Routes/status.php';
require_once __DIR__ . '/../src/Routes/auth.php';

Flight::start();