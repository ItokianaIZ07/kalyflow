<?php
declare(strict_types=1);

namespace app\controllers;

use app\models\AuditLogModel;
use app\models\UserModel;
use app\services\IntendedActionService;
use flight\Engine;
use PDO;

class AuthController
{
    private Engine $app;
    private PDO $db;

    public function __construct(Engine $app, PDO $db)
    {
        $this->app = $app;
        $this->db = $db;
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    public function login(): void
    {
        $formState = $this->consumeFormState('auth:login');
        render_page('auth/login.php', [
            'title'            => 'Connexion',
            'oldInput'         => $formState['data'],
            'errors'           => $formState['errors'],
            'hasPendingIntent' => IntendedActionService::hasPending(),
        ], 'layouts/auth.php');
    }

    public function authenticate(): void
    {
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $errors = [];

        if ($email === '') {
            $errors['email'] = "Saisissez votre adresse e-mail ou nom d'utilisateur.";
        }
        if ($password === '') {
            $errors['password'] = 'Saisissez votre mot de passe.';
        }

        if ($errors === []) {
            $user = (new UserModel($this->db))->verifyCredentials($email, $password);
            if ($user === null) {
                (new AuditLogModel($this->db))->log(null, 'LOGIN_FAILED', 'user', null, 'Tentative de connexion échouée');
                $errors['password'] = 'Identifiant ou mot de passe incorrect.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user'] = $user;
                $_SESSION['preferences'] = (new UserModel($this->db))->getPreferences((int) $user['id']);
                (new AuditLogModel($this->db))->log((int) $user['id'], 'LOGIN', 'user', (int) $user['id'], 'Connexion réussie');
                $redirectUrl = IntendedActionService::consumeRedirectUrl('/dashboard');
                $this->app->redirect($redirectUrl);
                return;
            }
        }

        $this->saveFormState('auth:login', ['email' => $email], $errors);
        $this->app->redirect('/login');
    }

    public function register(): void
    {
        $formState = $this->consumeFormState('auth:register');
        render_page('auth/register.php', [
            'title'    => 'Créer un compte',
            'oldInput' => $formState['data'],
            'errors'   => $formState['errors'],
        ], 'layouts/auth.php');
    }

    public function store(): void
    {
        $input = [
            'username'   => is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '',
            'first_name' => is_string($_POST['first_name'] ?? null) ? trim($_POST['first_name']) : '',
            'last_name'  => is_string($_POST['last_name'] ?? null) ? trim($_POST['last_name']) : '',
            'email'      => is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '',
            'phone'      => is_string($_POST['phone'] ?? null) ? trim($_POST['phone']) : '',
        ];
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirmation = is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : '';
        $errors = [];
        $model = new UserModel($this->db);

        if ($input['username'] === '' || strlen($input['username']) > 50) {
            $errors['username'] = "Le nom d'utilisateur est obligatoire (50 caractères max).";
        } elseif ($model->existsByUsername($input['username'])) {
            $errors['username'] = "Ce nom d'utilisateur est déjà utilisé.";
        }
        if ($input['first_name'] === '' || strlen($input['first_name']) > 100) {
            $errors['first_name'] = 'Le prénom est obligatoire.';
        }
        if ($input['last_name'] === '' || strlen($input['last_name']) > 100) {
            $errors['last_name'] = 'Le nom est obligatoire.';
        }
        if (strlen($input['email']) > 254 || !filter_var($input['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        } elseif ($model->existsByEmail($input['email'])) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        if (strlen($password) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($password !== $confirmation) {
            $errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            $this->saveFormState('auth:register', $input, $errors);
            $this->app->redirect('/register');
            return;
        }

        $userId = $model->save(
            $input['username'],
            $input['email'],
            $password,
            $input['first_name'],
            $input['last_name'],
            $input['phone'] !== '' ? $input['phone'] : null
        );

        if ($userId === false) {
            $this->saveFormState('auth:register', $input, ['form' => 'Impossible de créer le compte.']);
            $this->app->redirect('/register');
            return;
        }

        // Connexion automatique après inscription et restitution de l'action prévue si présente
        $createdUser = $model->getById($userId);
        if ($createdUser) {
            session_regenerate_id(true);
            $_SESSION['user'] = $createdUser;
            $_SESSION['preferences'] = (new UserModel($this->db))->getPreferences($userId);
            $verificationToken = $model->createEmailVerificationToken($userId);
            if ($verificationToken !== null) {
                $_SESSION['demo_email_verification_link'] = '/verify-email?token=' . urlencode($verificationToken);
            }
            (new AuditLogModel($this->db))->log($userId, 'REGISTER', 'user', $userId, 'Inscription et connexion automatique');
            $_SESSION['flash_success'] = 'Bienvenue sur KalyFlow ! Votre compte a été créé.';
            $this->app->redirect(IntendedActionService::consumeRedirectUrl('/dashboard'));
            return;
        }

        $_SESSION['flash_success'] = 'Votre compte a été créé. Vous pouvez vous connecter.';
        $this->app->redirect('/login');
    }

    public function logout(): void
    {
        $uid = $_SESSION['user']['id'] ?? null;
        if ($uid) {
            (new AuditLogModel($this->db))->log((int) $uid, 'LOGOUT', 'user', (int) $uid, 'Déconnexion');
        }
        $_SESSION = [];
        session_destroy();
        $this->app->redirect('/login');
    }

    public function verifyEmail(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $ok = $token !== '' && (new UserModel($this->db))->verifyEmailToken($token);
        $_SESSION['flash_success'] = $ok
            ? 'Votre adresse e-mail a été vérifiée.'
            : 'Lien de vérification invalide ou expiré.';
        $this->app->redirect($ok ? '/profile' : '/login');
    }

    public function confirmEmailChange(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $ok = $token !== '' && (new UserModel($this->db))->confirmPendingEmail($token);
        $_SESSION['flash_success'] = $ok
            ? 'La nouvelle adresse e-mail a été confirmée.'
            : 'Lien de changement d’adresse invalide ou expiré.';
        $this->app->redirect($ok ? '/profile' : '/login');
    }

    public function resendEmailVerification(): void
    {
        $user = $_SESSION['user'] ?? null;
        $userId = (int) ($user['id'] ?? 0);
        $token = $userId > 0
            ? (new UserModel($this->db))->resendEmailVerification($userId)
            : null;
        if ($token !== null) {
            $_SESSION['demo_email_verification_link'] = '/verify-email?token=' . urlencode($token);
        }
        $_SESSION['flash_success'] = $token !== null
            ? 'Un nouveau lien de vérification a été généré.'
            : 'Votre adresse e-mail est déjà vérifiée.';
        $this->app->redirect('/profile');
    }

    public function forgotPasswordForm(): void
    {
        render_page('auth/forgot_password.php', [
            'title'     => 'Mot de passe oublié',
            'resetLink' => $_SESSION['demo_reset_link'] ?? null,
        ], 'layouts/auth.php');
        unset($_SESSION['demo_reset_link']);
    }

    public function sendResetLink(): void
    {
        $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash_error'] = 'Veuillez saisir une adresse e-mail valide.';
            $this->app->redirect('/forgot-password');
            return;
        }

        $token = (new UserModel($this->db))->createPasswordResetToken($email);
        if ($token !== null) {
            // En environnement local sans serveur SMTP, on affiche le lien de test dans un encart dédié
            $_SESSION['demo_reset_link'] = '/reset-password?token=' . urlencode($token);
        }
        $_SESSION['flash_success'] = 'Si cette adresse existe, un lien de réinitialisation a été généré.';
        $this->app->redirect('/forgot-password');
    }

    public function resetPasswordForm(): void
    {
        $token = trim((string) ($_GET['token'] ?? ''));
        $user = $token !== '' ? (new UserModel($this->db))->findByResetToken($token) : null;
        if (!$user) {
            $_SESSION['flash_error'] = 'Ce lien de réinitialisation est invalide ou expiré.';
            $this->app->redirect('/forgot-password');
            return;
        }

        render_page('auth/reset_password.php', [
            'title' => 'Réinitialiser le mot de passe',
            'token' => $token,
            'email' => $user['email'],
        ], 'layouts/auth.php');
    }

    public function resetPassword(): void
    {
        $token = trim((string) ($_POST['token'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirm = (string) ($_POST['password_confirmation'] ?? '');

        if (strlen($password) < 8 || $password !== $confirm) {
            $_SESSION['flash_error'] = 'Le mot de passe doit contenir au moins 8 caractères et être confirmé à l\'identique.';
            $this->app->redirect('/reset-password?token=' . urlencode($token));
            return;
        }

        $ok = (new UserModel($this->db))->resetPasswordWithToken($token, $password);
        if (!$ok) {
            $_SESSION['flash_error'] = 'Lien expiré ou invalide.';
            $this->app->redirect('/forgot-password');
            return;
        }

        $_SESSION['flash_success'] = 'Mot de passe réinitialisé avec succès. Vous pouvez vous connecter.';
        $this->app->redirect('/login');
    }

    private function saveFormState(string $key, array $data, array $errors): void
    {
        $_SESSION['auth_form_state'][$key] = ['data' => $data, 'errors' => $errors];
    }

    private function consumeFormState(string $key): array
    {
        $state = $_SESSION['auth_form_state'][$key] ?? ['data' => [], 'errors' => []];
        unset($_SESSION['auth_form_state'][$key]);
        return $state;
    }
}
