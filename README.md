# Tourisme Ivoire

Application Flutter multiplateforme, API PHP/PDO et interface d’administration pour découvrir le patrimoine ivoirien. Le projet utilise MySQL/MariaDB; il n’utilise pas Firebase ni Supabase.

## Pré-requis

- Flutter/Dart compatibles avec la contrainte du [`pubspec.yaml`](./pubspec.yaml)
- PHP 8.2+ avec PDO MySQL, JSON, OpenSSL, Fileinfo, Mbstring et `allow_url_fopen`
- MySQL 8+ ou MariaDB compatible avec les scripts
- Apache avec `mod_rewrite` (ou un serveur configuré pour rediriger les routes vers `backend/public/index.php`)

## Base de données et migrations

Flutter communique avec l’API PHP en HTTP; seul le backend PHP se connecte à MySQL. Ne mettez jamais les identifiants MySQL dans Flutter.

Pour une base neuve vide, importez `database/tourisme_ivoire.sql` dans phpMyAdmin, ou configurez `backend/.env` puis lancez `php backend/migrate.php` depuis la racine du projet. Le lanceur applique le schéma et les migrations PHP versionnées. `php backend/migrate.php --status` indique les migrations en attente.

Le SQL d’installation crée 40 tables InnoDB en utf8mb4 sans données de démonstration. L’import est non destructif; il ne supprime pas une ancienne base. Les rôles utilisent `utilisateurs.role`, avec une clé étrangère vers `roles.code` et des contraintes SQL limitant le catalogue à `Sadmin` et `Client`. Sur une base existante, `php backend/migrate.php` copie les associations de rôles, valide qu’elles ne sont pas multiples ou personnalisées, puis archive l’ancienne table `utilisateurs_roles` et les valeurs historiques `is_demo` afin de conserver les données et permettre le retour via `database/migrations/20261113_001_user_role_and_demo_cleanup.down.sql`. Les migrations suivantes ajoutent le stockage des codes d’ouverture à usage unique du back-office, limitent le catalogue aux deux rôles autorisés et archivent par renommage les tables sans usage constaté; les scripts de retour sont fournis dans `database/migrations/`.

Avant toute mise à niveau d’une base qui contient des données, exporte et vérifie une sauvegarde complète, et sauvegarde aussi `backend/public/uploads`. Par exemple, depuis PowerShell avec les outils MySQL installés :

```powershell
mysqldump --single-transaction --routines --triggers --events --default-character-set=utf8mb4 -h 127.0.0.1 -u root -p tourisme_ivoire > sauvegarde_tourisme_ivoire.sql
if ($LASTEXITCODE -ne 0) { throw "Échec de la sauvegarde MySQL" }
```

Vérifie que le fichier exporté est présent et non vide, et teste sa restauration dans une base de test avant d’appliquer les migrations. Les modifications DDL MySQL ne sont pas annulables par transaction; le script `.down.sql` n’est pas un substitut à une sauvegarde externe. `php backend/migrate.php --status` est une consultation en lecture seule et ne prouve ni l’existence d’une sauvegarde ni la validité des données.

## Backend PHP

1. Placer le projet dans `htdocs/tourisme_ivoire` ou créer un VirtualHost dont la racine publique est `backend/public`.
2. Copier `backend/.env.example` vers `backend/.env`; définir les paramètres MySQL et remplacer `JWT_SECRET` par une valeur aléatoire de 32 caractères minimum. Le répertoire PHP `upload_tmp_dir` et `backend/public/uploads/avatars` doivent être accessibles en écriture au processus PHP; les réponses API ne doivent pas afficher les avis/erreurs PHP.
3. Activer PDO MySQL, OpenSSL, Fileinfo et Mbstring; activer `mod_rewrite` si nécessaire. Exécuter `php backend/migrate.php` depuis la racine du projet pour créer/mettre à jour la base.
4. Pour une installation locale, configurer `CORS_ORIGIN` avec l’origine exacte de l’application web, `MAIL_FROM` avec l’adresse d’envoi. Cette valeur permet d’envoyer les codes de réinitialisation par courriel. En production, utiliser HTTPS et désactiver les erreurs détaillées.
5. Après la création de la base, lancez `php backend/create_sadmin.php` depuis la racine du projet. La commande demande le nom, l’adresse e-mail et un mot de passe saisi de façon masquée, puis crée le premier compte `Sadmin` dans `utilisateurs` et lui attribue ce rôle. Un seul compte Sadmin initial peut être créé par cette commande.
6. L’administration est accessible à `/admin/login.php` quand le VirtualHost sert `backend/public`. Après connexion dans Flutter, un compte Sadmin ouvre le back-office via un code aléatoire à usage unique, valable 60 secondes et transmis dans le fragment d’URL (jamais dans la requête HTTP); un Sadmin avec une session Flutter restaurée est redirigé de la même façon. L’application utilise seulement les rôles `Sadmin` et `Client`. Le Sadmin peut créer un compte depuis le module « Utilisateurs » et attribuer/promouvoir un autre Sadmin; les inscriptions publiques reçoivent toujours le rôle `Client`.

Le back-office permet notamment de gérer les utilisateurs et leurs rôles, les destinations, les contenus patrimoniaux, les visites virtuelles, les images, les quiz, les vidéos, les catégories, les réservations et les notifications. Les visites virtuelles ne peuvent être activées que si leur destination ou patrimoine associé est publié. Les demandes de réinitialisation de mot de passe sont limitées à trois par compte et par heure; chaque nouveau code invalide les précédents.

### Espace client Web

L’espace client Web est servi sous `/client/` et conserve le jeton Bearer côté serveur dans une session PHP `HttpOnly`; le navigateur ne reçoit pas le jeton API. Apache peut servir le portail et l’API sur le même VirtualHost. Avec le serveur PHP intégré, il faut deux processus distincts : le portail attend une réponse de l’API pendant sa requête, donc un seul processus PHP se bloquerait en s’appelant lui-même. Depuis la racine du projet, lancez ces commandes dans deux terminaux :

```powershell
# Terminal 1 : API et administration
php -S 127.0.0.1:8000 -t backend/public backend/router.php

# Terminal 2 : portail client (même racine publique, processus distinct)
php -S 127.0.0.1:8001 -t backend/public backend/router.php
```

Dans `backend/.env`, configurez `CLIENT_API_BASE_URL=http://localhost:8000/`. Ouvrez ensuite le portail à `http://127.0.0.1:8001/client/` et l’administration à `http://127.0.0.1:8000/admin/login.php`. N’ouvrez pas le portail sur le port 8000 avec `php -S`, car l’appel PHP vers l’API se bloquerait. Le portail fournit le profil, les réservations, favoris, historique du passeport, notifications, préférences, réinitialisation et changement de mot de passe, ainsi qu’une messagerie d’assistance reliée au back-office (`/admin/support.php`).

La migration `20261117_010_customer_support.php` ajoute uniquement les tables nécessaires aux demandes et messages d’assistance; elle est appliquée par `php backend/migrate.php`. Les demandes de réservation en attente peuvent être annulées; les réservations confirmées doivent être traitées avec l’assistance. Aucun paiement en ligne ni historique de transactions n’est actuellement intégré: le portail présente les montants issus des réservations sans les qualifier de paiements ou factures.

Les contrôleurs sont sous `backend/controllers`, la configuration et les services dans `backend/config` et `backend/services`. Les demandes de transport sont des réservations sans paiement intégré.

## Application Flutter

À la racine du projet :

```powershell
flutter pub get
flutter analyze
flutter test
flutter run --dart-define=API_BASE_URL=http://10.0.2.2/tourisme_ivoire/backend/public/
```

L’adresse `10.0.2.2` est celle de l’émulateur Android pour joindre la machine hôte. Remplacez-la par l’adresse de votre serveur sur un appareil physique. La valeur par défaut de l’API convient à l’émulateur Android.

## Fonctionnalités et limites d’intégration

L’application comprend l’authentification (inscription Client, photo de profil facultative JPEG/PNG/WebP jusqu’à 5 Mo), l’exploration et les favoris, le transport et les demandes de réservation, les vidéos et interactions, les quiz, le passeport/badges, les notifications, les paramètres d’accessibilité, le patrimoine, la carte externe et une bibliothèque hors ligne pour le texte des destinations.

Le streaming en direct, la traduction vocale, la réalité augmentée, les notifications push et les médias hors ligne nécessitent des fournisseurs/configurations qui ne sont pas inclus. Ils ne sont donc pas présentés comme fonctionnels. Les données de démonstration doivent être vérifiées et publiées par un éditeur avant d’apparaître comme informations officielles.

http://127.0.0.1:8000/admin/login.php

http://127.0.0.1:8001/client/


# Terminal 1 : API et administration
php -S 127.0.0.1:8000 -t backend/public backend/router.php

# Terminal 2 : portail client (même racine publique, processus distinct)
php -S 127.0.0.1:8001 -t backend/public backend/router.php



## Référentiel des divisions administratives

Le schéma géographique est étendu sans suppression de tables ni de données. Il conserve les divisions déjà enregistrées et ajoute les codes, le type de district et les rattachements 1-N. Les 31 régions sont rattachées aux districts ordinaires; les départements des districts autonomes sont rattachés directement au district. La table historique districts_regions reste en place pour compatibilité.

Après application des migrations avec php backend/migrate.php, générez un script idempotent à partir de l’API ANStat :

    php backend/import_official_divisions.php database/divisions_seed.sql

Le générateur vérifie les volumes publiés attendus (14 districts, dont 2 autonomes, 31 régions, 111 départements) et n’écrit aucun fichier si les résultats sont incomplets ou incompatibles. Il ne contacte pas la base et ne supprime aucune donnée. Importez ensuite database/divisions_seed.sql dans phpMyAdmin. Les codes ANStat proviennent du référentiel 2021; les volumes actuels sont recoupés avec les pages institutionnelles DGAT et SIGADT.

Routes : GET /api/districts, GET /api/regions?district_id=ID, GET /api/departements?region_id=ID. Pour un district autonome, utilisez GET /api/departements?district_id=ID. Les identifiants sont validés et les requêtes filtrées utilisent PDO préparé.

### Espace client Web

L’espace client Web est servi sous `/client/` (ex. `http://127.0.0.1:8001/client/` avec les deux serveurs locaux décrits plus haut). Il réutilise les API d’authentification et conserve le jeton Bearer côté serveur dans une session PHP `HttpOnly`; le navigateur ne reçoit pas le jeton API. L’URL d’API se déduit du VirtualHost public. Pour une topologie différente, définir `CLIENT_API_BASE_URL` dans `backend/.env` (URL de base terminée par `/`). Le portail fournit le profil, les réservations, favoris, historique du passeport, notifications, préférences, réinitialisation et changement de mot de passe, ainsi qu’une messagerie d’assistance reliée au back-office (`/admin/support.php`).

La migration `20261117_010_customer_support.php` ajoute uniquement les tables nécessaires aux demandes et messages d’assistance; elle est appliquée par `php backend/migrate.php`. Les demandes de réservation en attente peuvent être annulées; les réservations confirmées doivent être traitées avec l’assistance. Aucun paiement en ligne ni historique de transactions n’est actuellement intégré: le portail présente les montants issus des réservations sans les qualifier de paiements ou factures.
