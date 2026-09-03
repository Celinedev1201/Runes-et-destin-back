<?php

declare(strict_types=1);

use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/config/database.php';

final class DatabaseConnectionIntegrationTest extends TestCase
{
    #[TestDox('Utilise bien la base MySQL réservée aux tests')]
    public function testTestingDatabaseIsUsed(): void
    {
        $database = getDatabase();

        $databaseName = $database
            ->query('SELECT DATABASE()')
            ->fetchColumn();

        $this->assertSame(
            'runes_destins_test',
            $databaseName
        );
    }

    #[TestDox('Réutilise la même connexion PDO pendant une exécution')]
    public function testDatabaseConnectionIsReused(): void
    {
        $firstConnection = getDatabase();
        $secondConnection = getDatabase();

        $this->assertSame(
            $firstConnection,
            $secondConnection
        );
    }
}