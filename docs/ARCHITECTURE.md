# Architecture

```text
backend/     API REST, contrôleurs, middlewares, repositories et migrations PDO
backoffice/  Interface PHP d’administration et client JavaScript de l’API
client/      Portail PHP, pages publiques et services d’API/authentification
flutter/     Application Flutter organisée autour de core/, data/ et features/
scripts/     Commandes CLI de migration, premier compte et publication différée
docs/        Guides d’installation, API, données et contribution
```

Les contrôleurs traduisent les requêtes HTTP en opérations sur les repositories. Les repositories centralisent les requêtes PDO. Les middlewares vérifient les JWT et appliquent les deux rôles autorisés. Les pages d’administration écrivent via les routes protégées; le portail et Flutter lisent les endpoints publics.

Les migrations numérotées dans `backend/database/migrations` définissent le schéma. `Migration` suit les fichiers exécutés dans la table `migrations`. Les seeders insèrent uniquement les rôles et paramètres nécessaires au démarrage.

Les médias sont conservés sous `backend/storage/uploads` et référencés par URL dans la base. Les statuts de publication distinguent le brouillon, la validation, la planification, la publication et l’archivage.
