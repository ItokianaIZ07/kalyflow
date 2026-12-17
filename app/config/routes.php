<?php
declare(strict_types=1);

use app\controllers\AdminController;
use app\controllers\AuthController;
use app\controllers\CatalogController;
use app\controllers\CustomerController;
use app\controllers\DashboardController;
use app\controllers\HomeController;
use app\controllers\OrderController;
use app\controllers\ProfileController;
use app\controllers\TableController;
use app\middlewares\SecurityHeadersMiddleware;
use app\services\AuthGuard;
use flight\Engine;
use flight\net\Router;

/**
 * @var Router $router
 * @var Engine $app
 */
$router->group('', function (Router $router) use ($app) {
    $db = Flight::db();

    // =========================================================================
    // Accès public (Visiteur & Utilisateurs connectés)
    // =========================================================================
    $router->get('/', function () use ($app, $db) {
        (new HomeController($app, $db))->index();
    });

    $router->get('/menu', function () use ($app, $db) {
        (new CatalogController($app, $db))->index();
    });

    $router->get('/tables', function () use ($app, $db) {
        (new TableController($app, $db))->index();
    });

    // Point d'entrée d'intention visiteur (redirige vers /login puis revient sur /orders/create)
    $router->map('GET|POST /intent/order', function () use ($app, $db) {
        (new HomeController($app, $db))->intentOrder();
    });

    // =========================================================================
    // Authentification & Mot de passe oublié
    // =========================================================================
    $router->get('/login', function () use ($app, $db) {
        if (AuthGuard::currentUser($db, false)) {
            $app->redirect('/dashboard');
            return;
        }
        (new AuthController($app, $db))->login();
    });

    $router->post('/login', function () use ($app, $db) {
        (new AuthController($app, $db))->authenticate();
    });

    $router->get('/register', function () use ($app, $db) {
        if (AuthGuard::currentUser($db, false)) {
            $app->redirect('/dashboard');
            return;
        }
        (new AuthController($app, $db))->register();
    });

    $router->post('/register', function () use ($app, $db) {
        (new AuthController($app, $db))->store();
    });

    $router->post('/logout', function () use ($app, $db) {
        AuthGuard::requireAuth($db);
        (new AuthController($app, $db))->logout();
    });

    $router->get('/forgot-password', function () use ($app, $db) {
        (new AuthController($app, $db))->forgotPasswordForm();
    });

    $router->post('/forgot-password', function () use ($app, $db) {
        (new AuthController($app, $db))->sendResetLink();
    });

    $router->get('/reset-password', function () use ($app, $db) {
        (new AuthController($app, $db))->resetPasswordForm();
    });

    $router->post('/reset-password', function () use ($app, $db) {
        (new AuthController($app, $db))->resetPassword();
    });

    $router->get('/verify-email', function () use ($app, $db) {
        (new AuthController($app, $db))->verifyEmail();
    });

    $router->get('/confirm-email-change', function () use ($app, $db) {
        (new AuthController($app, $db))->confirmEmailChange();
    });

    $router->post('/resend-email-verification', function () use ($app, $db) {
        $user = AuthGuard::requireAuth($db);
        (new AuthController($app, $db))->resendEmailVerification();
    });

    // =========================================================================
    // Tableau de bord & Profil (tout utilisateur connecté)
    // =========================================================================
    $router->get('/dashboard', function () use ($app, $db) {
        $user = AuthGuard::requireAuth($db);
        (new DashboardController($app, $db))->index($user);
    });

    $router->get('/profile', function () use ($app, $db) {
        $user = AuthGuard::requireAuth($db);
        (new ProfileController($app, $db))->edit($user);
    });

    $router->post('/profile', function () use ($app, $db) {
        $user = AuthGuard::requireAuth($db);
        (new ProfileController($app, $db))->update($user);
    });

    $router->post('/profile/password', function () use ($app, $db) {
        $user = AuthGuard::requireAuth($db);
        (new ProfileController($app, $db))->updatePassword($user);
    });

    $router->post('/profile/preferences', function () use ($app, $db) {
        $user = AuthGuard::requireAuth($db);
        (new ProfileController($app, $db))->updatePreferences($user);
    });

    // =========================================================================
    // Commandes (Utilisateur, Gestionnaire, Administrateur)
    // =========================================================================
    $router->group('/orders', function (Router $router) use ($app, $db) {
        $router->get('', function () use ($app, $db) {
            $user = AuthGuard::requireVerified($db);
            (new OrderController($app, $db))->index($user);
        });

        $router->get('/create', function () use ($app, $db) {
            $user = AuthGuard::requireVerified($db);
            (new OrderController($app, $db))->createForm($user);
        });

        $router->post('', function () use ($app, $db) {
            $user = AuthGuard::requireVerified($db);
            (new OrderController($app, $db))->store($user);
        });

        $router->get('/@id:[0-9]+', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireVerified($db);
            (new OrderController($app, $db))->show((int) $id, $user);
        });

        $router->get('/@id:[0-9]+/edit', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireVerified($db);
            (new OrderController($app, $db))->editForm((int) $id, $user);
        });

        $router->post('/@id:[0-9]+/update', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireVerified($db);
            (new OrderController($app, $db))->update((int) $id, $user);
        });

        $router->post('/@id:[0-9]+/status', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireVerified($db);
            (new OrderController($app, $db))->updateStatus((int) $id, $user);
        });

        $router->post('/@id:[0-9]+/delete', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireManagerOrAdmin($db);
            (new OrderController($app, $db))->delete((int) $id, $user);
        });
    });

    // =========================================================================
    // Clients (Utilisateur, Gestionnaire, Administrateur)
    // =========================================================================
    $router->group('/customers', function (Router $router) use ($app, $db) {
        $router->get('', function () use ($app, $db) {
            $user = AuthGuard::requireVerified($db);
            (new CustomerController($app, $db))->index($user);
        });

        $router->get('/create', function () use ($app, $db) {
            $user = AuthGuard::requireVerified($db);
            (new CustomerController($app, $db))->createForm($user);
        });

        $router->post('', function () use ($app, $db) {
            $user = AuthGuard::requireVerified($db);
            (new CustomerController($app, $db))->store($user);
        });

        $router->get('/@id:[0-9]+', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireVerified($db);
            (new CustomerController($app, $db))->show((int) $id, $user);
        });

        $router->get('/@id:[0-9]+/edit', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireVerified($db);
            (new CustomerController($app, $db))->editForm((int) $id, $user);
        });

        $router->post('/@id:[0-9]+/update', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireVerified($db);
            (new CustomerController($app, $db))->update((int) $id, $user);
        });

        $router->post('/@id:[0-9]+/delete', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireManagerOrAdmin($db);
            (new CustomerController($app, $db))->delete((int) $id, $user);
        });
    });

    // =========================================================================
    // Gestion Catalogue & Tables (Gestionnaire + Administrateur)
    // =========================================================================
    $router->get('/catalog/create', function () use ($app, $db) {
        AuthGuard::requireManagerOrAdmin($db);
        (new CatalogController($app, $db))->createForm();
    });
    $router->post('/catalog', function () use ($app, $db) {
        $user = AuthGuard::requireManagerOrAdmin($db);
        (new CatalogController($app, $db))->store($user);
    });
    $router->get('/catalog/@id:[0-9]+/edit', function (string $id) use ($app, $db) {
        $user = AuthGuard::requireManagerOrAdmin($db);
        (new CatalogController($app, $db))->editForm((int) $id, $user);
    });
    $router->post('/catalog/@id:[0-9]+/update', function (string $id) use ($app, $db) {
        $user = AuthGuard::requireManagerOrAdmin($db);
        (new CatalogController($app, $db))->update((int) $id, $user);
    });
    $router->post('/catalog/@id:[0-9]+/delete', function (string $id) use ($app, $db) {
        $user = AuthGuard::requireManagerOrAdmin($db);
        (new CatalogController($app, $db))->delete((int) $id, $user);
    });

    $router->get('/categories', function () use ($app, $db) {
        $user = AuthGuard::requireManagerOrAdmin($db);
        (new CatalogController($app, $db))->categories($user);
    });
    $router->post('/categories', function () use ($app, $db) {
        $user = AuthGuard::requireManagerOrAdmin($db);
        (new CatalogController($app, $db))->storeCategory($user);
    });
    $router->post('/categories/@id:[0-9]+/delete', function (string $id) use ($app, $db) {
        $user = AuthGuard::requireManagerOrAdmin($db);
        (new CatalogController($app, $db))->deleteCategory((int) $id, $user);
    });

    $router->get('/tables/create', function () use ($app, $db) {
        $user = AuthGuard::requireManagerOrAdmin($db);
        (new TableController($app, $db))->createForm($user);
    });
    $router->post('/tables', function () use ($app, $db) {
        $user = AuthGuard::requireManagerOrAdmin($db);
        (new TableController($app, $db))->store($user);
    });
    $router->get('/tables/@id:[0-9]+/edit', function (string $id) use ($app, $db) {
        $user = AuthGuard::requireManagerOrAdmin($db);
        (new TableController($app, $db))->editForm((int) $id, $user);
    });
    $router->post('/tables/@id:[0-9]+/update', function (string $id) use ($app, $db) {
        $user = AuthGuard::requireManagerOrAdmin($db);
        (new TableController($app, $db))->update((int) $id, $user);
    });
    $router->post('/tables/@id:[0-9]+/delete', function (string $id) use ($app, $db) {
        $user = AuthGuard::requireManagerOrAdmin($db);
        (new TableController($app, $db))->delete((int) $id, $user);
    });

    // =========================================================================
    // Administration (ADMINISTRATEUR uniquement)
    // =========================================================================
    $router->group('/admin', function (Router $router) use ($app, $db) {
        $router->get('/users', function () use ($app, $db) {
            $user = AuthGuard::requireAdmin($db);
            (new AdminController($app, $db))->users($user);
        });
        $router->get('/users/create', function () use ($app, $db) {
            $user = AuthGuard::requireAdmin($db);
            (new AdminController($app, $db))->createUserForm($user);
        });
        $router->post('/users', function () use ($app, $db) {
            $user = AuthGuard::requireAdmin($db);
            (new AdminController($app, $db))->storeUser($user);
        });
        $router->get('/users/@id:[0-9]+/edit', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireAdmin($db);
            (new AdminController($app, $db))->editUserForm((int) $id, $user);
        });
        $router->post('/users/@id:[0-9]+/update', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireAdmin($db);
            (new AdminController($app, $db))->updateUser((int) $id, $user);
        });
        $router->post('/users/@id:[0-9]+/toggle', function (string $id) use ($app, $db) {
            $user = AuthGuard::requireAdmin($db);
            (new AdminController($app, $db))->toggleUser((int) $id, $user);
        });

        $router->get('/trash', function () use ($app, $db) {
            $user = AuthGuard::requireAdmin($db);
            (new AdminController($app, $db))->trash($user);
        });
        $router->post('/trash/@entity/@id:[0-9]+/restore', function (string $entity, string $id) use ($app, $db) {
            $user = AuthGuard::requireAdmin($db);
            (new AdminController($app, $db))->restoreTrash($entity, (int) $id, $user);
        });
        $router->post('/trash/@entity/@id:[0-9]+/delete', function (string $entity, string $id) use ($app, $db) {
            $user = AuthGuard::requireAdmin($db);
            (new AdminController($app, $db))->forceDeleteTrash($entity, (int) $id, $user);
        });

        $router->get('/audit', function () use ($app, $db) {
            $user = AuthGuard::requireAdmin($db);
            (new AdminController($app, $db))->audit($user);
        });
    });

    // =========================================================================
    // Page 404 dédiée
    // =========================================================================
    $app->map('notFound', function () use ($app) {
        $app->response()->status(404);
        render_page('errors/404.php', ['title' => 'Page introuvable'], 'layouts/auth.php');
    });

}, [SecurityHeadersMiddleware::class]);
