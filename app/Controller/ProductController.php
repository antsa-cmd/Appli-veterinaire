<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Order;
use App\Model\Product;
use App\Model\User;
use App\Utils\Config;
use InvalidArgumentException;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class ProductController
{
    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var Order */
    private $orders;

    /** @var User */
    private $users;

    /** @var Session */
    private $session;

    /** @var Config */
    private $config;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->db = $db;
        $this->orders = new Order($db);
        $this->users = new User($db);
        $this->session = $session;
        $this->config = $config;
    }

    public function index(): void
    {
        $products = (new Product($this->db))
            ->listActiveProducts();

        $this->app->render('products/index', [
            'products' => $products,
            'purchase_message' => $this->takePurchaseMessage(),
        ]);
    }

    public function myOrders(): void
    {
        $authUser = $this->requireCustomer();
        if ($authUser === null) {
            return;
        }

        $this->app->render('orders/customer-index', [
            'orders' => $this->orders->listForUser($authUser['id']),
            'purchase_message' => $this->takePurchaseMessage(),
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
            'csrf_token' => $this->csrfToken(),
            'purchase_message' => $this->takePurchaseMessage(),
        ]);
    }

    public function buy(): void
    {
        $data = $this->app->request()->data;
        $productId = $this->positiveInteger($data->id ?? null);
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Recharge la page et réessaie.');
            return;
        }

        $authUser = $this->requireCustomer();
        if ($authUser === null) {
            return;
        }
        $quantity = $this->positiveInteger($data->quantity ?? null);
        if ($productId === null || $quantity === null || $quantity > 10000) {
            $this->setPurchaseMessage('Choisis un produit et une quantité valide.');
            $this->app->redirect(
                $this->config->baseUrl() . ($productId === null ? 'products' : 'products/' . $productId)
            );
            return;
        }

        $product = (new Product($this->db))->findActiveProductById($productId);
        if ($product === null || (int) $product->stock_quantity < 1) {
            $this->setPurchaseMessage('Ce produit n’est plus disponible.');
            $this->app->redirect($this->config->baseUrl() . 'products/' . $productId);
            return;
        }

        $cart = $this->cartItems();
        if (!isset($cart[$productId]) && count($cart) >= 20) {
            $this->setPurchaseMessage('Un panier ne peut pas contenir plus de 20 produits différents.');
            $this->app->redirect($this->config->baseUrl() . 'cart');
            return;
        }
        $newQuantity = ($cart[$productId] ?? 0) + $quantity;
        if ($newQuantity > (int) $product->stock_quantity) {
            $this->setPurchaseMessage('La quantité demandée dépasse le stock disponible.');
            $this->app->redirect($this->config->baseUrl() . 'products/' . $productId);
            return;
        }

        $cart[$productId] = $newQuantity;
        $this->session->set('cart.items', $cart);
        $this->setPurchaseMessage('Produit ajouté au panier.', true);
        $this->app->redirect($this->config->baseUrl() . 'cart');
    }

    public function cart(): void
    {
        if ($this->requireCustomer() === null) {
            return;
        }
        $rows = $this->cartRows();
        $this->app->render('orders/cart', [
            'cart_lines' => $rows,
            'cart_total' => array_sum(array_column($rows, 'line_total')),
            'csrf_token' => $this->csrfToken(),
            'purchase_message' => $this->takePurchaseMessage(),
        ]);
    }

    public function updateCart(): void
    {
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Recharge la page et réessaie.');
            return;
        }
        if ($this->requireCustomer() === null) {
            return;
        }
        $productIds = $data->product_id ?? null;
        $quantities = $data->quantity ?? null;
        if (!is_array($productIds) || !is_array($quantities) || count($productIds) > 20) {
            $this->setPurchaseMessage('Le panier transmis est invalide.');
            $this->app->redirect($this->config->baseUrl() . 'cart');
            return;
        }

        $updatedCart = [];
        foreach ($productIds as $index => $rawId) {
            $productId = $this->positiveInteger($rawId);
            $quantity = $this->positiveInteger($quantities[$index] ?? null);
            $product = $productId === null ? null : (new Product($this->db))->findActiveProductById($productId);
            if ($product === null || $quantity === null || $quantity > 10000 || $quantity > (int) $product->stock_quantity) {
                $this->setPurchaseMessage('Vérifie les quantités : un produit est indisponible ou dépasse le stock.');
                $this->app->redirect($this->config->baseUrl() . 'cart');
                return;
            }
            $updatedCart[$productId] = $quantity;
        }

        $this->session->set('cart.items', $updatedCart);
        $this->setPurchaseMessage('Panier mis à jour.', true);
        $this->app->redirect($this->config->baseUrl() . 'cart');
    }

    /** @param string|int $id */
    public function removeCartLine($id): void
    {
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Recharge la page et réessaie.');
            return;
        }
        if ($this->requireCustomer() === null) {
            return;
        }
        $productId = $this->positiveInteger($id);
        $cart = $this->cartItems();
        if ($productId !== null) {
            unset($cart[$productId]);
        }
        $this->session->set('cart.items', $cart);
        $this->setPurchaseMessage('Produit retiré du panier.', true);
        $this->app->redirect($this->config->baseUrl() . 'cart');
    }

    public function checkout(): void
    {
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Recharge la page et réessaie.');
            return;
        }
        $authUser = $this->requireCustomer();
        if ($authUser === null) {
            return;
        }
        $cart = $this->cartItems();
        if ($cart === []) {
            $this->setPurchaseMessage('Ton panier est vide.');
            $this->app->redirect($this->config->baseUrl() . 'cart');
            return;
        }
        $user = $this->users->findActiveById($authUser['id']);
        if ($user === null) {
            $this->session->clear();
            $this->session->regenerate(true);
            $this->app->redirect($this->config->baseUrl() . 'login');
            return;
        }
        $lines = [];
        foreach ($cart as $productId => $quantity) {
            $lines[] = ['product_id' => $productId, 'quantity' => $quantity];
        }
        $orderNumber = 'VET-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4)));
        $userData = $user->getData();
        try {
            $this->orders->checkoutCartForUser(
                $authUser['id'],
                (string) $userData['full_name'],
                (string) $userData['email'],
                $orderNumber,
                $lines
            );
        } catch (InvalidArgumentException $exception) {
            $this->setPurchaseMessage($exception->getMessage());
            $this->app->redirect($this->config->baseUrl() . 'cart');
            return;
        }

        $this->session->set('cart.items', []);
        $this->setPurchaseMessage("Paiement simulé accepté. Commande {$orderNumber} payée.", true);
        $this->app->redirect($this->config->baseUrl() . 'my-orders');
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('auth.csrf_token');
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            $this->session->set('auth.csrf_token', $token);
        }

        return $token;
    }

    private function isValidCsrfToken(string $submittedToken): bool
    {
        $storedToken = $this->session->get('auth.csrf_token');

        return is_string($storedToken)
            && $storedToken !== ''
            && $submittedToken !== ''
            && hash_equals($storedToken, $submittedToken);
    }

    /** @param mixed $value */
    private function positiveInteger($value): ?int
    {
        if (!is_scalar($value)) {
            return null;
        }
        $parsed = filter_var((string) $value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $parsed === false ? null : (int) $parsed;
    }

    /** @return array{id:int,role:string}|null */
    private function requireCustomer(): ?array
    {
        $authUser = $this->session->get('auth.user');
        if (!is_array($authUser) || !is_int($authUser['id'] ?? null)) {
            $this->session->set('auth.redirect_after_login', 'cart');
            $this->session->set('auth.flash', 'Connecte-toi pour utiliser le panier.');
            $this->app->redirect($this->config->baseUrl() . 'login');
            return null;
        }
        if (($authUser['role'] ?? '') !== 'user') {
            $this->setPurchaseMessage('Le panier est réservé aux comptes clients.');
            $this->app->redirect($this->config->baseUrl() . 'products');
            return null;
        }
        if ($this->users->findActiveById($authUser['id']) === null) {
            $this->session->clear();
            $this->session->regenerate(true);
            $this->app->redirect($this->config->baseUrl() . 'login');
            return null;
        }

        return ['id' => $authUser['id'], 'role' => (string) ($authUser['role'] ?? '')];
    }

    /** @return array<int,int> */
    private function cartItems(): array
    {
        $stored = $this->session->get('cart.items', []);
        if (!is_array($stored)) {
            return [];
        }
        $items = [];
        foreach ($stored as $rawId => $rawQuantity) {
            $productId = $this->positiveInteger($rawId);
            $quantity = $this->positiveInteger($rawQuantity);
            if ($productId !== null && $quantity !== null && $quantity <= 10000) {
                $items[$productId] = $quantity;
            }
        }

        return $items;
    }

    /** @return array<int,array{id:int,name:string,unit_price:float,quantity:int,stock_quantity:int,line_total:float}> */
    private function cartRows(): array
    {
        $items = $this->cartItems();
        $rows = [];
        foreach ($items as $productId => $quantity) {
            $product = (new Product($this->db))->findActiveProductById($productId);
            if ($product === null) {
                unset($items[$productId]);
                continue;
            }
            $rows[] = [
                'id' => $productId,
                'name' => (string) $product->name,
                'unit_price' => (float) $product->unit_price,
                'quantity' => $quantity,
                'stock_quantity' => (int) $product->stock_quantity,
                'line_total' => (float) $product->unit_price * $quantity,
            ];
        }
        if (count($items) !== count($rows)) {
            $this->session->set('cart.items', $items);
        }

        return $rows;
    }

    private function setPurchaseMessage(string $message, bool $success = false): void
    {
        $this->session->set('products.purchase_message', [
            'message' => $message,
            'success' => $success,
        ]);
    }

    /** @return array{message:string,success:bool}|null */
    private function takePurchaseMessage(): ?array
    {
        $message = $this->session->get('products.purchase_message', '');
        $this->session->delete('products.purchase_message');

        if (
            !is_array($message)
            || !is_string($message['message'] ?? null)
            || !is_bool($message['success'] ?? null)
        ) {
            return null;
        }

        return [
            'message' => $message['message'],
            'success' => $message['success'],
        ];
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
