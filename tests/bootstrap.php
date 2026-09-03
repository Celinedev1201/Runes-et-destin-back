<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(
    dirname(__DIR__),
    '.env.testing'
);

$dotenv->load();

if (($_ENV['APP_ENV'] ?? null) !== 'testing') {
    throw new RuntimeException(
        'Sécurité : APP_ENV doit être égal à testing.'
    );
}

if (($_ENV['DB_NAME'] ?? null) !== 'runes_destins_test') {
    throw new RuntimeException(
        'Sécurité : les tests ne peuvent utiliser que runes_destins_test.'
    );
}