<?php 
    require_once __DIR__ . '/../models/UserModel.php';
Class UserController{
    function showLoginPage()
    {
        Flight::render('auth/login', ['error' => null]);
    }
    
    function Login($db)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        $user = checkLogin($db, $email, $password);

        if ($user) {
            $_SESSION['user'] = $user;
            Flight::redirect('/orders/listeCommandes');
        } else {
            Flight::render('auth/login', ['error' => 'Email ou mot de passe incorrect.']);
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
?>