<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class SystemRepository
{
    public function getAllSettings(): array
    {
        $rows = Database::connection()->query("SELECT setting_key, setting_value, description FROM settings ORDER BY id ASC")->fetchAll();
        $map = [];
        foreach ($rows as $r) {
            $map[$r['setting_key']] = $r['setting_value'];
        }
        return $map;
    }

    public function listSettingsRows(): array
    {
        return Database::connection()->query("SELECT * FROM settings ORDER BY id ASC")->fetchAll();
    }

    public function getSetting(string $key, ?string $default = null): ?string
    {
        $stmt = Database::connection()->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (string) $val : $default;
    }

    public function setSetting(string $key, string $value): void
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = UTC_TIMESTAMP()"
        );
        $stmt->execute([$key, $value]);
    }

    public function addActivityLog(?int $actorId, string $action, string $entityType, ?int $entityId, ?array $beforeData, ?array $afterData, ?string $ip = null): void
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO activity_logs (actor_id, action, entity_type, entity_id, before_data, after_data, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $actorId,
            $action,
            $entityType,
            $entityId,
            $beforeData !== null ? json_encode($beforeData, JSON_UNESCAPED_UNICODE) : null,
            $afterData !== null ? json_encode($afterData, JSON_UNESCAPED_UNICODE) : null,
            $ip,
        ]);
    }

    public function listActivityLogs(int $limit = 100): array
    {
        $limit = max(1, min(300, $limit));
        return Database::connection()->query(
            "SELECT al.*, u.full_name AS actor_name, u.email AS actor_email
             FROM activity_logs al
             LEFT JOIN users u ON u.id = al.actor_id
             ORDER BY al.id DESC
             LIMIT {$limit}"
        )->fetchAll();
    }

    public function createNotification(int $userId, string $type, string $title, ?string $content = null): void
    {
        Database::connection()->prepare(
            "INSERT INTO notifications (user_id, type, title, content) VALUES (?, ?, ?, ?)"
        )->execute([$userId, $type, $title, $content]);
    }

    public function listNotifications(int $userId, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = Database::connection()->prepare(
            "SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT {$limit}"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
}
