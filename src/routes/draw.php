<?php

require_once __DIR__ . '/../controllers/DrawController.php';

Flight::route(
    'POST /draws/nornes',
    ['DrawController', 'nornes']
);