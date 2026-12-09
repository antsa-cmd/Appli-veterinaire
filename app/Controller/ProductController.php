<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Product;
use flight\database\SimplePdo;
use flight\Engine;

class ProductController
{
    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        $products = (new Product($this->db))
            ->listActiveProducts();

        $this->app->render('products/index', [
            'products' => $products,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $product = (new Product($this->db))
            ->findActiveProductById((int) $id);

        if ($product === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $this->app->render('products/show', [
            'product' => $product,
        ]);
    }

    public function buy(): void
    {
        $productId = (int) $this->app->request()->data->id;
        $quantity = (int) $this->app->request()->data->quantity ?? 1;

        $product = (new Product($this->db))
            ->findActiveProductById($productId);

        if ($product === null) {
            $this->app->flash('error', 'Produit introuvable.');
            $this->app->redirect('/products');
            return;
        }

        if ($quantity < 1) {
            $this->app->flash('error', 'La quantité doit être au moins 1.');
            $this->app->redirect("/products/{$productId}");
            return;
        }

        if ($product->stock_quantity < $quantity) {
            $this->app->flash('error', 'Stock insuffisant.');
            $this->app->redirect("/products/{$productId}");
            return;
        }

        // Mettre à jour le stock
        $product->stock_quantity -= $quantity;
        $product->save();

        $this->app->flash('success', "Merci pour votre achat de {$quantity} x {$product->name} !");
        $this->app->redirect('/products');
    }

    // Admin only methods

    public function adminIndex(): void
    {
        $products = (new Product($this->db))
            ->listAllProducts();

        $this->app->render('products/admin/index', [
            'products' => $products,
        ]);
    }

    public function createForm(): void
    {
        $this->app->render('products/admin/create');
    }

    public function create(): void
    {
        $name = trim($this->app->request()->data->name ?? '');
        $description = trim($this->app->request()->data->description ?? '');
        $sku = trim($this->app->request()->data->sku ?? '');
        $unitPrice = (float) ($this->app->request()->data->unit_price ?? 0);
        $stockQuantity = (int) ($this->app->request()->data->stock_quantity ?? 0);
        $targetAnimals = trim($this->app->request()->data->target_animals ?? '');

        if (empty($name)) {
            $this->app->flash('error', 'Le nom du produit est obligatoire.');
            $this->app->redirect('/admin/products/create');
            return;
        }

        if ($unitPrice < 0) {
            $this->app->flash('error', 'Le prix unitaire doit être positif.');
            $this->app->redirect('/admin/products/create');
            return;
        }

        if ($stockQuantity < 0) {
            $this->app->flash('error', 'Le stock doit être positif.');
            $this->app->redirect('/admin/products/create');
            return;
        }

        $product = new Product($this->db);
        $product->name = $name;
        $product->description = $description ?: null;
        $product->item_type = 'product';
        $product->sku = $sku ?: null;
        $product->unit_price = $unitPrice;
        $product->stock_quantity = $stockQuantity;
        $product->is_active = 1;
        $product->target_animals = $targetAnimals ?: null;
        $product->insert();

        $this->app->flash('success', 'Produit créé avec succès.');
        $this->app->redirect('/admin/products');
    }

    /**
     * @param string|int $id
     */
    public function editForm($id): void
    {
        $product = (new Product($this->db))
            ->findProductById((int) $id);

        if ($product === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $this->app->render('products/admin/edit', [
            'product' => $product,
        ]);
    }

    /**
     * @param string|int $id
     */
    public function update($id): void
    {
        $product = (new Product($this->db))
            ->findProductById((int) $id);

        if ($product === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $name = trim($this->app->request()->data->name ?? '');
        $description = trim($this->app->request()->data->description ?? '');
        $sku = trim($this->app->request()->data->sku ?? '');
        $unitPrice = (float) ($this->app->request()->data->unit_price ?? 0);
        $stockQuantity = (int) ($this->app->request()->data->stock_quantity ?? 0);
        $targetAnimals = trim($this->app->request()->data->target_animals ?? '');
        $isActive = (int) ($this->app->request()->data->is_active ?? 1);

        if (empty($name)) {
            $this->app->flash('error', 'Le nom du produit est obligatoire.');
            $this->app->redirect("/admin/products/{$id}/edit");
            return;
        }

        if ($unitPrice < 0) {
            $this->app->flash('error', 'Le prix unitaire doit être positif.');
            $this->app->redirect("/admin/products/{$id}/edit");
            return;
        }

        if ($stockQuantity < 0) {
            $this->app->flash('error', 'Le stock doit être positif.');
            $this->app->redirect("/admin/products/{$id}/edit");
            return;
        }

        $product->name = $name;
        $product->description = $description ?: null;
        $product->sku = $sku ?: null;
        $product->unit_price = $unitPrice;
        $product->stock_quantity = $stockQuantity;
        $product->is_active = $isActive;
        $product->target_animals = $targetAnimals ?: null;
        $product->save();

        $this->app->flash('success', 'Produit mis à jour avec succès.');
        $this->app->redirect('/admin/products');
    }

    /**
     * @param string|int $id
     */
    public function delete($id): void
    {
        $product = (new Product($this->db))
            ->findProductById((int) $id);

        if ($product === null) {
            $this->app->halt(404, 'Produit introuvable.');
            return;
        }

        $product->delete();

        $this->app->flash('success', 'Produit supprimé avec succès.');
        $this->app->redirect('/admin/products');
    }
}
