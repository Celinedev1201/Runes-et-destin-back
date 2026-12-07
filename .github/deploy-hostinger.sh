#!/usr/bin/env bash
set -Eeuo pipefail

[[ "$GITHUB_REPOSITORY" == "Celinedev1201/Runes-et-destin-back" ]]
[[ "$GITHUB_SHA" =~ ^[a-f0-9]{40}$ ]]
[[ "$GITHUB_RUN_ID" =~ ^[0-9]+$ ]]
[[ "$GITHUB_RUN_ATTEMPT" =~ ^[0-9]+$ ]]
[[ "$DEPLOYMENT_IMAGE" =~ ^ghcr[.]io/celinedev1201/runes-et-destin-back@sha256:[a-f0-9]{64}$ ]]
[[ -n "$GHCR_TOKEN" && -n "$HOSTINGER_SSH_KEY" ]]

umask 077
temporary=$(mktemp -d)
container=""

cleanup() {
  exit_code=$?
  trap - EXIT

  if [[ -n "$container" ]]; then
    docker rm -f "$container" >/dev/null 2>&1 || true
  fi

  rm -rf "$temporary"
  exit "$exit_code"
}

trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

# Préparation du paquet depuis l’image approuvée.

export DOCKER_CONFIG="$temporary/docker"

printf '%s' "$GHCR_TOKEN" |
  docker login ghcr.io --username "$GITHUB_ACTOR" --password-stdin

docker pull "$DEPLOYMENT_IMAGE"

revision=$(docker image inspect "$DEPLOYMENT_IMAGE" \
  --format '{{ index .Config.Labels "org.opencontainers.image.revision" }}')

[[ "$revision" == "$GITHUB_SHA" ]]

container=$(docker create --user 0 "$DEPLOYMENT_IMAGE" \
  composer install --no-dev --no-interaction --no-scripts \
  --no-plugins --no-progress --optimize-autoloader)

docker start --attach "$container"

[[ "$(docker inspect --format '{{.State.ExitCode}}' "$container")" == "0" ]]

package="$temporary/package"
mkdir "$package"

for part in public src vendor composer.json composer.lock; do
  docker cp "$container:/var/www/html/$part" "$package/$part"
done

docker cp "$container:/usr/local/bin/composer" "$temporary/composer.phar"

release_id="$GITHUB_RUN_ID-$GITHUB_RUN_ATTEMPT"

jq -n \
  --arg commit "$GITHUB_SHA" \
  --arg image "$DEPLOYMENT_IMAGE" \
  --arg run "$GITHUB_SERVER_URL/$GITHUB_REPOSITORY/actions/runs/$GITHUB_RUN_ID" \
  '{commit: $commit, image: $image, run: $run}' \
  > "$package/public/runes-deployment.json"

# Ce fichier temporaire permettra de vérifier la version réellement servie.

cat > "$package/public/runes-check-$release_id.php" <<'PHP'
<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

echo json_encode([
    'php_version_id' => PHP_VERSION_ID,
    'sodium' => function_exists('sodium_crypto_sign_verify_detached'),
    'release' => json_decode(
        file_get_contents(__DIR__ . '/runes-deployment.json'),
        true
    ),
], JSON_THROW_ON_ERROR);
PHP

tar -czf "$temporary/application.tar.gz" -C "$package" .
printf '%s\n' "$HOSTINGER_SSH_KEY" > "$temporary/cle"

# Vérification de l’identité du serveur SSH.

for attempt in 1 2 3; do
  if ssh-keyscan -T 20 -p 65002 -t ed25519 147.93.93.186 \
    > "$temporary/known_hosts" 2> "$temporary/keyscan.log"; then
    break
  fi

  if [[ "$attempt" == "3" ]]; then
    echo "::error::Le serveur SSH Hostinger ne répond pas."
    cat "$temporary/keyscan.log" >&2
    exit 1
  fi

  sleep 2
done

fingerprint=$(ssh-keygen -lf "$temporary/known_hosts" -E sha256 |
  awk '{print $2}')

if [[ "$fingerprint" != "SHA256:VLxLiquDmEZ2azteNcB636YJ3/rIx7LXlVFW7dGD1Sc" ]]; then
  echo "::error::L’empreinte du serveur Hostinger ne correspond pas."
  exit 1
fi

cat > "$temporary/ssh_config" <<SSHCONF
Host hostinger
    HostName 147.93.93.186
    User u847414992
    Port 65002
    IdentityFile "$temporary/cle"
    UserKnownHostsFile "$temporary/known_hosts"
    HostKeyAlgorithms ssh-ed25519
    StrictHostKeyChecking yes
    IdentitiesOnly yes
    BatchMode yes
    ConnectTimeout 15
    ServerAliveInterval 30
    ServerAliveCountMax 3
SSHCONF

# Création d’un dossier privé pour cette livraison.

ssh -F "$temporary/ssh_config" hostinger bash -s -- "$release_id" <<'PREPARE'
set -Eeuo pipefail
umask 077

[[ "$1" =~ ^[0-9]+-[0-9]+$ ]]

root="$HOME/domains/api-runes.esotheos.fr/.runes-releases"

mkdir -p "$root"
chmod 700 "$root"
mkdir -m 700 "$root/$1"
PREPARE

remote_release="/home/u847414992/domains/api-runes.esotheos.fr/.runes-releases/$release_id"

scp -F "$temporary/ssh_config" \
  "$temporary/application.tar.gz" "$temporary/composer.phar" \
  "hostinger:$remote_release/"

# Préparation, contrôles et remplacement sur Hostinger.

ssh -F "$temporary/ssh_config" hostinger bash -s -- \
  "$release_id" "$GITHUB_SHA" "$DEPLOYMENT_IMAGE" <<'REMOTE'
set -Eeuo pipefail
umask 077

release_id="$1"
commit="$2"
image="$3"

[[ "$release_id" =~ ^[0-9]+-[0-9]+$ ]]
[[ "$commit" =~ ^[a-f0-9]{40}$ ]]
[[ "$image" =~ ^ghcr[.]io/celinedev1201/runes-et-destin-back@sha256:[a-f0-9]{64}$ ]]

domain="$HOME/domains/api-runes.esotheos.fr"
live="$domain/public_html"
release="$domain/.runes-releases/$release_id"
stage="$release/site"
pending="$domain/.runes-deploy.pending"
php="/opt/alt/php85/usr/bin/php"
completed=0

for tool in tar rsync flock curl; do
  command -v "$tool" >/dev/null
done

exec 9> "$domain/.runes-deploy.lock"

flock -n 9 || {
  echo "Un autre déploiement est en cours." >&2
  exit 1
}

if [[ -e "$pending" ]]; then
  echo "Un précédent déploiement a été interrompu." >&2
  echo "Vérifier le fichier $pending avant de poursuivre." >&2
  exit 1
fi

finish() {
  exit_code=$?
  trap - EXIT HUP INT TERM

  if [[ "$completed" == "0" && -d "$release/previous" ]]; then
    if [[ -e "$live" ]]; then
      if ! mv "$live" "$release/failed"; then
        echo "ERREUR : impossible de déplacer la version défaillante." >&2
        echo "Une restauration manuelle est nécessaire." >&2
        exit 1
      fi
    fi

    if mv "$release/previous" "$live"; then
      rm -f "$pending"
      echo "La version précédente a été restaurée." >&2
    else
      echo "ERREUR : restauration impossible." >&2
      echo "Sauvegarde disponible dans $release/previous." >&2
      exit 1
    fi
  elif [[ "$completed" == "0" && -f "$pending" && -d "$live" ]]; then
    if [[ "$(cat "$pending")" == "$release" ]]; then
      rm -f "$pending"
    fi
  fi

  exit "$exit_code"
}

trap finish EXIT
trap 'exit 129' HUP
trap 'exit 130' INT
trap 'exit 143' TERM

[[ -d "$live" && ! -L "$live" ]]
[[ -r "$live/.env" && -r "$live/.htaccess" ]]

for part in public src vendor; do
  [[ -d "$live/$part" && ! -L "$live/$part" ]]
done

mkdir "$release/package" "$stage"

tar --no-same-owner --no-same-permissions \
  -xzf "$release/application.tar.gz" -C "$release/package"

find "$release/package" -type d -exec chmod 755 {} +
find "$release/package" -type f -exec chmod 644 {} +

# Conservation des fichiers et de la configuration déjà présents.

cp -a "$live/." "$stage/"

rm -rf "$stage/src" "$stage/vendor"
mv "$release/package/src" "$stage/src"
mv "$release/package/vendor" "$stage/vendor"

rsync -a "$release/package/public/" "$stage/public/"

rm -f "$stage/composer.json" "$stage/composer.lock"
cp "$release/package/composer.json" "$stage/composer.json"
cp "$release/package/composer.lock" "$stage/composer.lock"

chmod 755 "$stage"
chmod 600 "$stage/.env"
cd "$stage"

# Contrôles avant tout remplacement du site.

"$php" "$release/composer.phar" check-platform-reqs --no-dev
"$php" -l public/index.php
"$php" -l public/discord-interactions.php

"$php" <<'PHP'
<?php
require 'vendor/autoload.php';

try {
    Dotenv\Dotenv::createImmutable(getcwd())->load();
} catch (Throwable) {
    fwrite(STDERR, "Le fichier .env ne peut pas être chargé. Aucun remplacement effectué.\n");
    exit(1);
}

if (($_ENV['APP_ENV'] ?? '') !== 'production') {
    fwrite(STDERR, "APP_ENV doit être défini à production dans le .env Hostinger.\n");
    exit(1);
}

if (($_ENV['FRONTEND_URL'] ?? '') !== 'https://runes.esotheos.fr') {
    fwrite(STDERR, "FRONTEND_URL doit être https://runes.esotheos.fr dans le .env Hostinger.\n");
    exit(1);
}

try {
    require 'src/config/jwt.php';
    getJwtSecret();
} catch (Throwable) {
    fwrite(STDERR, "JWT_SECRET doit contenir au moins 64 caractères hexadécimaux en production.\n");
    exit(1);
}

try {
    require 'src/config/database.php';
    getDatabase()->query('SELECT 1')->fetchColumn();
    getDatabase()->query('SELECT id FROM runes LIMIT 1')->fetchColumn();
} catch (Throwable) {
    fwrite(STDERR, "La connexion à la base ou la lecture des runes a échoué. Aucun remplacement effectué.\n");
    exit(1);
}

echo "Configuration de production et connexion à la base validées.\n";
PHP

cmp -s "$live/.env" "$stage/.env"

# Sauvegarde de l’ancien dossier et mise en place du nouveau.

printf '%s\n' "$release" > "$pending"

mv "$live" "$release/previous"
mv "$stage" "$live"

# Vérification de l’API réellement mise en ligne.

healthy=0

for attempt in $(seq 1 10); do
  if curl --fail --silent --show-error --connect-timeout 5 --max-time 15 \
      "https://api-runes.esotheos.fr/api/status?release=$release_id-$attempt" \
      -o "$release/status.json" \
    && curl --fail --silent --show-error --connect-timeout 5 --max-time 15 \
      "https://api-runes.esotheos.fr/runes-check-$release_id.php?attempt=$attempt" \
      -o "$release/probe.json"; then

    discord_status=$(curl --silent --show-error \
      --connect-timeout 5 --max-time 15 \
      --request POST \
      --header "Content-Type: application/json" \
      --data '{}' \
      --output "$release/discord.json" \
      --write-out '%{http_code}' \
      "https://api-runes.esotheos.fr/discord-interactions.php?release=$release_id") \
      || discord_status="000"

    if [[ "$discord_status" == "401" ]] && "$php" -r '
      $status = json_decode(file_get_contents($argv[1]), true);
      $probe = json_decode(file_get_contents($argv[2]), true);
      $discord = json_decode(file_get_contents($argv[3]), true);

      exit(
        ($status["status"] ?? "") === "ok"
        && ($probe["php_version_id"] ?? 0) >= 80500
        && ($probe["php_version_id"] ?? 0) < 80600
        && ($probe["sodium"] ?? false) === true
        && ($probe["release"]["commit"] ?? "") === $argv[4]
        && ($probe["release"]["image"] ?? "") === $argv[5]
        && ($discord["message"] ?? "") === "Signature invalide."
        ? 0 : 1
      );
    ' "$release/status.json" "$release/probe.json" \
      "$release/discord.json" "$commit" "$image"; then
      healthy=1
      break
    fi
  fi

  sleep 2
done

if [[ "$healthy" != "1" ]]; then
  echo "Les vérifications après déploiement ont échoué." >&2
  exit 1
fi

rm "$live/public/runes-check-$release_id.php"
rm "$pending"
completed=1

printf 'Déploiement vérifié. Commit : %s\n' "$commit"
printf 'Sauvegarde précédente : %s\n' "$release/previous"
REMOTE