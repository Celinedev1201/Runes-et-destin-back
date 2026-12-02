<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
require_once __DIR__ . '/RunesApiTestCase.php';

final class PublicApiFunctionalTest extends RunesApiTestCase
{
    #[TestDox('Le point de contrôle HTTP annonce une API disponible')]
    public function testStatus(): void
    {
        self::assertSame(['status' => 'ok', 'api' => 'Runes et Destin'], $this->expectStatus($this->call('GET', '/api/status'), 200));
    }

    #[TestDox('Le glossaire public contient les 41 runes et leurs détails')]
    public function testGlossaryAndDetails(): void
    {
        $list = $this->expectStatus($this->call('GET', '/runes'), 200);
        self::assertTrue($list['success']); self::assertCount(41, $list['runes']);
        $first = $list['runes'][0];
        $details = $this->expectStatus($this->call('GET', '/runes/' . $first['id']), 200);
        self::assertSame($first['nom'], $details['rune']['nom']);
        self::assertNotEmpty($details['interpretations']);
    }

    #[TestDox('Une rune absente donne une réponse JSON 404')]
    public function testMissingRune(): void
    {
        self::assertFalse($this->expectStatus($this->call('GET', '/runes/0'), 404)['success']);
    }

    #[TestDox('Le tirage du jour est enregistré une seule fois par date et réutilisé')]
    public function testDailyDrawIsReused(): void
    {
        $one = $this->expectStatus($this->call('GET', '/daily-draw'), 200);
        $two = $this->expectStatus($this->call('GET', '/daily-draw'), 200);
        self::assertCount(3, $one['draw']); self::assertSame('08:30', $one['renew_at']);
        if ($one['draw_date'] === $two['draw_date']) { self::assertSame($one['draw'], $two['draw']); }
        $q = $this->database->prepare("SELECT COUNT(*) FROM results WHERE type='daily' AND draw_date=?");
        foreach (array_unique([$one['draw_date'], $two['draw_date']]) as $date) {
            $q->execute([$date]); self::assertSame(1, (int) $q->fetchColumn());
        }
    }

    public static function origins(): iterable
    {
        yield 'front autorisé' => ['http://127.0.0.1:15173'];
        yield 'origine étrangère' => ['https://foreign.example.test'];
    }

    #[DataProvider('origins')]
    #[TestDox('Le preflight et les en-têtes CORS n’autorisent que le front configuré')]
    public function testCorsAndSecurityHeaders(string $origin): void
    {
        $response = $this->call('OPTIONS', '/api/member/results', null, null, ['Origin: ' . $origin, 'Access-Control-Request-Method: GET']);
        self::assertSame(204, $response['status']);
        self::assertSame($_ENV['FRONTEND_URL'], $response['headers']['access-control-allow-origin']);
        self::assertSame('nosniff', $response['headers']['x-content-type-options']);
        self::assertSame('DENY', $response['headers']['x-frame-options']);
    }
}
