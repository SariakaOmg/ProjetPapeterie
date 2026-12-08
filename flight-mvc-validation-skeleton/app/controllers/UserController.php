<?php

require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../middleware/RoleGuard.php';

class UserController
{
    function showLoginPage()
    {
        $error = isset($_GET['disabled']) ? 'Ce compte a été désactivé. Contactez l’administrateur.' : null;
        Flight::render('login', ['error' => $error]);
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
            $role = RoleGuard::normalizeRole((string) ($user['role'] ?? ''));
            if (!in_array($role, ['admin', 'gestionnaire', 'employe'], true)) {
                Flight::render('login', ['error' => 'Ce compte n’a pas accès à un espace de travail.']);
                return;
            }

            session_regenerate_id(true);
            $_SESSION['user'] = $user;
            $destinations = [
                'admin' => '/admin',
                'gestionnaire' => '/manager',
                'employe' => '/orders/listeCommandes',
            ];
            Flight::redirect($destinations[$role]);
            return;
        } else {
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
