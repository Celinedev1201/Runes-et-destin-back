<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
require_once __DIR__ . '/RunesApiTestCase.php';

final class DrawsAndResultsFunctionalTest extends RunesApiTestCase
{
    public static function draws(): iterable
    {
        foreach (['nornes' => 3, 'odin' => 9] as $type => $count) {
            foreach (['generale', 'amour', 'travail', 'finances', 'sante', 'spiritualite'] as $category) {
                yield $type . ' / ' . $category => [$type, $category, $count];
            }
        }
    }

    #[DataProvider('draws')]
    #[TestDox('Le tirage HTTP renvoie les bonnes positions et enregistre toutes les runes')]
    public function testAuthenticatedDraw(string $type, string $category, int $count): void
    {
        $data = $this->makeDraw('member', $type, $category);
        self::assertIsInt($data['result_id']); self::assertSame($category, $data['category']);
        self::assertCount($count, $data['draw']);
        self::assertSame(range(1, $count), array_column($data['draw'], 'ordre'));
        $ids = [];
        foreach ($data['draw'] as $position) {
            $ids[] = $position['rune']['id'];
            self::assertNotEmpty($position['interpretation']);
        }
        self::assertCount($count, array_unique($ids));
        $q = $this->database->prepare('SELECT COUNT(*) FROM positions WHERE id_result=?');
        $q->execute([$data['result_id']]); self::assertSame($count, (int) $q->fetchColumn());
    }

    #[TestDox('Un tirage anonyme fonctionne sans créer d’historique personnel')]
    public function testGuestDrawDoesNotPersist(): void
    {
        $data = $this->expectStatus($this->call('POST', '/draws/nornes', ['category' => 'generale']), 201);
        self::assertTrue($data['success']); self::assertNull($data['result_id']);
        self::assertSame(0, (int) $this->database->query('SELECT COUNT(*) FROM results')->fetchColumn());
    }

    public static function invalidDraws(): iterable
    {
        yield 'sans domaine' => [['question' => 'Test']];
        yield 'question trop longue' => [['question' => str_repeat('a', 256), 'category' => 'generale']];
    }

    #[DataProvider('invalidDraws')]
    #[TestDox('Les données invalides d’un tirage sont refusées sans créer de résultat')]
    public function testInvalidDraw(array $data): void
    {
        $this->expectStatus($this->call('POST', '/draws/nornes', $data, $this->token()), 400);
        self::assertSame(0, (int) $this->database->query('SELECT COUNT(*) FROM results')->fetchColumn());
    }

    #[TestDox('Un membre retrouve son tirage, télécharge un vrai PDF puis le supprime')]
    public function testMemberHistoryPdfAndDeletion(): void
    {
        $draw = $this->makeDraw(); $id = $draw['result_id']; $token = $this->token();
        $history = $this->expectStatus($this->call('GET', '/api/member/results', null, $token), 200);
        self::assertSame([$id], array_map('intval', array_column($history['results'], 'id')));
        $details = $this->expectStatus($this->call('GET', '/api/member/results/' . $id, null, $token), 200);
        self::assertCount(3, $details['runes']);
        $pdf = $this->call('GET', '/api/member/results/' . $id . '/pdf', null, $token);
        self::assertSame(200, $pdf['status']); self::assertStringStartsWith('%PDF-', $pdf['raw']);
        self::assertStringContainsString('application/pdf', $pdf['headers']['content-type']);
        self::assertStringContainsString('tirage-runique-' . $id . '.pdf', $pdf['headers']['content-disposition']);
        self::assertTrue($this->expectStatus($this->call('DELETE', '/api/member/results/' . $id, null, $token), 200)['success']);
        $this->expectStatus($this->call('GET', '/api/member/results/' . $id, null, $token), 404);
        self::assertSame(0, (int) $this->database->query('SELECT COUNT(*) FROM positions')->fetchColumn());
    }

    #[TestDox('Un administrateur consulte, exporte et supprime le tirage d’un membre')]
    public function testAdminHistoryPdfAndDeletion(): void
    {
        $draw = $this->makeDraw(); $id = $draw['result_id']; $token = $this->token('admin');
        $history = $this->expectStatus($this->call('GET', '/api/admin/results', null, $token), 200);
        self::assertContains($id, array_map('intval', array_column($history['results'], 'id')));
        $details = $this->expectStatus($this->call('GET', '/api/admin/results/' . $id, null, $token), 200);
        self::assertSame('membre@example.test', $details['result']['user_email']);
        $pdf = $this->call('GET', '/api/admin/results/' . $id . '/pdf', null, $token);
        self::assertSame(200, $pdf['status']); self::assertStringStartsWith('%PDF-', $pdf['raw']);
        self::assertTrue($this->expectStatus($this->call('DELETE', '/api/admin/results/' . $id, null, $token), 200)['success']);
        $this->expectStatus($this->call('GET', '/api/admin/results/' . $id, null, $token), 404);
    }

    public static function missingResults(): iterable
    {
        foreach (['member', 'admin'] as $actor) {
            yield $actor . ' lecture' => [$actor, 'GET', ''];
            yield $actor . ' PDF' => [$actor, 'GET', '/pdf'];
            yield $actor . ' suppression' => [$actor, 'DELETE', ''];
        }
    }

    #[DataProvider('missingResults')]
    #[TestDox('Un résultat inconnu retourne 404 pour la lecture, le PDF et la suppression')]
    public function testMissingResult(string $actor, string $method, string $suffix): void
    {
        $this->expectStatus($this->call($method, '/api/' . $actor . '/results/0' . $suffix, null, $this->token($actor)), 404);
    }
}
