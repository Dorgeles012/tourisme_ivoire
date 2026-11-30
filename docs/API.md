# API REST

Toutes les réponses sont au format JSON avec `success`, `message`, `data` et, pour les listes paginées, `meta.pagination`. La base de l’API est `/api/v1`. Les requêtes privées utilisent `Authorization: Bearer <access_token>`.

## Authentification

| Méthode | Endpoint | Accès |
|---|---|---|
| POST | `/auth/register` | Public, rôle attribué `user` |
| POST | `/auth/login` | Public |
| POST | `/auth/refresh` | Refresh token |
| POST | `/auth/logout` | Authentifié |
| POST | `/auth/forgot-password` | Public |
| POST | `/auth/reset-password` | Public |

## Contenus publics

GET listes et détails par identifiant : `/destinations`, `/tourist-sites`, `/regions`, `/categories`, `/activities`, `/heritage`, `/news`, `/events`, `/galleries`. Les listes acceptent notamment `page`, `per_page`, `search`, `status`, `region_id` et `module` selon le type. Les visiteurs ne reçoivent que les éléments publiés ou actifs. `/public-content/{type}/{slug}` fournit une fiche publique par slug.

Autres endpoints publics : `GET /search?q=...`, `GET /pages/{slug}`, `GET /carousels/{slug}`, `GET /settings/public` et `GET /events/upcoming`.

## Administration

Les écritures sont protégées par les middlewares JWT et `super_admin` sous `/admin`. Les ressources CRUD comprennent destinations, sites touristiques, régions, catégories, activités, patrimoine, actualités, événements, galeries, pages, sections, carrousels, diapositives, placements, médias, utilisateurs, paramètres et journaux. Les routes détaillées figurent dans `backend/public/index.php`.

Le rôle `user` n’accorde pas l’accès au Back Office. Les opérations qui supprimeraient, désactiveraient ou rétrograderaient le dernier `super_admin` sont refusées.

## Exemple

```http
GET /api/v1/destinations?page=1&per_page=12&status=published
Accept: application/json
```

```json
{
  "success": true,
  "message": "Data retrieved successfully.",
  "data": [],
  "meta": {"pagination": {"total": 0, "per_page": 12, "current_page": 1, "last_page": 1}}
}
```

Les réponses d’erreur utilisent un code HTTP approprié et un message JSON; les erreurs de validation incluent les champs invalides dans `errors`.
