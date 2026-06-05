<?php
require_once __DIR__ . '/../middlewares/JwtMiddleware.php';
require_once __DIR__ . '/../controllers/AuthController.php';

Flight::route('POST /api/register', [AuthController::class, 'register']);
Flight::route('POST /api/login', [AuthController::class, 'login']);

Flight::route('GET /api/protected-test', function () {
    $user = JwtMiddleware::authenticate();

    if (!$user) {
        return;
    }

    Flight::json([
        'success' => true,
        'message' => 'Route protégée accessible.',
        'user' => $user
    ]);
});

Flight::route('GET /api/admin-test', function () {
    $user = JwtMiddleware::admin();

    if (!$user) {
        return;
    }

    Flight::json([
        'success' => true,
        'message' => 'Route admin accessible.',
        'user' => $user
    ]);
});

Flight::route('GET /api/member-test', function () {
    $user = JwtMiddleware::member();

    if (!$user) {
        return;
    }

    Flight::json([
        'success' => true,
        'message' => 'Route membre accessible.',
        'user' => $user
    ]);
});