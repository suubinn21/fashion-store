<?php

declare(strict_types=1);

namespace App\Controllers\Customer;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Response;
use App\Repositories\ProductRepository;
use App\Repositories\ReviewRepository;

class HomeController
{
    public function index(Request $request): Response
    {
        $repo = new ProductRepository();
        $featured = $repo->searchCatalog(['sort' => 'newest'], 1, 8);
        $categories = $repo->listCategories(true);

        return Response::view('customer/home', [
            'pageTitle' => 'Fashion Store — Thời Trang Trẻ Năng Động',
            'featured' => $featured['items'],
            'categories' => $categories,
        ]);
    }

    public function catalog(Request $request): Response
    {
        $repo = new ProductRepository();
        $page = max(1, (int) $request->query('page', 1));
        $filters = $request->query();
        $result = $repo->searchCatalog($filters, $page, 12);

        return Response::view('customer/products', [
            'pageTitle' => 'Bộ Sưu Tập Sản Phẩm — Fashion Store',
            'result' => $result,
            'filters' => $filters,
            'categories' => $repo->listCategories(true),
            'brands' => $repo->listBrands(true),
            'sizes' => $repo->listSizes(),
            'colors' => $repo->listColors(),
        ]);
    }

    public function productDetail(Request $request): Response
    {
        $slug = (string) $request->param('slug');
        $repo = new ProductRepository();
        $product = $repo->findBySlug($slug, true);
        if (!$product) {
            return Response::abort($request, 404, 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.');
        }

        $reviews = (new ReviewRepository())->listByProduct((int) $product['id']);
        $eligibleReviewItem = null;
        $inWishlist = false;

        if (Auth::check()) {
            $eligibleReviewItem = (new ReviewRepository())->findEligibleOrderItem(Auth::id(), (int) $product['id']);
            $wl = $repo->listWishlist(Auth::id());
            foreach ($wl as $wItem) {
                if ((int) $wItem['id'] === (int) $product['id']) {
                    $inWishlist = true;
                    break;
                }
            }
        }

        $related = $repo->searchCatalog(['category' => $product['category_slug']], 1, 4)['items'];

        return Response::view('customer/product_detail', [
            'pageTitle' => $product['name'] . ' — Fashion Store',
            'product' => $product,
            'reviews' => $reviews,
            'eligibleReviewItem' => $eligibleReviewItem,
            'inWishlist' => $inWishlist,
            'related' => array_filter($related, static fn($r) => (int) $r['id'] !== (int) $product['id']),
        ]);
    }
}
