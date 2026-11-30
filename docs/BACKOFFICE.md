# Guide du Back Office

Le Back Office est réservé aux comptes `super_admin`. Connectez-vous avec le compte créé par `scripts/create-admin.php`. L’interface utilise l’API; les contrôleurs côté serveur vérifient également le JWT et le rôle.

## Contenus

Les listes proposent recherche, filtre de publication, création, modification et suppression pour les destinations, sites touristiques, activités, patrimoine, actualités, événements, régions, catégories et galeries. Les formulaires de contenu reprennent les champs disponibles dans les migrations et l’API. Les statuts gérés sont `draft`, `pending`, `validated`, `scheduled`, `published`, `unpublished` et `archived`.

## CMS et présentation

Les pages CMS et sections contrôlent le contenu par page; les carrousels regroupent leurs diapositives; les placements associent plateforme, page, section, type de contenu, identifiant et position. La bibliothèque de médias importe plusieurs fichiers en envoyant chaque fichier séparément à l’API. Un média utilisé par du contenu ne peut pas être supprimé.

## Comptes et configuration

La gestion des utilisateurs permet de modifier les rôles entre `super_admin` et `user`. L’API bloque la suppression, la désactivation ou la rétrogradation du dernier super administrateur. Les paramètres proviennent de la table `application_settings`; les journaux sont en lecture seule.

## Accès

La connexion du navigateur conserve le jeton d’accès dans `localStorage`. Utilisez HTTPS en production, protégez l’accès au dossier et faites expirer les sessions conformément à la politique d’exploitation.
