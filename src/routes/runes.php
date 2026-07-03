<?php

require_once __DIR__ . '/../middlewares/JwtMiddleware.php';
require_once __DIR__ . '/../controllers/RuneController.php';

Flight::route('GET /runes', ['RuneController', 'index']);

Flight::route('GET /admin/stats', function () {
	if (!JwtMiddleware::admin()) {
		return;
	}

	RuneController::stats();
});

Flight::route('GET /runes/@id', ['RuneController', 'show']);

Flight::route('POST /runes', function () {
	if (!JwtMiddleware::admin()) {
		return;
	}

	RuneController::create();
});

Flight::route('PUT /runes/@id', function ($id) {
	if (!JwtMiddleware::admin()) {
		return;
	}

	RuneController::update($id);
});

Flight::route('DELETE /runes/@id', function ($id) {
	if (!JwtMiddleware::admin()) {
		return;
	}

	RuneController::delete($id);
});

