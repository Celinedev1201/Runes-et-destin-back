<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
require_once __DIR__ . '/RunesApiTestCase.php';

final class AccountLifecycleFunctionalTest extends RunesApiTestCase
{
    #[TestDox('Mot de passe oublié : e-mail capturé, jeton haché, nouveau mot de passe et usage unique')]
    public function testPasswordResetEndToEnd(): void
    {
        $this->expectStatus($this->call('POST', '/api/forgot-password', ['email' => 'membre@example.test']), 200);
        $token = $this->mailToken('/reset-password/');
        $hash = $this->database->query('SELECT token FROM password_resets LIMIT 1')->fetchColumn();
        self::assertNotSame($token, $hash); self::assertTrue(password_verify($token, $hash));
        $payload = ['token' => $token, 'password' => 'NouveauTest2026!', 'password_confirmation' => 'NouveauTest2026!'];
        self::assertTrue($this->expectStatus($this->call('POST', '/api/reset-password', $payload), 200)['success']);
        $this->expectStatus($this->call('POST', '/api/reset-password', $payload), 400);
        $this->expectStatus($this->call('POST', '/api/login', ['email' => 'membre@example.test', 'password' => self::PASSWORD]), 401);
        $this->expectStatus($this->call('POST', '/api/login', ['email' => 'membre@example.test', 'password' => 'NouveauTest2026!']), 200);
        self::assertSame(0, (int) $this->database->query('SELECT COUNT(*) FROM password_resets')->fetchColumn());
    }

    #[TestDox('La demande de réinitialisation ne révèle pas si l’adresse existe')]
    public function testPasswordResetDoesNotEnumerateAccounts(): void
    {
        $known = $this->expectStatus($this->call('POST', '/api/forgot-password', ['email' => 'membre@example.test']), 200);
        $unknown = $this->expectStatus($this->call('POST', '/api/forgot-password', ['email' => 'absent@example.test']), 200);
        self::assertSame($known, $unknown); self::assertCount(1, $this->mails());
    }

    public static function invalidEmails(): iterable { yield ['']; yield ['invalid']; }

    #[DataProvider('invalidEmails')]
    #[TestDox('Une demande de réinitialisation avec une adresse invalide est refusée')]
    public function testInvalidForgotPasswordEmail(string $email): void
    {
        $this->expectStatus($this->call('POST', '/api/forgot-password', compact('email')), 400);
        self::assertCount(0, $this->mails());
    }

    public static function invalidResets(): iterable
    {
        yield 'sans jeton' => ['', 'NouveauTest2026!', 'NouveauTest2026!'];
        yield 'mot de passe faible' => ['unknown', 'short', 'short'];
        yield 'confirmation différente' => ['unknown', 'NouveauTest2026!', 'Different2026!'];
        yield 'jeton inconnu' => ['unknown', 'NouveauTest2026!', 'NouveauTest2026!'];
    }

    #[DataProvider('invalidResets')]
    #[TestDox('Une réinitialisation invalide ne modifie pas le mot de passe')]
    public function testInvalidReset(string $token, string $password, string $confirmation): void
    {
        $this->expectStatus($this->call('POST', '/api/reset-password', ['token' => $token, 'password' => $password, 'password_confirmation' => $confirmation]), 400);
        self::assertTrue(password_verify(self::PASSWORD, $this->database->query("SELECT password FROM users WHERE email='membre@example.test'")->fetchColumn()));
    }

    #[TestDox('Un jeton de réinitialisation expiré est refusé')]
    public function testExpiredReset(): void
    {
        $this->expectStatus($this->call('POST', '/api/forgot-password', ['email' => 'membre@example.test']), 200);
        $token = $this->mailToken('/reset-password/');
        $this->database->exec('UPDATE password_resets SET expires_at=DATE_SUB(NOW(),INTERVAL 1 SECOND)');
        $this->expectStatus($this->call('POST', '/api/reset-password', ['token' => $token, 'password' => 'NouveauTest2026!', 'password_confirmation' => 'NouveauTest2026!']), 400);
    }

    #[TestDox('La réinitialisation refuse de réutiliser le mot de passe actuel')]
    public function testResetRejectsCurrentPassword(): void
    {
        $this->expectStatus($this->call('POST', '/api/forgot-password', ['email' => 'membre@example.test']), 200);
        $token = $this->mailToken('/reset-password/');
        $this->expectStatus($this->call('POST', '/api/reset-password', ['token' => $token, 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD]), 400);
    }

    #[TestDox('Le changement connecté remplace le mot de passe et permet une nouvelle connexion')]
    public function testAuthenticatedPasswordChange(): void
    {
        $body = $this->expectStatus($this->call('PUT', '/api/member/password', ['currentPassword' => self::PASSWORD, 'newPassword' => 'NouveauTest2026!', 'confirmPassword' => 'NouveauTest2026!'], $this->token()), 200);
        self::assertTrue($body['success']);
        $this->expectStatus($this->call('POST', '/api/login', ['email' => 'membre@example.test', 'password' => self::PASSWORD]), 401);
        $this->expectStatus($this->call('POST', '/api/login', ['email' => 'membre@example.test', 'password' => 'NouveauTest2026!']), 200);
    }

    public static function invalidChanges(): iterable
    {
        yield 'ancien incorrect' => ['wrong', 'NouveauTest2026!', 'NouveauTest2026!'];
        yield 'confirmation différente' => [self::PASSWORD, 'NouveauTest2026!', 'Different2026!'];
        yield 'mot de passe identique' => [self::PASSWORD, self::PASSWORD, self::PASSWORD];
        yield 'nouveau trop faible' => [self::PASSWORD, 'short', 'short'];
    }

    #[DataProvider('invalidChanges')]
    #[TestDox('Un changement de mot de passe invalide est refusé')]
    public function testInvalidChange(string $current, string $next, string $confirmation): void
    {
        $this->expectStatus($this->call('PUT', '/api/member/password', ['currentPassword' => $current, 'newPassword' => $next, 'confirmPassword' => $confirmation], $this->token()), 400);
        self::assertTrue(password_verify(self::PASSWORD, $this->database->query("SELECT password FROM users WHERE email='membre@example.test'")->fetchColumn()));
    }

    #[TestDox('La confirmation de suppression retire le compte, ses tirages et ses jetons')]
    public function testAccountDeletionEndToEnd(): void
    {
        $this->makeDraw();
        $this->expectStatus($this->call('POST', '/api/member/account/delete-request', [], $this->token()), 200);
        $token = $this->mailToken('/confirmation-suppression-compte/');
        $hash = $this->database->query('SELECT token FROM account_deletions LIMIT 1')->fetchColumn();
        self::assertTrue(password_verify($token, $hash));
        self::assertTrue($this->expectStatus($this->call('GET', '/api/member/account/delete-confirm/' . $token), 200)['success']);
        self::assertSame(0, (int) $this->database->query("SELECT COUNT(*) FROM users WHERE email='membre@example.test'")->fetchColumn());
        self::assertSame(0, (int) $this->database->query('SELECT COUNT(*) FROM results')->fetchColumn());
        self::assertSame(0, (int) $this->database->query('SELECT COUNT(*) FROM positions')->fetchColumn());
        self::assertSame(0, (int) $this->database->query('SELECT COUNT(*) FROM account_deletions')->fetchColumn());
        $this->expectStatus($this->call('GET', '/api/member/results', null, $this->token()), 401);
        $this->expectStatus($this->call('GET', '/api/member/account/delete-confirm/' . $token), 400);
    }

    #[TestDox('Une confirmation de suppression expirée conserve le compte')]
    public function testExpiredAccountDeletion(): void
    {
        $this->expectStatus($this->call('POST', '/api/member/account/delete-request', [], $this->token()), 200);
        $token = $this->mailToken('/confirmation-suppression-compte/');
        $this->database->exec('UPDATE account_deletions SET expires_at=DATE_SUB(NOW(),INTERVAL 1 SECOND)');
        $this->expectStatus($this->call('GET', '/api/member/account/delete-confirm/' . $token), 400);
        self::assertSame(1, (int) $this->database->query("SELECT COUNT(*) FROM users WHERE email='membre@example.test'")->fetchColumn());
    }

    #[TestDox('Un lien de suppression inconnu est refusé')]
    public function testUnknownDeletionToken(): void
    {
        $this->expectStatus($this->call('GET', '/api/member/account/delete-confirm/unknown-token'), 400);
    }
}
