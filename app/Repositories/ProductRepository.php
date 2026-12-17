<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

class ProductRepository
{
    public function listCategories(bool $activeOnly = false): array
    {
        $sql = "SELECT c.*, p.name AS parent_name
                FROM categories c
                LEFT JOIN categories p ON p.id = c.parent_id";
        if ($activeOnly) {
            $sql .= " WHERE c.status = 1";
        }
        $sql .= " ORDER BY c.sort_order ASC, c.id ASC";
        return Database::connection()->query($sql)->fetchAll();
    }

    public function createCategory(array $data): int
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO categories (parent_id, name, slug, status, sort_order) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            !empty($data['parent_id']) ? (int) $data['parent_id'] : null,
            $data['name'],
            $data['slug'],
            isset($data['status']) ? (int) $data['status'] : 1,
            (int) ($data['sort_order'] ?? 0),
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function updateCategory(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            "UPDATE categories SET parent_id = ?, name = ?, slug = ?, status = ?, sort_order = ? WHERE id = ?"
        );
        $stmt->execute([
            !empty($data['parent_id']) ? (int) $data['parent_id'] : null,
            $data['name'],
            $data['slug'],
            isset($data['status']) ? (int) $data['status'] : 1,
            (int) ($data['sort_order'] ?? 0),
            $id,
        ]);
    }

    public function listBrands(bool $activeOnly = false): array
    {
        $sql = "SELECT * FROM brands" . ($activeOnly ? " WHERE status = 1" : "") . " ORDER BY name ASC";
        return Database::connection()->query($sql)->fetchAll();
    }

    public function createBrand(string $name, string $slug, int $status = 1): int
    {
        $stmt = Database::connection()->prepare("INSERT INTO brands (name, slug, status) VALUES (?, ?, ?)");
        $stmt->execute([$name, $slug, $status]);
        return (int) Database::connection()->lastInsertId();
    }

    public function updateBrand(int $id, string $name, string $slug, int $status): void
    {
        $stmt = Database::connection()->prepare("UPDATE brands SET name = ?, slug = ?, status = ? WHERE id = ?");
        $stmt->execute([$name, $slug, $status, $id]);
    }

    public function listSizes(): array
    {
        return Database::connection()->query("SELECT * FROM sizes ORDER BY sort_order ASC, id ASC")->fetchAll();
    }

    public function listColors(): array
    {
        return Database::connection()->query("SELECT * FROM colors ORDER BY id ASC")->fetchAll();
    }

    public function searchCatalog(array $filters, int $page = 1, int $perPage = 12): array
    {
        $pdo = Database::connection();
        $where = ["p.status = 'active'"];
        $params = [];

        if (!empty($filters['q'])) {
            $like = '%' . trim((string) $filters['q']) . '%';
            $where[] = "(p.name LIKE ? OR p.description LIKE ? OR EXISTS (SELECT 1 FROM product_variants pvs WHERE pvs.product_id = p.id AND pvs.sku LIKE ?))";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if (!empty($filters['category'])) {
            $where[] = "(c.slug = ? OR cp.slug = ?)";
            $params[] = $filters['category'];
            $params[] = $filters['category'];
        }
        if (!empty($filters['gender']) && in_array($filters['gender'], ['male', 'female', 'unisex'], true)) {
            $where[] = "p.gender = ?";
            $params[] = $filters['gender'];
        }
        if (!empty($filters['brand'])) {
            $where[] = "b.slug = ?";
            $params[] = $filters['brand'];
        }
        if (!empty($filters['size'])) {
            $where[] = "EXISTS (SELECT 1 FROM product_variants pv1 INNER JOIN sizes s1 ON s1.id = pv1.size_id WHERE pv1.product_id = p.id AND pv1.status = 1 AND s1.name = ?)";
            $params[] = $filters['size'];
        }
        if (!empty($filters['color'])) {
            $where[] = "EXISTS (SELECT 1 FROM product_variants pv2 INNER JOIN colors cl2 ON cl2.id = pv2.color_id WHERE pv2.product_id = p.id AND pv2.status = 1 AND cl2.name = ?)";
            $params[] = $filters['color'];
        }
        if (isset($filters['min_price']) && is_numeric($filters['min_price'])) {
            $where[] = "EXISTS (SELECT 1 FROM product_variants pv3 WHERE pv3.product_id = p.id AND pv3.status = 1 AND pv3.price >= ?)";
            $params[] = (float) $filters['min_price'];
        }
        if (isset($filters['max_price']) && is_numeric($filters['max_price'])) {
            $where[] = "EXISTS (SELECT 1 FROM product_variants pv4 WHERE pv4.product_id = p.id AND pv4.status = 1 AND pv4.price <= ?)";
            $params[] = (float) $filters['max_price'];
        }
        if (!empty($filters['in_stock'])) {
            $where[] = "EXISTS (SELECT 1 FROM product_variants pv5 INNER JOIN inventory inv5 ON inv5.variant_id = pv5.id WHERE pv5.product_id = p.id AND pv5.status = 1 AND (inv5.on_hand - inv5.reserved) > 0)";
        }

        $whereSql = implode(' AND ', $where);

        $countSql = "SELECT COUNT(DISTINCT p.id)
                     FROM products p
                     INNER JOIN categories c ON c.id = p.category_id
                     LEFT JOIN categories cp ON cp.id = c.parent_id
                     LEFT JOIN brands b ON b.id = p.brand_id
                     WHERE {$whereSql}";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $orderBy = match ($filters['sort'] ?? 'newest') {
            'price_asc' => 'min_price ASC, p.id DESC',
            'price_desc' => 'min_price DESC, p.id DESC',
            default => 'p.id DESC',
        };

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT p.id, p.name, p.slug, p.gender, p.status, p.created_at,
                       c.name AS category_name, c.slug AS category_slug,
                       b.name AS brand_name, b.slug AS brand_slug,
                       COALESCE((SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.sort_order ASC, pi.id ASC LIMIT 1), '/assets/images/prod_boxy_tee.jpg') AS primary_image,
                       COALESCE((SELECT MIN(pv.price) FROM product_variants pv WHERE pv.product_id = p.id AND pv.status = 1), 0) AS min_price,
                       COALESCE((SELECT MAX(pv.price) FROM product_variants pv WHERE pv.product_id = p.id AND pv.status = 1), 0) AS max_price,
                       COALESCE((SELECT SUM(GREATEST(inv.on_hand - inv.reserved, 0)) FROM product_variants pv INNER JOIN inventory inv ON inv.variant_id = pv.id WHERE pv.product_id = p.id AND pv.status = 1), 0) AS total_available
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                LEFT JOIN categories cp ON cp.id = c.parent_id
                LEFT JOIN brands b ON b.id = p.brand_id
                WHERE {$whereSql}
                ORDER BY {$orderBy}
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $items = $stmt->fetchAll();

        // Attach color swatches for catalog display
        if (!empty($items)) {
            $ids = array_column($items, 'id');
            $in = implode(',', array_map('intval', $ids));
            $colorRows = $pdo->query(
                "SELECT DISTINCT pv.product_id, cl.name, cl.hex_code
                 FROM product_variants pv
                 INNER JOIN colors cl ON cl.id = pv.color_id
                 WHERE pv.product_id IN ({$in}) AND pv.status = 1"
            )->fetchAll();
            $colorByProduct = [];
            foreach ($colorRows as $cr) {
                $colorByProduct[(int) $cr['product_id']][] = $cr;
            }
            foreach ($items as &$item) {
                $item['colors'] = $colorByProduct[(int) $item['id']] ?? [];
            }
        }

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'last_page' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public function findBySlug(string $slug, bool $activeOnly = true): ?array
    {
        $sql = "SELECT p.*, c.name AS category_name, c.slug AS category_slug, b.name AS brand_name
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                LEFT JOIN brands b ON b.id = p.brand_id
                WHERE p.slug = ?";
        if ($activeOnly) {
            $sql .= " AND p.status = 'active'";
        }
        $sql .= " LIMIT 1";
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute([$slug]);
        $product = $stmt->fetch();
        if (!$product) {
            return null;
        }
        return $this->hydrateProduct($product);
    }

    public function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug, b.name AS brand_name
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             LEFT JOIN brands b ON b.id = p.brand_id
             WHERE p.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $product = $stmt->fetch();
        return $product ? $this->hydrateProduct($product) : null;
    }

    private function hydrateProduct(array $product): array
    {
        $pdo = Database::connection();
        $pid = (int) $product['id'];

        $imgStmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, sort_order ASC, id ASC");
        $imgStmt->execute([$pid]);
        $product['images'] = $imgStmt->fetchAll();

        $varStmt = $pdo->prepare(
            "SELECT pv.*, s.name AS size_name, s.sort_order AS size_sort,
                    cl.name AS color_name, cl.hex_code,
                    COALESCE(inv.on_hand, 0) AS on_hand,
                    COALESCE(inv.reserved, 0) AS reserved,
                    GREATEST(COALESCE(inv.on_hand, 0) - COALESCE(inv.reserved, 0), 0) AS available,
                    COALESCE(inv.min_stock, 5) AS min_stock
             FROM product_variants pv
             INNER JOIN sizes s ON s.id = pv.size_id
             INNER JOIN colors cl ON cl.id = pv.color_id
             LEFT JOIN inventory inv ON inv.variant_id = pv.id
             WHERE pv.product_id = ?
             ORDER BY s.sort_order ASC, cl.id ASC"
        );
        $varStmt->execute([$pid]);
        $product['variants'] = $varStmt->fetchAll();

        return $product;
    }

    public function listAllForAdmin(?string $q = null): array
    {
        $pdo = Database::connection();
        $params = [];
        $where = '1=1';
        if ($q !== null && trim($q) !== '') {
            $like = '%' . trim($q) . '%';
            $where = '(p.name LIKE ? OR p.slug LIKE ?)';
            $params = [$like, $like];
        }
        $stmt = $pdo->prepare(
            "SELECT p.*, c.name AS category_name, b.name AS brand_name,
                    (SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.id ASC LIMIT 1) AS primary_image,
                    (SELECT COUNT(*) FROM product_variants pv WHERE pv.product_id = p.id) AS variant_count,
                    COALESCE((SELECT SUM(inv.on_hand - inv.reserved) FROM product_variants pv INNER JOIN inventory inv ON inv.variant_id = pv.id WHERE pv.product_id = p.id), 0) AS total_available
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             LEFT JOIN brands b ON b.id = p.brand_id
             WHERE {$where}
             ORDER BY p.id DESC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function createProduct(array $data): int
    {
        $stmt = Database::connection()->prepare(
            "INSERT INTO products (category_id, brand_id, name, slug, description, gender, status) VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            (int) $data['category_id'],
            !empty($data['brand_id']) ? (int) $data['brand_id'] : null,
            $data['name'],
            $data['slug'],
            $data['description'] ?? '',
            $data['gender'] ?? 'unisex',
            $data['status'] ?? 'active',
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public function updateProduct(int $id, array $data): void
    {
        $stmt = Database::connection()->prepare(
            "UPDATE products SET category_id = ?, brand_id = ?, name = ?, slug = ?, description = ?, gender = ?, status = ? WHERE id = ?"
        );
        $stmt->execute([
            (int) $data['category_id'],
            !empty($data['brand_id']) ? (int) $data['brand_id'] : null,
            $data['name'],
            $data['slug'],
            $data['description'] ?? '',
            $data['gender'] ?? 'unisex',
            $data['status'] ?? 'active',
            $id,
        ]);
    }

    public function addImage(int $productId, string $path, ?string $alt = null, bool $isPrimary = false): int
    {
        $pdo = Database::connection();
        if ($isPrimary) {
            $pdo->prepare("UPDATE product_images SET is_primary = 0 WHERE product_id = ?")->execute([$productId]);
        }
        $stmt = $pdo->prepare(
            "INSERT INTO product_images (product_id, image_path, alt_text, sort_order, is_primary) VALUES (?, ?, ?, 0, ?)"
        );
        $stmt->execute([$productId, $path, $alt, $isPrimary ? 1 : 0]);
        return (int) $pdo->lastInsertId();
    }

    public function createVariant(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "INSERT INTO product_variants (product_id, size_id, color_id, sku, price, cost_price, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            (int) $data['product_id'],
            (int) $data['size_id'],
            (int) $data['color_id'],
            trim($data['sku']),
            (float) $data['price'],
            (float) ($data['cost_price'] ?? 0),
            isset($data['status']) ? (int) $data['status'] : 1,
        ]);
        $variantId = (int) $pdo->lastInsertId();

        $pdo->prepare("INSERT INTO inventory (variant_id, on_hand, reserved, min_stock) VALUES (?, ?, 0, ?)")
            ->execute([$variantId, (int) ($data['initial_stock'] ?? 0), (int) ($data['min_stock'] ?? 5)]);

        return $variantId;
    }

    public function updateVariant(int $variantId, array $data): void
    {
        $stmt = Database::connection()->prepare(
            "UPDATE product_variants SET sku = ?, price = ?, cost_price = ?, status = ? WHERE id = ?"
        );
        $stmt->execute([
            trim($data['sku']),
            (float) $data['price'],
            (float) $data['cost_price'],
            isset($data['status']) ? (int) $data['status'] : 1,
            $variantId,
        ]);
    }

    public function findVariantById(int $variantId): ?array
    {
        $stmt = Database::connection()->prepare(
            "SELECT pv.*, p.name AS product_name, p.slug AS product_slug, p.status AS product_status,
                    s.name AS size_name, cl.name AS color_name,
                    COALESCE(inv.on_hand, 0) AS on_hand, COALESCE(inv.reserved, 0) AS reserved,
                    GREATEST(COALESCE(inv.on_hand, 0) - COALESCE(inv.reserved, 0), 0) AS available
             FROM product_variants pv
             INNER JOIN products p ON p.id = pv.product_id
             INNER JOIN sizes s ON s.id = pv.size_id
             INNER JOIN colors cl ON cl.id = pv.color_id
             LEFT JOIN inventory inv ON inv.variant_id = pv.id
             WHERE pv.id = ? LIMIT 1"
        );
        $stmt->execute([$variantId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function toggleWishlist(int $userId, int $productId): bool
    {
        $pdo = Database::connection();
        $wlStmt = $pdo->prepare("SELECT id FROM wishlists WHERE user_id = ? LIMIT 1");
        $wlStmt->execute([$userId]);
        $wlId = $wlStmt->fetchColumn();
        if (!$wlId) {
            $pdo->prepare("INSERT INTO wishlists (user_id) VALUES (?)")->execute([$userId]);
            $wlId = (int) $pdo->lastInsertId();
        }
        $check = $pdo->prepare("SELECT id FROM wishlist_items WHERE wishlist_id = ? AND product_id = ?");
        $check->execute([(int) $wlId, $productId]);
        $existing = $check->fetchColumn();
        if ($existing) {
            $pdo->prepare("DELETE FROM wishlist_items WHERE id = ?")->execute([(int) $existing]);
            return false;
        }
        $pdo->prepare("INSERT INTO wishlist_items (wishlist_id, product_id) VALUES (?, ?)")->execute([(int) $wlId, $productId]);
        return true;
    }

    public function listWishlist(int $userId): array
    {
        $stmt = Database::connection()->prepare(
            "SELECT p.id, p.name, p.slug, p.gender,
                    COALESCE((SELECT pi.image_path FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.is_primary DESC, pi.id ASC LIMIT 1), '/assets/images/prod_boxy_tee.jpg') AS primary_image,
                    COALESCE((SELECT MIN(pv.price) FROM product_variants pv WHERE pv.product_id = p.id AND pv.status = 1), 0) AS min_price
             FROM wishlist_items wi
             INNER JOIN wishlists w ON w.id = wi.wishlist_id
             INNER JOIN products p ON p.id = wi.product_id
             WHERE w.user_id = ?
             ORDER BY wi.created_at DESC"
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
}
