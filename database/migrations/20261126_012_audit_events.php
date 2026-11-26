<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS audit_events (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        actor_user_id BIGINT UNSIGNED NULL,
        source ENUM('api','admin','client','system') NOT NULL,
        module VARCHAR(80) NOT NULL,
        action VARCHAR(80) NOT NULL,
        entity_type VARCHAR(80) NOT NULL,
        entity_id BIGINT UNSIGNED NULL,
        outcome ENUM('success','failure') NOT NULL,
        metadata JSON NULL,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_audit_actor_created(actor_user_id, created_at),
        KEY idx_audit_entity_created(entity_type, entity_id, created_at),
        KEY idx_audit_module_created(module, created_at),
        CONSTRAINT fk_audit_actor FOREIGN KEY(actor_user_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
};
