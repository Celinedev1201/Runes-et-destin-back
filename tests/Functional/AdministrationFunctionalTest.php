<?php
declare(strict_types=1);

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
require_once __DIR__ . '/RunesApiTestCase.php';

final class AdministrationFunctionalTest extends RunesApiTestCase
{
    #[TestDox('L’administrateur crée, relit, modifie et supprime une rune avec ses interprétations')]
    public function testRuneLifecycle(): void
    {
        $token = $this->token('admin'); $payload = $this->runePayload();
        $created = $this->expectStatus($this->call('POST', '/runes', $payload, $token), 201);
        self::assertTrue($created['success']); self::assertSame(1, $created['interpretations_created']);
        $id = $created['rune_id'];
        $details = $this->expectStatus($this->call('GET', '/runes/' . $id), 200);
        self::assertSame('AUTOTEST-Rune', $details['rune']['nom']);
        self::assertSame('Interprétation de test', $details['interpretations']['droite_generale_passe']);
        $payload['rune']['nom'] = 'AUTOTEST-Rune-modifiée';
        $payload['interpretations']['droite_generale_passe'] = 'Interprétation modifiée';
        $this->expectStatus($this->call('PUT', '/runes/' . $id, $payload, $token), 200);
        $updated = $this->expectStatus($this->call('GET', '/runes/' . $id), 200);
        self::assertSame('AUTOTEST-Rune-modifiée', $updated['rune']['nom']);
        self::assertSame('Interprétation modifiée', $updated['interpretations']['droite_generale_passe']);
        $this->expectStatus($this->call('DELETE', '/runes/' . $id, null, $token), 200);
        $this->expectStatus($this->call('GET', '/runes/' . $id), 404);
    }

    public static function invalidRunes(): iterable
    {
        yield 'état inconnu' => ['etat', 'inconnu'];
        yield 'nom absent' => ['nom', ''];
        yield 'description courte trop longue' => ['description_courte', str_repeat('a', 501)];
        yield 'nom trop long' => ['nom', str_repeat('a', 121)];
    }

    #[DataProvider('invalidRunes')]
    #[TestDox('Une rune invalide est refusée avant son insertion')]
    public function testInvalidRune(string $field, string $value): void
    {
        $data = $this->runePayload(); $data['rune'][$field] = $value;
        $this->expectStatus($this->call('POST', '/runes', $data, $this->token('admin')), 400);
        self::assertSame(41, (int) $this->database->query('SELECT COUNT(*) FROM runes')->fetchColumn());
    }

    #[TestDox('L’administrateur liste les comptes, change un rôle et supprime le compte visé')]
    public function testUserAdministration(): void
    {
        $token = $this->token('admin'); $id = $this->users['other']['id'];
        $list = $this->expectStatus($this->call('GET', '/api/admin/users', null, $token), 200);
        self::assertCount(4, $list['users']);
        foreach ($list['users'] as $user) { self::assertArrayNotHasKey('password', $user); }
        $this->expectStatus($this->call('PUT', '/api/admin/users/' . $id . '/role', ['role' => 'admin'], $token), 200);
        self::assertSame('admin', $this->database->query('SELECT role FROM users WHERE id=' . $id)->fetchColumn());
        $this->expectStatus($this->call('DELETE', '/api/admin/users/' . $id, null, $token), 200);
        self::assertSame(0, (int) $this->database->query('SELECT COUNT(*) FROM users WHERE id=' . $id)->fetchColumn());
    }

    #[TestDox('Un rôle inconnu est refusé sans modifier le compte')]
    public function testInvalidRole(): void
    {
        $id = $this->users['other']['id'];
        $this->expectStatus($this->call('PUT', '/api/admin/users/' . $id . '/role', ['role' => 'superadmin'], $this->token('admin')), 400);
        self::assertSame('member', $this->database->query('SELECT role FROM users WHERE id=' . $id)->fetchColumn());
    }

    #[TestDox('Les statistiques reflètent les données réellement enregistrées')]
    public function testStatistics(): void
    {
        $this->makeDraw();
        $data = $this->expectStatus($this->call('GET', '/admin/stats', null, $this->token('admin')), 200);
        self::assertSame(41, $data['runes']); self::assertSame(4, $data['users']); self::assertSame(1, $data['draws']);
    }

    #[TestDox('Modifier une rune absente doit retourner 404, sans annoncer un succès fictif')]
    public function testUpdateMissingRune(): void
    {
        $payload = $this->runePayload(); $payload['interpretations'] = [];
        $this->expectStatus($this->call('PUT', '/runes/0', $payload, $this->token('admin')), 404);
    }

    #[TestDox('Supprimer une rune absente doit retourner 404')]
    public function testDeleteMissingRune(): void
    {
        $this->expectStatus($this->call('DELETE', '/runes/0', null, $this->token('admin')), 404);
    }

    #[TestDox('Modifier le rôle d’un compte absent doit retourner 404')]
    public function testUpdateMissingUser(): void
    {
        $this->expectStatus($this->call('PUT', '/api/admin/users/0/role', ['role' => 'member'], $this->token('admin')), 404);
    }

    #[TestDox('Supprimer un compte absent doit retourner 404')]
    public function testDeleteMissingUser(): void
    {
        $this->expectStatus($this->call('DELETE', '/api/admin/users/0', null, $this->token('admin')), 404);
    }
}
