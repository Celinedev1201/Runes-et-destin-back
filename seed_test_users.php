<?php

declare(strict_types=1);

/**
 * Comptes fictifs pour les tests locaux de Runes & Destin.
 *
 * Depuis la racine du back, apres le demarrage de Docker Compose :
 * docker compose exec -T api php < seed_test_users.php
 *
 * La commande peut etre relancee : seuls les deux comptes fictifs ci-dessous
 * sont crees ou reinitialises. Leurs identifiants existants sont conserves.
 * Mot de passe local commun : TestLocal2026!
 * Aucune notification ni aucun courriel n'est envoye.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Ce script est reserve a la ligne de commande.');
}

$database = null;

try {
    // getcwd() permet aussi l'execution du fichier via l'entree standard.
    $root = getcwd();

    if ($root === false) {
        throw new RuntimeException('Repertoire de travail introuvable.');
    }

    require_once $root . '/vendor/autoload.php';

    Dotenv\Dotenv::createImmutable($root)->load();

    if (!in_array($_ENV['APP_ENV'] ?? '', ['local', 'testing'], true)) {
        throw new RuntimeException('APP_ENV doit etre local ou testing.');
    }

    $allowedDatabases = ['runes_destins_dev', 'runes_destins_test'];

    if (!in_array($_ENV['DB_NAME'] ?? '', $allowedDatabases, true)) {
        throw new RuntimeException('Cette base ne peut pas recevoir les comptes fictifs.');
    }

    require_once $root . '/src/config/database.php';

    $database = getDatabase();
    $databaseName = $database->query('SELECT DATABASE()')->fetchColumn();

    if (!in_array($databaseName, $allowedDatabases, true)) {
        throw new RuntimeException('La base effectivement selectionnee n\'est pas autorisee.');
    }

    $fixtures = [
        ['firstname' => 'Admin Test', 'email' => 'admin@example.test', 'role' => 'admin'],
        ['firstname' => 'Membre Test', 'email' => 'membre@example.test', 'role' => 'member'],
    ];

    $password = 'TestLocal2026!';

    $upsert = $database->prepare(
        'INSERT INTO users (
            firstname, email, password, role, email_verified_at,
            email_verification_token, email_verification_expires_at
        ) VALUES (
            :firstname, :email, :password, :role, CURRENT_TIMESTAMP, NULL, NULL
        ) ON DUPLICATE KEY UPDATE
            firstname = VALUES(firstname),
            password = VALUES(password),
            role = VALUES(role),
            email_verified_at = VALUES(email_verified_at),
            email_verification_token = NULL,
            email_verification_expires_at = NULL'
    );

    $check = $database->prepare(
        'SELECT firstname, email, password, role, email_verified_at
         FROM users WHERE email = ?'
    );

    $database->beginTransaction();

    foreach ($fixtures as $fixture) {
        $upsert->execute([
            'firstname' => $fixture['firstname'],
            'email' => $fixture['email'],
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $fixture['role'],
        ]);

        $check->execute([$fixture['email']]);
        $user = $check->fetch(PDO::FETCH_ASSOC);

        if ($user === false
            || $user['firstname'] !== $fixture['firstname']
            || $user['role'] !== $fixture['role']
            || $user['email_verified_at'] === null
            || !password_verify($password, $user['password'])
        ) {
            throw new RuntimeException('Verification du compte fictif impossible.');
        }
    }

    $database->commit();

    echo '2 comptes fictifs prepares dans ' . $databaseName . '.', PHP_EOL;

    foreach ($fixtures as $fixture) {
        echo $fixture['email'] . ' : ' . $fixture['role'], PHP_EOL;
    }

    exit(0);
} catch (Throwable $exception) {
    if ($database instanceof PDO && $database->inTransaction()) {
        $database->rollBack();
    }

    fwrite(STDERR, 'Echec du seed : ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}
