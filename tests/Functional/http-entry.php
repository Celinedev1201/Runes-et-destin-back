<?php
declare(strict_types=1);

// Point d'entrée du seul serveur fonctionnel. Les routes restent celles de l'application.
$root = dirname(__DIR__, 2);
require_once $root . '/vendor/autoload.php';
Dotenv\Dotenv::createImmutable($root)->load();
require_once $root . '/src/config/database.php';
if (($_ENV['APP_ENV'] ?? '') !== 'testing'
    || ($_ENV['DB_NAME'] ?? '') !== 'runes_destins_test'
    || getDatabase()->query('SELECT DATABASE()')->fetchColumn() !== 'runes_destins_test') {
    http_response_code(503);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Configuration du serveur de test refusée.']);
    return;
}
header('X-Runes-Test-Environment: runes_destins_test');
require $root . '/public/index.php';
