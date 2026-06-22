<?php

require_once __DIR__ . '/../middlewares/JwtMiddleware.php';
require_once __DIR__ . '/../controllers/AuthController.php';
require_once __DIR__ . '/../controllers/UserController.php';

Flight::route('POST /api/register', [AuthController::class, 'register']);
Flight::route('POST /api/login', [AuthController::class, 'login']);

Flight::route(
    'POST /api/forgot-password',
    [AuthController::class, 'forgotPassword']
);

Flight::route(
    'POST /api/reset-password',
    [AuthController::class, 'resetPassword']
);

Flight::route(
    'GET /api/verify-email/@token',
    [AuthController::class, 'verifyEmail']
);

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

Flight::route('PUT /api/member/password', function () {
    $user = JwtMiddleware::member();

    if (!$user) {
        return;
    }

    AuthController::changePassword($user);
});

Flight::route('POST /api/member/account/delete-request', function () {
    $user = JwtMiddleware::member();

    if (!$user) {
        return;
    }

    AuthController::requestAccountDeletion($user);
});

Flight::route(
    'GET /api/member/account/delete-confirm/@token',
    [AuthController::class, 'confirmAccountDeletion']
);

Flight::route('GET /api/admin/users', function () {
    if (!JwtMiddleware::admin()) {
        return;
    }

    UserController::index();
});

Flight::route('PUT /api/admin/users/@id/role', function ($id) {
    if (!JwtMiddleware::admin()) {
        return;
    }

    UserController::updateRole($id);
});

Flight::route('DELETE /api/admin/users/@id', function ($id) {
    if (!JwtMiddleware::admin()) {
        return;
    }

    UserController::delete($id);
});