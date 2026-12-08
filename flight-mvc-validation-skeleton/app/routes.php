<?php

require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/OrderController.php';

$userController = new UserController();
$orderController = new OrderController();

Flight::route('GET /login', [$userController, 'showLoginPage']);

Flight::route('POST /login', function () use ($userController) {
    // $userController->Login(Flight::db());
    $userController->Login();
});

Flight::route('GET /logout', [$userController, 'Logout']);

Flight::route('GET /orders/listeCommandes', [$orderController, 'listeCommandes']);

Flight::route('GET /orders/listeCommandes', [$orderController, 'listeCommandes']);
Flight::route('GET /orders/detail/@id:[0-9]+', function ($id) use ($orderController) {
    $orderController->detail((int) $id);
});
Flight::route('GET /orders/create', [$orderController, 'showProducts']);
Flight::route('POST /orders/create', [$orderController, 'insertOrder']);
Flight::route('POST /orders/add-line', [$orderController, 'insertLine']);