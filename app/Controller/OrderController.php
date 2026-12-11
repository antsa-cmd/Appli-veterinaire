<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Customer;
use App\Model\Order;
use App\Model\Product;
use App\Utils\Config;
use InvalidArgumentException;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

class OrderController
{
    /** @var Engine */
    private $app;

    /** @var Customer */
    private $customers;

    /** @var Order */
    private $orders;

    /** @var Product */
    private $products;

    /** @var Session */
    private $session;

    /** @var Config */
    private $config;

    public function __construct(Engine $app, SimplePdo $db, Session $session, Config $config)
    {
        $this->app = $app;
        $this->customers = new Customer($db);
        $this->orders = new Order($db);
        $this->products = new Product($db);
        $this->session = $session;
        $this->config = $config;
    }

    public function index(): void
    {
        $this->app->render('orders/index', [
            'orders' => $this->orders->listAllForAdmin(),
        ]);
    }

    public function createForm(): void
    {
        $customerId = $this->positiveInteger($this->app->request()->query->customer_id ?? null);
        $customer = $customerId === null ? null : $this->customers->findAdminDetails($customerId);
        if ($customer === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $this->app->render('orders/create', [
            'customer' => $customer,
            'products' => $this->products->listActiveProducts(),
            'csrf_token' => $this->csrfToken(),
            'errors' => [],
            'line_rows' => array_fill(0, 4, ['product_id' => '', 'quantity' => '']),
        ]);
    }

    public function create(): void
    {
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Recharge la page et réessaie.');
            return;
        }

        $customerId = $this->positiveInteger($data->customer_id ?? null);
        $customer = $customerId === null ? null : $this->customers->findAdminDetails($customerId);
        if ($customerId === null || $customer === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $errors = [];
        $lineRows = $this->formRows($data->product_id ?? null, $data->quantity ?? null);
        $lines = $this->normalizeLines($data->product_id ?? null, $data->quantity ?? null, $errors);
        if ($errors !== []) {
            $this->renderCreate($customer, $lineRows, $errors);
            return;
        }

        $authUser = $this->session->get('auth.user');
        $createdBy = is_array($authUser) && is_int($authUser['id'] ?? null)
            ? $authUser['id']
            : 0;
        try {
            $orderId = $this->orders->createForCustomer(
                $customerId,
                $createdBy,
                'VET-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(4))),
                $lines
            );
        } catch (InvalidArgumentException $exception) {
            $this->renderCreate($customer, $lineRows, ['order' => $exception->getMessage()]);
            return;
        }

        $this->session->set('admin.orders.flash', 'La commande a été créée.');
        $this->app->redirect($this->config->baseUrl() . 'admin/orders/' . $orderId);
    }

    /**
     * @param string|int $id
     */
    public function show($id): void
    {
        $this->renderOrder($this->positiveInteger($id) ?? 0);
    }

    /**
     * @param string|int $id
     */
    public function updateLines($id): void
    {
        $data = $this->app->request()->data;
        if (!$this->isValidCsrfToken((string) ($data->csrf_token ?? ''))) {
            $this->app->halt(403, 'Jeton de sécurité invalide. Recharge la page et réessaie.');
            return;
        }

        $orderId = $this->positiveInteger($id) ?? 0;
        $errors = [];
        $lines = $this->normalizeLines(
            $data->product_id ?? null,
            $data->quantity ?? null,
            $errors,
            $data->line_id ?? null
        );
        if ($errors !== []) {
            $this->renderOrder($orderId, implode(' ', $errors));
            return;
        }

        try {
            $this->orders->replaceLines($orderId, $lines);
        } catch (InvalidArgumentException $exception) {
            $this->renderOrder($orderId, $exception->getMessage());
            return;
        }

        $this->session->set('admin.orders.flash', 'Les lignes et le total de la commande ont été mis à jour.');
        $this->app->redirect($this->config->baseUrl() . 'admin/orders/' . $orderId);
    }

    private function renderOrder(int $orderId, string $error = ''): void
    {
        $order = $this->orders->findForAdmin($orderId);
        if ($order === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        $success = (string) $this->session->get('admin.orders.flash', '');
        $this->session->delete('admin.orders.flash');
        $this->app->render('orders/show', [
            'order' => $order,
            'lines' => $this->orders->listLines($orderId),
            'products' => $this->products->listAllProducts(),
            'csrf_token' => $this->csrfToken(),
            'error' => $error,
            'success' => $success,
            'empty_rows' => 2,
        ]);
    }

    /**
     * @param array<int,array{product_id:string,quantity:string}> $lineRows
     * @param array<string,string> $errors
     */
    private function renderCreate(Collection $customer, array $lineRows, array $errors): void
    {
        while (count($lineRows) < 4) {
            $lineRows[] = ['product_id' => '', 'quantity' => ''];
        }
        $this->app->render('orders/create', [
            'customer' => $customer,
            'products' => $this->products->listActiveProducts(),
            'csrf_token' => $this->csrfToken(),
            'errors' => $errors,
            'line_rows' => $lineRows,
        ]);
    }

    /**
     * @param mixed $productIds
     * @param mixed $quantities
     * @param array<string,string> $errors
     * @param mixed $lineIds
     * @return array<int,array{line_id:int|null,product_id:int,quantity:int}>
     */
    private function normalizeLines($productIds, $quantities, array &$errors, $lineIds = null): array
    {
        if (!is_array($productIds) || !is_array($quantities)) {
            $errors['lines'] = 'Ajoute au moins une ligne avec un produit et une quantité.';
            return [];
        }
        if ($lineIds !== null && !is_array($lineIds)) {
            $errors['lines'] = 'Les lignes transmises sont invalides.';
            return [];
        }
        if (count($productIds) > 20) {
            $errors['lines'] = 'Une commande ne peut pas dépasser 20 lignes.';
            return [];
        }

        $lines = [];
        foreach ($productIds as $index => $rawProductId) {
            $rawQuantity = $quantities[$index] ?? '';
            $rawLineId = is_array($lineIds) ? ($lineIds[$index] ?? '') : '';
            $productIdText = is_scalar($rawProductId) ? trim((string) $rawProductId) : '';
            $quantityText = is_scalar($rawQuantity) ? trim((string) $rawQuantity) : '';
            $lineIdText = is_scalar($rawLineId) ? trim((string) $rawLineId) : '';

            if ($productIdText === '') {
                if ($quantityText !== '' && $lineIdText === '') {
                    $errors['lines'] = 'Choisis un produit pour chaque quantité saisie.';
                }
                continue;
            }

            $productId = filter_var($productIdText, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantity = filter_var($quantityText, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10000]]);
            if ($productId === false || $quantity === false) {
                $errors['lines'] = 'Chaque ligne doit avoir un produit et une quantité entière positive.';
                continue;
            }

            $lineId = null;
            if ($lineIdText !== '') {
                $parsedLineId = filter_var($lineIdText, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($parsedLineId === false) {
                    $errors['lines'] = 'Une ligne de commande est invalide.';
                    continue;
                }
                $lineId = (int) $parsedLineId;
            }

            $lines[] = [
                'line_id' => $lineId,
                'product_id' => (int) $productId,
                'quantity' => (int) $quantity,
            ];
        }

        if ($lines === [] && $errors === []) {
            $errors['lines'] = 'Ajoute au moins une ligne à la commande.';
        }

        return $lines;
    }

    /**
     * @param mixed $productIds
     * @param mixed $quantities
     * @return array<int,array{product_id:string,quantity:string}>
     */
    private function formRows($productIds, $quantities): array
    {
        if (!is_array($productIds) || !is_array($quantities)) {
            return [];
        }

        $rows = [];
        foreach ($productIds as $index => $productId) {
            $rows[] = [
                'product_id' => is_scalar($productId) ? (string) $productId : '',
                'quantity' => is_scalar($quantities[$index] ?? null)
                    ? (string) $quantities[$index]
                    : '',
            ];
        }

        return $rows;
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

    /**
     * Liste des commandes pour l'admin/gestionnaire
     */
    public function adminIndex(): void
    {
        $statusFilter = $this->app->request()->query->status ?? '';
        
        if ($statusFilter !== '' && in_array($statusFilter, ['draft', 'validated', 'delivered', 'cancelled'], true)) {
            $orders = $this->orders->listByStatus($statusFilter);
        } else {
            $orders = $this->orders->listAllForAdmin();
        }

        $this->app->render('orders/admin/index', [
            'orders' => $orders,
            'status_filter' => $statusFilter,
        ]);
    }

    /**
     * Détail d'une commande avec client et lignes
     * @param string|int $id
     */
    public function adminShow($id): void
    {
        $orderId = $this->positiveInteger($id) ?? 0;
        $order = $this->orders->findForAdmin($orderId);
        
        if ($order === null) {
            $this->app->halt(404, 'Commande introuvable.');
            return;
        }

        $lines = $this->orders->listLines($orderId);
        $canCancel = $this->orders->canBeCancelled($orderId);

        $success = (string) $this->session->get('admin.orders.flash', '');
        $this->session->delete('admin.orders.flash');

        $this->app->render('orders/admin/show', [
            'order' => $order,
            'lines' => $lines,
            'can_cancel' => $canCancel,
            'success' => $success,
        ]);
    }

    /**
     * Annulation d'une commande par le gestionnaire
     * @param string|int $id
     */
    public function cancel($id): void
    {
        $orderId = $this->positiveInteger($id) ?? 0;
        
        if (!$this->orders->canBeCancelled($orderId)) {
            $this->session->set('admin.orders.flash', 'Cette commande ne peut pas être annulée.');
            $this->app->redirect($this->config->baseUrl() . 'admin/orders/' . $orderId);
            return;
        }

        try {
            $this->orders->cancelOrder($orderId);
            $this->session->set('admin.orders.flash', 'La commande a été annulée avec succès.');
        } catch (InvalidArgumentException $e) {
            $this->session->set('admin.orders.flash', 'Erreur lors de l\'annulation : ' . $e->getMessage());
        }

        $this->app->redirect($this->config->baseUrl() . 'admin/orders/' . $orderId);
    }

    /**
     * Changement de statut d'une commande
     * @param string|int $id
     */
    public function updateStatus($id): void
    {
        $orderId = $this->positiveInteger($id) ?? 0;
        $newStatus = trim($this->app->request()->data->status ?? '');
        
        $validStatuses = ['draft', 'validated', 'delivered', 'cancelled'];
        if (!in_array($newStatus, $validStatuses, true)) {
            $this->session->set('admin.orders.flash', 'Statut invalide.');
            $this->app->redirect($this->config->baseUrl() . 'admin/orders/' . $orderId);
            return;
        }

        try {
            $this->orders->updateStatus($orderId, $newStatus);
            $this->session->set('admin.orders.flash', 'Le statut de la commande a été mis à jour.');
        } catch (InvalidArgumentException $e) {
            $this->session->set('admin.orders.flash', 'Erreur lors de la mise à jour : ' . $e->getMessage());
        }

        $this->app->redirect($this->config->baseUrl() . 'admin/orders/' . $orderId);
    }
}