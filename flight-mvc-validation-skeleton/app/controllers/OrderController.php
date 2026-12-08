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
}