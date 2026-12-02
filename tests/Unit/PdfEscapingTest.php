<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/libraries/ResultPdfGenerator.php';

final class PdfEscapingTest extends TestCase
{
    #[TestDox('Échappe les données utilisateur dans le HTML du PDF')]
    public function testUntrustedContentIsEscapedInPdfHtml(): void
    {
        $attack = '<script>alert("test")</script>';
        $html = (new ReflectionMethod(ResultPdfGenerator::class, 'buildHtml'))->invoke(null,
            ['id' => 1, 'question' => $attack, 'category_name' => $attack, 'draw_name' => $attack, 'created_at' => '2026-12-01 10:00:00'],
            [['ordre' => 1, 'nom' => $attack, 'symbole' => $attack, 'aettir' => $attack, 'etat' => 'droite', 'description_courte' => $attack, 'description_generale' => $attack]]
        );
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringContainsString('01/12/2026', $html);
    }

    #[TestDox('Affiche des textes de remplacement pour une question ou une date absente')]
    public function testEmptyQuestionAndMissingDateHaveReadableFallbacks(): void
    {
        $html = (new ReflectionMethod(ResultPdfGenerator::class, 'buildHtml'))->invoke(null, ['id' => 1, 'question' => null], []);
        self::assertStringContainsString('Sans question', $html);
        self::assertStringContainsString('Date inconnue', $html);
    }
}
