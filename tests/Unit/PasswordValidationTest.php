<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/controllers/AuthController.php';

final class PasswordValidationTest extends TestCase
{
    private function getValidationError(string $password): ?string
    {
        $method = new ReflectionMethod(
            AuthController::class,
            'getPasswordValidationError'
        );

        return $method->invoke(null, $password);
    }

    #[TestDox('Refuse un mot de passe de moins de 12 caractères')]
    public function testPasswordTooShort(): void
    {
        $result = $this->getValidationError('Court1!');

        $this->assertSame(
            'Le mot de passe doit contenir au moins 12 caractères.',
            $result
        );
    }

    #[TestDox('Refuse un mot de passe de plus de 100 caractères')]
    public function testPasswordTooLong(): void
    {
        $password = str_repeat('a', 99) . '1!';

        $result = $this->getValidationError($password);

        $this->assertSame(
            'Le mot de passe est trop long.',
            $result
        );
    }

    #[TestDox('Refuse un mot de passe sans chiffre')]
    public function testPasswordWithoutNumber(): void
    {
        $result = $this->getValidationError('MotDePasse!!');

        $this->assertSame(
            'Le mot de passe doit contenir au moins un chiffre.',
            $result
        );
    }

    #[TestDox('Refuse un mot de passe sans caractère spécial')]
    public function testPasswordWithoutSpecialCharacter(): void
    {
        $result = $this->getValidationError('MotDePasse12');

        $this->assertSame(
            'Le mot de passe doit contenir au moins un caractère spécial.',
            $result
        );
    }

    #[TestDox('Accepte un mot de passe conforme')]
    public function testValidPassword(): void
    {
        $result = $this->getValidationError('MotDePasse1!');

        $this->assertNull($result);
    }
}