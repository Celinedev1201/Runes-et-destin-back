<?php

require_once __DIR__ . '/../Controllers/AuthController.php';

Flight::route('POST /api/register', [AuthController::class, 'register']);

Flight::route('POST /api/login', [AuthController::class, 'login']);