<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/controllers/MemberResultController.php';
require_once __DIR__ . '/../../src/middlewares/JwtMiddleware.php';

final class AuthenticationHelpersTest extends TestCase
{
    protected function tearDown(): void
    {
        unset(
            $_SERVER['HTTP_AUTHORIZATION'],
            $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        );
    }

    #[TestDox("Récupère l'identifiant utilisateur depuis un tableau")]
    public function testUserIdIsReadFromArray(): void
    {
        $method = new ReflectionMethod(
            MemberResultController::class,
            'userId'
        );

        $result = $method->invoke(null, ['id' => 42]);

        $this->assertSame(42, $result);
    }

    #[TestDox("Récupère l'identifiant utilisateur depuis un objet")]
    public function testUserIdIsReadFromObject(): void
    {
        $method = new ReflectionMethod(
            MemberResultController::class,
            'userId'
        );

        $result = $method->invoke(null, (object) ['id' => 43]);

        $this->assertSame(43, $result);
    }

    #[TestDox("Récupère l'en-tête d'autorisation standard")]
    public function testAuthorizationHeaderIsReadNormally(): void
    {
        $_SERVER['HTTP_AUTHORIZATION'] = 'Bearer test-token';

        $method = new ReflectionMethod(
            JwtMiddleware::class,
            'authorizationHeader'
        );

        $result = $method->invoke(null);

        $this->assertSame('Bearer test-token', $result);
    }

    #[TestDox("Récupère l'en-tête d'autorisation transmis par redirection")]
    public function testRedirectedAuthorizationHeaderIsRead(): void
    {
        $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] =
            'Bearer redirected-token';

        $method = new ReflectionMethod(
            JwtMiddleware::class,
            'authorizationHeader'
        );

        $result = $method->invoke(null);

        $this->assertSame('Bearer redirected-token', $result);
    }
}