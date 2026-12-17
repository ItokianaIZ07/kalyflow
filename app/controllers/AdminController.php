<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLogModel;
use app\models\CustomerModel;
use app\models\OrderModel;
use app\models\ProductModel;
use app\models\RoleModel;
use app\models\UserModel;
use flight\Engine;
use PDO;

class AdminController
{
    private Engine $app;
    private PDO $db;

    public function __construct(Engine $app, PDO $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function users(array $currentUser): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $roleId = isset($_GET['role_id']) && $_GET['role_id'] !== '' ? (int) $_GET['role_id'] : null;
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = (new UserModel($this->db))->paginate($search, $roleId, $page, 12);
        $roles = (new RoleModel($this->db))->all(false);

        render_page('admin/users.php', [
            'title'       => 'Utilisateurs & Rôles',
            'currentUser' => $currentUser,
            'result'      => $result,
            'roles'       => $roles,
            'filters'     => ['q' => $search, 'role_id' => $roleId],
        ]);
    }

    public function createUserForm(array $currentUser): void
    {
        render_page('admin/user_form.php', [
            'title'       => 'Nouvel utilisateur',
            'currentUser' => $currentUser,
            'roles'       => (new RoleModel($this->db))->all(false),
            'user'        => null,
            'errors'      => [],
        ]);
    }

    public function storeUser(array $currentUser): void
    {
        $data = [
            'username'   => trim((string) ($_POST['username'] ?? '')),
            'email'      => trim((string) ($_POST['email'] ?? '')),
            'first_name' => trim((string) ($_POST['first_name'] ?? '')),
            'last_name'  => trim((string) ($_POST['last_name'] ?? '')),
            'phone'      => trim((string) ($_POST['phone'] ?? '')),
            'id_role'    => (int) ($_POST['id_role'] ?? 2),
            'is_active'  => isset($_POST['is_active']),
        ];
        $password = (string) ($_POST['password'] ?? '');

        $model = new UserModel($this->db);
        $errors = [];
        if ($data['username'] === '' || $model->existsByUsername($data['username'])) {
            $errors['username'] = "Nom d'utilisateur invalide ou déjà pris.";
        }
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || $model->existsByEmail($data['email'])) {
            $errors['email'] = 'Adresse e-mail invalide ou déjà utilisée.';
        }
        if ($data['first_name'] === '' || $data['last_name'] === '') {
            $errors['first_name'] = 'Prénom et nom obligatoires.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Mot de passe de 8 caractères minimum.';
        }

        if ($errors !== []) {
            render_page('admin/user_form.php', [
                'title'       => 'Nouvel utilisateur',
                'currentUser' => $currentUser,
                'roles'       => (new RoleModel($this->db))->all(false),
                'user'        => $data,
                'errors'      => $errors,
            ]);
            return;
        }

        $id = $model->save(
            $data['username'],
            $data['email'],
            $password,
            $data['first_name'],
            $data['last_name'],
            $data['phone'],
            $data['id_role'],
            $data['is_active']
        );
        if ($id !== false) {
            (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'CREATE_USER', 'user', $id, "Utilisateur créé : {$data['username']}");
            $_SESSION['flash_success'] = 'Utilisateur créé.';
        } else {
            $_SESSION['flash_error'] = 'Erreur lors de la création.';
        }
        $this->app->redirect('/admin/users');
    }

    public function editUserForm(int $id, array $currentUser): void
    {
        $user = (new UserModel($this->db))->getById($id);
        if (!$user) {
            $this->app->notFound();
            return;
        }
        render_page('admin/user_form.php', [
            'title'       => 'Modifier ' . $user['username'],
            'currentUser' => $currentUser,
            'roles'       => (new RoleModel($this->db))->all(false),
            'user'        => $user,
            'errors'      => [],
        ]);
    }

    public function updateUser(int $id, array $currentUser): void
    {
        $model = new UserModel($this->db);
        $oldUser = $model->getById($id);
        if (!$oldUser) {
            $this->app->notFound();
            return;
        }

        $data = [
            'id'         => $id,
            'username'   => trim((string) ($_POST['username'] ?? '')),
            'email'      => trim((string) ($_POST['email'] ?? '')),
            'first_name' => trim((string) ($_POST['first_name'] ?? '')),
            'last_name'  => trim((string) ($_POST['last_name'] ?? '')),
            'phone'      => trim((string) ($_POST['phone'] ?? '')),
            'id_role'    => (int) ($_POST['id_role'] ?? 2),
            'is_active'  => isset($_POST['is_active']),
        ];

        if (!$model->adminUpdate($id, $data)) {
            $_SESSION['flash_error'] = "Impossible de mettre à jour (identifiant ou e-mail déjà utilisé).";
            $this->app->redirect('/admin/users/' . $id . '/edit');
            return;
        }

        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'UPDATE_USER', 'user', $id, "Compte {$data['username']} modifié");
        if ((int) $oldUser['id_role'] !== $data['id_role']) {
            $newRole = (new RoleModel($this->db))->all(false);
            $newRoleLabel = '#'.$data['id_role'];
            foreach ($newRole as $role) {
                if ((int) $role['id'] === $data['id_role']) {
                    $newRoleLabel = (string) $role['label'];
                    break;
                }
            }
            (new AuditLogModel($this->db))->log(
                (int) $currentUser['id'],
                'CHANGE_ROLE',
                'user',
                $id,
                "Rôle {$oldUser['role_label']} -> {$newRoleLabel}"
            );
        }
        $_SESSION['flash_success'] = 'Compte utilisateur mis à jour.';
        $this->app->redirect('/admin/users');
    }

    public function toggleUser(int $id, array $currentUser): void
    {
        if ($id === (int) $currentUser['id']) {
            $_SESSION['flash_error'] = 'Vous ne pouvez pas désactiver votre propre compte.';
            $this->app->redirect('/admin/users');
            return;
        }
        $model = new UserModel($this->db);
        if (!$model->getById($id)) {
            $this->app->notFound();
            return;
        }
        $model->toggleActive($id);
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'TOGGLE_USER', 'user', $id, 'Statut actif/inactif basculé');
        $_SESSION['flash_success'] = 'Statut du compte modifié.';
        $this->app->redirect('/admin/users');
    }

    public function trash(array $currentUser): void
    {
        render_page('admin/trash.php', [
            'title'       => 'Corbeille & Restauration',
            'currentUser' => $currentUser,
            'products'    => (new ProductModel($this->db))->listTrashed(),
            'customers'   => (new CustomerModel($this->db))->listTrashed(),
            'orders'      => (new OrderModel($this->db))->listTrashed(),
        ]);
    }

    public function restoreTrash(string $entity, int $id, array $currentUser): void
    {
        $ok = match ($entity) {
            'product'  => (new ProductModel($this->db))->restore($id),
            'customer' => (new CustomerModel($this->db))->restore($id),
            'order'    => (new OrderModel($this->db))->restore($id),
            default    => false,
        };
        if ($ok) {
            (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'RESTORE_' . strtoupper($entity), $entity, $id, 'Élément restauré depuis la corbeille');
            $_SESSION['flash_success'] = 'Élément restauré.';
        } else {
            $_SESSION['flash_error'] = 'Impossible de restaurer cet élément.';
        }
        $this->app->redirect('/admin/trash');
    }

    public function forceDeleteTrash(string $entity, int $id, array $currentUser): void
    {
        $ok = match ($entity) {
            'product'  => (new ProductModel($this->db))->forceDelete($id),
            'customer' => (new CustomerModel($this->db))->forceDelete($id),
            'order'    => (new OrderModel($this->db))->forceDelete($id),
            default    => false,
        };
        if ($ok) {
            (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'FORCE_DELETE_' . strtoupper($entity), $entity, $id, 'Suppression définitive');
            $_SESSION['flash_success'] = 'Élément supprimé définitivement.';
        } else {
            $_SESSION['flash_error'] = 'Suppression impossible : des enregistrements liés existent encore.';
        }
        $this->app->redirect('/admin/trash');
    }

    public function audit(array $currentUser): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $entityType = trim((string) ($_GET['entity'] ?? ''));
        $date = trim((string) ($_GET['date'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = (new AuditLogModel($this->db))->paginate($search, $entityType, $date, $page, 20);

        render_page('admin/audit.php', [
            'title'       => "Journal d'audit",
            'currentUser' => $currentUser,
            'result'      => $result,
            'filters'     => ['q' => $search, 'entity' => $entityType, 'date' => $date],
        ]);
    }
}
