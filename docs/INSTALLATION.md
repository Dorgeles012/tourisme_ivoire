# Installation

## Prérequis

- PHP 8.1 ou supérieur avec `pdo_mysql`, `json`, `fileinfo`, `mbstring` et cURL (recommandé)
- MySQL 8 ou MariaDB compatible avec les migrations InnoDB et JSON
- Apache avec `mod_rewrite`, ou un serveur web configuré avec des règles équivalentes
- Flutter 3.x uniquement pour l’application mobile

## Configuration

Copiez `.env.example` en `.env`. Renseignez `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `APP_URL`, `API_BASE_URL`, `CORS_ALLOWED_ORIGINS` et un secret `JWT_SECRET` imprévisible. En production, désactivez `APP_DEBUG` et servez les hôtes en HTTPS.

## Schéma et premier compte

Depuis la racine du projet :

```sh
php scripts/migrate.php migrate
php scripts/migrate.php seed
php scripts/create-admin.php
```

Le script d’administration demande le nom, l’adresse e-mail et un mot de passe confirmé dans le terminal. Il s’arrête si un super administrateur existe déjà.

## Hôtes web

Configurez un hôte API dont la racine documentaire est `backend/public` afin que `/api/v1/...` arrive sur `index.php`. Configurez un hôte portail sur `client/public`. Le Back Office doit être accessible sous `/backoffice` à partir de la racine du projet, avec l’API autorisée dans CORS. Les chemins de base peuvent être ajustés avec `API_BASE_URL`, `BACKOFFICE_BASE_URL` et `CLIENT_BASE_PATH`.

Le serveur intégré de PHP ne lit pas les `.htaccess`; utilisez Apache ou ajoutez des routeurs adaptés avant de le considérer comme une configuration de déploiement.

## Flutter

```sh
cd flutter
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

Sur iOS Simulator, remplacez l’adresse de l’émulateur Android par celle de votre API locale.

## Exploitation

- Exécutez `php scripts/migrate.php status` pour connaître l’état des migrations.
- Planifiez `php scripts/publish-scheduled.php` avec CRON.
- Stockez les secrets hors du dépôt et limitez l’accès en écriture à `backend/storage/uploads` et `backend/storage/logs`.
- Sauvegardez la base et les médias selon la politique d’exploitation du site.
