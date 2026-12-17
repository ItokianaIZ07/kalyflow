<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLogModel;
use app\models\CustomerModel;
use app\models\OrderModel;
use app\models\ProductModel;
use app\models\TableModel;
use flight\Engine;
use PDO;

class OrderController
{
    private Engine $app;
    private PDO $db;

    public function __construct(Engine $app, PDO $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(array $currentUser): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $status = strtoupper(trim((string) ($_GET['status'] ?? '')));
        $tableId = isset($_GET['table_id']) && $_GET['table_id'] !== '' ? (int) $_GET['table_id'] : null;
        $date = trim((string) ($_GET['date'] ?? ''));
        $sort = trim((string) ($_GET['sort'] ?? 'recent'));
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $late = isset($_GET['late']) && $_GET['late'] === '1';

        $result = (new OrderModel($this->db))->paginate($search, $status, $tableId, $date, $sort, $page, 12, $late);
        $tables = (new TableModel($this->db))->allWithActiveOrders();

        render_page('orders/index.php', [
            'title'       => 'Commandes',
            'currentUser' => $currentUser,
            'result'      => $result,
            'tables'      => $tables,
            'filters'     => [
                'q'        => $search,
                'status'   => $status,
                'table_id' => $tableId,
                'date'     => $date,
                'sort'     => $sort,
            ],
        ]);
    }

    public function show(int $id, array $currentUser): void
    {
        $order = (new OrderModel($this->db))->findByIdWithLines($id);
        if (!$order) {
            $this->app->notFound();
            return;
        }

        render_page('orders/show.php', [
            'title'       => 'Commande ' . $order['order_number'],
            'currentUser' => $currentUser,
            'order'       => $order,
            'statusHistory' => (new OrderModel($this->db))->statusHistory($id),
        ]);
    }

    public function createForm(array $currentUser): void
    {
        if (empty($_SESSION['order_submission_token'])) {
            $_SESSION['order_submission_token'] = bin2hex(random_bytes(16));
        }
        $preTableId = (int) ($_GET['table_id'] ?? 0);
        $preProductId = (int) ($_GET['product_id'] ?? 0);
        $preQty = max(1, (int) ($_GET['qty'] ?? 1));
        $preCustomerId = (int) ($_GET['customer_id'] ?? 0);

        $initialLines = [];
        if ($preProductId > 0) {
            $initialLines[] = ['product_id' => $preProductId, 'quantity' => $preQty, 'prep_note' => ''];
        } else {
            $initialLines[] = ['product_id' => 0, 'quantity' => 1, 'prep_note' => ''];
        }

        render_page('orders/form.php', [
            'title'       => 'Nouvelle commande',
            'currentUser' => $currentUser,
            'order'       => [
                'table_id'    => $preTableId,
                'customer_id' => $preCustomerId,
                'notes'       => '',
                'lines'       => $initialLines,
                'submission_token' => $_SESSION['order_submission_token'],
            ],
            'tables'      => (new TableModel($this->db))->allWithActiveOrders(),
            'customers'   => (new CustomerModel($this->db))->allActive(),
            'products'    => (new ProductModel($this->db))->allAvailable(),
            'errors'      => [],
        ]);
    }

    public function store(array $currentUser): void
    {
        $submissionToken = (string) ($_POST['submission_token'] ?? '');
        $expectedToken = (string) ($_SESSION['order_submission_token'] ?? '');
        if ($submissionToken === '' || !hash_equals($expectedToken, $submissionToken)) {
            $knownOrderId = (int) ($_SESSION['order_submission_order_ids'][$submissionToken] ?? 0);
            if ($knownOrderId > 0) {
                $this->app->redirect('/orders/' . $knownOrderId);
            } else {
                $_SESSION['flash_error'] = 'Cette soumission a déjà été traitée.';
                $this->app->redirect('/orders');
            }
            return;
        }
        $tableId = (int) ($_POST['table_id'] ?? 0);
        $customerId = isset($_POST['customer_id']) && $_POST['customer_id'] !== '' ? (int) $_POST['customer_id'] : null;
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $rawLines = $_POST['lines'] ?? [];

        $lines = [];
        if (is_array($rawLines)) {
            foreach ($rawLines as $row) {
                $pid = (int) ($row['product_id'] ?? 0);
                $qty = max(1, (int) ($row['quantity'] ?? 1));
                if ($pid > 0) {
                    $lines[] = [
                        'product_id' => $pid,
                        'quantity'   => $qty,
                        'prep_note'  => trim((string) ($row['prep_note'] ?? '')),
                    ];
                }
            }
        }

        $errors = [];
        if ($tableId <= 0) {
            $errors['table_id'] = 'Sélectionnez une table.';
        }
        if ($lines === []) {
            $errors['lines'] = 'Ajoutez au moins un plat à la commande.';
        }

        if ($errors !== []) {
            render_page('orders/form.php', [
                'title'       => 'Nouvelle commande',
                'currentUser' => $currentUser,
                'order'       => [
                    'table_id'    => $tableId,
                    'customer_id' => $customerId,
                    'notes'       => $notes,
                    'lines'       => $lines ?: [['product_id' => 0, 'quantity' => 1, 'prep_note' => '']],
                    'submission_token' => $submissionToken,
                ],
                'tables'      => (new TableModel($this->db))->allWithActiveOrders(),
                'customers'   => (new CustomerModel($this->db))->allActive(),
                'products'    => (new ProductModel($this->db))->allAvailable(),
                'errors'      => $errors,
            ]);
            return;
        }

        $orderId = (new OrderModel($this->db))->createWithLines((int) $currentUser['id'], $tableId, $customerId, $notes, $lines);
        if ($orderId === false) {
            $_SESSION['flash_error'] = 'Impossible d\'enregistrer la commande. Vérifiez les plats sélectionnés.';
            $this->app->redirect('/orders/create');
            return;
        }

        $_SESSION['order_submission_order_ids'][$submissionToken] = $orderId;
        $_SESSION['order_submission_token'] = bin2hex(random_bytes(16));

        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'CREATE_ORDER', 'order', $orderId, "Commande créée sur table #{$tableId}");
        $_SESSION['flash_success'] = 'Commande enregistrée et envoyée en cuisine.';
        $this->app->redirect('/orders/' . $orderId);
    }

    public function editForm(int $id, array $currentUser): void
    {
        $order = (new OrderModel($this->db))->findByIdWithLines($id);
        if (!$order) {
            $this->app->notFound();
            return;
        }

        render_page('orders/form.php', [
            'title'       => 'Modifier ' . $order['order_number'],
            'currentUser' => $currentUser,
            'order'       => $order,
            'tables'      => (new TableModel($this->db))->allWithActiveOrders(),
            'customers'   => (new CustomerModel($this->db))->allActive(),
            'products'    => (new ProductModel($this->db))->allAvailable(),
            'errors'      => [],
        ]);
    }

    public function update(int $id, array $currentUser): void
    {
        $model = new OrderModel($this->db);
        if (!$model->findByIdWithLines($id)) {
            $this->app->notFound();
            return;
        }

        $tableId = (int) ($_POST['table_id'] ?? 0);
        $customerId = isset($_POST['customer_id']) && $_POST['customer_id'] !== '' ? (int) $_POST['customer_id'] : null;
        $notes = trim((string) ($_POST['notes'] ?? ''));
        $rawLines = $_POST['lines'] ?? [];

        $lines = [];
        if (is_array($rawLines)) {
            foreach ($rawLines as $row) {
                $pid = (int) ($row['product_id'] ?? 0);
                $qty = max(1, (int) ($row['quantity'] ?? 1));
                if ($pid > 0) {
                    $lines[] = [
                        'product_id' => $pid,
                        'quantity'   => $qty,
                        'prep_note'  => trim((string) ($row['prep_note'] ?? '')),
                    ];
                }
            }
        }

        if ($tableId <= 0 || $lines === []) {
            $_SESSION['flash_error'] = 'Veuillez sélectionner une table et au moins un plat.';
            $this->app->redirect('/orders/' . $id . '/edit');
            return;
        }

        $model->updateWithLines($id, $tableId, $customerId, $notes, $lines);
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'UPDATE_ORDER', 'order', $id, 'Commande modifiée');
        $_SESSION['flash_success'] = 'Commande mise à jour.';
        $this->app->redirect('/orders/' . $id);
    }

    public function updateStatus(int $id, array $currentUser): void
    {
        $status = strtoupper(trim((string) ($_POST['status'] ?? '')));
        $model = new OrderModel($this->db);
        if (!$model->findByIdWithLines($id)) {
            $this->app->notFound();
            return;
        }

        if (!$model->updateStatus($id, $status, (string) ($currentUser['role_label'] ?? ''), (int) $currentUser['id'])) {
            $_SESSION['flash_error'] = 'Statut invalide.';
            $this->app->redirect('/orders/' . $id);
            return;
        }

        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'STATUS_ORDER', 'order', $id, "Statut passé à {$status}");
        $_SESSION['flash_success'] = 'Statut de la commande mis à jour.';
        $this->app->redirect('/orders/' . $id);
    }

    public function delete(int $id, array $currentUser): void
    {
        $model = new OrderModel($this->db);
        $order = $model->findByIdWithLines($id);
        if (!$order) {
            $this->app->notFound();
            return;
        }
        $model->softDelete($id);
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'SOFT_DELETE_ORDER', 'order', $id, "Commande {$order['order_number']} mise en corbeille");
        $_SESSION['flash_success'] = 'Commande déplacée vers la corbeille.';
        $this->app->redirect('/orders');
    }
}
