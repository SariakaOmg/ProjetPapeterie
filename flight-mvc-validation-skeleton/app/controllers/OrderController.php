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
        $user = $_SESSION['user'] ?? [];
        $userId = (int) ($user['idUser'] ?? $user['id'] ?? 0);
        $perPage = 8;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $validDate = static function (string $date): bool {
            $parsed = DateTime::createFromFormat('!Y-m-d', $date);
            return $parsed && $parsed->format('Y-m-d') === $date;
        };
        $status = trim((string) ($_GET['status'] ?? ''));
        if (!in_array($status, OrderModel::STATUSES, true)) $status = '';
        $dateFrom = trim((string) ($_GET['date_from'] ?? ''));
        $dateTo = trim((string) ($_GET['date_to'] ?? ''));
        if (!$validDate($dateFrom)) $dateFrom = '';
        if (!$validDate($dateTo)) $dateTo = '';
        if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
            $dateFrom = '';
            $dateTo = '';
        }
        $sort = (string) ($_GET['sort'] ?? 'id');
        if (!in_array($sort, ['id', 'date', 'customer', 'total', 'status'], true)) $sort = 'id';
        $direction = ($_GET['direction'] ?? 'desc') === 'asc' ? 'asc' : 'desc';
        $filters = [
            'status' => $status,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'q' => mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 80),
            'sort' => $sort,
            'direction' => $direction,
        ];
        $orders = $orderModel->getAllOrders($perPage, ($page - 1) * $perPage, $userId, $filters);
        $paginationParams = array_filter($filters, static fn ($value) => $value !== '');

        Flight::render('orders/list', [
            'orders' => $orders,
            'user' => $user,
            'pagination' => [
                'current' => $page,
                'total' => max(1, (int) ceil($orderModel->countAllOrders($userId, $filters) / $perPage)),
                'params' => $paginationParams,
            ],
            'filters' => $filters,
        ]);
    }

    public function managerListeCommandes(): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $model = new OrderModel(Flight::db());
        $perPage = 10;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $filters = ['sort' => 'id', 'direction' => 'desc'];
        Flight::render('orders/list', [
            'orders' => $model->getAllOrders($perPage, ($page - 1) * $perPage, null, $filters),
            'pagination' => [
                'current' => $page,
                'total' => max(1, (int) ceil($model->countAllOrders(null, $filters) / $perPage)),
                'params' => [],
            ],
            'filters' => $filters,
            'managerView' => true,
        ]);
    }

    public function detail(int $id): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $user = $_SESSION['user'] ?? [];
        $userId = (int) ($user['idUser'] ?? $user['id'] ?? 0);
        $this->renderOrderDetail($id, $userId, false);
    }

    public function adminDetail(int $id): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $this->renderOrderDetail($id, null, true);
    }

    public function managerDetail(int $id): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $this->renderOrderDetail($id, null, false, true);
    }

    private function renderOrderDetail(int $id, ?int $ownerId, bool $admin, bool $manager = false): void
    {
        $orderModel = new OrderModel(Flight::db());
        $user = $_SESSION['user'] ?? [];
        $userId = (int) ($user['idUser'] ?? $user['id'] ?? 0);
        $order = $orderModel->getOrderById($id, $ownerId);

        if (!$order) {
            renderNotFoundPage('Cette commande est introuvable ou vous n’êtes pas autorisé à la consulter.');
            return;
        }

        $perPage = 8;
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $lines = $orderModel->getOrderLines($id, $perPage, ($page - 1) * $perPage);

        Flight::render('orders/detail', [
            'order' => $order,
            'lines' => $lines,
            'total' => $orderModel->getOrderTotal($id),
            'products' => $orderModel->getProducts(),
            'user' => $user,
            'statusHistory' => $orderModel->getOrderStatusHistory($id),
            'isAdminView' => $admin,
            'isManagerView' => $manager,
            'canManageOrder' => !$admin && !$manager && (int) ($order['idUser'] ?? 0) === $userId,
            'backUrl' => $admin ? '/admin' : ($manager ? '/manager/orders' : '/orders/listeCommandes'),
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
            (int) ($_SESSION['user']['idUser'] ?? $_SESSION['user']['id'] ?? 0),
            isset($_POST['_request_key']) ? (string) $_POST['_request_key'] : null
        );

        Flight::redirect('/orders/create');
    }

    public function insertLine(): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $orderModel = new OrderModel(Flight::db());
        $idOrder = (int) ($_POST['idOrder'] ?? 0);
        $userId = (int) ($_SESSION['user']['idUser'] ?? $_SESSION['user']['id'] ?? 0);
        if (!$orderModel->getOrderById($idOrder, $userId)) { renderNotFoundPage('Cette commande est introuvable ou vous n’êtes pas autorisé à la consulter.'); return; }
        $orderModel->addOrderLine(
            $idOrder,
            (int) ($_POST['idProduct'] ?? 0),
            (int) ($_POST['qte'] ?? 1),
            isset($_POST['_request_key']) ? (string) $_POST['_request_key'] : null
        );

        $_SESSION['current_order_id'] = $idOrder;
        Flight::redirect('/orders/detail/' . $idOrder);
    }

    public function updateStatus(int $id): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $userId = (int) ($_SESSION['user']['idUser'] ?? $_SESSION['user']['id'] ?? 0);
        $status = trim($_POST['status'] ?? '');
        if (!in_array($status, OrderModel::EMPLOYEE_STATUSES, true)) {
            Flight::halt(400, 'Choisissez un statut de commande valide.');
        }
        $model = new OrderModel(Flight::db());
        $order = $model->getOrderById($id, $userId);
        if (!$order) {
            renderNotFoundPage('Cette commande est introuvable ou vous n’êtes pas autorisé à la consulter.');
            return;
        }
        $actorRole = class_exists('RoleGuard')
            ? RoleGuard::normalizeRole((string) ($_SESSION['user']['role'] ?? 'employe'))
            : 'employe';
        if ($status === $order['statut']) {
            Flight::redirect('/orders/detail/' . $id . '?status_unchanged=1');
            return;
        }
        if (!OrderModel::canTransition((string) $order['statut'], $status, $actorRole)) {
            Flight::halt(403, 'Cette transition de statut n’est pas autorisée pour votre rôle.');
        }
        $changed = $model->updateOrderStatus($id, $status, $userId, $actorRole);
        Flight::redirect('/orders/detail/' . $id . ($changed ? '?status_updated=1' : '?status_unchanged=1'));
    }

    public function cancelOrder(int $id): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $userId = (int) ($_SESSION['user']['idUser'] ?? $_SESSION['user']['id'] ?? 0);
        $model = new OrderModel(Flight::db());
        $order = $model->getOrderById($id);
        if (!$order) {
            renderNotFoundPage('Cette commande est introuvable.');
            return;
        }
        $actorRole = RoleGuard::normalizeRole((string) ($_SESSION['user']['role'] ?? 'gestionnaire'));
        if ($order['statut'] === 'annulée') {
            Flight::redirect('/manager/orders/' . $id . '?status_unchanged=1');
            return;
        }
        if (!OrderModel::canTransition((string) $order['statut'], 'annulée', $actorRole)) {
            Flight::halt(403, 'Cette commande ne peut plus être annulée avec son statut actuel.');
        }
        $changed = $model->updateOrderStatus($id, 'annulée', $userId, $actorRole);
        Flight::redirect('/manager/orders/' . $id . ($changed ? '?status_updated=1' : '?status_unchanged=1'));
    }

    public function updateLine(int $id): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $model = new OrderModel(Flight::db());
        $line = Flight::db()->prepare('SELECT idOrder FROM order_lines WHERE idOrder_lines = :id');
        $line->execute(['id' => $id]);
        $orderId = (int) $line->fetchColumn();
        $userId = (int) ($_SESSION['user']['idUser'] ?? $_SESSION['user']['id'] ?? 0);
        if (!$orderId || !$model->getOrderById($orderId, $userId)) { renderNotFoundPage('Cette ligne de commande est introuvable.'); return; }
        $quantity = filter_var($_POST['qte'] ?? null, FILTER_VALIDATE_INT);
        if (!$quantity || $quantity < 1) Flight::halt(400, 'La quantité doit être supérieure à zéro.');
        $model->updateOrderLine($id, $quantity);
        Flight::redirect('/orders/detail/' . $orderId . '?updated=1');
    }

    public function deleteLine(int $id): void
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $model = new OrderModel(Flight::db());
        $line = Flight::db()->prepare('SELECT idOrder FROM order_lines WHERE idOrder_lines = :id');
        $line->execute(['id' => $id]);
        $orderId = (int) $line->fetchColumn();
        $userId = (int) ($_SESSION['user']['idUser'] ?? $_SESSION['user']['id'] ?? 0);
        if (!$orderId || !$model->getOrderById($orderId, $userId)) { renderNotFoundPage('Cette ligne de commande est introuvable.'); return; }
        $model->deleteOrderLine($id);
        Flight::redirect('/orders/detail/' . $orderId . '?updated=1');
    }
}
