<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Product;
use App\Models\Category;
use App\Models\Restaurant;
use App\Models\Order;

class AdminController extends Controller
{
    public function index(): void
    {
        $stats = (new Order())->getStats();
        $recentOrders = (new Order())->getAllWithDetails(10);

        $this->layout('admin.index', [
            'stats' => $stats,
            'recentOrders' => $recentOrders,
            'productCount' => (new Product())->count(),
            'categoryCount' => (new Category())->count(),
            'pageTitle' => 'Administration',
        ], 'layouts.admin');
    }

    public function products(): void
    {
        $this->layout('admin.products', [
            'products' => (new Product())->getAllWithCategory(),
            'pageTitle' => 'Gestion des Produits',
        ], 'layouts.admin');
    }

    public function createProduct(): void
    {
        $this->layout('admin.product-form', [
            'categories' => (new Category())->getActive(),
            'product' => null,
            'pageTitle' => 'Nouveau Produit',
        ], 'layouts.admin');
    }

    public function storeProduct(): void
    {
        $data = $this->extractProductData();
        if (empty($data['name'])) {
            Session::flash('error', 'Le nom est obligatoire.');
            $this->redirect('/admin/product/create');
            return;
        }

        $imagePath = $this->handleImageUpload();
        $productModel = new Product();

        $productId = $productModel->create([
            'category_id' => (int)$data['category_id'],
            'name' => $data['name'],
            'slug' => $this->generateSlug($data['name']),
            'description' => $data['description'],
            'price' => (float)$data['price'],
            'image' => $imagePath,
            'status' => $data['status'],
            'is_featured' => isset($data['is_featured']) ? 1 : 0,
            'sort_order' => (int)($data['sort_order'] ?? 0),
        ]);

        foreach ((new Restaurant())->getActive() as $r) {
            $productModel->updateAvailability((int)$productId, (int)$r['id'], true);
        }

        Session::flash('success', 'Produit créé !');
        $this->redirect('/admin/products');
    }

    public function editProduct(string $id): void
    {
        $product = (new Product())->getWithDetails((int)$id);
        if (!$product) { $this->redirect('/admin/products'); return; }

        $this->layout('admin.product-form', [
            'product' => $product,
            'categories' => (new Category())->getActive(),
            'pageTitle' => 'Modifier: ' . $product['name'],
        ], 'layouts.admin');
    }

    public function updateProduct(string $id): void
    {
        $productModel = new Product();
        if (!$productModel->findById((int)$id)) { $this->redirect('/admin/products'); return; }

        $data = $this->extractProductData();
        $imagePath = $this->handleImageUpload();

        $updateData = [
            'category_id' => (int)$data['category_id'],
            'name' => $data['name'],
            'slug' => $this->generateSlug($data['name']),
            'description' => $data['description'],
            'price' => (float)$data['price'],
            'status' => $data['status'],
            'is_featured' => isset($data['is_featured']) ? 1 : 0,
            'sort_order' => (int)($data['sort_order'] ?? 0),
        ];
        if ($imagePath) $updateData['image'] = $imagePath;

        $productModel->update((int)$id, $updateData);
        Session::flash('success', 'Produit mis à jour !');
        $this->redirect('/admin/products');
    }

    public function deleteProduct(string $id): void
    {
        (new Product())->delete((int)$id);
        Session::flash('success', 'Produit supprimé.');
        $this->redirect('/admin/products');
    }

    public function toggleProduct(string $id): void
    {
        (new Product())->toggleStatus((int)$id);
        Session::flash('success', 'Statut modifié.');
        $this->redirect('/admin/products');
    }

    public function categories(): void
    {
        $this->layout('admin.categories', [
            'categories' => (new Category())->getWithProductCount(),
            'pageTitle' => 'Gestion des Catégories',
        ], 'layouts.admin');
    }

    public function storeCategory(): void
    {
        $name = $this->sanitize($this->input('name', ''));
        if (empty($name)) {
            Session::flash('error', 'Le nom est obligatoire.');
            $this->redirect('/admin/categories');
            return;
        }
        (new Category())->create([
            'name' => $name,
            'slug' => $this->generateSlug($name),
            'description' => $this->sanitize($this->input('description', '')),
            'image' => $this->handleImageUpload(),
            'sort_order' => (int)$this->input('sort_order', '0'),
            'is_active' => 1,
        ]);
        Session::flash('success', 'Catégorie créée !');
        $this->redirect('/admin/categories');
    }

    public function updateCategory(string $id): void
    {
        $name = $this->sanitize($this->input('name', ''));
        if (empty($name)) {
            Session::flash('error', 'Le nom est obligatoire.');
            $this->redirect('/admin/categories');
            return;
        }
        $upd = [
            'name' => $name,
            'slug' => $this->generateSlug($name),
            'description' => $this->sanitize($this->input('description', '')),
            'sort_order' => (int)$this->input('sort_order', '0'),
            'is_active' => $this->input('is_active') ? 1 : 0,
        ];
        $img = $this->handleImageUpload();
        if ($img) $upd['image'] = $img;
        (new Category())->update((int)$id, $upd);
        Session::flash('success', 'Catégorie mise à jour !');
        $this->redirect('/admin/categories');
    }

    public function deleteCategory(string $id): void
    {
        (new Category())->delete((int)$id);
        Session::flash('success', 'Catégorie supprimée.');
        $this->redirect('/admin/categories');
    }

    public function restaurants(): void
    {
        $this->layout('admin.restaurants', [
            'restaurants' => (new Restaurant())->findAll(),
            'pageTitle' => 'Points de Vente',
        ], 'layouts.admin');
    }

    public function updateRestaurant(string $id): void
    {
        (new Restaurant())->update((int)$id, [
            'name' => $this->sanitize($this->input('name', '')),
            'address' => $this->sanitize($this->input('address', '')),
            'phone' => $this->sanitize($this->input('phone', '')),
            'opening_hours' => $this->sanitize($this->input('opening_hours', '')),
            'is_active' => $this->input('is_active') ? 1 : 0,
        ]);
        Session::flash('success', 'Restaurant mis à jour !');
        $this->redirect('/admin/restaurants');
    }

    public function orders(): void
    {
        $this->layout('admin.orders', [
            'orders' => (new Order())->getAllWithDetails(100),
            'pageTitle' => 'Gestion des Commandes',
        ], 'layouts.admin');
    }

    public function orderDetail(string $id): void
    {
        $order = (new Order())->getWithItems((int)$id);
        if (!$order) { $this->redirect('/admin/orders'); return; }
        $this->layout('admin.order-detail', [
            'order' => $order,
            'pageTitle' => 'Commande #' . $order['order_number'],
        ], 'layouts.admin');
    }

    private function extractProductData(): array
    {
        return [
            'name' => $this->sanitize($this->input('name', '')),
            'description' => $this->sanitize($this->input('description', '')),
            'price' => $this->input('price', '0'),
            'category_id' => $this->input('category_id', '0'),
            'status' => $this->input('status', 'available'),
            'is_featured' => $this->input('is_featured'),
            'sort_order' => $this->input('sort_order', '0'),
        ];
    }

    private function handleImageUpload(): ?string
    {
        if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
            return null;
        }
        $file = $_FILES['image'];
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!in_array($file['type'], $allowed, true)) return null;
        if ($file['size'] > 5 * 1024 * 1024) return null;

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('img_') . '.' . $ext;
        $uploadDir = BASE_PATH . '/public/assets/uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

        move_uploaded_file($file['tmp_name'], $uploadDir . $filename);
        return 'assets/uploads/' . $filename;
    }

    private function generateSlug(string $text): string
    {
        if (function_exists('transliterator_transliterate')) {
            $text = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $text) ?: strtolower($text);
        } else {
            $text = strtolower($text);
            $text = str_replace(
                ['à','â','ä','é','è','ê','ë','î','ï','ô','ö','ù','û','ü','ÿ','ç','æ','œ'],
                ['a','a','a','e','e','e','e','i','i','o','o','u','u','u','y','c','ae','oe'],
                $text
            );
        }
        $text = preg_replace('/[^a-z0-9]+/', '-', $text);
        return trim($text, '-') . '-' . substr(uniqid(), -4);
    }
}
