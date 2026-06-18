<?php

require_once __DIR__ . '/../middlewares/JwtMiddleware.php';
require_once __DIR__ . '/../controllers/AdminResultController.php';

Flight::route('GET /api/admin/results', function () {
    if (!JwtMiddleware::admin()) {
        return;
    }

    AdminResultController::index();
});

Flight::route('GET /api/admin/results/@id/pdf', function ($id) {
    if (!JwtMiddleware::admin()) {
        return;
    }

    AdminResultController::pdf((int) $id);
});

Flight::route('GET /api/admin/results/@id', function ($id) {
    if (!JwtMiddleware::admin()) {
        return;
    }

    AdminResultController::show($id);
});

Flight::route('DELETE /api/admin/results/@id', function ($id) {
    if (!JwtMiddleware::admin()) {
        return;
    }

    AdminResultController::delete($id);
});