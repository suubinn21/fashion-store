<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class ChatRepository
{
    public function listCustomerConversations(int $customerId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT c.*, u.full_name AS staff_name,
                    (SELECT m.content FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_message,
                    (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.is_read = 0 AND m.sender_id != ?) AS unread_count
             FROM conversations c
             LEFT JOIN users u ON u.id = c.assigned_staff_id
             WHERE c.customer_id = ?
             ORDER BY c.updated_at DESC, c.id DESC"
        );
        $stmt->execute([$customerId, $customerId]);
        return $stmt->fetchAll();
    }

    public function listAllForStaff(): array
    {
        return Database::connection()->query(
            "SELECT c.*, uc.full_name AS customer_name, uc.email AS customer_email,
                    us.full_name AS staff_name,
                    (SELECT m.content FROM messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_message,
                    (SELECT COUNT(*) FROM messages m WHERE m.conversation_id = c.id AND m.is_read = 0 AND m.sender_id = c.customer_id) AS unread_count
             FROM conversations c
             INNER JOIN users uc ON uc.id = c.customer_id
             LEFT JOIN users us ON us.id = c.assigned_staff_id
             ORDER BY c.updated_at DESC, c.id DESC"
        )->fetchAll();
    }

    public function findById(int $conversationId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT c.*, uc.full_name AS customer_name, us.full_name AS staff_name
             FROM conversations c
             INNER JOIN users uc ON uc.id = c.customer_id
             LEFT JOIN users us ON us.id = c.assigned_staff_id
             WHERE c.id = ? LIMIT 1"
        );
        $stmt->execute([$conversationId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createConversation(int $customerId, string $subject): int
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO conversations (customer_id, subject, status) VALUES (?, ?, 'open')"
        );
        $stmt->execute([$customerId, $subject]);
        return (int) Database::connection()->lastInsertId();
    }

    public function assignStaff(int $conversationId, int $staffId): void
    {
        Database::connection()->prepare("UPDATE conversations SET assigned_staff_id = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?")
            ->execute([$staffId, $conversationId]);
    }

    public function updateStatus(int $conversationId, string $status): void
    {
        Database::connection()->prepare("UPDATE conversations SET status = ?, updated_at = UTC_TIMESTAMP() WHERE id = ?")
            ->execute([$status, $conversationId]);
    }

    public function listMessages(int $conversationId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT m.*, u.full_name AS sender_name, r.name AS sender_role
             FROM messages m
             INNER JOIN users u ON u.id = m.sender_id
             INNER JOIN roles r ON r.id = u.role_id
             WHERE m.conversation_id = ?
             ORDER BY m.id ASC"
        );
        $stmt->execute([$conversationId]);
        return $stmt->fetchAll();
    }

    public function addMessage(int $conversationId, int $senderId, string $content, string $type = 'text'): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "INSERT INTO messages (conversation_id, sender_id, message_type, content, is_read)
             VALUES (?, ?, ?, ?, 0)"
        );
        $stmt->execute([$conversationId, $senderId, $type, $content]);
        $msgId = (int) $pdo->lastInsertId();
        $pdo->prepare("UPDATE conversations SET updated_at = UTC_TIMESTAMP() WHERE id = ?")->execute([$conversationId]);
        return $msgId;
    }

    public function markReadForViewer(int $conversationId, int $viewerId): void
    {
        Database::connection()->prepare("UPDATE messages SET is_read = 1 WHERE conversation_id = ? AND sender_id != ?")
            ->execute([$conversationId, $viewerId]);
    }
}
