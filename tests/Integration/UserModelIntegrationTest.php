<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/models/UserModel.php';

final class UserModelIntegrationTest extends TestCase
{
    private PDO $database;

    protected function setUp(): void
    {
        $this->database = getDatabase();
        $this->database->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->database->inTransaction()) {
            $this->database->rollBack();
        }
    }

    #[TestDox('Crée puis retrouve un membre dans la base de test')]
    public function testCreateAndFindUserByEmail(): void
    {
        $email = 'integration-'
            . bin2hex(random_bytes(6))
            . '@example.test';

        $passwordHash = password_hash(
            'MotDePasse1!',
            PASSWORD_DEFAULT
        );

        $token = bin2hex(random_bytes(16));

        $expiresAt = date(
            'Y-m-d H:i:s',
            time() + 3600
        );

        $created = UserModel::create(
            'Integration',
            $email,
            $passwordHash,
            $token,
            $expiresAt
        );

        $user = UserModel::findByEmail($email);

        $this->assertTrue($created);
        $this->assertNotNull($user);
        $this->assertSame('Integration', $user['firstname']);
        $this->assertSame($email, $user['email']);
        $this->assertSame('member', $user['role']);
        $this->assertTrue(
            password_verify('MotDePasse1!', $user['password'])
        );
    }

    #[TestDox("Valide l'adresse e-mail d'un membre dans la base de test")]
public function testVerifyUserEmail(): void
{
    $email = 'verification-'
        . bin2hex(random_bytes(6))
        . '@example.test';

    UserModel::create(
        'Verification',
        $email,
        password_hash('MotDePasse1!', PASSWORD_DEFAULT),
        bin2hex(random_bytes(16)),
        date('Y-m-d H:i:s', time() + 3600)
    );

    $userBeforeVerification = UserModel::findByEmail($email);

    $this->assertNotNull($userBeforeVerification);
    $this->assertNull(
        $userBeforeVerification['email_verified_at']
    );

    $verified = UserModel::verifyEmail(
        (int) $userBeforeVerification['id']
    );

    $userAfterVerification = UserModel::findByEmail($email);

    $this->assertTrue($verified);
    $this->assertNotNull($userAfterVerification);
    $this->assertNotNull(
        $userAfterVerification['email_verified_at']
    );
    $this->assertNull(
        $userAfterVerification['email_verification_token']
    );
    $this->assertNull(
        $userAfterVerification['email_verification_expires_at']
    );
}
#[TestDox("Ne trouve aucun membre pour une adresse e-mail inconnue")]
public function testUnknownEmailReturnsNull(): void
{
    $unknownEmail = 'inconnu-'
        . bin2hex(random_bytes(6))
        . '@example.test';

    $user = UserModel::findByEmail($unknownEmail);

    $this->assertNull($user);
}
}