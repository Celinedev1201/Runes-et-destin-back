<?php

require_once __DIR__ . '/../controllers/DrawController.php';

Flight::route(
    'POST /draws/nornes',
    ['DrawController', 'nornes']
);

Flight::route(
    'POST /draws/odin',
    ['DrawController', 'odin']
);