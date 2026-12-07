<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function runesDiscordReply(array $response, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit;
}

function runesDiscordPrivateReply(string $message): never
{
    runesDiscordReply([
        'type' => 4,
        'data' => [
            'content' => $message,
            'flags' => 64,
            'allowed_mentions' => ['parse' => []],
        ],
    ]);
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    runesDiscordReply(['message' => 'Ce point d’entrée est réservé à Discord.'], 405);
}

if (!function_exists('sodium_crypto_sign_verify_detached')) {
    error_log('Discord : extension PHP sodium indisponible.');
    runesDiscordReply(['message' => 'Service indisponible.'], 503);
}

$publicKey = '24d6e97f9613e65375bbcd86d19542968e15d27411687f185694ee968f98a637';
$signature = $_SERVER['HTTP_X_SIGNATURE_ED25519'] ?? '';
$timestamp = $_SERVER['HTTP_X_SIGNATURE_TIMESTAMP'] ?? '';
$body = file_get_contents('php://input', false, null, 0, 131073);

if (
    $body === false
    || strlen($body) > 131072
    || strlen($signature) !== 128
    || !ctype_xdigit($signature)
    || !preg_match('/\A[0-9]{10}\z/', $timestamp)
    || abs(time() - (int) $timestamp) > 300
    || !sodium_crypto_sign_verify_detached(
        hex2bin($signature),
        $timestamp . $body,
        hex2bin($publicKey)
    )
) {
    runesDiscordReply(['message' => 'Signature invalide.'], 401);
}

$interaction = json_decode($body, true);

if (!is_array($interaction)) {
    runesDiscordReply(['message' => 'Requête invalide.'], 400);
}

// Réponse au test de connexion envoyé par Discord.
if (($interaction['type'] ?? null) === 1) {
    runesDiscordReply(['type' => 1]);
}

$authorized =
    ($interaction['application_id'] ?? '') === '1578360279123623976'
    && ($interaction['guild_id'] ?? '') === '1418865823216308326'
    && ($interaction['channel_id'] ?? '') === '1578368840646271026'
    && ($interaction['member']['user']['id'] ?? '') === '1007385052193230978';

if (!$authorized) {
    runesDiscordPrivateReply('Tu n’es pas autorisé à prendre cette décision.');
}

$customId = $interaction['data']['custom_id'] ?? '';

if (
    ($interaction['type'] ?? null) !== 3
    || ($interaction['data']['component_type'] ?? null) !== 2
    || !is_string($customId)
    || !preg_match('/\Arunes:([a-f0-9]{32}):(oui|non)\z/', $customId, $matches)
    || ($interaction['message']['author']['id'] ?? '') !== '1578360279123623976'
) {
    runesDiscordPrivateReply('Cette demande n’est pas reconnue.');
}

// GitHub créera les demandes par SSH, hors des dossiers publics.
$requestDirectory = '/home/u847414992/.runes-cicd';
$requestFile = $requestDirectory . '/' . $matches[1] . '.json';
$file = @fopen($requestFile, 'r+');

if ($file === false) {
    runesDiscordPrivateReply('Cette demande est inconnue ou n’est plus disponible.');
}

// Le verrou empêche deux clics simultanés de produire deux décisions.
if (!flock($file, LOCK_EX | LOCK_NB)) {
    fclose($file);
    runesDiscordPrivateReply('Une décision est en cours de traitement. Réessaie dans un instant.');
}

$request = json_decode(stream_get_contents($file), true);

$repositories = [
    'Celinedev1201/Runes-et-destin-front',
    'Celinedev1201/Runes-et-destin-back',
];

if (
    !is_array($request)
    || !in_array($request['repository'] ?? '', $repositories, true)
    || !is_string($request['commit'] ?? null)
    || !preg_match('/\A[a-f0-9]{40}\z/', $request['commit'])
    || ($request['message_id'] ?? '') !== ($interaction['message']['id'] ?? '')
    || !is_string($request['message_id'] ?? null)
    || !preg_match('/\A[0-9]{17,21}\z/', $request['message_id'])
    || !in_array($request['mode'] ?? '', ['test', 'deployment'], true)
    || !is_int($request['expires_at'] ?? null)
    || !is_string($request['content'] ?? null)
    || strlen($request['content']) > 1700
) {
    fclose($file);
    runesDiscordPrivateReply('La demande enregistrée est invalide.');
}

if (($request['decision'] ?? null) !== null) {
    fclose($file);
    runesDiscordPrivateReply('Une décision a déjà été enregistrée pour cette demande.');
}

if ($request['expires_at'] <= time()) {
    fclose($file);
    runesDiscordPrivateReply('Cette demande a expiré. Aucun déploiement n’est autorisé.');
}

// En déploiement réel, la demande doit désigner une image précise.
if ($request['mode'] === 'deployment') {
    $imagePattern = '~\Aghcr\.io/'
        . preg_quote(strtolower($request['repository']), '~')
        . '@sha256:[a-f0-9]{64}\z~';

    if (
        !is_string($request['image'] ?? null)
        || !preg_match($imagePattern, $request['image'])
    ) {
        fclose($file);
        runesDiscordPrivateReply('La version de l’image à déployer est invalide.');
    }
}

$decision = $matches[2];

$request['decision'] = $decision;
$request['decided_by'] = '1007385052193230978';
$request['decided_at'] = time();

$json = json_encode($request, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

rewind($file);

if (
    !ftruncate($file, 0)
    || fwrite($file, $json) !== strlen($json)
    || !fflush($file)
) {
    fclose($file);
    error_log('Discord : impossible d’enregistrer la décision.');
    runesDiscordReply(['message' => 'Impossible d’enregistrer la décision.'], 503);
}

fclose($file);

$isTest = $request['mode'] === 'test';

$status = $isTest
    ? '🧪 Réponse de test enregistrée : ' . strtoupper($decision) . '. Aucun déploiement.'
    : ($decision === 'oui'
        ? '✅ Déploiement autorisé.'
        : '⛔ Déploiement refusé.');

runesDiscordReply([
    'type' => 7,
    'data' => [
        'content' => $request['content'] . "\n\n" . $status,
        'allowed_mentions' => ['parse' => []],
        'components' => [[
            'type' => 1,
            'components' => [
                [
                    'type' => 2,
                    'style' => 3,
                    'label' => 'Oui',
                    'custom_id' => 'runes:' . $matches[1] . ':oui',
                    'disabled' => true,
                ],
                [
                    'type' => 2,
                    'style' => 4,
                    'label' => 'Non',
                    'custom_id' => 'runes:' . $matches[1] . ':non',
                    'disabled' => true,
                ],
            ],
        ]],
    ],
]);