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
        $perPage = 8;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $orders = $orderModel->getAllOrders($perPage, ($page - 1) * $perPage);
        $user = $_SESSION['user'] ?? null;

        Flight::render('orders/list', [
            'orders' => $orders,
            'user' => $user,
            'pagination' => [
                'current' => $page,
                'total' => max(1, (int) ceil($orderModel->countAllOrders() / $perPage)),
                'params' => [],
            ],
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

        $perPage = 8;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $lines = $orderModel->getOrderLines($id, $perPage, ($page - 1) * $perPage);
        $user = $_SESSION['user'] ?? null;

        Flight::render('orders/detail', [
            'order' => $order,
            'lines' => $lines,
            'total' => $orderModel->getOrderTotal($id),
            'user' => $user,
            'pagination' => [
                'current' => $page,
                'total' => max(1, (int) ceil($orderModel->countOrderLines($id) / $perPage)),
                'params' => [],
            ],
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
            trim($_POST['date'] ?? ''),
            trim($_POST['status'] ?? 'en attente')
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

    public function updateStatus(int $id): void
    {
        $status = trim($_POST['status'] ?? '');
        if (!in_array($status, OrderModel::STATUSES, true)) {
            Flight::halt(400, 'Choisissez un statut de commande valide.');
        }
        $model = new OrderModel(Flight::db());
        if (!$model->getOrderById($id)) {
            Flight::halt(404, 'Commande introuvable.');
        }
        $model->updateOrderStatus($id, $status);
        Flight::redirect('/orders/detail/' . $id . '?status_updated=1');
    }
}
