<?php

require_once __DIR__ . '/../controllers/UserController.php';
require_once __DIR__ . '/../controllers/OrderController.php';

$userController = new UserController();
$orderController = new OrderController();

Flight::route('GET /login', [$userController, 'showLoginPage']);

Flight::route('POST /login', function () use ($userController) {
    $userController->Login(Flight::db());
});

Flight::route('GET /logout', [$userController, 'Logout']);

Flight::route('GET /orders/listeCommandes', [$orderController, 'listeCommandes']);