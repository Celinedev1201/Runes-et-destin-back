<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
require_once __DIR__ . '/RunesApiTestCase.php';

final class AccessControlFunctionalTest extends RunesApiTestCase
{
    public static function privateRoutes(): iterable
    {
        yield ['GET', '/api/member/results'];
        yield ['GET', '/api/member/results/1/pdf'];
        yield ['PUT', '/api/member/password'];
        yield ['POST', '/api/member/account/delete-request'];
        yield ['GET', '/api/admin/users'];
        yield ['GET', '/admin/stats'];
        yield ['POST', '/runes'];
        yield ['GET', '/api/admin/results'];
    }

    #[DataProvider('privateRoutes')]
    #[TestDox('Une route privée refuse une requête sans jeton à 401')]
    public function testAnonymousDenied(string $method, string $path): void
    {
        self::assertFalse($this->expectStatus($this->call($method, $path), 401)['success']);
    }

    public static function adminRoutes(): iterable
    {
        yield ['GET', '/api/admin/users'];
        yield ['PUT', '/api/admin/users/1/role'];
        yield ['DELETE', '/api/admin/users/1'];
        yield ['GET', '/admin/stats'];
        yield ['POST', '/runes'];
        yield ['PUT', '/runes/1'];
        yield ['DELETE', '/runes/1'];
        yield ['GET', '/api/admin/results'];
    }

    #[DataProvider('adminRoutes')]
    #[TestDox('Une route administrateur refuse un membre connecté à 403')]
    public function testMemberCannotActAsAdmin(string $method, string $path): void
    {
        self::assertFalse($this->expectStatus($this->call($method, $path, null, $this->token()), 403)['success']);
    }

    public static function invalidTokens(): iterable
    {
        yield 'syntaxe invalide' => ['malformed', 401];
        yield 'signature falsifiée' => ['signature', 401];
        yield 'expiration' => ['expired', 401];
        yield 'rôle usurpé' => ['role', 403];
        yield 'identifiant absent' => ['missing-id', 401];
        yield 'compte inconnu' => ['unknown-user', 401];
    }

    #[DataProvider('invalidTokens')]
    #[TestDox('Un JWT invalide ou incompatible avec le compte réel est refusé')]
    public function testInvalidJwt(string $case, int $status): void
    {
        $token = match ($case) {
            'malformed' => 'not-a-jwt',
            'signature' => $this->token('member', [], str_repeat('f', 64)),
            'expired' => $this->token('member', ['iat' => time() - 7200, 'exp' => time() - 3600]),
            'role' => $this->token('member', ['role' => 'admin']),
            'missing-id' => $this->token('member', ['id' => 0]),
            'unknown-user' => $this->token('member', ['id' => PHP_INT_MAX]),
        };
        $this->expectStatus($this->call('GET', '/api/member/results', null, $token), $status);
    }

    #[TestDox('Une modification du rôle en base invalide l’ancien JWT')]
    public function testRoleRevocation(): void
    {
        $token = $this->token('admin');
        $this->database->exec("UPDATE users SET role='member' WHERE id=" . $this->users['admin']['id']);
        $this->expectStatus($this->call('GET', '/api/admin/users', null, $token), 403);
    }

    public static function foreignResultActions(): iterable
    {
        yield 'lecture' => ['GET', ''];
        yield 'PDF' => ['GET', '/pdf'];
        yield 'suppression' => ['DELETE', ''];
    }

    #[DataProvider('foreignResultActions')]
    #[TestDox('Un membre ne peut pas accéder au tirage d’un autre par son identifiant')]
    public function testForeignResultDenied(string $method, string $suffix): void
    {
        $draw = $this->makeDraw('member');
        $this->expectStatus($this->call($method, '/api/member/results/' . $draw['result_id'] . $suffix, null, $this->token('other')), 404);
        self::assertSame(1, (int) $this->database->query('SELECT COUNT(*) FROM results')->fetchColumn());
    }

    #[TestDox('Un administrateur peut utiliser l’API membre pour son propre historique')]
    public function testAdminCanUseMemberApi(): void
    {
        $data = $this->expectStatus($this->call('GET', '/api/member/results', null, $this->token('admin')), 200);
        self::assertCount(0, $data['results']);
    }
}
