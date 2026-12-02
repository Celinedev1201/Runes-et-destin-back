<?php
declare(strict_types=1);

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
require_once __DIR__ . '/RunesApiTestCase.php';

final class AuthenticationFunctionalTest extends RunesApiTestCase
{
    public static function actors(): iterable { yield ['member']; yield ['admin']; }

    #[DataProvider('actors')]
    #[TestDox('La connexion renvoie un JWT valide pour le bon compte, sans mot de passe')]
    public function testLogin(string $actor): void
    {
        $data = $this->expectStatus($this->call('POST', '/api/login', ['email' => $this->users[$actor]['email'], 'password' => self::PASSWORD]), 200);
        self::assertTrue($data['success']);
        self::assertArrayNotHasKey('password', $data['user']);
        $claims = JWT::decode($data['token'], new Key(getJwtSecret(), 'HS256'));
        self::assertSame($this->users[$actor]['id'], (int) $claims->id);
        self::assertSame($actor, $claims->role);
        self::assertSame(3600, $claims->exp - $claims->iat);
    }

    public static function invalidLogins(): iterable
    {
        yield 'sans email' => ['', self::PASSWORD, 400];
        yield 'email invalide' => ['invalid', self::PASSWORD, 400];
        yield 'sans mot de passe' => ['membre@example.test', '', 400];
        yield 'mot de passe erroné' => ['membre@example.test', 'wrong-password', 401];
        yield 'compte inconnu' => ['absent@example.test', self::PASSWORD, 401];
        yield 'email non vérifié' => ['nonverifie@example.test', self::PASSWORD, 403];
    }

    #[DataProvider('invalidLogins')]
    #[TestDox('Les données de connexion invalides sont refusées sans délivrer de jeton')]
    public function testInvalidLogin(string $email, string $password, int $status): void
    {
        $data = $this->expectStatus($this->call('POST', '/api/login', compact('email', 'password')), $status);
        self::assertFalse($data['success']); self::assertArrayNotHasKey('token', $data);
    }

    #[TestDox('La sixième tentative de connexion dans la fenêtre est limitée à 429')]
    public function testLoginRateLimit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->expectStatus($this->call('POST', '/api/login', ['email' => 'absent@example.test', 'password' => 'wrong']), 401);
        }
        self::assertFalse($this->expectStatus($this->call('POST', '/api/login', ['email' => 'absent@example.test', 'password' => 'wrong']), 429)['success']);
    }

    public static function invalidRegistrations(): iterable
    {
        yield 'prénom absent' => ['', 'nouveau@example.test', self::PASSWORD];
        yield 'prénom trop court' => ['A', 'nouveau@example.test', self::PASSWORD];
        yield 'email invalide' => ['Nouveau', 'invalid', self::PASSWORD];
        yield 'mot de passe faible' => ['Nouveau', 'nouveau@example.test', 'short'];
    }

    #[DataProvider('invalidRegistrations')]
    #[TestDox('Une inscription invalide ne crée pas de compte et n’envoie pas d’e-mail')]
    public function testInvalidRegistration(string $firstname, string $email, string $password): void
    {
        self::assertFalse($this->expectStatus($this->call('POST', '/api/register', compact('firstname', 'email', 'password')), 400)['success']);
        self::assertSame(4, (int) $this->database->query('SELECT COUNT(*) FROM users')->fetchColumn());
        self::assertCount(0, $this->mails());
    }

    #[TestDox('Une inscription avec un e-mail déjà utilisé est refusée à 409')]
    public function testDuplicateRegistration(): void
    {
        self::assertFalse($this->expectStatus($this->call('POST', '/api/register', ['firstname' => 'Nouveau', 'email' => 'membre@example.test', 'password' => self::PASSWORD]), 409)['success']);
        self::assertCount(0, $this->mails());
    }

    #[TestDox('Inscription, e-mail capturé, vérification et connexion fonctionnent de bout en bout')]
    public function testRegistrationVerificationAndLogin(): void
    {
        $email = 'nouveau@example.test';
        self::assertTrue($this->expectStatus($this->call('POST', '/api/register', ['firstname' => '<script>Test</script>', 'email' => $email, 'password' => self::PASSWORD]), 200)['success']);
        $mails = $this->mails(); self::assertCount(1, $mails);
        self::assertSame($email, $mails[0]['to'][0]['email']);
        self::assertStringNotContainsString('<script>', $mails[0]['htmlContent']);
        $this->expectStatus($this->call('POST', '/api/login', ['email' => $email, 'password' => self::PASSWORD]), 403);
        $token = $this->mailToken('/verification-email/');
        self::assertTrue($this->expectStatus($this->call('GET', '/api/verify-email/' . $token), 200)['success']);
        $this->expectStatus($this->call('GET', '/api/verify-email/' . $token), 404);
        self::assertTrue($this->expectStatus($this->call('POST', '/api/login', ['email' => $email, 'password' => self::PASSWORD]), 200)['success']);
    }

    #[TestDox('Un lien de vérification expiré est refusé et le compte non vérifié supprimé')]
    public function testExpiredVerification(): void
    {
        $this->database->exec("UPDATE users SET email_verification_expires_at=DATE_SUB(NOW(),INTERVAL 1 DAY) WHERE email='nonverifie@example.test'");
        $this->expectStatus($this->call('GET', '/api/verify-email/verification-token-test'), 410);
        self::assertSame(0, (int) $this->database->query("SELECT COUNT(*) FROM users WHERE email='nonverifie@example.test'")->fetchColumn());
    }

    #[TestDox('Un lien de vérification inconnu est refusé')]
    public function testUnknownVerification(): void
    {
        $this->expectStatus($this->call('GET', '/api/verify-email/unknown-token'), 404);
    }

    #[TestDox('Une panne du prestataire e-mail signale le compte créé mais non encore vérifié')]
    public function testVerificationMailFailure(): void
    {
        $this->expectStatus($this->call('POST', '/__test/failure', ['status' => 500], null, [], $this->mail), 200);
        $data = $this->expectStatus($this->call('POST', '/api/register', ['firstname' => 'Nouveau', 'email' => 'nouveau@example.test', 'password' => self::PASSWORD]), 500);
        self::assertFalse($data['success']);
        self::assertSame(1, (int) $this->database->query("SELECT COUNT(*) FROM users WHERE email='nouveau@example.test' AND email_verified_at IS NULL")->fetchColumn());
        self::assertCount(0, $this->mails());
    }
}
