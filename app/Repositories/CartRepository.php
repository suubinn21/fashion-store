<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class CartRepository
{
    public function getOrCreateActiveCartId(int $userId): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT id FROM carts WHERE user_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1");
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        if ($id) {
            return (int) $id;
        }
        $pdo->prepare("INSERT INTO carts (user_id, status) VALUES (?, 'active')")->execute([$userId]);
        return (int) $pdo->lastInsertId();
    }

    public function getCartItems(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT ci.id, ci.cart_id, ci.variant_id, ci.quantity,
                    pv.sku, pv.price, pv.status AS variant_status,
                    p.id AS product_id, p.name AS product_name, p.slug AS product_slug, p.status AS product_status,
                    s.name AS size_name, cl.name AS color_name, cl.hex_code,
                    GREATEST(COALESCE(inv.on_hand, 0) - COALESCE(inv.reserved, 0), 0) AS available,
                    COALESCE((SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.id ASC LIMIT 1), '/assets/images/prod_boxy_tee.jpg') AS image_path
             FROM carts c
             INNER JOIN cart_items ci ON ci.cart_id = c.id
             INNER JOIN product_variants pv ON pv.id = ci.variant_id
             INNER JOIN products p ON p.id = pv.product_id
             INNER JOIN sizes s ON s.id = pv.size_id
             INNER JOIN colors cl ON cl.id = pv.color_id
             LEFT JOIN inventory inv ON inv.variant_id = pv.id
             WHERE c.user_id = ? AND c.status = 'active'
             ORDER BY ci.id ASC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function countItems(int $userId): int
    {
        $stmt = Database::connection()->prepare(
            "SELECT COALESCE(SUM(ci.quantity), 0)
             FROM carts c
             INNER JOIN cart_items ci ON ci.cart_id = c.id
             WHERE c.user_id = ? AND c.status = 'active'"
        );
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public function upsertItem(int $cartId, int $variantId, int $quantityToAdd): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare("SELECT id, quantity FROM cart_items WHERE cart_id = ? AND variant_id = ? LIMIT 1");
        $stmt->execute([$cartId, $variantId]);
        $existing = $stmt->fetch();
        if ($existing) {
            $newQty = (int) $existing['quantity'] + $quantityToAdd;
            $pdo->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?")->execute([$newQty, (int) $existing['id']]);
            return (int) $existing['id'];
        }
        $pdo->prepare("INSERT INTO cart_items (cart_id, variant_id, quantity) VALUES (?, ?, ?)")->execute([$cartId, $variantId, $quantityToAdd]);
        return (int) $pdo->lastInsertId();
    }

    public function findCartItemForUser(int $itemId, int $userId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT ci.*, c.user_id
             FROM cart_items ci
             INNER JOIN carts c ON c.id = ci.cart_id
             WHERE ci.id = ? AND c.user_id = ? AND c.status = 'active'
             LIMIT 1"
        );
        $stmt->execute([$itemId, $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updateItemQuantity(int $itemId, int $quantity): void
    {
        Database::connection()->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?")->execute([$quantity, $itemId]);
    }

    public function deleteItem(int $itemId): void
    {
        Database::connection()->prepare("DELETE FROM cart_items WHERE id = ?")->execute([$itemId]);
    }

    public function markCartConverted(int $cartId): void
    {
        Database::connection()->prepare("UPDATE carts SET status = 'converted' WHERE id = ?")->execute([$cartId]);
    }
}
