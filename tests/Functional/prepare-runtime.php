<?php
declare(strict_types=1);

// Appelé uniquement par le service de préparation de l'environnement fonctionnel.
$certs = getenv('RUNES_TLS_DIR') ?: '/test-certs';
$runtime = getenv('RUNES_TEST_RUNTIME_DIR') ?: '/test-runtime';
foreach ([$certs, $runtime] as $directory) {
    if (!is_dir($directory) && !mkdir($directory, 0755, true)) {
        throw new RuntimeException('Création du répertoire de test impossible.');
    }
}
if (posix_geteuid() === 0) {
    // www-data de l'image PHP Alpine écrit les fichiers temporaires de test.
    chown($runtime, 82);
    chgrp($runtime, 82);
}

$config = $certs . '/openssl-test.cnf';
file_put_contents($config, <<<'CONF'
[req]
distinguished_name=dn
prompt=no
[dn]
CN=Runes Test
[ca_extensions]
basicConstraints=critical,CA:TRUE,pathlen:0
keyUsage=critical,keyCertSign,cRLSign
[server_extensions]
basicConstraints=critical,CA:FALSE
keyUsage=critical,digitalSignature,keyEncipherment
extendedKeyUsage=serverAuth
subjectAltName=DNS:api.brevo.com
CONF);
$options = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA, 'digest_alg' => 'sha256', 'config' => $config];
$caKey = openssl_pkey_new($options);
$caCsr = openssl_csr_new(['commonName' => 'Runes Functional Test CA'], $caKey, $options);
$ca = openssl_csr_sign($caCsr, null, $caKey, 2, $options + ['x509_extensions' => 'ca_extensions'], random_int(1, PHP_INT_MAX));
$key = openssl_pkey_new($options);
$csr = openssl_csr_new(['commonName' => 'api.brevo.com'], $key, $options);
$certificate = openssl_csr_sign($csr, $ca, $caKey, 2, $options + ['x509_extensions' => 'server_extensions'], random_int(1, PHP_INT_MAX));
if (!$ca || !$certificate || !$key) {
    throw new RuntimeException('Création des certificats temporaires impossible.');
}
openssl_x509_export_to_file($ca, $certs . '/ca.pem');
openssl_x509_export_to_file($certificate, $certs . '/server.pem');
openssl_pkey_export_to_file($key, $certs . '/server.key', null, $options);
chmod($certs . '/ca.pem', 0644);
chmod($certs . '/server.pem', 0644);
chmod($certs . '/server.key', 0600);
if (posix_geteuid() === 0) {
    chown($certs . '/server.key', 1000); // utilisateur node de l'image front
}
unlink($config);
echo "Environnement de test préparé ; certificats éphémères générés.\n";
