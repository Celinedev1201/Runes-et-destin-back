<?php

require_once __DIR__ . '/../controllers/MemberResultController.php';
require_once __DIR__ . '/../middlewares/JwtMiddleware.php';

Flight::route('GET /api/member/results', function () {
    $user = JwtMiddleware::member();

    if (!$user) {
        return;
    }

    MemberResultController::index($user);
});

Flight::route('GET /api/member/results/@id/pdf', function ($id) {
    $user = JwtMiddleware::member();

    if (!$user) {
        return;
    }

    MemberResultController::pdf((int) $id, $user);
});

Flight::route('GET /api/member/results/@id', function ($id) {
    $user = JwtMiddleware::member();

    if (!$user) {
        return;
    }

    MemberResultController::show((int) $id, $user);
});

Flight::route('DELETE /api/member/results/@id', function ($id) {
    $user = JwtMiddleware::member();

    if (!$user) {
        return;
    }

    MemberResultController::delete((int) $id, $user);
});