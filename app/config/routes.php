<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AccountController;
use App\Controller\AuditLogController;
use App\Controller\AuthController;
use App\Controller\CategoryController;
use App\Controller\CustomerController;
use App\Controller\DashboardController;
use App\Controller\HomeController;
use App\Controller\PostController;
use App\Controller\ProfileController;
use App\Controller\ReservationController;
use App\Controller\TripController;
use App\Middleware\RequireAdminMiddleware;
use App\Middleware\RequireManagerMiddleware;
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

    // Mot de passe oublié / vérification d'adresse e-mail (jetons à usage unique)
    $router->get('/mot-de-passe-oublie', [AuthController::class, 'forgotPasswordForm']);
    $router->post('/mot-de-passe-oublie', [AuthController::class, 'sendResetLink']);
    $router->get('/reinitialiser-mot-de-passe/@token', [AuthController::class, 'resetPasswordForm']);
    $router->post('/reinitialiser-mot-de-passe', [AuthController::class, 'resetPassword']);
    $router->get('/verifier-email/@token', [AuthController::class, 'verifyEmail']);

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        // Voyageurs (CRUD) — accessible aux utilisateurs connectes
        $router->get('/voyageurs', [CustomerController::class, 'index'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->get('/voyageurs/nouveau', [CustomerController::class, 'createForm'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->post('/voyageurs', [CustomerController::class, 'store'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->get('/voyageurs/corbeille', [CustomerController::class, 'trash'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->post('/voyageurs/@id:[0-9]+/restaurer', [CustomerController::class, 'restore'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->get('/voyageurs/@id:[0-9]+', [CustomerController::class, 'show'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->get('/voyageurs/@id:[0-9]+/modifier', [CustomerController::class, 'editForm'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->post('/voyageurs/@id:[0-9]+', [CustomerController::class, 'update'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->get('/voyageurs/@id:[0-9]+/supprimer', [CustomerController::class, 'confirmDelete'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->post('/voyageurs/@id:[0-9]+/supprimer', [CustomerController::class, 'destroy'])->addMiddleware([RequireRoleMiddleware::class]);

        // Reservations — accessibles aux utilisateurs connectes
        $router->get('/reservations', [ReservationController::class, 'index'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->get('/reservations/nouveau', [ReservationController::class, 'createForm'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->post('/reservations', [ReservationController::class, 'store'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->get('/reservations/corbeille', [ReservationController::class, 'trash'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->post('/reservations/@id:[0-9]+/restaurer', [ReservationController::class, 'restore'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->get('/reservations/@id:[0-9]+', [ReservationController::class, 'show'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->get('/reservations/@id:[0-9]+/annuler', [ReservationController::class, 'confirmCancel'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->post('/reservations/@id:[0-9]+/annuler', [ReservationController::class, 'cancel'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->get('/reservations/@id:[0-9]+/supprimer', [ReservationController::class, 'confirmDelete'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->post('/reservations/@id:[0-9]+/supprimer', [ReservationController::class, 'destroy'])->addMiddleware([RequireRoleMiddleware::class]);

        // Tableau de bord — gestionnaire/administrateur
        $router->get('/tableau-de-bord', [DashboardController::class, 'index'])->addMiddleware([RequireManagerMiddleware::class]);

        // Trajets — consultation pour tout utilisateur connecte
        $router->get('/trajets', [TripController::class, 'index'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->get('/trajets/nouveau', [TripController::class, 'createForm'])->addMiddleware([RequireManagerMiddleware::class]);
        $router->post('/trajets', [TripController::class, 'store'])->addMiddleware([RequireManagerMiddleware::class]);
        $router->get('/trajets/@id:[0-9]+/modifier', [TripController::class, 'editForm'])->addMiddleware([RequireManagerMiddleware::class]);
        $router->post('/trajets/@id:[0-9]+', [TripController::class, 'update'])->addMiddleware([RequireManagerMiddleware::class]);
        $router->get('/trajets/@id:[0-9]+/supprimer', [TripController::class, 'confirmDelete'])->addMiddleware([RequireManagerMiddleware::class]);
        $router->post('/trajets/@id:[0-9]+/supprimer', [TripController::class, 'destroy'])->addMiddleware([RequireManagerMiddleware::class]);
        $router->get('/trajets/@id:[0-9]+', [TripController::class, 'show'])->addMiddleware([RequireRoleMiddleware::class]);

        // Categories (axes) — gestionnaire/administrateur
        $router->get('/categories', [CategoryController::class, 'index'])->addMiddleware([RequireManagerMiddleware::class]);
        $router->get('/categories/nouveau', [CategoryController::class, 'createForm'])->addMiddleware([RequireManagerMiddleware::class]);
        $router->post('/categories', [CategoryController::class, 'store'])->addMiddleware([RequireManagerMiddleware::class]);
        $router->get('/categories/@id:[0-9]+/modifier', [CategoryController::class, 'editForm'])->addMiddleware([RequireManagerMiddleware::class]);
        $router->post('/categories/@id:[0-9]+', [CategoryController::class, 'update'])->addMiddleware([RequireManagerMiddleware::class]);
        $router->get('/categories/@id:[0-9]+/supprimer', [CategoryController::class, 'confirmDelete'])->addMiddleware([RequireManagerMiddleware::class]);
        $router->post('/categories/@id:[0-9]+/supprimer', [CategoryController::class, 'destroy'])->addMiddleware([RequireManagerMiddleware::class]);

        // Profil — tout utilisateur connecte
        $router->get('/profil', [ProfileController::class, 'index'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->post('/profil', [ProfileController::class, 'update'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->post('/profil/email', [ProfileController::class, 'updateEmail'])->addMiddleware([RequireRoleMiddleware::class]);
        $router->post('/profil/mot-de-passe', [ProfileController::class, 'updatePassword'])->addMiddleware([RequireRoleMiddleware::class]);

        // Comptes — administrateur uniquement
        $router->get('/comptes', [AccountController::class, 'index'])->addMiddleware([RequireAdminMiddleware::class]);
        $router->post('/comptes/@id:[0-9]+/role', [AccountController::class, 'updateRole'])->addMiddleware([RequireAdminMiddleware::class]);
        $router->post('/comptes/@id:[0-9]+/statut', [AccountController::class, 'toggleStatus'])->addMiddleware([RequireAdminMiddleware::class]);

        // Journal des actions — administrateur uniquement
        $router->get('/journal', [AuditLogController::class, 'index'])->addMiddleware([RequireAdminMiddleware::class]);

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
