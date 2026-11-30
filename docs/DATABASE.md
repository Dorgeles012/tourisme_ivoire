# Base de données

Le schéma est construit par les migrations `001` à `024` dans `backend/database/migrations`.

## Identité et contrôle

- `roles` ne contient que `super_admin` et `user`.
- `users.role_id` référence `roles.id`; `users.email` est unique et le mot de passe est stocké haché.
- `activity_logs` conserve les opérations administratives et `publication_history` les changements de publication.
- `application_settings` conserve les paramètres du site regroupés par catégorie.

## Catalogue touristique

`regions` est référencé par `destinations`, `tourist_sites`, `activities` et `heritage`. `categories` peut être hiérarchique et associe ses contenus via `category_content`. Les tables de contenus portent un slug unique, un statut de publication et leurs champs éditoriaux. `galleries`, `media` et les pivots de médias relient les fichiers aux contenus.

## CMS

`pages` possède plusieurs `page_sections`. `carousels` possède plusieurs `carousel_slides`. `content_placements` relie plateforme, page, section facultative, type et identifiant du contenu avec une position d’affichage.

Utilisez les migrations comme source de vérité pour les types, contraintes et index. N’altérez pas une migration déjà appliquée en production; ajoutez une nouvelle migration versionnée.
