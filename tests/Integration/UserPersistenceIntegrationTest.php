<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\TestDox;
require_once __DIR__ . '/RunesIntegrationTestCase.php';

final class UserPersistenceIntegrationTest extends RunesIntegrationTestCase
{
    #[TestDox('Le changement de mot de passe remplace réellement le hash en base')]
    public function testPasswordReplacement(): void
    {
        $user = $this->createMember();
        $password = 'NouveauTest2026!';
        self::assertTrue(UserModel::updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT)));
        $updated = UserModel::findById((int) $user['id']);
        self::assertNotSame($password, $updated['password']);
        self::assertTrue(password_verify($password, $updated['password']));
        self::assertFalse(password_verify('TestLocal2026!', $updated['password']));
    }

    #[TestDox('Le rôle modifié est conservé et la liste des comptes ne divulgue pas les mots de passe')]
    public function testRoleAndPublicList(): void
    {
        $user = $this->createMember();
        self::assertTrue(UserModel::updateRole((int) $user['id'], 'admin'));
        self::assertSame('admin', UserModel::findById((int) $user['id'])['role']);
        $listed = array_values(array_filter(UserModel::findAll(), static fn ($row) => (int) $row['id'] === (int) $user['id']));
        self::assertCount(1, $listed);
        self::assertSame('admin', $listed[0]['role']);
        self::assertArrayNotHasKey('password', $listed[0]);
        self::assertArrayNotHasKey('email_verification_token', $listed[0]);
    }

    #[TestDox('Le nettoyage supprime seulement les comptes non vérifiés dont le délai a expiré')]
    public function testExpiredAccountCleanup(): void
    {
        $expired = $this->createMember(false);
        $fresh = $this->createMember(false);
        $verified = $this->createMember(true);
        $query = $this->database->prepare('UPDATE users SET email_verification_expires_at=DATE_SUB(NOW(), INTERVAL 1 DAY) WHERE id IN (?,?)');
        $query->execute([$expired['id'], $verified['id']]);
        UserModel::deleteExpiredUnverifiedUsers();
        self::assertNull(UserModel::findById((int) $expired['id']));
        self::assertNotNull(UserModel::findById((int) $fresh['id']));
        self::assertNotNull(UserModel::findById((int) $verified['id']));
    }

    #[TestDox('Une adresse contenant une tentative SQL ne retrouve aucun compte')]
    public function testEmailLookupUsesLiteralValue(): void
    {
        $this->createMember();
        self::assertNull(UserModel::findByEmail("' OR 1=1 -- "));
    }
}
