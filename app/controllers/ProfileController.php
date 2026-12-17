<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLogModel;
use app\models\UserModel;
use flight\Engine;
use PDO;

class ProfileController
{
    private Engine $app;
    private PDO $db;

    public function __construct(Engine $app, PDO $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function edit(array $currentUser): void
    {
        $preferences = (new UserModel($this->db))->getPreferences((int) $currentUser['id']);
        render_page('profile/edit.php', [
            'title'       => 'Mon profil',
            'currentUser' => $currentUser,
            'errors'      => $_SESSION['profile_errors'] ?? [],
            'demoEmailLink' => $_SESSION['demo_email_verification_link'] ?? null,
            'preferences' => $preferences,
        ]);
        unset($_SESSION['profile_errors']);
        unset($_SESSION['demo_email_verification_link']);
    }

    public function updatePreferences(array $currentUser): void
    {
        $language = (string) ($_POST['language'] ?? 'fr');
        $notifications = isset($_POST['notifications']);
        if (!(new UserModel($this->db))->savePreferences((int) $currentUser['id'], $language, $notifications)) {
            $_SESSION['flash_error'] = 'Impossible d\'enregistrer les préférences.';
            $this->app->redirect('/profile');
            return;
        }
        $_SESSION['preferences'] = [
            'language' => in_array($language, ['fr', 'mg'], true) ? $language : 'fr',
            'notifications' => $notifications,
        ];
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'UPDATE_PREFERENCES', 'user', (int) $currentUser['id'], 'Préférences mises à jour');
        $_SESSION['flash_success'] = 'Préférences enregistrées.';
        $this->app->redirect('/profile');
    }

    public function update(array $currentUser): void
    {
        $email = trim((string) ($_POST['email'] ?? ''));
        $firstName = trim((string) ($_POST['first_name'] ?? ''));
        $lastName = trim((string) ($_POST['last_name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $currentPassword = (string) ($_POST['current_password_profile'] ?? '');

        $model = new UserModel($this->db);
        $errors = [];

        if ($firstName === '' || $lastName === '') {
            $errors['profile'] = 'Le prénom et le nom sont obligatoires.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['profile'] = 'Adresse e-mail invalide.';
        } elseif (!$model->verifyCurrentPassword((int) $currentUser['id'], $currentPassword)) {
            $errors['profile'] = 'Mot de passe actuel requis pour confirmer la modification du profil.';
        }

        if ($errors !== []) {
            $_SESSION['profile_errors'] = $errors;
            $this->app->redirect('/profile');
            return;
        }
        if ($email !== (string) $currentUser['email'] && $model->existsByEmail($email, (int) $currentUser['id'])) {
            $_SESSION['flash_error'] = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
            $this->app->redirect('/profile');
            return;
        }

        if (!$model->updateProfile((int) $currentUser['id'], $email, $firstName, $lastName, $phone)) {
            $_SESSION['flash_error'] = 'Cette adresse e-mail est déjà utilisée par un autre compte.';
            $this->app->redirect('/profile');
            return;
        }

        if ($email !== (string) $currentUser['email']) {
            $changeToken = $model->requestEmailChange((int) $currentUser['id'], $email);
            if ($changeToken !== null) {
                $_SESSION['demo_email_verification_link'] = '/confirm-email-change?token=' . urlencode($changeToken);
                $_SESSION['flash_success'] = 'Profil mis à jour. Confirmez la nouvelle adresse e-mail avec le lien affiché.';
            } else {
                $_SESSION['flash_error'] = 'La nouvelle adresse e-mail est invalide ou déjà utilisée.';
            }
        } else {
            $_SESSION['flash_success'] = 'Profil mis à jour avec succès.';
        }

        $_SESSION['user'] = $model->getById((int) $currentUser['id']);
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'UPDATE_PROFILE', 'user', (int) $currentUser['id'], 'Profil mis à jour');
        $this->app->redirect('/profile');
    }

    public function updatePassword(array $currentUser): void
    {
        $current = (string) ($_POST['current_password'] ?? '');
        $next = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirmation'] ?? '');

        $model = new UserModel($this->db);
        if (!$model->verifyCurrentPassword((int) $currentUser['id'], $current)) {
            $_SESSION['flash_error'] = 'Le mot de passe actuel est incorrect.';
            $this->app->redirect('/profile');
            return;
        }
        if (strlen($next) < 8 || $next !== $confirm) {
            $_SESSION['flash_error'] = 'Le nouveau mot de passe doit faire au moins 8 caractères et correspondre à sa confirmation.';
            $this->app->redirect('/profile');
            return;
        }

        $model->updatePassword((int) $currentUser['id'], $next);
        (new AuditLogModel($this->db))->log((int) $currentUser['id'], 'CHANGE_PASSWORD', 'user', (int) $currentUser['id'], 'Mot de passe modifié');
        $_SESSION['flash_success'] = 'Mot de passe modifié avec succès.';
        $this->app->redirect('/profile');
    }
}
