<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/models/UserModel.php';
require_once __DIR__ . '/../../src/models/DrawModel.php';
require_once __DIR__ . '/../../src/models/MemberResultModel.php';

/** Base commune : contrôle de la connexion réelle et annulation des écritures. */
abstract class RunesIntegrationTestCase extends TestCase
{
    protected PDO $database;

    protected function setUp(): void
    {
        if (($_ENV['APP_ENV'] ?? '') !== 'testing'
            || ($_ENV['DB_NAME'] ?? '') !== 'runes_destins_test') {
            throw new RuntimeException('Les tests nécessitent APP_ENV=testing et DB_NAME=runes_destins_test.');
        }

        $this->database = getDatabase();
        // On vérifie aussi la base réellement sélectionnée par PDO.
        self::assertSame('runes_destins_test', $this->database->query('SELECT DATABASE()')->fetchColumn());
        self::assertFalse($this->database->inTransaction(), 'Une transaction précédente est restée ouverte.');
        $this->database->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (isset($this->database) && $this->database->inTransaction()) {
            $this->database->rollBack();
        }
    }

    /** Prépare un compte fictif ; aucun e-mail n'est envoyé. */
    protected function createMember(bool $verified = true): array
    {
        $email = 'integration-' . bin2hex(random_bytes(8)) . '@example.test';
        $query = $this->database->prepare(
            'INSERT INTO users (firstname,email,password,role,email_verified_at,email_verification_token,email_verification_expires_at)
             VALUES (?,?,?,?,?,?,DATE_ADD(NOW(), INTERVAL 1 DAY))'
        );
        $query->execute([
            'Élodie Test', $email, password_hash('TestLocal2026!', PASSWORD_DEFAULT), 'member',
            $verified ? date('Y-m-d H:i:s') : null, $verified ? null : bin2hex(random_bytes(32)),
        ]);
        return UserModel::findById((int) $this->database->lastInsertId());
    }

    protected function createMemberResult(int $userId, string $question = 'Question de test'): int
    {
        $draw = DrawModel::findDrawByName('Tirage des Nornes');
        $category = DrawModel::findCategoryByName('generale');
        self::assertNotNull($draw);
        self::assertNotNull($category);
        // Même chemin de création que DrawController dans le parcours HTTP actuel.
        return DrawModel::createResult($userId, (int) $draw['id'], (int) $category['id'], $question);
    }

    protected function firstRuneId(): int
    {
        return (int) $this->database->query('SELECT id FROM runes ORDER BY id LIMIT 1')->fetchColumn();
    }
}
