<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
require_once __DIR__ . '/RunesIntegrationTestCase.php';
require_once __DIR__ . '/../../src/models/PasswordResetModel.php';
require_once __DIR__ . '/../../src/models/AccountDeletionModel.php';

final class TokenPersistenceIntegrationTest extends RunesIntegrationTestCase
{
    public static function tokenModels(): iterable
    {
        yield 'réinitialisation du mot de passe' => [PasswordResetModel::class, 'password_resets', 3600];
        yield 'suppression du compte' => [AccountDeletionModel::class, 'account_deletions', 86400];
    }

    #[DataProvider('tokenModels')]
    #[TestDox('Une nouvelle demande remplace le précédent jeton du même utilisateur')]
    public function testLatestTokenReplacesPrevious(string $model, string $table, int $ttl): void
    {
        $user = $this->createMember();
        $model::create((int) $user['id'], password_hash('ancien-token', PASSWORD_DEFAULT));
        $model::create((int) $user['id'], password_hash('nouveau-token', PASSWORD_DEFAULT));
        $query = $this->database->prepare('SELECT * FROM ' . $table . ' WHERE user_id=?');
        $query->execute([$user['id']]);
        $rows = $query->fetchAll();
        self::assertCount(1, $rows);
        self::assertNotSame('nouveau-token', $rows[0]['token']);
        self::assertTrue(password_verify('nouveau-token', $rows[0]['token']));
        self::assertFalse(password_verify('ancien-token', $rows[0]['token']));
    }

    #[DataProvider('tokenModels')]
    #[TestDox('Les jetons ont la durée prévue et disparaissent des demandes valides après expiration')]
    public function testExpiry(string $model, string $table, int $ttl): void
    {
        $user = $this->createMember();
        $model::create((int) $user['id'], password_hash('token-test', PASSWORD_DEFAULT));
        $query = $this->database->prepare('SELECT id,TIMESTAMPDIFF(SECOND,NOW(),expires_at) AS remaining FROM ' . $table . ' WHERE user_id=?');
        $query->execute([$user['id']]); $row = $query->fetch();
        self::assertGreaterThan($ttl - 60, (int) $row['remaining']);
        self::assertLessThanOrEqual($ttl, (int) $row['remaining']);
        self::assertContains((int) $row['id'], array_map('intval', array_column($model::findValidTokens(), 'id')));
        $query = $this->database->prepare('UPDATE ' . $table . ' SET expires_at=DATE_SUB(NOW(), INTERVAL 1 SECOND) WHERE id=?');
        $query->execute([$row['id']]);
        self::assertNotContains((int) $row['id'], array_map('intval', array_column($model::findValidTokens(), 'id')));
    }

    #[DataProvider('tokenModels')]
    #[TestDox('La suppression des jetons est limitée à leur propriétaire')]
    public function testDeleteByUserPreservesOtherTokens(string $model, string $table, int $ttl): void
    {
        $owner = $this->createMember(); $other = $this->createMember();
        $model::create((int) $owner['id'], password_hash('owner-token', PASSWORD_DEFAULT));
        $model::create((int) $other['id'], password_hash('other-token', PASSWORD_DEFAULT));
        $model::deleteByUserId((int) $owner['id']);
        $userIds = array_map('intval', array_column($model::findValidTokens(), 'user_id'));
        self::assertNotContains((int) $owner['id'], $userIds);
        self::assertContains((int) $other['id'], $userIds);
    }

    #[DataProvider('tokenModels')]
    #[TestDox('La suppression du compte supprime aussi ses jetons par clé étrangère')]
    public function testUserDeletionCascadesToTokens(string $model, string $table, int $ttl): void
    {
        $user = $this->createMember();
        $model::create((int) $user['id'], password_hash('token-test', PASSWORD_DEFAULT));
        self::assertTrue(UserModel::deleteById((int) $user['id']));
        $query = $this->database->prepare('SELECT COUNT(*) FROM ' . $table . ' WHERE user_id=?');
        $query->execute([$user['id']]);
        self::assertSame(0, (int) $query->fetchColumn());
    }
}
