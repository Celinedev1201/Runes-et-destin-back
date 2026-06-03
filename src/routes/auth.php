<?php

require_once __DIR__ . '/../controllers/AuthController.php';

Flight::route('POST /api/register', [AuthController::class, 'register']);
Flight::route('POST /api/login', [AuthController::class, 'login']);