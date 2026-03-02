<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Restaurant;
use App\Models\Product;
use App\Models\Category;

class MenuController extends Controller
{
    public function index(): void
    {
        $restaurantModel = new Restaurant();
        $restaurants = $restaurantModel->getActive();

        // Default to first restaurant
        $this->byRestaurant((string)($restaurants[0]['id'] ?? 1));
    }

    public function byRestaurant(string $restaurantId): void
    {
        $rid = (int)$restaurantId;
        $restaurantModel = new Restaurant();
        $productModel = new Product();
        $categoryModel = new Category();

        $restaurant = $restaurantModel->findById($rid);
        if (!$restaurant) {
            $this->redirect('/');
            return;
        }

        $restaurants = $restaurantModel->getActive();
        $categories = $categoryModel->getActive();
        $products = $productModel->getMenuByRestaurant($rid);

        // Group products by category
        $menuByCategory = [];
        foreach ($products as $product) {
            $catSlug = $product['category_slug'];
            if (!isset($menuByCategory[$catSlug])) {
                $menuByCategory[$catSlug] = [
                    'name'     => $product['category_name'],
                    'slug'     => $catSlug,
                    'products' => [],
                ];
            }
            $menuByCategory[$catSlug]['products'][] = $product;
        }

        $this->layout('menu.index', [
            'restaurant'     => $restaurant,
            'restaurants'    => $restaurants,
            'categories'     => $categories,
            'menuByCategory' => $menuByCategory,
            'pageTitle'      => 'Menu - ' . $restaurant['name'],
        ]);
    }

    public function show(string $id): void
    {
        $productModel = new Product();
        $product = $productModel->getWithDetails((int)$id);

        if (!$product) {
            $this->redirect('/menu');
            return;
        }

        $this->layout('menu.product', [
            'product'   => $product,
            'pageTitle' => $product['name'] . " - Billy's",
        ]);
    }
}
