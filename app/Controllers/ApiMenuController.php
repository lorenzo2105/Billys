<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Product;
use App\Models\Category;

class ApiMenuController extends Controller
{
    public function getMenu(string $restaurantId): void
    {
        $productModel = new Product();
        $categoryModel = new Category();

        $categories = $categoryModel->getActive();
        $products = $productModel->getMenuByRestaurant((int)$restaurantId);

        $menu = [];
        foreach ($categories as $cat) {
            $catProducts = array_filter($products, fn($p) => (int)$p['category_id'] === (int)$cat['id']);
            if (!empty($catProducts)) {
                $menu[] = [
                    'category' => $cat,
                    'products' => array_values($catProducts),
                ];
            }
        }

        $this->json(['success' => true, 'menu' => $menu]);
    }

    public function getProduct(string $id): void
    {
        $productModel = new Product();
        $product = $productModel->getWithDetails((int)$id);

        if (!$product) {
            $this->json(['success' => false, 'message' => 'Produit introuvable.'], 404);
            return;
        }

        $this->json(['success' => true, 'product' => $product]);
    }
}
