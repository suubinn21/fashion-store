<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Core\Database;
use App\Repositories\ProductRepository;
use PDOException;

class CatalogService
{
    private ProductRepository $products;
    private AuditService $audit;

    public function __construct()
    {
        $this->products = new ProductRepository();
        $this->audit = new AuditService();
    }

    public function createCategory(array $data, int $actorId): int
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new AppException('Tên danh mục không được để trống.', 422);
        }
        $slug = trim((string) ($data['slug'] ?? '')) ?: slugify_vn($name);
        try {
            $id = $this->products->createCategory([
                'parent_id' => $data['parent_id'] ?? null,
                'name' => $name,
                'slug' => $slug,
                'status' => $data['status'] ?? 1,
                'sort_order' => $data['sort_order'] ?? 0,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new AppException('Slug danh mục đã tồn tại.', 409);
            }
            throw $e;
        }
        $this->audit->log($actorId, 'category.create', 'category', $id, null, ['name' => $name, 'slug' => $slug]);
        return $id;
    }

    public function updateCategory(int $id, array $data, int $actorId): void
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new AppException('Tên danh mục không được để trống.', 422);
        }
        $slug = trim((string) ($data['slug'] ?? '')) ?: slugify_vn($name);
        try {
            $this->products->updateCategory($id, [
                'parent_id' => ($data['parent_id'] ?? null) == $id ? null : ($data['parent_id'] ?? null),
                'name' => $name,
                'slug' => $slug,
                'status' => $data['status'] ?? 1,
                'sort_order' => $data['sort_order'] ?? 0,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new AppException('Slug danh mục bị trùng.', 409);
            }
            throw $e;
        }
        $this->audit->log($actorId, 'category.update', 'category', $id, null, ['name' => $name, 'slug' => $slug]);
    }

    public function createBrand(array $data, int $actorId): int
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new AppException('Tên thương hiệu không được để trống.', 422);
        }
        $slug = trim((string) ($data['slug'] ?? '')) ?: slugify_vn($name);
        try {
            $id = $this->products->createBrand($name, $slug, (int) ($data['status'] ?? 1));
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new AppException('Slug thương hiệu đã tồn tại.', 409);
            }
            throw $e;
        }
        $this->audit->log($actorId, 'brand.create', 'brand', $id, null, ['name' => $name]);
        return $id;
    }

    public function createProduct(array $data, int $actorId): int
    {
        $name = trim((string) ($data['name'] ?? ''));
        $categoryId = (int) ($data['category_id'] ?? 0);
        if ($name === '' || $categoryId <= 0) {
            throw new AppException('Vui lòng nhập tên sản phẩm và chọn danh mục.', 422);
        }
        $slug = trim((string) ($data['slug'] ?? '')) ?: slugify_vn($name) . '-' . bin2hex(random_bytes(2));

        $productId = Database::transaction(function () use ($data, $name, $categoryId, $slug): int {
            try {
                $pid = $this->products->createProduct([
                    'category_id' => $categoryId,
                    'brand_id' => $data['brand_id'] ?? null,
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $data['description'] ?? '',
                    'gender' => $data['gender'] ?? 'unisex',
                    'status' => $data['status'] ?? 'active',
                ]);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    throw new AppException('Slug sản phẩm đã tồn tại.', 409);
                }
                throw $e;
            }

            $imagePath = trim((string) ($data['image_path'] ?? '/assets/images/prod_boxy_tee.jpg'));
            $this->products->addImage($pid, $imagePath, $name, true);

            if (!empty($data['initial_variant']) && is_array($data['initial_variant'])) {
                $v = $data['initial_variant'];
                if (!empty($v['sku'])) {
                    $this->createVariantInternal($pid, $v);
                }
            }
            return $pid;
        });

        $this->audit->log($actorId, 'product.create', 'product', $productId, null, ['name' => $name, 'slug' => $slug]);
        return $productId;
    }

    public function updateProduct(int $id, array $data, int $actorId): void
    {
        $existing = $this->products->findById($id);
        if (!$existing) {
            throw new AppException('Không tìm thấy sản phẩm.', 404);
        }
        $name = trim((string) ($data['name'] ?? $existing['name']));
        $slug = trim((string) ($data['slug'] ?? $existing['slug']));

        try {
            $this->products->updateProduct($id, [
                'category_id' => (int) ($data['category_id'] ?? $existing['category_id']),
                'brand_id' => $data['brand_id'] ?? $existing['brand_id'],
                'name' => $name,
                'slug' => $slug,
                'description' => $data['description'] ?? $existing['description'],
                'gender' => $data['gender'] ?? $existing['gender'],
                'status' => $data['status'] ?? $existing['status'],
            ]);
            if (!empty($data['image_path'])) {
                $this->products->addImage($id, trim((string) $data['image_path']), $name, true);
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new AppException('Slug sản phẩm đã tồn tại.', 409);
            }
            throw $e;
        }
        $this->audit->log($actorId, 'product.update', 'product', $id, ['name' => $existing['name'], 'status' => $existing['status']], ['name' => $name, 'status' => $data['status'] ?? $existing['status']]);
    }

    public function createVariant(int $productId, array $data, int $actorId): int
    {
        $product = $this->products->findById($productId);
        if (!$product) {
            throw new AppException('Không tìm thấy sản phẩm.', 404);
        }
        $variantId = Database::transaction(fn() => $this->createVariantInternal($productId, $data));
        $this->audit->log($actorId, 'variant.create', 'product_variant', $variantId, null, [
            'product_id' => $productId,
            'sku' => strtoupper(trim((string) $data['sku'])),
            'price' => (float) $data['price'],
        ]);
        return $variantId;
    }

    private function createVariantInternal(int $productId, array $data): int
    {
        $sku = strtoupper(trim((string) ($data['sku'] ?? '')));
        $sizeId = (int) ($data['size_id'] ?? 0);
        $colorId = (int) ($data['color_id'] ?? 0);
        $price = (float) ($data['price'] ?? -1);
        $costPrice = (float) ($data['cost_price'] ?? 0);

        if ($sku === '' || $sizeId <= 0 || $colorId <= 0 || $price < 0 || $costPrice < 0) {
            throw new AppException('Dữ liệu biến thể (SKU, Size, Màu, Giá) không hợp lệ.', 422);
        }

        try {
            return $this->products->createVariant([
                'product_id' => $productId,
                'size_id' => $sizeId,
                'color_id' => $colorId,
                'sku' => $sku,
                'price' => $price,
                'cost_price' => $costPrice,
                'status' => $data['status'] ?? 1,
                'initial_stock' => max(0, (int) ($data['initial_stock'] ?? 0)),
                'min_stock' => max(0, (int) ($data['min_stock'] ?? 5)),
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new AppException('SKU đã tồn tại hoặc tổ hợp Sản phẩm + Size + Màu đã bị trùng (BR-004).', 409);
            }
            throw $e;
        }
    }

    public function updateVariant(int $variantId, array $data, int $actorId): void
    {
        $existing = $this->products->findVariantById($variantId);
        if (!$existing) {
            throw new AppException('Không tìm thấy biến thể.', 404);
        }
        $price = (float) ($data['price'] ?? $existing['price']);
        $costPrice = (float) ($data['cost_price'] ?? $existing['cost_price']);
        $sku = strtoupper(trim((string) ($data['sku'] ?? $existing['sku'])));
        if ($price < 0 || $costPrice < 0 || $sku === '') {
            throw new AppException('Giá bán, giá vốn hoặc SKU không hợp lệ.', 422);
        }
        try {
            $this->products->updateVariant($variantId, [
                'sku' => $sku,
                'price' => $price,
                'cost_price' => $costPrice,
                'status' => $data['status'] ?? $existing['status'],
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                throw new AppException('SKU đã tồn tại.', 409);
            }
            throw $e;
        }
        $this->audit->log($actorId, 'variant.update', 'product_variant', $variantId, ['sku' => $existing['sku'], 'price' => $existing['price']], ['sku' => $sku, 'price' => $price]);
    }
}
