<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLogModel;
use app\models\CategoryModel;
use app\models\ProductModel;
use app\models\TableModel;
use app\services\AuthGuard;
use flight\Engine;
use PDO;

class CatalogController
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
        $search = trim((string) ($_GET['q'] ?? ''));
        $categoryId = isset($_GET['category']) && $_GET['category'] !== '' ? (int) $_GET['category'] : null;
        $availability = trim((string) ($_GET['availability'] ?? ''));
        $sort = trim((string) ($_GET['sort'] ?? 'category'));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $categories = (new CategoryModel($this->db))->allWithCounts();
        $tables = (new TableModel($this->db))->allWithActiveOrders();
        $result = (new ProductModel($this->db))->paginate($search, $categoryId, $availability, $sort, $page, 9);

        render_page('catalog/menu.php', [
            'title'       => 'Carte des plats',
            'currentUser' => $currentUser,
            'categories'  => $categories,
            'tables'      => $tables,
            'result'      => $result,
            'filters'     => [
                'q'            => $search,
                'category'     => $categoryId,
                'availability' => $availability,
                'sort'         => $sort,
            ],
            'breadcrumbs' => [['label' => 'Carte des plats', 'url' => '/menu']],
        ]);
    }

    public function createForm(): void
    {
        $currentUser = AuthGuard::requireManagerOrAdmin($this->db);
        render_page('catalog/form.php', [
            'title'       => 'Nouveau plat',
            'currentUser' => $currentUser,
            'categories'  => (new CategoryModel($this->db))->allWithCounts(),
            'product'     => null,
            'errors'      => [],
        ]);
    }

    public function store(array $currentUser): void
    {
        $data = [
            'category_id'  => (int) ($_POST['category_id'] ?? 0),
            'name'         => trim((string) ($_POST['name'] ?? '')),
            'description'  => trim((string) ($_POST['description'] ?? '')),
            'unit_price'   => (float) ($_POST['unit_price'] ?? 0),
            'stock_qty'    => (int) ($_POST['stock_qty'] ?? 0),
            'is_available' => isset($_POST['is_available']),
        ];

        $errors = $this->validateProduct($data);
        if ($errors !== []) {
            render_page('catalog/form.php', [
                'title'       => 'Nouveau plat',
                'currentUser' => $currentUser,
                'categories'  => (new CategoryModel($this->db))->allWithCounts(),
                'product'     => $data,
                'errors'      => $errors,
            ]);
            return;
        }

        $id = (new ProductModel($this->db))->create($data);
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'CREATE_PRODUCT', 'product', $id, "Plat créé : {$data['name']}");
        $_SESSION['flash_success'] = 'Plat ajouté à la carte.';
        $this->app->redirect('/menu');
    }

    public function editForm(int $id, array $currentUser): void
    {
        $product = (new ProductModel($this->db))->findById($id);
        if (!$product) {
            $this->app->notFound();
            return;
        }

        render_page('catalog/form.php', [
            'title'       => 'Modifier le plat',
            'currentUser' => $currentUser,
            'categories'  => (new CategoryModel($this->db))->allWithCounts(),
            'product'     => $product,
            'errors'      => [],
        ]);
    }

    public function update(int $id, array $currentUser): void
    {
        $model = new ProductModel($this->db);
        if (!$model->findById($id)) {
            $this->app->notFound();
            return;
        }

        $data = [
            'id'           => $id,
            'category_id'  => (int) ($_POST['category_id'] ?? 0),
            'name'         => trim((string) ($_POST['name'] ?? '')),
            'description'  => trim((string) ($_POST['description'] ?? '')),
            'unit_price'   => (float) ($_POST['unit_price'] ?? 0),
            'stock_qty'    => (int) ($_POST['stock_qty'] ?? 0),
            'is_available' => isset($_POST['is_available']),
        ];

        $errors = $this->validateProduct($data);
        if ($errors !== []) {
            render_page('catalog/form.php', [
                'title'       => 'Modifier le plat',
                'currentUser' => $currentUser,
                'categories'  => (new CategoryModel($this->db))->allWithCounts(),
                'product'     => $data,
                'errors'      => $errors,
            ]);
            return;
        }

        $model->update($id, $data);
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'UPDATE_PRODUCT', 'product', $id, "Plat modifié : {$data['name']}");
        $_SESSION['flash_success'] = 'Plat mis à jour.';
        $this->app->redirect('/menu');
    }

    public function delete(int $id, array $currentUser): void
    {
        $model = new ProductModel($this->db);
        $product = $model->findById($id);
        if (!$product) {
            $this->app->notFound();
            return;
        }
        $model->softDelete($id);
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'SOFT_DELETE_PRODUCT', 'product', $id, "Plat envoyé en corbeille : {$product['name']}");
        $_SESSION['flash_success'] = 'Plat déplacé vers la corbeille.';
        $this->app->redirect('/menu');
    }

    public function categories(array $currentUser): void
    {
        render_page('catalog/categories.php', [
            'title'       => 'Catégories de plats',
            'currentUser' => $currentUser,
            'categories'  => (new CategoryModel($this->db))->allWithCounts(),
        ]);
    }

    public function storeCategory(array $currentUser): void
    {
        $name = trim((string) ($_POST['name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $sortOrder = (int) ($_POST['sort_order'] ?? 0);

        if ($name === '') {
            $_SESSION['flash_error'] = 'Le nom de la catégorie est obligatoire.';
            $this->app->redirect('/categories');
            return;
        }

        $id = (new CategoryModel($this->db))->create([
            'name'        => $name,
            'description' => $description,
            'sort_order'  => $sortOrder,
        ]);
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'CREATE_CATEGORY', 'category', $id, "Catégorie créée : {$name}");
        $_SESSION['flash_success'] = 'Catégorie créée.';
        $this->app->redirect('/categories');
    }

    public function deleteCategory(int $id, array $currentUser): void
    {
        $model = new CategoryModel($this->db);
        if (!$model->findById($id)) {
            $this->app->notFound();
            return;
        }
        if (!$model->delete($id)) {
            $_SESSION['flash_error'] = 'Impossible de supprimer cette catégorie : des plats y sont rattachés.';
            $this->app->redirect('/categories');
            return;
        }
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'DELETE_CATEGORY', 'category', $id, 'Catégorie supprimée');
        $_SESSION['flash_success'] = 'Catégorie supprimée.';
        $this->app->redirect('/categories');
    }

    private function validateProduct(array $data): array
    {
        $errors = [];
        if ($data['name'] === '') {
            $errors['name'] = 'Le nom du plat est obligatoire.';
        }
        if ($data['category_id'] <= 0) {
            $errors['category_id'] = 'Choisissez une catégorie.';
        }
        if ($data['unit_price'] <= 0) {
            $errors['unit_price'] = 'Le prix doit être supérieur à 0.';
        }
        if ($data['stock_qty'] < 0) {
            $errors['stock_qty'] = 'Le stock ne peut pas être négatif.';
        }
        return $errors;
    }
}
