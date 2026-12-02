<?php
declare(strict_types=1);

use Firebase\JWT\JWT;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/config/database.php';
require_once __DIR__ . '/../../src/config/jwt.php';

abstract class RunesApiTestCase extends TestCase
{
    protected const PASSWORD = 'TestLocal2026!';
    protected PDO $database;
    protected array $users;
    protected string $api;
    protected string $mail;

    protected function setUp(): void
    {
        if (($_ENV['APP_ENV'] ?? '') !== 'testing' || ($_ENV['DB_NAME'] ?? '') !== 'runes_destins_test') {
            throw new RuntimeException('Les tests HTTP nécessitent la base runes_destins_test en mode testing.');
        }
        $this->api = rtrim(getenv('RUNES_FUNCTIONAL_API_URL') ?: 'http://api-test:8000', '/');
        $this->mail = rtrim(getenv('RUNES_FUNCTIONAL_MAIL_URL') ?: 'http://mail-mock:8080', '/');
        foreach ([$this->api, $this->mail] as $url) {
            $host = parse_url($url, PHP_URL_HOST);
            if (!in_array($host, ['api-test', 'mail-mock', '127.0.0.1', 'localhost'], true)) {
                throw new RuntimeException('Les cibles HTTP doivent être les services de test ou la boucle locale.');
            }
        }
        $this->database = getDatabase();
        self::assertSame('runes_destins_test', $this->database->query('SELECT DATABASE()')->fetchColumn());
        // Lecture seule avant toute mutation : le serveur doit prouver sa configuration de test.
        $probe = $this->call('GET', '/api/status');
        self::assertSame('runes_destins_test', $probe['headers']['x-runes-test-environment'] ?? '', 'Le serveur cible ne prouve pas sa configuration de test.');
        self::assertSame(200, $probe['status']);
        $this->clearData();
        $response = $this->call('POST', '/__test/reset', [], null, [], $this->mail);
        self::assertSame(200, $response['status']);
        self::assertSame(true, $this->body($response)['success']);
        $rateFile = sys_get_temp_dir() . '/runes-et-destin-rate-limits.json';
        if (is_file($rateFile) && !unlink($rateFile)) {
            throw new RuntimeException('Impossible de réinitialiser le limiteur dans le volume de test.');
        }
        $this->users = [];
        foreach (['admin', 'member', 'other', 'unverified'] as $name) {
            $this->users[$name] = $this->createUser($name);
        }
    }

    protected function tearDown(): void
    {
        if (isset($this->database)) { $this->clearData(); }
    }

    private function clearData(): void
    {
        if (($_ENV['APP_ENV'] ?? '') !== 'testing'
            || ($_ENV['DB_NAME'] ?? '') !== 'runes_destins_test'
            || $this->database->query('SELECT DATABASE()')->fetchColumn() !== 'runes_destins_test') {
            throw new RuntimeException('Nettoyage refusé hors de la base de test.');
        }
        // Les requêtes HTTP utilisent une connexion distincte : pas de transaction
        // englobante ici. Les fixtures sont supprimées uniquement dans la base dédiée.
        foreach (['positions', 'results', 'password_resets', 'account_deletions', 'users'] as $table) {
            $this->database->exec('DELETE FROM ' . $table);
        }
        $this->database->exec("DELETE FROM runes WHERE nom LIKE 'AUTOTEST-%'");
    }

    protected function createUser(string $name): array
    {
        static $hash;
        $hash ??= password_hash(self::PASSWORD, PASSWORD_DEFAULT);
        $emails = ['admin' => 'admin@example.test', 'member' => 'membre@example.test', 'other' => 'autre@example.test', 'unverified' => 'nonverifie@example.test'];
        $q = $this->database->prepare('INSERT INTO users (firstname,email,password,role,email_verified_at,email_verification_token,email_verification_expires_at) VALUES (?,?,?,?,?,?,DATE_ADD(NOW(), INTERVAL 1 DAY))');
        $q->execute(['Test ' . $name, $emails[$name], $hash, $name === 'admin' ? 'admin' : 'member',
            $name === 'unverified' ? null : date('Y-m-d H:i:s'), $name === 'unverified' ? 'verification-token-test' : null]);
        return ['id' => (int) $this->database->lastInsertId(), 'email' => $emails[$name], 'role' => $name === 'admin' ? 'admin' : 'member'];
    }

    protected function token(string $name = 'member', array $claims = [], ?string $secret = null): string
    {
        return JWT::encode(array_merge([
            'id' => $this->users[$name]['id'], 'role' => $this->users[$name]['role'], 'iat' => time(), 'exp' => time() + 3600,
        ], $claims), $secret ?? getJwtSecret(), 'HS256');
    }

    protected function call(string $method, string $path, ?array $data = null, ?string $token = null, array $headers = [], ?string $base = null): array
    {
        $curl = curl_init(($base ?? $this->api) . $path);
        $responseHeaders = [];
        $requestHeaders = ['Accept: application/json'];
        if ($data !== null) { $requestHeaders[] = 'Content-Type: application/json'; }
        if ($token !== null) { $requestHeaders[] = 'Authorization: Bearer ' . $token; }
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => array_merge($requestHeaders, $headers),
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$responseHeaders): int {
                if (str_contains($line, ':')) {
                    [$key, $value] = explode(':', $line, 2);
                    $responseHeaders[strtolower(trim($key))] = trim($value);
                }
                return strlen($line);
            },
        ]);
        if ($data !== null) { curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data, JSON_THROW_ON_ERROR)); }
        $raw = curl_exec($curl);
        if ($raw === false) { throw new RuntimeException('Erreur HTTP de test : ' . curl_error($curl)); }
        return ['status' => curl_getinfo($curl, CURLINFO_HTTP_CODE), 'headers' => $responseHeaders, 'raw' => $raw];
    }

    protected function body(array $response): array
    {
        self::assertStringContainsString('application/json', $response['headers']['content-type'] ?? '');
        $body = json_decode($response['raw'], true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($body);
        return $body;
    }

    protected function expectStatus(array $response, int $status): array
    {
        self::assertSame($status, $response['status'], substr($response['raw'], 0, 1000));
        return $this->body($response);
    }

    protected function mails(): array
    {
        return $this->expectStatus($this->call('GET', '/__test/mails', null, null, [], $this->mail), 200)['mails'];
    }

    protected function mailToken(string $route): string
    {
        $mails = $this->mails();
        self::assertNotEmpty($mails);
        self::assertSame(1, preg_match('~' . preg_quote($route, '~') . '([a-f0-9]{64})~', end($mails)['htmlContent'], $match));
        return $match[1];
    }

    protected function makeDraw(string $actor = 'member', string $type = 'nornes', string $category = 'generale'): array
    {
        $body = $this->expectStatus($this->call('POST', '/draws/' . $type, ['question' => 'Question automatique', 'category' => $category], $this->token($actor)), 201);
        self::assertTrue($body['success']);
        return $body;
    }

    protected function runePayload(): array
    {
        return ['rune' => ['nom' => 'AUTOTEST-Rune', 'symbole' => 'ᚠ', 'aettir' => 'Freyr', 'etat' => 'droite', 'description_courte' => 'Description courte', 'description_generale' => 'Description générale'],
            'interpretations' => ['droite_generale_passe' => 'Interprétation de test']];
    }
}
