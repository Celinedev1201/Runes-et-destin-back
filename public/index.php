<?php

try {
	require_once __DIR__ . '/../vendor/autoload.php';

	$dotenv = Dotenv\Dotenv::createImmutable(dirname(__DIR__));
	$dotenv->load();

	$appConfig = require __DIR__ . '/../src/config/app.php';

	require_once __DIR__ . '/../src/config/cors.php';

	$isProduction = ($appConfig['app_env'] ?? 'local') === 'production';

	$isHttpsRequest = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
		|| (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

	Flight::set('flight.debug', !$isProduction);
	Flight::set('flight.log_errors', true);

	if ($isProduction && !$isHttpsRequest) {
		Flight::json([
			'success' => false,
			'message' => 'HTTPS requis.'
		], 403);

		exit;
	}

	require_once __DIR__ . '/../src/routes/status.php';
	require_once __DIR__ . '/../src/routes/auth.php';
	require_once __DIR__ . '/../src/routes/runes.php';
	require_once __DIR__ . '/../src/routes/dailyDrawRoutes.php';
	require_once __DIR__ . '/../src/routes/draw.php';
	require_once __DIR__ . '/../src/routes/memberResultRoutes.php';
	require_once __DIR__ . '/../src/routes/adminResultRoutes.php';

	Flight::start();
} catch (Throwable $exception) {
	error_log($exception->getMessage() . "\n" . $exception->getTraceAsString());

	if (!headers_sent()) {
		header('Content-Type: application/json; charset=utf-8');
		http_response_code(500);
	}

	echo json_encode([
		'success' => false,
		'message' => 'Une erreur inattendue est survenue.'
	]);
}