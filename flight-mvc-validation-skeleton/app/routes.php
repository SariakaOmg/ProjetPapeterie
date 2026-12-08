<?php
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/../controllers/UserController.php';

$userController = new UserController();

Flight::route('GET /login', [$userController, 'showLoginPage']);

Flight::route('POST /login', function () use ($userController, $db) {
    $userController->Login($db);
});
Flight::route('GET /logout', [$userController, 'Logout']);

Flight::route('GET /orders/listeCommandes', function () use ($db) {
    // atsoina eto le fonction miantso ny commande+ vue
});