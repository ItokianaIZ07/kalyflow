<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLogModel;
use app\models\TableModel;
use app\services\AuthGuard;
use flight\Engine;
use PDO;

class TableController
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
        $status = strtoupper(trim((string) ($_GET['status'] ?? '')));
        $tables = (new TableModel($this->db))->allWithActiveOrders($status !== '' ? $status : null);

        render_page('tables/index.php', [
            'title'       => 'Plan des tables',
            'currentUser' => $currentUser,
            'tables'      => $tables,
            'status'      => $status,
            'breadcrumbs' => [['label' => 'Tables', 'url' => '/tables']],
        ]);
    }

    public function createForm(array $currentUser): void
    {
        render_page('tables/form.php', [
            'title'       => 'Nouvelle table',
            'currentUser' => $currentUser,
            'table'       => null,
            'errors'      => [],
        ]);
    }

    public function store(array $currentUser): void
    {
        $data = [
            'code'     => strtoupper(trim((string) ($_POST['code'] ?? ''))),
            'name'     => trim((string) ($_POST['name'] ?? '')),
            'capacity' => (int) ($_POST['capacity'] ?? 4),
            'status'   => strtoupper(trim((string) ($_POST['status'] ?? 'LIBRE'))),
        ];

        $model = new TableModel($this->db);
        $errors = [];
        if ($data['code'] === '') {
            $errors['code'] = 'Le code table (ex: T7) est obligatoire.';
        } elseif ($model->codeExists($data['code'])) {
            $errors['code'] = 'Ce code table existe déjà.';
        }
        if ($data['name'] === '') {
            $errors['name'] = 'Le libellé de la table est obligatoire.';
        }

        if ($errors !== []) {
            render_page('tables/form.php', [
                'title'       => 'Nouvelle table',
                'currentUser' => $currentUser,
                'table'       => $data,
                'errors'      => $errors,
            ]);
            return;
        }

        $id = $model->create($data);
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'CREATE_TABLE', 'table', $id, "Table créée : {$data['code']}");
        $_SESSION['flash_success'] = 'Table ajoutée.';
        $this->app->redirect('/tables');
    }

    public function editForm(int $id, array $currentUser): void
    {
        $table = (new TableModel($this->db))->findById($id);
        if (!$table) {
            $this->app->notFound();
            return;
        }
        render_page('tables/form.php', [
            'title'       => 'Modifier la table',
            'currentUser' => $currentUser,
            'table'       => $table,
            'errors'      => [],
        ]);
    }

    public function update(int $id, array $currentUser): void
    {
        $model = new TableModel($this->db);
        if (!$model->findById($id)) {
            $this->app->notFound();
            return;
        }
        $data = [
            'id'       => $id,
            'code'     => strtoupper(trim((string) ($_POST['code'] ?? ''))),
            'name'     => trim((string) ($_POST['name'] ?? '')),
            'capacity' => (int) ($_POST['capacity'] ?? 4),
            'status'   => strtoupper(trim((string) ($_POST['status'] ?? 'LIBRE'))),
        ];
        $errors = [];
        if ($data['code'] === '') {
            $errors['code'] = 'Le code table est obligatoire.';
        } elseif ($model->codeExists($data['code'], $id)) {
            $errors['code'] = 'Ce code table existe déjà.';
        }
        if ($data['name'] === '') {
            $errors['name'] = 'Le libellé est obligatoire.';
        }

        if ($errors !== []) {
            render_page('tables/form.php', [
                'title'       => 'Modifier la table',
                'currentUser' => $currentUser,
                'table'       => $data,
                'errors'      => $errors,
            ]);
            return;
        }

        $model->update($id, $data);
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'UPDATE_TABLE', 'table', $id, "Table modifiée : {$data['code']}");
        $_SESSION['flash_success'] = 'Table mise à jour.';
        $this->app->redirect('/tables');
    }

    public function delete(int $id, array $currentUser): void
    {
        $model = new TableModel($this->db);
        if (!$model->findById($id)) {
            $this->app->notFound();
            return;
        }
        if (!$model->delete($id)) {
            $_SESSION['flash_error'] = 'Impossible de supprimer cette table : des commandes y sont liées.';
            $this->app->redirect('/tables');
            return;
        }
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'DELETE_TABLE', 'table', $id, 'Table supprimée');
        $_SESSION['flash_success'] = 'Table supprimée.';
        $this->app->redirect('/tables');
    }
}
