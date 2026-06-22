# Runes et Destin - Backend

Backend PHP développé avec Flight PHP.

## Prérequis

PHP 8.4.14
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
