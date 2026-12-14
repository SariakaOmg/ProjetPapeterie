<?php

require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../middleware/RoleGuard.php';

class UserController
{
    public function showAccount(): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $user = $_SESSION['user'] ?? [];
        $id = (int) ($user['idUser'] ?? $user['id'] ?? 0);
        $account = (new UserModel(Flight::db()))->getAccount($id);
        if (!$account) { renderNotFoundPage('Ce compte est introuvable.'); return; }
        unset($account['password']);
        if (empty($_SESSION['account_csrf'])) $_SESSION['account_csrf'] = bin2hex(random_bytes(32));
        Flight::render('account', [
            'account' => $account,
            'csrf' => $_SESSION['account_csrf'],
            'success' => isset($_GET['updated']),
            'emailVerified' => isset($_GET['email_verified']),
        ]);
    }

    public function updateAccount(): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $user = $_SESSION['user'] ?? [];
        $id = (int) ($user['idUser'] ?? $user['id'] ?? 0);
        $csrf = (string) ($_POST['csrf'] ?? '');
        if ($csrf === '' || !hash_equals((string) ($_SESSION['account_csrf'] ?? ''), $csrf)) {
            Flight::halt(400, 'Le formulaire a expiré. Rechargez la page et réessayez.');
        }

        $nom = trim((string) ($_POST['nom'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $newPassword = (string) ($_POST['new_password'] ?? '');
        $confirmation = (string) ($_POST['confirm_password'] ?? '');
        $model = new UserModel(Flight::db());
        $account = $model->getAccount($id);
        if (!$account) { renderNotFoundPage('Ce compte est introuvable.'); return; }

        $error = null;
        if (mb_strlen($nom) < 2) $error = 'Le nom doit contenir au moins 2 caractères.';
        elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error = 'Saisissez une adresse e-mail valide.';
        elseif ($model->emailUsedByAnotherUser($email, $id)) $error = 'Cette adresse e-mail est déjà utilisée.';
        elseif ($newPassword !== '' && strlen($newPassword) < 8) $error = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        elseif ($newPassword !== '' && $newPassword !== $confirmation) $error = 'La confirmation du mot de passe ne correspond pas.';
        elseif ($newPassword !== '' && !password_verify((string) ($_POST['current_password'] ?? ''), (string) $account['password'])) $error = 'Le mot de passe actuel est incorrect.';

        if ($error !== null) {
            unset($account['password']);
            Flight::render('account', ['account' => $account, 'csrf' => $_SESSION['account_csrf'], 'error' => $error]);
            return;
        }

        $hash = $newPassword === '' ? null : password_hash($newPassword, PASSWORD_DEFAULT);
        $emailChanged = strcasecmp($email, (string) $account['email']) !== 0;
        $storedEmail = $emailChanged ? (string) $account['email'] : $email;
        $model->updateAccount($id, $nom, $storedEmail, $hash);
        $_SESSION['user']['nom'] = $nom;
        if (!$emailChanged) {
            $_SESSION['user']['email'] = $email;
        }
        if ($emailChanged) {
            $verificationUrl = EmailVerificationController::issueLink($id, $email);
            Flight::render('account', [
                'account' => $model->getAccount($id),
                'csrf' => $_SESSION['account_csrf'],
                'emailChangePending' => true,
                'verificationUrl' => $verificationUrl,
            ]);
            return;
        }
        Flight::redirect('/account?updated=1');
    }

    function showLoginPage()
    {
        $error = isset($_GET['disabled']) ? 'Ce compte a été désactivé. Contactez l’administrateur.' : null;
        $success = null;
        if (isset($_GET['email_verified'])) $success = 'Votre adresse e-mail a été confirmée.';
        if (isset($_GET['password_reset'])) $success = 'Votre mot de passe a été modifié. Vous pouvez vous connecter.';
        Flight::render('login', ['error' => $error, 'success' => $success]);
    }

    function Login()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        unset($_SESSION['user']);
        unset($_SESSION['visitor_mode']);
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $model = new UserModel(Flight::db());
        $user = $model->checkLogin($email, $password);

        if ($user) {
            if (empty($user['email_verified_at'])) {
                AuditLog::record('auth.login_unverified', 'authentication', null, null, 'Connexion refusée : adresse e-mail non confirmée.');
                Flight::render('login', ['error' => 'Confirmez votre adresse e-mail avant de vous connecter.', 'showVerificationResend' => true, 'email' => $email]);
                return;
            }
            $role = RoleGuard::normalizeRole((string) ($user['role'] ?? ''));
            if (!in_array($role, ['admin', 'gestionnaire', 'employe'], true)) {
                Flight::render('login', ['error' => 'Ce compte n’a pas accès à un espace de travail.']);
                return;
            }

            session_regenerate_id(true);
            $_SESSION['user'] = $user;
            $preferenceModel = new UserPreferenceModel(Flight::db());
            $_SESSION['preferences'] = $preferenceModel->getForUser((int) ($user['idUser'] ?? $user['id'] ?? 0));
            $destinations = [
                'admin' => '/admin',
                'gestionnaire' => '/manager',
                'employe' => '/orders/listeCommandes',
            ];
            Flight::redirect($destinations[$role]);
            return;
        } else {
            AuditLog::record('auth.login_failed', 'authentication', null, null, 'Échec de connexion. Aucun mot de passe ni jeton enregistré.');
            Flight::render('login', ['error' => 'Email ou mot de passe incorrect.']);
        }
    }

    function Logout()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        session_destroy();
        Flight::redirect('/login');
    }
}
