# Tourisme Ivoire

Plateforme de promotion touristique de la Côte d’Ivoire : API PHP/MySQL, Back Office PHP, portail web PHP et application Flutter.

## Stack

- PHP 8.1+, PDO et MySQL 8 / MariaDB
- API REST JSON sous `/api/v1/`
- Back Office et portail en PHP, HTML, CSS et JavaScript sans framework
- Application Flutter 3 / Dart
- Authentification JWT. Les seuls rôles sont `super_admin` et `user`.

## Démarrage local

1. Créez une base MySQL nommée `tourisme_ivoire` (ou choisissez un autre nom dans `.env`).
2. Copiez `.env.example` vers `.env`, puis renseignez les paramètres de base de données et un `JWT_SECRET` aléatoire.
3. Appliquez le schéma et les paramètres initiaux :

   ```sh
   php scripts/migrate.php migrate
   php scripts/migrate.php seed
   php scripts/create-admin.php
   ```

4. Configurez Apache pour servir `backend/public` à l’adresse `APP_URL`, `client/public` à l’adresse du portail et le dossier `backoffice` sous `/backoffice`. Activez `mod_rewrite` et autorisez les fichiers `.htaccess`.
5. Lancez l’API et le portail dans des hôtes séparés si vous utilisez le serveur PHP intégré. Configurez `API_BASE_URL`, `APP_URL` et `CORS_ALLOWED_ORIGINS` en conséquence.
6. Pour Flutter, exécutez `flutter pub get`, puis lancez l’app avec `--dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1` et, si le portail a un hôte séparé, `--dart-define=WEB_BASE_URL=http://10.0.2.2:8080` sur l’émulateur Android. Le carrousel d’accueil utilise le slug `accueil`; vous pouvez le changer avec `--dart-define=HOME_CAROUSEL_SLUG=...`.

Voir [Installation](docs/INSTALLATION.md), [API](docs/API.md), [Back Office](docs/BACKOFFICE.md), [Architecture](docs/ARCHITECTURE.md) et [Base de données](docs/DATABASE.md).

## Accéder au portail Web et au Back Office

### 1. Préparer la base et créer le compte administrateur

Depuis la racine du projet, copiez `.env.example` vers `.env` et indiquez les paramètres de votre base MySQL. Générez une clé JWT aléatoire avec cette commande, puis collez le résultat après `JWT_SECRET=` dans `.env` :

```powershell
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

L’API ne peut pas connecter un compte sans cette clé : elle signe le jeton d’authentification avec `JWT_SECRET`. Pour une installation locale, les valeurs d’URL peuvent être :

```dotenv
APP_URL=http://localhost:8000
CLIENT_URL=http://localhost:8080
API_BASE_URL=http://localhost:8000/api/v1
CORS_ALLOWED_ORIGINS=http://localhost:8080
```

Démarrez MySQL, puis exécutez dans PowerShell :

```powershell
php scripts/migrate.php migrate
php scripts/migrate.php seed
php scripts/create-admin.php
```

Le dernier script demande le prénom, le nom, l’adresse e-mail et un mot de passe d’au moins 12 caractères. Ces informations sont les identifiants du Back Office. Il n’existe pas de mot de passe administrateur par défaut. Le script refuse de créer un deuxième super administrateur.

### 2. Démarrer en local sans configurer Apache (recommandé)

Cette méthode démarre l’API et le site avec le serveur PHP intégré. Elle convient au développement local uniquement. Gardez les deux fenêtres PowerShell ouvertes.

Dans la **première fenêtre**, depuis la racine du projet, démarrez l’API :

```powershell
php -S localhost:8000 -t backend/public backend/public/index.php
```

Dans la **seconde fenêtre**, toujours depuis la racine du projet, démarrez le portail et le Back Office :

```powershell
php -S localhost:8080 -t client/public scripts/dev-web-router.php
```

Ouvrez ensuite http://localhost:8080/.
Le Back Office est sur http://localhost:8080/backoffice/pages/login.php
L’API répond sur `http://localhost:8000/api/v1/settings/public`.

Si PowerShell indique que `php` est introuvable, utilisez le chemin complet de PHP, par exemple `C:\xampp\php\php.exe`, dans les deux commandes. Si le terminal indique que le port est déjà utilisé, fermez l’autre serveur ou choisissez un port libre et mettez à jour `APP_URL`, `API_BASE_URL` et `CORS_ALLOWED_ORIGINS` dans `.env`.

### 3. Configurer Apache (optionnel)

Le portail doit être servi depuis `client/public`, l’API depuis `backend/public`, et le dossier `backoffice` doit être disponible sous l’URL `/backoffice`. Activez `mod_rewrite`, `mod_alias` et `mod_headers`, et autorisez les `.htaccess` avec `AllowOverride All`.

Exemple de configuration Apache pour le développement (remplacez le chemin par celui de votre copie du projet) :

```apache
Listen 8000
Listen 8080

<VirtualHost *:8000>
    ServerName localhost
    DocumentRoot "C:/chemin/vers/tourisme_app/backend/public"
    <Directory "C:/chemin/vers/tourisme_app/backend/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>

<VirtualHost *:8080>
    ServerName localhost
    DocumentRoot "C:/chemin/vers/tourisme_app/client/public"
    <Directory "C:/chemin/vers/tourisme_app/client/public">
        AllowOverride All
        Require all granted
    </Directory>
    Alias /backoffice "C:/chemin/vers/tourisme_app/backoffice"
    <Directory "C:/chemin/vers/tourisme_app/backoffice">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Redémarrez Apache après avoir enregistré sa configuration. Les fichiers `.env` et les mots de passe ne doivent jamais être publiés sur un serveur public.

### 4. Ouvrir les pages et se connecter

- **Portail Web** : [http://localhost:8080/](http://localhost:8080/)
- **Connexion visiteur** : [http://localhost:8080/connexion](http://localhost:8080/connexion). Un visiteur peut aussi créer son compte sur `/inscription`.
- **Connexion Back Office** : [http://localhost:8080/backoffice/pages/login.php](http://localhost:8080/backoffice/pages/login.php)
- **API** : `http://localhost:8000/api/v1`

Dans le Back Office, connectez-vous avec l’adresse e-mail et le mot de passe saisis lors de `php scripts/create-admin.php`. Seul un compte ayant le rôle `super_admin` peut ouvrir le tableau de bord et administrer la plateforme. Les comptes visiteurs (`user`) se connectent au portail, mais n’ont pas accès au Back Office.

Si le navigateur affiche `ERR_CONNECTION_REFUSED` ou « connexion refusée », vérifiez que les deux commandes `php -S` tournent toujours dans leurs fenêtres, ou qu’Apache est démarré si vous avez choisi cette méthode. Testez d’abord `http://localhost:8000/api/v1/settings/public`, puis `http://localhost:8080/`. Si l’API répond mais pas le portail, vérifiez le deuxième serveur et le port 8080. Si les pages s’ouvrent mais que la connexion échoue, vérifiez MySQL, `API_BASE_URL` et `CORS_ALLOWED_ORIGINS` dans `.env`.

## Publications programmées

Ajoutez `php /chemin/du/projet/scripts/publish-scheduled.php` à une tâche CRON périodique. Le script ne publie que les contenus dont le statut est `scheduled` et dont la date est échue.

## Règles de contenu

Les contenus publics sont lus depuis l’API et la base de données. Les éléments non publiés ne sont pas exposés par les listes publiques. Ne créez pas de contenu touristique fictif dans le code. Les migrations destructives `rollback` doivent être réservées aux environnements de développement.
