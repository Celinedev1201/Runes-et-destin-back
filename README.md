# Runes et Destin - Backend

Backend PHP développé avec Flight PHP.

## Prérequis

PHP 8.4 ou 8.5 (vérifié avec PHP 8.5.13)
Composer version 2.10.0
flightph : v3.18.1
firebase/php-jwt": 7.0
vlucas/phpdotenv": 5.6
dompdf/dompdf": 3.1

## Installation de Composer

Si Composer n'est pas installé :

Télécharger l'installateur officiel :

https://getcomposer.org/download/

Télécharger :

```text
Composer-Setup.exe
```

Lancer l'installation puis sélectionner le fichier PHP installé sur la machine.

Exemple :

```text
C:\Program Files\php-8.4.14\php.exe
```

Vérifier ensuite :

```powershell
composer --version
```

## Cloner le projet

https://github.com/Celinedev1201/Runes-et-destin-back.git

## Installation des dépendances

```powershell
composer install
```

## Configuration locale et tests

Copier `.env.exemple` vers `.env`, puis renseigner les paramètres locaux
(base MySQL, clé JWT et service d'e-mail) avant de lancer l'API.

Les tests unitaires ne nécessitent ni base de données ni fichier `.env` :

```powershell
composer test:unit
```

Pour lancer tous les tests avec `composer test`, créer un fichier `.env.testing`
contenant `APP_ENV=testing`, `DB_NAME=runes_destins_test` et les paramètres
`DB_HOST`, `DB_USER`, `DB_PASSWORD` d'une base MySQL de test préparée avec
le schéma du projet. Le bootstrap refuse toute autre base pour protéger les données.

## Problème fréquent : extension ZIP

Si Composer affiche :

```text
The zip extension and unzip/7z commands are both missing
```

Ouvrir :

```text
C:\Program Files\php-8.4.14\php.ini
```

Rechercher :

```ini
;extension=zip
```

Remplacer par :

```ini
extension=zip
```

Enregistrer puis relancer PowerShell.

Vérifier :

```powershell
php -m | findstr zip
```

Résultat attendu :

```text
zip
```

## Structure actuelle du projet

```text
Runes-et-destin-back/
│
├── public/
│   └── index.php
│
├── src/
│   ├── Config/
│   │   └── cors.php
│   │
│   ├── Controllers/
│   │   └── StatusController.php
│   │
│   └── Routes/
│       └── status.php
│
├── vendor/
├── composer.json
├── composer.lock
└── .gitignore
```

---

## Configuration Git

Le fichier `.gitignore` contient :

```gitignore
/vendor/
/.env
/.vscode/
```

## Lancer le serveur

```powershell
composer serve
```

## Authentification

L'API utilise :

- `password_hash()` pour sécuriser les mots de passe
- `password_verify()` pour la connexion
- JWT (JSON Web Token) pour l'authentification

Lors de la connexion (`POST /api/login`), un token JWT est généré et renvoyé au front.

Le front stocke :

- `user` dans le Local Storage
- `token` dans le Local Storage

La clé secrète JWT est configurée dans :

```php
.env
```

!!! Modifier la clé JWT avant toute mise en production !!!

## Gestion des pdf

installer

```powershell
composer require dompdf/dompdf
```

## Environnement local avec Docker Compose

Cette configuration lance le front, l’API et MariaDB pour le développement local. Git, Docker et Docker Compose sont nécessaires sur la machine. PHP, Composer, Node et MariaDB sont fournis par les images : il n’est pas nécessaire de les installer sur l’hôte pour utiliser cette configuration.

### Versions des conteneurs

| Service | Versions | Image locale |
| --- | --- | --- |
| API | PHP 8.5.13, Composer 2.11.3, Alpine 3.24 | `runes-api:dev` |
| Front | Node 26.14.0, Alpine 3.24 | `runes-front:dev` |
| Base de données | MariaDB 11.8.10, Alpine 3.24.4 | `runes-db:dev` |

Les dépendances PHP et JavaScript sont installées depuis `composer.lock` et `package-lock.json`. Le Dockerfile de la base fixe les paquets MariaDB à `11.8.10-r0` et reprend les scripts d’initialisation et de santé de l’image officielle `mariadb:11.8.10`, adaptés pour utiliser `su-exec`.

### Installation

Cloner les deux dépôts dans le même dossier parent :

```bash
git clone https://github.com/Celinedev1201/Runes-et-destin-back.git
git clone https://github.com/Celinedev1201/Runes-et-destin-front.git
cd Runes-et-destin-back
```

Toutes les commandes suivantes s’exécutent depuis la racine du back. Le dossier voisin doit s’appeler `Runes-et-destin-front`, comme dans le chemin de construction de `compose.yaml`.

Le back doit contenir `Dockerfile`, `Dockerfile.db`, `compose.yaml`, `001_schema.sql`, `002_seed_reference.sql`, `seed_test_users.php` et `.env.exemple`. Le front doit contenir son `Dockerfile`, son `.dockerignore` et les deux fichiers `package.json` et `package-lock.json`.

Créer le fichier de configuration local :

```bash
cp .env.exemple .env
```

Renseigner les variables suivantes dans `.env`. Remplacer les valeurs indiquées pour les mots de passe et la clé JWT :

```dotenv
APP_ENV=local
FRONTEND_URL=http://127.0.0.1:5173
DB_HOST=db
DB_NAME=runes_destins_dev
DB_USER=runes_dev
DB_PASSWORD=remplacer_par_un_mot_de_passe_local
MARIADB_ROOT_PASSWORD=remplacer_par_un_autre_mot_de_passe_local
JWT_SECRET=remplacer_par_une_cle_aleatoire
BREVO_API_KEY=
MAIL_SENDER_EMAIL=
MAIL_SENDER_NAME="Runes et Destin"
```

`DB_HOST=db` désigne le service MariaDB du réseau Compose. Pour tester les e-mails, renseigner la clé Brevo et un expéditeur validé. Les comptes fictifs décrits plus bas ne nécessitent aucun envoi d’e-mail. Le fichier `.env` reste local et doit être ignoré par Git.

Vérifier la configuration et construire les images :

```bash
docker compose config --quiet
docker compose build --pull
```

Pour générer une clé JWT avec le PHP du conteneur :

```bash
docker compose run --rm --no-deps api php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

Reporter la valeur générée dans `JWT_SECRET`, puis démarrer :

```bash
docker compose up -d --wait
docker compose ps
```

Les trois services doivent être `Healthy`. Les dépendances sont installées pendant la construction des images, sans réutiliser les dossiers `vendor` ou `node_modules` de la machine.

| Service | Adresse |
| --- | --- |
| Front | <http://127.0.0.1:5173> |
| État de l’API | <http://127.0.0.1:8085/api/status> |
| MariaDB | `db:3306`, accessible dans le réseau Compose |

L’API utilise le serveur PHP intégré sur le port interne `8000`. Le front lance Vite sur `5173`, directement avec Node. Ces serveurs servent au développement local. Le déploiement Hostinger utilise sa propre configuration PHP et le `dist` du front construit avec l’URL de production de l’API.

### Schéma, données de référence et comptes fictifs

Au premier démarrage d’un volume vide, MariaDB importe automatiquement `001_schema.sql`, puis `002_seed_reference.sql`.

Les données de référence contiennent 41 runes, 1 968 interprétations, 6 catégories, 8 rôles et 4 types de tirages. Elles ne contiennent aucun compte utilisateur ni historique de consultation.

```bash
docker compose exec -T db sh -c 'exec mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE" -e "SELECT COUNT(*) AS nb_runes FROM runes; SELECT COUNT(*) AS nb_interpretations FROM interpretations; SELECT COUNT(*) AS nb_comptes FROM users; SELECT COUNT(*) AS nb_resultats FROM results;"'
```

Sur une base neuve, les résultats attendus sont respectivement `41`, `1968`, `0` et `0`.

Créer ensuite les comptes fictifs :

```bash
docker compose exec -T api php < seed_test_users.php
```

| E-mail | Rôle | Mot de passe local |
| --- | --- | --- |
| `admin@example.test` | `admin` | `TestLocal2026!` |
| `membre@example.test` | `member` | `TestLocal2026!` |

Ces deux comptes sont vérifiés et utilisables pour se connecter. Relancer le script réinitialise uniquement ces comptes fictifs, en conservant leurs identifiants existants. Le script contrôle le mode local ou testing et le nom de la base avant toute modification.

Les scripts d’initialisation MariaDB ne se relancent pas sur un volume déjà initialisé. Pour réappliquer les seules données de référence :

```bash
docker compose exec -T db sh -c 'exec mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < 002_seed_reference.sql
```

Cette commande met à jour les références portant les mêmes identifiants ; elle ne vide pas les tables utilisateurs ou résultats.

### Tests et commandes courantes

Vérifier la plateforme PHP et lancer les tests unitaires :

```bash
docker compose exec -T api composer check-platform-reqs
docker compose exec -T api composer test:unit
```

Compiler le front dans son conteneur :

```bash
docker compose exec -T front node node_modules/vite/bin/vite.js build
```

Cette commande vérifie la compilation avec la configuration locale. Npm est absent de l’image finale du front ; les commandes Vite passent directement par Node. Le `dist` produit ici reste dans le conteneur.

Après une modification du code, d’un Dockerfile ou d’un fichier de dépendances, reconstruire et recréer les services concernés :

```bash
docker compose up -d --build --wait
```

Pour consulter les logs, arrêter et reprendre le travail sans effacer les données :

```bash
docker compose logs --tail 80 api front db
docker compose stop
docker compose up -d --wait
```

### Vérification avec une base neuve

Le projet de vérification utilise les mêmes images déjà construites et un nouveau volume. Arrêter temporairement le front et l’API habituels pour libérer leurs ports :

```bash
docker compose stop front api &&
docker compose -p runes-destin-verification up -d --no-build --wait &&
docker compose -p runes-destin-verification exec -T db sh -c 'exec mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE" -e "SELECT COUNT(*) AS nb_runes FROM runes; SELECT COUNT(*) AS nb_interpretations FROM interpretations; SELECT COUNT(*) AS nb_comptes FROM users; SELECT COUNT(*) AS nb_resultats FROM results;"'
```

Le volume de ce projet doit être neuf : attendre `41` runes, `1968` interprétations, `0` compte et `0` résultat. S’il existe déjà, ses données ne sont pas automatiquement réinitialisées.

Valider les comptes fictifs, les tests PHP et la compilation :

```bash
docker compose -p runes-destin-verification exec -T api php < seed_test_users.php &&
docker compose -p runes-destin-verification exec -T api composer test:unit &&
docker compose -p runes-destin-verification exec -T front node node_modules/vite/bin/vite.js build
```

Une fois la vérification terminée, supprimer uniquement ce projet temporaire et reprendre l’environnement habituel :

```bash
docker compose -p runes-destin-verification down -v &&
docker compose up -d --no-build --wait
```

Le `down -v` de ce bloc cible le projet `runes-destin-verification` et son volume temporaire. Le projet habituel s’appelle `runes-destin`.

### Analyse des images avec Trivy

L’outil utilisé est **Trivy 0.77.0**, lancé avec l’image `aquasec/trivy:0.77.0`. Il analyse les archives des images finales ; le socket Docker n’est pas monté dans le scanner. Sa base de vulnérabilités est conservée dans le volume `runes-trivy-cache`.

Scanner les trois images, sans filtre de gravité ni exclusion des vulnérabilités non corrigées :

```bash
(
  set -eu
  mkdir -p /tmp/runes-trivy
  for service in api front db; do
    docker save -o "/tmp/runes-trivy/${service}.tar" "runes-${service}:dev"
    docker run --rm \
      --mount "type=bind,source=/tmp/runes-trivy/${service}.tar,target=/scan/image.tar,readonly" \
      --mount type=volume,source=runes-trivy-cache,target=/root/.cache/trivy \
      aquasec/trivy:0.77.0 image \
      --scanners vuln \
      --exit-code 1 \
      --format json \
      --input /scan/image.tar \
      > "/tmp/runes-trivy/${service}.json"
  done
)
```

Les rapports JSON sont enregistrés dans `/tmp/runes-trivy`. Le bloc s’arrête avec une erreur si un scan détecte une vulnérabilité ou échoue. Il faut relancer les scans après une reconstruction ou une mise à jour des dépendances.

Résultats vérifiés le **1er décembre 2026** :

| Image finale | Paquets analysés | Vulnérabilités détectées |
| --- | --- | --- |
| API Alpine | 47 paquets Alpine, 38 paquets Composer | 0 |
| Front Alpine | 19 paquets Alpine, 170 paquets Node | 0 |
| MariaDB Alpine | 58 paquets Alpine | 0 |

Les premières images avaient produit 3 063 alertes pour l’API Debian, 3 pour le front incluant npm, 247 pour MariaDB Ubuntu et 459 pour la variante MariaDB UBI. Les changements comprennent la mise à jour de Dompdf en 3.1.6, le passage à Alpine et le remplacement de `gosu` par `su-exec` dans la base.

Les trois alertes du front concernaient les copies de `glob` et `minimatch` fournies avec npm. Npm sert encore dans l’étape intermédiaire d’installation des dépendances, puis il est retiré de l’image finale. Le résultat zéro porte sur les images finales et les paquets reconnus par Trivy ; il ne valide pas cette étape intermédiaire ni le code de l’application.

### Remise à zéro des données locales

Pour le projet habituel `runes-destin`, le volume actif est `runes-destin_db_data_alpine`. Sa suppression efface les comptes et les tirages locaux. Le volume antérieur à la migration, `runes-destin_db_data`, est conservé séparément.

Depuis un environnement démarré, arrêter les écritures de l’application, sauvegarder la base puis recréer uniquement le volume actif :

```bash
umask 077
docker compose stop front api &&
docker compose exec -T db sh -c 'exec mariadb-dump --single-transaction --quick --routines --events --triggers -uroot -p"$MARIADB_ROOT_PASSWORD" "$MARIADB_DATABASE"' \
  > /tmp/runes-db-avant-reset.sql &&
test -s /tmp/runes-db-avant-reset.sql &&
docker compose down &&
docker volume rm runes-destin_db_data_alpine &&
docker compose up -d --wait &&
docker compose exec -T api php < seed_test_users.php
```

Cette remise à zéro réimporte le schéma et les références, puis crée les deux comptes fictifs. Conserver la sauvegarde SQL en dehors du dépôt si les données doivent être gardées ; `/tmp` est un emplacement temporaire.

### Validation réalisée le 1er décembre 2026

Le projet `runes-destin-verification` a démarré avec ses trois services `Healthy` et un nouveau volume : 41 runes, 1 968 interprétations, aucun compte ni résultat avant l’ajout des comptes fictifs. La création des deux comptes, les 9 tests unitaires PHP et la compilation du front ont réussi. Le projet temporaire et son volume ont ensuite été supprimés ; les trois services habituels ont redémarré `Healthy`.

La migration des données locales vers MariaDB 11.8.10 a également été réalisée depuis une sauvegarde SQL, dans un nouveau volume. La connexion, les anciens tirages et l’ouverture des PDF ont été vérifiés dans le navigateur.
