<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AuthController;
use App\Controller\HomeController;
use App\Controller\PostController;
use App\Middleware\RequireAdminMiddleware;
use App\Middleware\RequireRoleMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);

    // Authentication routes
    $router->get('/register', [AuthController::class, 'registerForm']);
    $router->post('/register', [AuthController::class, 'register']);
    $router->get('/login', [AuthController::class, 'loginForm']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->post('/logout', [AuthController::class, 'logout']);
    $router->get('/acces-refuse', [AuthController::class, 'forbidden']);

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/posts', [PostController::class, 'index'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show'])->addMiddleware([RequireRoleMiddleware::class]);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex'])->addMiddleware([RequireAdminMiddleware::class]);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow'])->addMiddleware([RequireAdminMiddleware::class]);
        }, [RequireRoleMiddleware::class]);
    }
}, [SecurityHeadersMiddleware::class]);

$app->map('notFound', function () use ($app) {
    $app->response()->status(404);
    $app->render('auth/not_found', ['title' => 'Page introuvable']);
});
