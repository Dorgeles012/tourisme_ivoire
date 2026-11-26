<?php
declare(strict_types=1);

/** Shared persistence and publication rules for editorial tourism content. */
final class TourismContentService
{
    private const MODULES = [
        'actualites' => [
            'table' => 'actualites', 'name' => 'titre', 'required' => ['titre', 'contenu'],
            'write' => ['titre','slug','resume','contenu','categorie','image_url','statut','published_at'],
            'public' => 'id,titre AS nom,slug,resume,contenu,categorie,image_url,statut,published_at,created_at,updated_at',
            'search' => ['titre','resume'], 'order' => 'COALESCE(published_at,created_at) DESC',
        ],
        'promotions' => [
            'table' => 'promotions', 'name' => 'titre', 'required' => ['titre','description','date_debut','date_fin'],
            'write' => ['titre','slug','description','reduction','date_debut','date_fin','image_url','statut'],
            'public' => 'id,titre AS nom,slug,description,reduction,date_debut,date_fin,image_url,statut,created_at,updated_at',
            'search' => ['titre','description'], 'order' => 'date_debut DESC',
        ],
        'hebergements' => [
            'table' => 'hebergements', 'name' => 'nom', 'required' => ['nom','description'],
            'write' => ['nom','slug','type','description','localite','adresse','telephone','site_web','prix_min','devise','image_url','statut'],
            'public' => 'id,nom,slug,type,description,localite,adresse,telephone,site_web,prix_min,devise,image_url,statut,created_at,updated_at',
            'search' => ['nom','description'], 'order' => 'updated_at DESC',
        ],
        'activites' => [
            'table' => 'activites_touristiques', 'name' => 'nom', 'required' => ['nom','description'],
            'write' => ['nom','slug','type','description','localite','adresse','duree','prix','devise','image_url','statut'],
            'public' => 'id,nom,slug,type,description,localite,adresse,duree,prix,devise,image_url,statut,created_at,updated_at',
            'search' => ['nom','description'], 'order' => 'updated_at DESC',
        ],
    ];

    public static function modules(): array
    {
        return self::MODULES;
    }

    public static function publicIndex(PDO $pdo, string $module, ?string $slug, array $query = []): array
    {
        $config = self::config($module);
        $where = "statut='publie' AND deleted_at IS NULL AND is_demo=0";
        if ($module === 'actualites') $where .= ' AND (published_at IS NULL OR published_at<=NOW())';
        if ($module === 'promotions') $where .= ' AND date_debut<=NOW() AND date_fin>=NOW()';

        if ($slug !== null) {
            $statement = $pdo->prepare('SELECT ' . $config['public'] . ' FROM ' . $config['table'] . ' WHERE ' . $where . ' AND slug=? LIMIT 1');
            $statement->execute([$slug]);
            $row = $statement->fetch();
            if (!$row) throw new OutOfBoundsException('Contenu introuvable.');
            return $row;
        }

        $page = max(1, (int)($query['page'] ?? 1));
        $perPage = min(50, max(1, (int)($query['per_page'] ?? 20)));
        $search = trim((string)($query['q'] ?? ''));
        $params = [];
        if ($search !== '') {
            $where .= ' AND (' . implode(' OR ', array_map(static fn(string $column): string => $column . ' LIKE ?', $config['search'])) . ')';
            foreach ($config['search'] as $_) $params[] = '%' . $search . '%';
        }

        $count = $pdo->prepare('SELECT COUNT(*) FROM ' . $config['table'] . ' WHERE ' . $where);
        $count->execute($params);
        $statement = $pdo->prepare('SELECT ' . $config['public'] . ' FROM ' . $config['table'] . ' WHERE ' . $where . ' ORDER BY ' . $config['order'] . ' LIMIT ? OFFSET ?');
        foreach ($params as $index => $value) $statement->bindValue($index + 1, $value, PDO::PARAM_STR);
        $statement->bindValue(count($params) + 1, $perPage, PDO::PARAM_INT);
        $statement->bindValue(count($params) + 2, ($page - 1) * $perPage, PDO::PARAM_INT);
        $statement->execute();
        return [
            'items' => $statement->fetchAll(),
            'pagination' => ['page' => $page, 'per_page' => $perPage, 'total' => (int)$count->fetchColumn()],
        ];
    }

    public static function adminList(PDO $pdo, string $module): array
    {
        $config = self::config($module);
        $statement = $pdo->query('SELECT id,' . $config['name'] . ' AS titre,slug,statut,updated_at FROM ' . $config['table'] . ' WHERE deleted_at IS NULL ORDER BY updated_at DESC LIMIT 200');
        return $statement->fetchAll();
    }

    public static function adminFind(PDO $pdo, string $module, int $id): ?array
    {
        if ($id < 1) return null;
        $config = self::config($module);
        $statement = $pdo->prepare('SELECT * FROM ' . $config['table'] . ' WHERE id=? AND deleted_at IS NULL LIMIT 1');
        $statement->execute([$id]);
        return $statement->fetch() ?: null;
    }

    public static function save(PDO $pdo, string $module, array $input, int $actorId, string $source): array
    {
        $config = self::config($module);
        $values = self::normalize($module, $input);
        $id = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
        $id = $id && $id > 0 ? $id : null;
        $pdo->beginTransaction();
        try {
            self::assertActor($pdo, $actorId);
            $previous = null;
            if ($id !== null) {
                $query = $pdo->prepare('SELECT statut FROM ' . $config['table'] . ' WHERE id=? AND deleted_at IS NULL FOR UPDATE');
                $query->execute([$id]);
                $previous = $query->fetch();
                if (!$previous) throw new OutOfBoundsException('Contenu introuvable.');
            }

            $values['is_demo'] = 0;
            if ($id !== null) {
                $set = implode(',', array_map(static fn(string $key): string => '`' . $key . '`=?', array_keys($values)));
                $pdo->prepare('UPDATE ' . $config['table'] . ' SET ' . $set . ' WHERE id=? AND deleted_at IS NULL')
                    ->execute([...array_values($values), $id]);
            } else {
                $columns = array_keys($values);
                $statement = 'INSERT INTO ' . $config['table'] . ' (`' . implode('`,`', $columns) . '`) VALUES (' . implode(',', array_fill(0, count($columns), '?')) . ')';
                $pdo->prepare($statement)->execute(array_values($values));
                $id = (int)$pdo->lastInsertId();
            }

            if ($values['statut'] === 'publie' && ($previous['statut'] ?? null) !== 'publie' && self::isAvailableNow($module, $values)) {
                $title = (string)$values[$config['name']];
                $summary = (string)($values['resume'] ?? $values['description'] ?? $values['contenu'] ?? 'Découvrez ce nouveau contenu sur Tourisme Ivoire.');
                ContentNotificationService::broadcast($title, $summary, $module, (string)$values['slug'], $pdo);
            }

            AuditLogService::record($pdo, $actorId, $source, 'tourism_content', $previous === null ? 'created' : 'updated', $module, $id, 'success', [
                'slug' => $values['slug'],
                'status_before' => $previous['statut'] ?? null,
                'status_after' => $values['statut'],
            ]);
            $pdo->commit();
            return ['id' => $id, 'module' => $module, 'slug' => $values['slug'], 'statut' => $values['statut'], 'created' => $previous === null];
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    public static function delete(PDO $pdo, string $module, int $id, int $actorId, string $source): void
    {
        $config = self::config($module);
        if ($id < 1) throw new InvalidArgumentException('Identifiant de contenu invalide.');
        $pdo->beginTransaction();
        try {
            self::assertActor($pdo, $actorId);
            $query = $pdo->prepare('SELECT slug,statut FROM ' . $config['table'] . ' WHERE id=? AND deleted_at IS NULL FOR UPDATE');
            $query->execute([$id]);
            $row = $query->fetch();
            if (!$row) throw new OutOfBoundsException('Contenu introuvable.');
            $pdo->prepare('UPDATE ' . $config['table'] . ' SET deleted_at=NOW() WHERE id=? AND deleted_at IS NULL')->execute([$id]);
            AuditLogService::record($pdo, $actorId, $source, 'tourism_content', 'deleted', $module, $id, 'success', [
                'slug' => $row['slug'], 'status_before' => $row['statut'],
            ]);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }

    private static function config(string $module): array
    {
        if (!isset(self::MODULES[$module])) throw new InvalidArgumentException('Type de contenu inconnu.');
        return self::MODULES[$module];
    }

    private static function normalize(string $module, array $input): array
    {
        $config = self::config($module);
        $values = [];
        foreach ($config['write'] as $field) {
            $value = $input[$field] ?? null;
            if ($value !== null && !is_scalar($value)) throw new InvalidArgumentException('Valeur de contenu invalide.');
            $value = is_string($value) ? trim($value) : $value;
            if ($value === '') $value = null;
            if (in_array($field, ['published_at','date_debut','date_fin'], true) && $value !== null) {
                $value = str_replace('T', ' ', (string)$value);
                if (strlen($value) === 16) $value .= ':00';
            }
            $values[$field] = $value;
        }

        foreach ($config['required'] as $field) {
            if (!is_string($values[$field] ?? null) || trim($values[$field]) === '') {
                throw new InvalidArgumentException('Le champ « ' . $field . ' » est requis.');
            }
        }
        $name = (string)$values[$config['name']];
        $slug = $values['slug'] ?? null;
        if ($slug === null) {
            $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $name) ?: $name;
            $slug = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $ascii) ?? '', '-'));
        }
        if (!is_string($slug) || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
            throw new InvalidArgumentException('Slug invalide. Utilisez des lettres minuscules, chiffres et tirets.');
        }
        $values['slug'] = $slug;
        $values['statut'] = $values['statut'] ?? 'brouillon';
        if (!in_array($values['statut'], ['brouillon','publie','archive'], true)) {
            throw new InvalidArgumentException('Statut de publication invalide.');
        }
        if ($module === 'promotions') {
            if (strtotime((string)$values['date_debut']) === false || strtotime((string)$values['date_fin']) === false) {
                throw new InvalidArgumentException('Les dates de début et de fin de la promotion sont requises.');
            }
            if (strtotime((string)$values['date_fin']) < strtotime((string)$values['date_debut'])) {
                throw new InvalidArgumentException('La date de fin doit suivre la date de début.');
            }
        }
        if (isset($values['image_url']) && $values['image_url'] !== null) self::validateImageUrl((string)$values['image_url']);
        return $values;
    }

    private static function validateImageUrl(string $url): void
    {
        $parts = parse_url($url);
        if (!is_array($parts)) throw new InvalidArgumentException('Adresse de photo invalide.');
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        if ($scheme !== '') {
            if (in_array($scheme, ['http','https'], true) && !empty($parts['host'])) return;
            throw new InvalidArgumentException('Adresse de photo invalide.');
        }
        $path = str_replace('\\', '/', (string)($parts['path'] ?? ''));
        if ($path !== '' && !str_contains($path, '..') && !preg_match('/[\x00-\x1F]/', $path)) return;
        throw new InvalidArgumentException('Adresse de photo invalide.');
    }

    private static function isAvailableNow(string $module, array $values): bool
    {
        $now = time();
        if ($module === 'actualites' && !empty($values['published_at'])) {
            $publishedAt = strtotime((string)$values['published_at']);
            return $publishedAt !== false && $publishedAt <= $now;
        }
        if ($module === 'promotions') {
            $start = strtotime((string)$values['date_debut']);
            $end = strtotime((string)$values['date_fin']);
            return $start !== false && $end !== false && $start <= $now && $end >= $now;
        }
        return true;
    }

    private static function assertActor(PDO $pdo, int $actorId): void
    {
        $statement = $pdo->prepare("SELECT `role`,statut FROM utilisateurs WHERE id=? AND deleted_at IS NULL FOR UPDATE");
        $statement->execute([$actorId]);
        $actor = $statement->fetch();
        if (!$actor || $actor['role'] !== 'Sadmin' || $actor['statut'] !== 'actif') {
            throw new DomainException('Un compte Sadmin actif est requis.');
        }
    }
}
