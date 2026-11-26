<?php
declare(strict_types=1);

/** Writes audit events without credentials, tokens, or request payloads. */
final class AuditLogService
{
    public static function record(
        PDO $pdo,
        ?int $actorId,
        string $source,
        string $module,
        string $action,
        string $entityType,
        ?int $entityId,
        string $outcome,
        array $metadata = [],
    ): void {
        if (!in_array($source, ['api', 'admin', 'client', 'system'], true)
            || !in_array($outcome, ['success', 'failure'], true)) {
            throw new InvalidArgumentException('Origine ou résultat du journal invalide.');
        }
        $json = $metadata === [] ? null : json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $statement = $pdo->prepare('INSERT INTO audit_events(actor_user_id,source,module,action,entity_type,entity_id,outcome,metadata) VALUES(?,?,?,?,?,?,?,?)');
        $statement->execute([$actorId, $source, $module, $action, $entityType, $entityId, $outcome, $json]);
    }
}
