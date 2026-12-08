<?php

require_once __DIR__ . '/../models/OrderModel.php';

class OrderController
{
    public function listeCommandes(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $orderModel = new OrderModel(Flight::db());
        $orders = $orderModel->getAllOrders();
        $user = $_SESSION['user'] ?? null;

        Flight::render('orders/listeCommandes', [
            'orders' => $orders,
            'user' => $user,
        ]);
    }

    public function detail(int $id): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $orderModel = new OrderModel(Flight::db());
        $order = $orderModel->getOrderById($id);

        if (!$order) {
            Flight::halt(404, 'Commande introuvable.');
        }

        $lines = $orderModel->getOrderLines($id);
        $user = $_SESSION['user'] ?? null;

        Flight::render('orders/detail', [
            'order' => $order,
            'lines' => $lines,
            'user' => $user,
        ]);
    }

    public function showProducts(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $orderModel = new OrderModel(Flight::db());
        Flight::render('orders/create', [
            'idOrder' => $_SESSION['current_order_id'] ?? null,
            'products' => $orderModel->getProducts(),
        ]);
    }

    public function insertOrder(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $orderModel = new OrderModel(Flight::db());
        $_SESSION['current_order_id'] = $orderModel->createOrderSimple(
            trim($_POST['email'] ?? ''),
            trim($_POST['nom'] ?? ''),
            trim($_POST['date'] ?? '')
        );

        Flight::redirect('/orders/create');
    }

    public function insertLine(): void
    {
        $orderModel = new OrderModel(Flight::db());
        $orderModel->addOrderLine(
            (int) ($_POST['idOrder'] ?? 0),
            (int) ($_POST['idProduct'] ?? 0),
            (int) ($_POST['qte'] ?? 1)
        );

        Flight::redirect('/orders/create');
    }
}