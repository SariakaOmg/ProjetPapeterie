<?php

require_once __DIR__ . '/../models/UserModel.php';

class UserController
{
    function showLoginPage()
    {
        Flight::render('login', ['error' => null]);
    }

    function Login()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $model = new UserModel(Flight::db());
        $user = $model->checkLogin($email, $password);
        
        if ($user) {
            $_SESSION['user'] = $user;
            Flight::redirect('/orders/listeCommandes');
        } else {
            Flight::render('login', ['error' => 'Email ou mot de passe incorrect.']);
        }
    }

    function Logout()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_destroy();
        Flight::redirect('/login');
    }
}