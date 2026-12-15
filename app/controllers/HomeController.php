<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\CategoryModel;
use app\models\ProductModel;
use app\models\TableModel;
use app\services\AuthGuard;
use app\services\IntendedActionService;
use flight\Engine;
use PDO;

class HomeController
{
    private Engine $app;
    private PDO $db;

    public function __construct(Engine $app, PDO $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        $currentUser = AuthGuard::currentUser($this->db, false);
        $categories = (new CategoryModel($this->db))->allWithCounts();
        $tables = (new TableModel($this->db))->allWithActiveOrders();
        $featured = (new ProductModel($this->db))->paginate('', null, 'available', 'category', 1, 6);

        render_page('home/index.php', [
            'title'       => 'Accueil',
            'currentUser' => $currentUser,
            'categories'  => $categories,
            'tables'      => $tables,
            'products'    => $featured['items'],
            'breadcrumbs' => [['label' => 'Accueil', 'url' => '/']],
        ]);
    }

    /**
     * Point d'entrée pour les actions déclenchées par un Visiteur (ex: "Commander ce plat sur une table").
     * Si non connecté, sauvegarde l'intention et redirige vers /login.
     */
    public function intentOrder(): void
    {
        $tableId = (int) ($_REQUEST['table_id'] ?? 0);
        $productId = (int) ($_REQUEST['product_id'] ?? 0);
        $qty = max(1, (int) ($_REQUEST['qty'] ?? 1));

        $query = http_build_query(array_filter([
            'table_id'   => $tableId > 0 ? $tableId : null,
            'product_id' => $productId > 0 ? $productId : null,
            'qty'        => $qty,
        ], static fn($v) => $v !== null));

        $target = '/orders/create' . ($query !== '' ? '?' . $query : '');
        $user = AuthGuard::currentUser($this->db, true);

        if (!$user) {
            IntendedActionService::capture($target, [
                'table_id'   => $tableId > 0 ? $tableId : null,
                'product_id' => $productId > 0 ? $productId : null,
                'qty'        => $qty,
            ], 'GET');
            $_SESSION['flash_info'] = 'Connectez-vous pour finaliser votre commande.';
            $this->app->redirect('/login');
            return;
        }

        $this->app->redirect($target);
    }
}
