<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLogModel;
use app\models\CustomerModel;
use flight\Engine;
use PDO;

class CustomerController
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
        $sort = trim((string) ($_GET['sort'] ?? 'recent'));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = (new CustomerModel($this->db))->paginate($search, $sort, $page, 12);

        render_page('customers/index.php', [
            'title'       => 'Clients',
            'currentUser' => $currentUser,
            'result'      => $result,
            'filters'     => ['q' => $search, 'sort' => $sort],
        ]);
    }

    public function show(int $id, array $currentUser): void
    {
        $model = new CustomerModel($this->db);
        $customer = $model->findById($id);
        if (!$customer) {
            $this->app->notFound();
            return;
        }
        $orders = $model->getOrders($id);

        render_page('customers/show.php', [
            'title'       => $customer['name'],
            'currentUser' => $currentUser,
            'customer'    => $customer,
            'orders'      => $orders,
        ]);
    }

    public function createForm(array $currentUser): void
    {
        render_page('customers/form.php', [
            'title'       => 'Nouveau client',
            'currentUser' => $currentUser,
            'customer'    => null,
            'errors'      => [],
        ]);
    }

    public function store(array $currentUser): void
    {
        $data = [
            'name'     => trim((string) ($_POST['name'] ?? '')),
            'nickname' => trim((string) ($_POST['nickname'] ?? '')),
            'phone'    => trim((string) ($_POST['phone'] ?? '')),
            'notes'    => trim((string) ($_POST['notes'] ?? '')),
        ];

        $errors = [];
        if ($data['name'] === '' || strlen($data['name']) > 120) {
            $errors['name'] = 'Le nom du client est obligatoire (120 caractères max).';
        }

        if ($errors !== []) {
            render_page('customers/form.php', [
                'title'       => 'Nouveau client',
                'currentUser' => $currentUser,
                'customer'    => $data,
                'errors'      => $errors,
            ]);
            return;
        }

        $id = (new CustomerModel($this->db))->create($data);
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'CREATE_CUSTOMER', 'customer', $id, "Client créé : {$data['name']}");
        $_SESSION['flash_success'] = 'Client enregistré.';
        $this->app->redirect('/customers/' . $id);
    }

    public function editForm(int $id, array $currentUser): void
    {
        $customer = (new CustomerModel($this->db))->findById($id);
        if (!$customer) {
            $this->app->notFound();
            return;
        }
        render_page('customers/form.php', [
            'title'       => 'Modifier ' . $customer['name'],
            'currentUser' => $currentUser,
            'customer'    => $customer,
            'errors'      => [],
        ]);
    }

    public function update(int $id, array $currentUser): void
    {
        $model = new CustomerModel($this->db);
        if (!$model->findById($id)) {
            $this->app->notFound();
            return;
        }

        $data = [
            'id'       => $id,
            'name'     => trim((string) ($_POST['name'] ?? '')),
            'nickname' => trim((string) ($_POST['nickname'] ?? '')),
            'phone'    => trim((string) ($_POST['phone'] ?? '')),
            'notes'    => trim((string) ($_POST['notes'] ?? '')),
        ];

        $errors = [];
        if ($data['name'] === '' || strlen($data['name']) > 120) {
            $errors['name'] = 'Le nom du client est obligatoire.';
        }

        if ($errors !== []) {
            render_page('customers/form.php', [
                'title'       => 'Modifier le client',
                'currentUser' => $currentUser,
                'customer'    => $data,
                'errors'      => $errors,
            ]);
            return;
        }

        $model->update($id, $data);
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'UPDATE_CUSTOMER', 'customer', $id, "Client modifié : {$data['name']}");
        $_SESSION['flash_success'] = 'Fiche client mise à jour.';
        $this->app->redirect('/customers/' . $id);
    }

    public function delete(int $id, array $currentUser): void
    {
        $model = new CustomerModel($this->db);
        $customer = $model->findById($id);
        if (!$customer) {
            $this->app->notFound();
            return;
        }
        $model->softDelete($id);
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'SOFT_DELETE_CUSTOMER', 'customer', $id, "Client mis en corbeille : {$customer['name']}");
        $_SESSION['flash_success'] = 'Client déplacé vers la corbeille.';
        $this->app->redirect('/customers');
    }
}
