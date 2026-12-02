<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
require_once __DIR__ . '/RunesIntegrationTestCase.php';

final class ReferenceDataIntegrationTest extends RunesIntegrationTestCase
{
    #[TestDox('Retrouve les données de référence attendues après le seed')]
    public function testReferenceCounts(): void
    {
        foreach (['runes' => 41, 'interpretations' => 1968, 'categories' => 6, 'roles' => 8, 'draws' => 4] as $table => $expected) {
            self::assertSame($expected, (int) $this->database->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn(), $table);
        }
    }

    #[TestDox('Ne contient aucune interprétation orpheline ou avec un état incohérent')]
    public function testInterpretationIntegrity(): void
    {
        $count = $this->database->query(
            'SELECT COUNT(*) FROM interpretations i
             LEFT JOIN runes r ON r.id=i.id_rune
             LEFT JOIN categories c ON c.id=i.id_category
             LEFT JOIN roles p ON p.id=i.id_role
             WHERE r.id IS NULL OR c.id IS NULL OR p.id IS NULL OR i.etat<>r.etat'
        )->fetchColumn();
        self::assertSame(0, (int) $count);
    }

    public static function drawSizes(): iterable
    {
        yield 'Nornes' => [3];
        yield 'Odin' => [9];
    }

    #[DataProvider('drawSizes')]
    #[TestDox('Sélectionne le bon nombre de runes distinctes avec une interprétation')]
    public function testRandomRunes(int $size): void
    {
        $runes = DrawModel::getRandomRunes($size);
        self::assertCount($size, $runes);
        self::assertCount($size, array_unique(array_column($runes, 'id')));
        foreach ($runes as $rune) {
            self::assertNotNull(DrawModel::findInterpretation((int) $rune['id'], 'generale', 'passe', $rune['etat']));
        }
    }

    #[TestDox('Les dix tables applicatives utilisent InnoDB pour permettre les transactions')]
    public function testTransactionalEngines(): void
    {
        $query = $this->database->query('SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE="BASE TABLE"');
        $tables = $query->fetchAll();
        self::assertCount(10, $tables);
        foreach ($tables as $table) {
            self::assertSame('InnoDB', $table['ENGINE'], $table['TABLE_NAME']);
        }
    }
}
