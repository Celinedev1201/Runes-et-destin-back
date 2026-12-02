<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/config/jwt.php';

final class JwtConfigurationTest extends TestCase
{
    private array $previousEnv;

    protected function setUp(): void { $this->previousEnv = $_ENV; }
    protected function tearDown(): void { $_ENV = $this->previousEnv; }

    #[TestDox('Refuse une clé JWT absente ou vide')]
    public function testMissingSecretIsRejected(): void
    {
        $_ENV['APP_ENV'] = 'testing';
        $_ENV['JWT_SECRET'] = '  ';
        $this->expectException(RuntimeException::class);
        getJwtSecret();
    }

    #[TestDox('Retire les espaces autour de la clé JWT locale')]
    public function testLocalSecretIsTrimmed(): void
    {
        $_ENV['APP_ENV'] = 'testing';
        $_ENV['JWT_SECRET'] = ' test-local-secret ';
        self::assertSame('test-local-secret', getJwtSecret());
    }

    public static function invalidProductionSecrets(): iterable
    {
        yield ['simple-secret'];
        yield [str_repeat('a', 63)];
        yield [str_repeat('g', 64)];
    }

    #[DataProvider('invalidProductionSecrets')]
    #[TestDox('Refuse une clé JWT trop faible en production')]
    public function testProductionRejectsWeakSecret(string $secret): void
    {
        $_ENV['APP_ENV'] = 'production';
        $_ENV['JWT_SECRET'] = $secret;
        $this->expectException(RuntimeException::class);
        getJwtSecret();
    }

    #[TestDox('Accepte une clé JWT hexadécimale de 64 caractères en production')]
    public function testProductionAcceptsStrongHexadecimalSecret(): void
    {
        $_ENV['APP_ENV'] = 'production';
        $_ENV['JWT_SECRET'] = str_repeat('AF01', 16);
        self::assertSame($_ENV['JWT_SECRET'], getJwtSecret());
    }
}
