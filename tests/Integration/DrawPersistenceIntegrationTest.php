<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\TestDox;
require_once __DIR__ . '/RunesIntegrationTestCase.php';
require_once __DIR__ . '/../../src/models/DailyDrawModel.php';
require_once __DIR__ . '/../../src/models/AdminResultModel.php';

final class DrawPersistenceIntegrationTest extends RunesIntegrationTestCase
{
    #[TestDox('Un membre ne peut ni lire ni supprimer le tirage appartenant à un autre membre')]
    public function testResultOwnership(): void
    {
        $owner = $this->createMember(); $other = $this->createMember();
        $id = $this->createMemberResult((int) $owner['id'], 'Question privée');
        self::assertNull(MemberResultModel::findByIdAndUserId($id, (int) $other['id']));
        MemberResultModel::deleteByIdAndUserId($id, (int) $other['id']);
        self::assertNotNull(MemberResultModel::findByIdAndUserId($id, (int) $owner['id']));
        self::assertCount(0, MemberResultModel::findByUserId((int) $other['id']));
        self::assertCount(1, MemberResultModel::findByUserId((int) $owner['id']));
    }

    #[TestDox('Les positions sont relues dans le bon ordre, indépendamment de leur ordre de création')]
    public function testPositionOrder(): void
    {
        $owner = $this->createMember();
        $id = $this->createMemberResult((int) $owner['id']);
        $runes = DrawModel::getRandomRunes(3);
        foreach ([2, 0, 1] as $index) {
            MemberResultModel::createPosition($id, (int) $runes[$index]['id'], $index + 1);
        }
        $rows = MemberResultModel::findRunesByResultId($id);
        self::assertSame([1, 2, 3], array_map('intval', array_column($rows, 'ordre')));
        self::assertSame(array_map('intval', array_column($runes, 'id')), array_map('intval', array_column($rows, 'rune_id')));
    }

    #[TestDox('Supprimer un tirage supprime également ses positions')]
    public function testResultDeletionCascadesToPositions(): void
    {
        $owner = $this->createMember();
        $id = $this->createMemberResult((int) $owner['id']);
        MemberResultModel::createPosition($id, $this->firstRuneId(), 1);
        self::assertTrue(MemberResultModel::deleteByIdAndUserId($id, (int) $owner['id']));
        self::assertNull(MemberResultModel::findByIdAndUserId($id, (int) $owner['id']));
        self::assertCount(0, MemberResultModel::findRunesByResultId($id));
    }

    #[TestDox('Supprimer tous les tirages du membre conserve ceux des autres membres')]
    public function testDeleteByUserPreservesOtherResults(): void
    {
        $owner = $this->createMember(); $other = $this->createMember();
        $owned = $this->createMemberResult((int) $owner['id']);
        $preserved = $this->createMemberResult((int) $other['id']);
        MemberResultModel::createPosition($owned, $this->firstRuneId(), 1);
        MemberResultModel::createPosition($preserved, $this->firstRuneId(), 1);
        self::assertTrue(MemberResultModel::deleteByUserId((int) $owner['id']));
        self::assertNull(MemberResultModel::findByIdAndUserId($owned, (int) $owner['id']));
        self::assertCount(0, MemberResultModel::findRunesByResultId($owned));
        self::assertNotNull(MemberResultModel::findByIdAndUserId($preserved, (int) $other['id']));
        self::assertCount(1, MemberResultModel::findRunesByResultId($preserved));
    }

    #[TestDox('Le tirage du jour est retrouvé par sa date et reste séparé de l’historique personnel')]
    public function testDailyDrawIsSeparateFromMemberHistory(): void
    {
        $owner = $this->createMember();
        $memberResult = $this->createMemberResult((int) $owner['id']);
        $draw = DrawModel::findDrawByName('Tirage des Nornes');
        $category = DrawModel::findCategoryByName('generale');
        $daily = DailyDrawModel::createDailyResult((int) $draw['id'], (int) $category['id'], '2000-01-02');
        self::assertSame($daily, (int) DailyDrawModel::findDailyResultByDate('2000-01-02')['id']);
        self::assertNull(DailyDrawModel::findDailyResultByDate('2000-01-03'));
        self::assertSame([$memberResult], array_map('intval', array_column(MemberResultModel::findByUserId((int) $owner['id']), 'id')));
    }

    #[TestDox('Les modèles administrateur retrouvent les tirages de plusieurs propriétaires')]
    public function testAdminResultQueries(): void
    {
        $before = AdminResultModel::count();
        $first = $this->createMember(); $second = $this->createMember();
        $one = $this->createMemberResult((int) $first['id'], 'Premier tirage');
        $two = $this->createMemberResult((int) $second['id'], 'Second tirage');
        self::assertSame($before + 2, AdminResultModel::count());
        $ids = array_map('intval', array_column(AdminResultModel::findAll(), 'id'));
        self::assertContains($one, $ids); self::assertContains($two, $ids);
        self::assertSame($first['email'], AdminResultModel::findById($one)['user_email']);
        self::assertSame($second['email'], AdminResultModel::findById($two)['user_email']);
        self::assertTrue(AdminResultModel::deleteById($one));
        self::assertNull(AdminResultModel::findById($one));
        self::assertNotNull(AdminResultModel::findById($two));
    }

    #[TestDox('La clé étrangère refuse une position associée à une rune inexistante')]
    public function testPositionRequiresExistingRune(): void
    {
        $owner = $this->createMember();
        $id = $this->createMemberResult((int) $owner['id']);
        $this->expectException(PDOException::class);
        MemberResultModel::createPosition($id, 0, 1);
    }

    #[TestDox('Le modèle membre peut enregistrer plusieurs tirages personnels le même jour')]
    public function testMemberCreationAllowsMultipleResultsSameDay(): void
    {
        $first = $this->createMember(); $second = $this->createMember();
        $draw = DrawModel::findDrawByName('Tirage des Nornes');
        $category = DrawModel::findCategoryByName('generale');
        $one = MemberResultModel::createResult((int) $first['id'], (int) $draw['id'], (int) $category['id']);
        // Ce deuxième appel révèle actuellement une collision sur unique_daily_draw.
        $two = MemberResultModel::createResult((int) $second['id'], (int) $draw['id'], (int) $category['id']);
        self::assertNotSame($one, $two);
        self::assertNotNull(MemberResultModel::findByIdAndUserId($one, (int) $first['id']));
        self::assertNotNull(MemberResultModel::findByIdAndUserId($two, (int) $second['id']));
    }
}
