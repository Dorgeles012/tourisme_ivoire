<?php
declare(strict_types=1);
require_once __DIR__ . '/BaseRepository.php';

class SettingRepository extends BaseRepository
{
    public function __construct() { parent::__construct('application_settings'); }

    public function getByKey(string $key): ?array
    {
        $stmt = $this->db()->prepare("SELECT * FROM application_settings WHERE `key` = :k LIMIT 1");
        $stmt->execute(['k' => $key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    public function getValue(string $key, mixed $default = null): mixed
    {
        $setting = $this->getByKey($key);
        if (!$setting) return $default;
        return match ($setting['type']) {
            'boolean' => filter_var($setting['value'], FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $setting['value'],
            'json' => json_decode($setting['value'], true),
            default => $setting['value'],
        };
    }

    public function setValue(string $key, mixed $value, string $type = 'string'): bool
    {
        $existing = $this->getByKey($key);
        $strValue = is_array($value) ? json_encode($value) : (string) $value;
        if ($existing) {
            return $this->update((int) $existing['id'], ['value' => $strValue, 'type' => $type]);
        }
        $this->create(['key' => $key, 'value' => $strValue, 'type' => $type, 'group' => 'general']);
        return true;
    }

    public function getByGroup(string $group): array
    {
        $stmt = $this->db()->prepare("SELECT * FROM application_settings WHERE `group` = :g ORDER BY `key` ASC");
        $stmt->execute(['g' => $group]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

