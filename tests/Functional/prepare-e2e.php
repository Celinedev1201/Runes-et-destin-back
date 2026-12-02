<?php
declare(strict_types=1);

require __DIR__ . '/../../vendor/autoload.php';
Dotenv\Dotenv::createImmutable(dirname(__DIR__, 2))->load();
require __DIR__ . '/../../src/config/database.php';

$database = getDatabase();
if (($_ENV['APP_ENV'] ?? '') !== 'testing'
    || ($_ENV['DB_NAME'] ?? '') !== 'runes_destins_test'
    || $database->query('SELECT DATABASE()')->fetchColumn() !== 'runes_destins_test') {
    throw new RuntimeException('Préparation E2E refusée hors de la base de test.');
}

foreach (['positions', 'results', 'password_resets', 'account_deletions', 'users'] as $table) {
    $database->exec('DELETE FROM ' . $table);
}
$database->exec("DELETE FROM runes WHERE nom LIKE 'AUTOTEST-%'");
$query = $database->prepare('INSERT INTO users (firstname,email,password,role,email_verified_at) VALUES (?,?,?,?,NOW())');
$hash = password_hash('TestLocal2026!', PASSWORD_DEFAULT);
foreach (['admin', 'membre', 'autre'] as $name) {
    $query->execute(['Test ' . $name, $name . '@example.test', $hash, $name === 'admin' ? 'admin' : 'member']);
}
$rateFile = sys_get_temp_dir() . '/runes-et-destin-rate-limits.json';
if (is_file($rateFile) && !unlink($rateFile)) {
    throw new RuntimeException('Réinitialisation du limiteur de test impossible.');
}
echo "Fixtures E2E recréées dans runes_destins_test.\n";
