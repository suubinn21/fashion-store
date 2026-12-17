<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\AppException;
use App\Repositories\CartRepository;
use App\Repositories\ProductRepository;

class CartService
{
    private CartRepository $carts;
    private ProductRepository $products;

    public function __construct()
    {
        $this->carts = new CartRepository();
        $this->products = new ProductRepository();
    }

    public function getSummary(int $userId): array
    {
        $items = $this->carts->getCartItems($userId);
        $subtotal = 0.0;
        $totalQty = 0;
        foreach ($items as &$item) {
            $item['line_total'] = round((float) $item['price'] * (int) $item['quantity'], 2);
            $subtotal += $item['line_total'];
            $totalQty += (int) $item['quantity'];
        }
        return [
            'items' => $items,
            'subtotal' => round($subtotal, 2),
            'total_qty' => $totalQty,
        ];
    }

    public function addItem(int $userId, int $variantId, int $quantity): array
    {
        if ($quantity <= 0) {
            throw new AppException('Số lượng phải lớn hơn 0.', 422);
        }
        $variant = $this->products->findVariantById($variantId);
        if (!$variant || (int) $variant['status'] !== 1 || $variant['product_status'] !== 'active') {
            throw new AppException('Biến thể sản phẩm không tồn tại hoặc đã ngừng bán.', 404);
        }
        $available = (int) $variant['available'];
        if ($available <= 0) {
            throw new AppException('Biến thể sản phẩm đã hết hàng.', 409);
        }

        $cartId = $this->carts->getOrCreateActiveCartId($userId);
        $existingItems = $this->carts->getCartItems($userId);
        $currentQty = 0;
        foreach ($existingItems as $ei) {
            if ((int) $ei['variant_id'] === $variantId) {
                $currentQty = (int) $ei['quantity'];
                break;
            }
        }
        if ($currentQty + $quantity > $available) {
            throw new AppException("Số lượng vượt quá tồn kho khả dụng ({$available} sản phẩm).", 409);
        }

        $itemId = $this->carts->upsertItem($cartId, $variantId, $quantity);
        return ['cart_item_id' => $itemId, 'summary' => $this->getSummary($userId)];
    }

    public function updateQuantity(int $userId, int $itemId, int $quantity): array
    {
        $item = $this->carts->findCartItemForUser($itemId, $userId);
        if (!$item) {
            throw new AppException('Không tìm thấy sản phẩm trong giỏ hàng.', 404);
        }
        if ($quantity <= 0) {
            $this->carts->deleteItem($itemId);
            return $this->getSummary($userId);
        }
        $variant = $this->products->findVariantById((int) $item['variant_id']);
        $available = (int) ($variant['available'] ?? 0);
        if ($quantity > $available) {
            throw new AppException("Số lượng vượt quá tồn kho khả dụng ({$available} sản phẩm).", 409);
        }
        $this->carts->updateItemQuantity($itemId, $quantity);
        return $this->getSummary($userId);
    }

    public function removeItem(int $userId, int $itemId): array
    {
        $item = $this->carts->findCartItemForUser($itemId, $userId);
        if (!$item) {
            throw new AppException('Không tìm thấy sản phẩm trong giỏ hàng.', 404);
        }
        $this->carts->deleteItem($itemId);
        return $this->getSummary($userId);
    }
}
