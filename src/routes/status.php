<?php

require_once __DIR__ . '/../controllers/StatusController.php';

Flight::route('GET /', [StatusController::class, 'home']);

Flight::route('GET /api/status', [StatusController::class, 'status']);