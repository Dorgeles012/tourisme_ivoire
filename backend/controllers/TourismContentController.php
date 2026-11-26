<?php
declare(strict_types=1);

final class TourismContentController
{
    public static function index(string $module, ?string $slug): never
    {
        try {
            json_response(['data' => TourismContentService::publicIndex(db(), $module, $slug, $_GET)]);
        } catch (InvalidArgumentException) {
            api_error('content_type_not_found', 'Type de contenu inconnu.', 404);
        } catch (OutOfBoundsException) {
            api_error('content_not_found', 'Contenu introuvable.', 404);
        }
    }

    public static function adminSave(string $module, bool $updateOnly): never
    {
        $actorId = AuthMiddleware::requireRole(['Sadmin']);
        $data = request_json();
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        if ($updateOnly && (!$id || $id < 1)) {
            api_error('validation_error', 'Un identifiant valide est requis pour modifier un contenu.', 422);
        }
        if (!$updateOnly && array_key_exists('id', $data) && $data['id'] !== null && $data['id'] !== '') {
            api_error('validation_error', 'Ne fournissez pas d’identifiant lors de la création.', 422);
        }
        try {
            $result = TourismContentService::save(db(), $module, $data, $actorId, 'api');
        } catch (InvalidArgumentException $error) {
            api_error('validation_error', $error->getMessage(), 422);
        } catch (OutOfBoundsException $error) {
            api_error('not_found', $error->getMessage(), 404);
        } catch (DomainException) {
            api_error('forbidden', 'Un compte Sadmin actif est requis.', 403);
        }
        json_response(['data' => $result], $result['created'] ? 201 : 200);
    }

    public static function adminDelete(string $module, int $id): never
    {
        $actorId = AuthMiddleware::requireRole(['Sadmin']);
        try {
            TourismContentService::delete(db(), $module, $id, $actorId, 'api');
        } catch (InvalidArgumentException $error) {
            api_error('validation_error', $error->getMessage(), 422);
        } catch (OutOfBoundsException $error) {
            api_error('not_found', $error->getMessage(), 404);
        } catch (DomainException) {
            api_error('forbidden', 'Un compte Sadmin actif est requis.', 403);
        }
        json_response(['data' => ['deleted' => true, 'id' => $id]]);
    }
}
