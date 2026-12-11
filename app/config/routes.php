<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */
use App\Controller\ServiceController;
use App\Controller\HomeController;
use App\Controller\AuthController;
use App\Controller\PostController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use App\Controller\CustomerController;
use App\Controller\AppointmentController;
use App\Controller\AnimalController;
use App\Controller\AdminAuditController;
use App\Controller\OrderController;
use App\Controller\ProductController;
use App\Middleware\AdminMiddleware;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/login', [AuthController::class, 'loginForm']);
        $router->post('/login', [AuthController::class, 'login']);
        $router->post('/logout', [AuthController::class, 'logout']);
        $router->get('/register', [AuthController::class, 'registerForm']);
        $router->post('/register', [AuthController::class, 'register']);
        $router->get('/forgot-password', [AuthController::class, 'forgotPasswordForm']);
        $router->post('/forgot-password', [AuthController::class, 'forgotPassword']);
        $router->get('/reset-password', [AuthController::class, 'resetPasswordForm']);
        $router->post('/reset-password', [AuthController::class, 'resetPassword']);
        $router->get('/verify-email', [AuthController::class, 'verifyEmailForm']);
        $router->post('/verify-email', [AuthController::class, 'verifyEmail']);
        $router->get('/services', [ServiceController::class, 'index']);
        $router->get('/services/@id:[0-9]+', [ServiceController::class, 'show']);
        $router->get('/products', [ProductController::class, 'index']);
        $router->get('/products/@id:[0-9]+', [ProductController::class, 'show']);
        $router->post('/products/buy', [ProductController::class, 'buy']);
        $router->get('/cart', [ProductController::class, 'cart']);
        $router->post('/cart/update', [ProductController::class, 'updateCart']);
        $router->post('/cart/remove/@id:[0-9]+', [ProductController::class, 'removeCartLine']);
        $router->post('/cart/checkout', [ProductController::class, 'checkout']);
        $router->get('/my-orders', [ProductController::class, 'myOrders']);
        $router->get('/appointments/new', [AppointmentController::class, 'newForm']);
        $router->post('/appointments', [AppointmentController::class, 'create']);
        $router->get('/appointments', [AppointmentController::class, 'index']);
        $router->post('/appointments/@id:[0-9]+/cancel', [AppointmentController::class, 'cancel']);
        $router->get('/notifications', [AppointmentController::class, 'notifications']);
        $router->post('/notifications/@id:[0-9]+/read', [AppointmentController::class, 'markNotificationRead']);

        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
        
        $router->group('/admin', function (Router $router) {
            $router->get('/animals', [AnimalController::class, 'index']);
            $router->get('/customers', [CustomerController::class, 'index']);
            $router->get('/customers/@id:[0-9]+', [CustomerController::class, 'show']);
            $router->post('/customers/@id:[0-9]+/link-account', [CustomerController::class, 'linkAccount']);
            $router->get('/appointments', [AppointmentController::class, 'adminIndex']);
            $router->post('/appointments/@id:[0-9]+/decision', [AppointmentController::class, 'decide']);
            $router->get('/orders', [OrderController::class, 'adminIndex']);
            $router->get('/orders/@id:[0-9]+', [OrderController::class, 'adminShow']);
            $router->post('/orders/@id:[0-9]+/cancel', [OrderController::class, 'cancel']);
            $router->post('/orders/@id:[0-9]+/status', [OrderController::class, 'updateStatus']);
            $router->get('/orders/new', [OrderController::class, 'createForm']);
            $router->post('/orders/create', [OrderController::class, 'create']);
            $router->post('/orders/@id:[0-9]+/lines', [OrderController::class, 'updateLines']);
            $router->get('/audit-log', [AdminAuditController::class, 'index']);
            $router->get('/products', [ProductController::class, 'adminIndex']);
            $router->get('/products/create', [ProductController::class, 'createForm']);
            $router->post('/products/create', [ProductController::class, 'create']);
            $router->get('/products/@id:[0-9]+/edit', [ProductController::class, 'editForm']);
            $router->post('/products/@id:[0-9]+', [ProductController::class, 'update']);
            $router->post('/products/@id:[0-9]+/delete', [ProductController::class, 'delete']);
        }, [AdminMiddleware::class]);
    }
}, [SecurityHeadersMiddleware::class]);
