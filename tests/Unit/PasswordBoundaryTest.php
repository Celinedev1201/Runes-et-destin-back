<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/controllers/AuthController.php';

final class PasswordBoundaryTest extends TestCase
{
    public static function passwords(): iterable
    {
        yield 'borne minimale' => [str_repeat('a', 10) . '1!', null];
        yield 'borne maximale' => [str_repeat('a', 98) . '1!', null];
        yield '11 caracteres' => [str_repeat('a', 9) . '1!', 'au moins 12'];
        yield '101 caracteres' => [str_repeat('a', 99) . '1!', 'trop long'];
        yield 'lettres accentuees' => ['ÉléphantBleu1!', null];
        yield 'espaces non speciaux' => ['MotDePasse12 ', 'caractère spécial'];
        yield 'lettres unicode non speciales' => ['MotDePasse12é', 'caractère spécial'];
        yield 'absence de chiffre' => ['MotDePasse!!', 'chiffre'];
        yield 'chaine vide' => ['', 'au moins 12'];
    }

    #[DataProvider('passwords')]
    #[TestDox('Vérifie les limites et la composition des mots de passe')]
    public function testPasswordRules(string $password, ?string $expected): void
    {
        // Appelle la vraie validation du projet, sans utiliser la base.
        $error = (new ReflectionMethod(AuthController::class, 'getPasswordValidationError'))->invoke(null, $password);
        if ($expected === null) {
            self::assertNull($error);
        } else {
            self::assertStringContainsString($expected, $error);
        }
    }
}
