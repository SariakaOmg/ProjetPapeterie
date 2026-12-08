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
}