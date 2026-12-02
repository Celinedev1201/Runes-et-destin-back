<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\TestDox;
require_once __DIR__ . '/RunesIntegrationTestCase.php';
require_once __DIR__ . '/../../src/models/RuneModel.php';

final class RunePersistenceIntegrationTest extends RunesIntegrationTestCase
{
    private function runeData(): array
    {
        return [
            'nom' => 'AUTOTEST-' . bin2hex(random_bytes(5)), 'symbole' => 'ᚠ', 'aettir' => 'Freyr',
            'etat' => 'droite', 'description_courte' => 'Créativité et équilibre',
            'description_generale' => "Première ligne.\nDeuxième ligne avec des accents.",
        ];
    }

    #[TestDox('Crée, relit puis modifie une rune en conservant ses données Unicode')]
    public function testRuneCreateReadUpdate(): void
    {
        $data = $this->runeData();
        $id = RuneModel::create($data);
        $rune = RuneModel::findById($id);
        foreach ($data as $key => $value) { self::assertSame($value, $rune[$key], $key); }
        $data['description_courte'] = 'Description modifiée';
        $data['etat'] = 'renversee';
        self::assertTrue(RuneModel::update($id, $data));
        $updated = RuneModel::findById($id);
        self::assertSame('Description modifiée', $updated['description_courte']);
        self::assertSame('renversee', $updated['etat']);
    }

    #[TestDox('Les interprétations ajoutées sont retrouvées puis supprimées avec leur rune')]
    public function testInterpretationAndDeletionCascade(): void
    {
        $id = RuneModel::create($this->runeData());
        $categoryId = RuneModel::findCategoryId('generale');
        $roleId = RuneModel::findRoleId('passe');
        self::assertNotNull($categoryId); self::assertNotNull($roleId);
        self::assertTrue(RuneModel::createInterpretation($id, $categoryId, $roleId, 'droite', 'Interprétation de test'));
        $rows = RuneModel::findInterpretationsByRuneId($id);
        self::assertCount(1, $rows);
        self::assertSame('Interprétation de test', $rows[0]['description']);
        self::assertSame('generale', $rows[0]['categorie']);
        self::assertSame('passe', $rows[0]['role']);
        self::assertTrue(RuneModel::delete($id));
        self::assertNull(RuneModel::findById($id));
        self::assertCount(0, RuneModel::findInterpretationsByRuneId($id));
    }

    #[TestDox('Retourne null pour une rune, une catégorie ou un rôle inconnu')]
    public function testUnknownReferences(): void
    {
        self::assertNull(RuneModel::findById(0));
        self::assertNull(RuneModel::findCategoryId('categorie-inconnue-test'));
        self::assertNull(RuneModel::findRoleId('role-inconnu-test'));
    }
}
