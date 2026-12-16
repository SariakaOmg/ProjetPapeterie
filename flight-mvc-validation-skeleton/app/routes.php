<?php

require_once __DIR__ . '/middleware/RoleGuard.php';
require_once __DIR__ . '/services/AuditLog.php';
require_once __DIR__ . '/controllers/EmailVerificationController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/OrderController.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/PasswordResetController.php';
require_once __DIR__ . '/models/ProductModel.php';
require_once __DIR__ . '/models/AdminModel.php';
require_once __DIR__ . '/repositories/UserRepository.php';
require_once __DIR__ . '/services/Validator.php';
require_once __DIR__ . '/services/UserService.php';
require_once __DIR__ . '/services/Translator.php';
require_once __DIR__ . '/models/UserPreferenceModel.php';
require_once __DIR__ . '/models/CommandeModel.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$userController = new UserController();
$orderController = new OrderController();

$only = function (array $roles, callable $handler): callable {
    return function (...$arguments) use ($roles, $handler) {
        RoleGuard::requireAny($roles);
        return call_user_func_array($handler, $arguments);
    };
};

$makePagination = function (int $total, int $page, int $perPage): array {
    $params = $_GET;
    unset($params['page']);
    return [
        'current' => $page,
        'total' => max(1, (int) ceil($total / $perPage)),
        'params' => $params,
    ];
};

// Pages accessibles sans compte : le visiteur reste anonyme.
Flight::route('GET /visitor', function () {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['visitor_mode'] = true;
    Flight::redirect('/');
});
Flight::route('GET /', function () {
    $products = new ProductModel(Flight::db());
    Flight::render('visitor/home', [
        'categories' => $products->getCategories(),
        'promotions' => $products->getPromotionProducts(4),
        'bestSellers' => $products->getBestSellingProducts(4),
        'newProducts' => $products->getNewestProducts(4),
    ]);
});
Flight::route('GET /produits', function () use ($makePagination) {
    $products = new ProductModel(Flight::db());
    $perPage = 8;
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $search = trim((string) ($_GET['q'] ?? ''));
    $sort = (string) ($_GET['sort'] ?? 'date');
    $categoryId = isset($_GET['category']) ? (int) $_GET['category'] : null;
    Flight::render('visitor/products', [
        'products' => $products->getCatalog($search, $sort, $categoryId, $perPage, ($page - 1) * $perPage),
        'categories' => $products->getCategories(),
        'pagination' => $makePagination($products->countCatalog($search, $categoryId), $page, $perPage),
    ]);
});
Flight::route('GET /produits/detail/@id:[0-9]+', function ($id) {
    $product = (new ProductModel(Flight::db()))->getProduct((int) $id);
    if (!$product) {
        renderNotFoundPage('Ce produit est introuvable.');
        return;
    }
    Flight::render('visitor/product', ['product' => $product]);
});
Flight::route('GET /collections', function () use ($makePagination) {
    $products = new ProductModel(Flight::db());
    $perPage = 8;
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $categoryId = isset($_GET['category']) ? (int) $_GET['category'] : null;
    Flight::render('visitor/products', [
        'products' => $products->getCatalog('', 'name', $categoryId, $perPage, ($page - 1) * $perPage),
        'categories' => $products->getCategories(),
        'pagination' => $makePagination($products->countCatalog('', $categoryId), $page, $perPage),
    ]);
});
Flight::route('GET /promotions', function () use ($makePagination) {
    $products = new ProductModel(Flight::db());
    $perPage = 8;
    $page = max(1, (int) ($_GET['page'] ?? 1));
    Flight::render('visitor/products', [
        'products' => $products->getPromotionProducts($perPage, ($page - 1) * $perPage),
        'categories' => $products->getCategories(),
        'pagination' => $makePagination($products->countPromotionProducts(), $page, $perPage),
    ]);
});
Flight::route('GET /best-sellers', function () use ($makePagination) {
    $products = new ProductModel(Flight::db());
    $perPage = 8;
    $page = max(1, (int) ($_GET['page'] ?? 1));
    Flight::render('visitor/products', [
        'products' => $products->getBestSellingProducts($perPage, ($page - 1) * $perPage),
        'categories' => $products->getCategories(),
        'pagination' => $makePagination($products->countBestSellingProducts(), $page, $perPage),
    ]);
});
Flight::route('GET /new-arrivals', function () use ($makePagination) {
    $products = new ProductModel(Flight::db());
    $perPage = 8;
    $page = max(1, (int) ($_GET['page'] ?? 1));
    Flight::render('visitor/products', [
        'products' => $products->getNewestProducts($perPage, ($page - 1) * $perPage),
        'categories' => $products->getCategories(),
        'pagination' => $makePagination($products->countCatalog(), $page, $perPage),
    ]);
});
Flight::route('GET /about', function () {
    Flight::render('visitor/about');
});
Flight::route('GET /register', ['AuthController', 'showRegister']);
Flight::route('POST /register', ['AuthController', 'postRegister']);
Flight::route('POST /api/validate/register', ['AuthController', 'validateRegisterAjax']);
Flight::route('GET /verify-email', ['EmailVerificationController', 'verify']);
Flight::route('GET /verify-email/resend', ['EmailVerificationController', 'showResendForm']);
Flight::route('POST /verify-email/resend', ['EmailVerificationController', 'resend']);

// Connexion et déconnexion.
Flight::route('GET /login', [$userController, 'showLoginPage']);
Flight::route('POST /login', [$userController, 'Login']);
Flight::route('GET /logout', [$userController, 'Logout']);
Flight::route('GET /forgot-password', ['PasswordResetController', 'showRequestForm']);
Flight::route('POST /forgot-password', ['PasswordResetController', 'sendResetLink']);
Flight::route('GET /reset-password', ['PasswordResetController', 'showResetForm']);
Flight::route('POST /reset-password', ['PasswordResetController', 'resetPassword']);

// Formulaire web commandes (TP webservice) : réutilise la même validation que l'API.
Flight::route('GET /commandes/nouveau', $only(['employe', 'gestionnaire', 'admin'], function () {
    Flight::render('commandes/form', ['errors' => [], 'old' => [], 'success' => isset($_GET['created'])]);
}));
Flight::route('POST /commandes/nouveau', $only(['employe', 'gestionnaire', 'admin'], function () {
    $data = [
        'client' => trim((string) ($_POST['client'] ?? '')),
        'montant' => $_POST['montant'] ?? '',
        'statut' => trim((string) ($_POST['statut'] ?? 'en_attente')),
        'date_cmd' => trim((string) ($_POST['date_cmd'] ?? '')),
    ];
    $erreurs = CommandeModel::valider($data);
    if (!empty($erreurs)) {
        Flight::render('commandes/form', ['errors' => $erreurs, 'old' => $data, 'success' => false]);
        return;
    }
    $data['montant'] = (int) $data['montant'];
    CommandeModel::creer($data);
    Flight::redirect('/commandes/nouveau?created=1');
}));

// Employés uniquement (le rôle « utilisateur » historique est normalisé en « employe »).
Flight::route('GET /orders/listeCommandes', $only(['employe'], [$orderController, 'listeCommandes']));
Flight::route('GET /orders/detail/@id:[0-9]+', $only(['employe'], function ($id) use ($orderController) {
    $orderController->detail((int) $id);
}));
Flight::route('POST /orders/detail/@id:[0-9]+/status', $only(['employe'], function ($id) use ($orderController) {
    $orderController->updateStatus((int) $id);
}));
Flight::route('GET /admin/orders/@id:[0-9]+', $only(['admin'], function ($id) use ($orderController) {
    $orderController->adminDetail((int) $id);
}));
Flight::route('POST /orders/lines/@id:[0-9]+', $only(['employe'], function ($id) use ($orderController) {
    $orderController->updateLine((int) $id);
}));
Flight::route('POST /orders/lines/@id:[0-9]+/delete', $only(['employe'], function ($id) use ($orderController) {
    $orderController->deleteLine((int) $id);
}));
Flight::route('GET /orders/create', $only(['employe'], [$orderController, 'showProducts']));
Flight::route('POST /orders/create', $only(['employe'], [$orderController, 'insertOrder']));
Flight::route('POST /orders/add-line', $only(['employe'], [$orderController, 'insertLine']));

// Espace compte pour les employés et gestionnaires.
Flight::route('GET /account', $only(['employe', 'gestionnaire'], [$userController, 'showAccount']));
Flight::route('POST /account', $only(['employe', 'gestionnaire'], [$userController, 'updateAccount']));

// Préférences enregistrées côté serveur et retrouvées après reconnexion.
Flight::route('GET /preferences', $only(['employe', 'gestionnaire', 'admin'], function () {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $model = new UserPreferenceModel(Flight::db());
    $userId = (int) ($_SESSION['user']['idUser'] ?? $_SESSION['user']['id'] ?? 0);
    $preferences = $model->getForUser($userId);
    $_SESSION['preferences'] = $preferences;
    if (empty($_SESSION['preferences_csrf'])) {
        $_SESSION['preferences_csrf'] = bin2hex(random_bytes(32));
    }
    Flight::render('preferences', [
        'preferences' => $preferences,
        'csrf' => $_SESSION['preferences_csrf'],
        'success' => isset($_GET['saved']),
    ]);
}));
Flight::route('POST /preferences', $only(['employe', 'gestionnaire', 'admin'], function () {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $csrf = (string) ($_POST['csrf'] ?? '');
    if ($csrf === '' || !hash_equals((string) ($_SESSION['preferences_csrf'] ?? ''), $csrf)) {
        Flight::halt(400, 'Le formulaire a expiré. Rechargez la page et réessayez.');
    }
    $language = (string) ($_POST['language'] ?? 'fr');
    if (!in_array($language, UserPreferenceModel::LANGUAGES, true)) {
        Flight::halt(400, 'Choisissez une langue valide.');
    }
    $notifications = isset($_POST['notifications']) && $_POST['notifications'] === '1';
    $userId = (int) ($_SESSION['user']['idUser'] ?? $_SESSION['user']['id'] ?? 0);
    (new UserPreferenceModel(Flight::db()))->save($userId, $language, $notifications);
    $_SESSION['preferences'] = ['language' => $language, 'notifications' => $notifications];
    Flight::redirect('/preferences?saved=1');
}));

// Gestionnaire uniquement.
Flight::route('GET /manager', $only(['gestionnaire'], function () {
    $model = new OrderModel(Flight::db());
    $years = $model->getSalesYears();
    if (!$years) {
        $years = [(int) date('Y')];
    }

    $requestedYear = isset($_GET['year']) ? (int) $_GET['year'] : (int) $years[0];
    $year = in_array($requestedYear, $years, true) ? $requestedYear : (int) $years[0];

    $products = new ProductModel(Flight::db());
    $preferences = (new UserPreferenceModel(Flight::db()))->getForUser(
        (int) ($_SESSION['user']['idUser'] ?? $_SESSION['user']['id'] ?? 0)
    );
    Flight::render('manager/dashboard', [
        'years' => $years,
        'year' => $year,
        'sales' => $model->getAnnualProductSales($year),
        'alerts' => [
            'lowStock' => $products->countLowStockProducts(),
            'lateOrders' => $model->countLateOrders(),
            'threshold' => ProductModel::LOW_STOCK_THRESHOLD,
            'lateDays' => OrderModel::LATE_DAYS,
            'enabled' => (bool) ($preferences['notifications'] ?? true),
        ],
    ]);
}));
Flight::route('GET /manager/orders', $only(['gestionnaire'], function () use ($orderController, $makePagination) {
    $perPage = 10;
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $late = isset($_GET['late']) && (string) $_GET['late'] === '1';
    $filters = ['sort' => 'id', 'direction' => 'desc', 'late' => $late];
    $model = new OrderModel(Flight::db());
    $count = $model->countAllOrders(null, $filters);
    Flight::render('orders/list', [
        'orders' => $model->getAllOrders($perPage, ($page - 1) * $perPage, null, $filters),
        'pagination' => $makePagination($count, $page, $perPage),
        'filters' => $filters,
        'managerView' => true,
        'lateAlert' => $late,
    ]);
}));
Flight::route('GET /manager/orders/@id:[0-9]+', $only(['gestionnaire'], function ($id) use ($orderController) {
    $orderController->managerDetail((int) $id);
}));
Flight::route('POST /manager/orders/@id:[0-9]+/cancel', $only(['gestionnaire'], function ($id) use ($orderController) {
    $orderController->cancelOrder((int) $id);
}));
Flight::route('GET /manager/stock', $only(['gestionnaire'], function () use ($makePagination) {
    $model = new ProductModel(Flight::db());
    $perPage = 8;
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $lowOnly = isset($_GET['alert']) && (string) $_GET['alert'] === 'low';
    Flight::render('manager/stock', [
        'products' => $model->getStockProducts($perPage, ($page - 1) * $perPage, $lowOnly),
        'pagination' => $makePagination(
            $lowOnly ? $model->countLowStockProducts() : $model->countCatalog(),
            $page,
            $perPage
        ),
        'lowStockAlert' => $lowOnly,
        'threshold' => ProductModel::LOW_STOCK_THRESHOLD,
    ]);
}));
Flight::route('GET /manager/products', $only(['gestionnaire'], function () use ($makePagination) {
    $model = new ProductModel(Flight::db());
    $perPage = 8;
    $page = max(1, (int) ($_GET['page'] ?? 1));
    Flight::render('manager/stock', [
        'products' => $model->getStockProducts($perPage, ($page - 1) * $perPage),
        'pagination' => $makePagination($model->countCatalog(), $page, $perPage),
    ]);
}));
Flight::route('GET /manager/products/new', $only(['gestionnaire'], function () {
    $model = new ProductModel(Flight::db());
    Flight::render('manager/product-form', [
        'collections' => $model->getCollections(),
        'categories' => $model->getCategories(),
    ]);
}));
Flight::route('POST /manager/products', $only(['gestionnaire'], function () {
    $model = new ProductModel(Flight::db());
    $reference = trim($_POST['reference'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
    $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
    $categoryId = ($_POST['category'] ?? '') !== '' ? filter_var($_POST['category'], FILTER_VALIDATE_INT) : null;
    $collectionId = ($_POST['collection'] ?? '') !== '' ? filter_var($_POST['collection'], FILTER_VALIDATE_INT) : null;

    if (!preg_match('/^[A-Za-z0-9_-]{2,40}$/', $reference) || $name === '' || $price === false || $price < 0 || $stock === false || $stock < 0) {
        Flight::halt(400, 'Vérifiez la référence, le nom, le prix et la quantité du produit.');
    }
    if ($model->referenceExists($reference)) {
        Flight::halt(400, 'Cette référence existe déjà.');
    }
    if ($categoryId !== null && (!$categoryId || !in_array($categoryId, array_column($model->getCategories(), 'id')))) {
        Flight::halt(400, 'La catégorie sélectionnée est invalide.');
    }
    if ($collectionId !== null && (!$collectionId || !in_array($collectionId, array_column($model->getCollections(), 'id')))) {
        Flight::halt(400, 'La collection sélectionnée est invalide.');
    }

    $imagePath = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($_FILES['image']['error'] !== UPLOAD_ERR_OK || $_FILES['image']['size'] > 5 * 1024 * 1024) {
            Flight::halt(400, 'La photo est invalide ou dépasse 5 Mo.');
        }
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['image']['tmp_name']);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if (!isset($extensions[$mime])) {
            Flight::halt(400, 'Format de photo non accepté. Utilisez JPG, PNG, WEBP ou GIF.');
        }
        $uploadDirectory = __DIR__ . '/../public/uploads/products';
        if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0775, true) && !is_dir($uploadDirectory)) {
            Flight::halt(500, 'Le dossier de stockage des photos est indisponible.');
        }
        $fileName = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
        if (!move_uploaded_file($_FILES['image']['tmp_name'], $uploadDirectory . '/' . $fileName)) {
            Flight::halt(500, 'La photo du produit n’a pas pu être enregistrée.');
        }
        $imagePath = 'uploads/products/' . $fileName;
    }

    try {
        $model->createProduct([
            'reference' => $reference,
            'name' => $name,
            'price' => $price,
            'stock' => $stock,
            'category_id' => $categoryId,
            'collection_id' => $collectionId,
            'image' => $imagePath,
            'description' => trim($_POST['description'] ?? ''),
        ]);
    } catch (Throwable $error) {
        if ($imagePath !== null) {
            @unlink(__DIR__ . '/../public/' . $imagePath);
        }
        throw $error;
    }
    Flight::redirect('/manager/products/' . rawurlencode($reference) . '?created=1');
}));
Flight::route('GET /manager/products/@ref:[A-Za-z0-9_-]+', $only(['gestionnaire'], function ($ref) {
    $model = new ProductModel(Flight::db());
    $product = $model->getProductByReference($ref);
    if (!$product) {
        renderNotFoundPage('Ce produit est introuvable.');
        return;
    }
    Flight::render('manager/product', [
        'product' => $product,
        'collections' => $model->getCollections(),
        'currentCollectionId' => $model->getProductCollectionId((int) $product['id']),
        'promotions' => $model->getPromotions(),
    ]);
}));
Flight::route('POST /manager/products/promotion', $only(['gestionnaire'], function () {
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    $promotionId = filter_var($_POST['promotion_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$productId || !$promotionId) {
        Flight::halt(400, 'Choisissez un produit et une promotion.');
    }

    $model = new ProductModel(Flight::db());
    $product = $model->getProduct((int) $productId);
    if (!$product) {
        renderNotFoundPage('Ce produit est introuvable.');
        return;
    }
    $promotions = array_column($model->getPromotions(), 'id');
    if (!in_array((int) $promotionId, array_map('intval', $promotions), true)) {
        Flight::halt(400, 'La promotion sélectionnée est invalide.');
    }
    $model->assignPromotion((int) $productId, (int) $promotionId);
    Flight::redirect('/manager/products/' . rawurlencode($product['reference']) . '?promotion_updated=1');
}));
Flight::route('POST /manager/products/collection', $only(['gestionnaire'], function () {
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    $collectionId = ($_POST['collection_id'] ?? '') !== ''
        ? filter_var($_POST['collection_id'], FILTER_VALIDATE_INT)
        : null;
    if (!$productId || ($collectionId !== null && !$collectionId)) {
        Flight::halt(400, 'Choisissez une collection valide.');
    }

    $model = new ProductModel(Flight::db());
    $product = $model->getProduct((int) $productId);
    if (!$product) {
        renderNotFoundPage('Ce produit est introuvable.');
        return;
    }
    if (!$model->setProductCollection((int) $productId, $collectionId === null ? null : (int) $collectionId)) {
        Flight::halt(400, 'La collection sélectionnée est invalide.');
    }
    Flight::redirect('/manager/products/' . rawurlencode($product['reference']) . '?collection_updated=1');
}));
Flight::route('POST /manager/products/shelf', $only(['gestionnaire'], function () {
    $productId = filter_input(INPUT_POST, 'product_id', FILTER_VALIDATE_INT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT);

    if (!$productId || !$quantity || $quantity < 1) {
        Flight::halt(400, 'Indiquez un produit et une quantité supérieure à zéro.');
    }

    $model = new ProductModel(Flight::db());
    if (!$model->addToStock((int) $productId, (int) $quantity)) {
        renderNotFoundPage('Ce produit est introuvable.');
        return;
    }

    $product = $model->getProduct((int) $productId);
    $reference = $product['reference'] ?? ('PAP-' . str_pad((string) $productId, 4, '0', STR_PAD_LEFT));
    Flight::redirect('/manager/products/' . $reference . '?added=' . (int) $quantity);
}));
Flight::route('GET /manager/promotions/new', $only(['gestionnaire'], function () {
    Flight::render('manager/promotion-form', ['products' => (new ProductModel(Flight::db()))->getCatalog()]);
}));
Flight::route('GET /manager/promotions', $only(['gestionnaire'], function () {
    Flight::render('manager/promotion-form', ['products' => (new ProductModel(Flight::db()))->getCatalog()]);
}));
Flight::route('POST /manager/promotions', $only(['gestionnaire'], function () {
    $model = new ProductModel(Flight::db());
    $name = trim($_POST['name'] ?? '');
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
    $type = $_POST['type_remise'] ?? '';
    $value = filter_var($_POST['valeur'] ?? null, FILTER_VALIDATE_FLOAT);
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $validDate = static function (string $date): bool {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        return $parsed && $parsed->format('Y-m-d') === $date;
    };
    if ($name === '' || !$productId || !$model->getProduct((int) $productId) || !in_array($type, ['pourcentage', 'montant'], true)
        || $value === false || $value <= 0 || ($type === 'pourcentage' && $value > 100)
        || !$validDate($startDate) || !$validDate($endDate) || $startDate > $endDate) {
        Flight::halt(400, 'Vérifiez le nom, le produit, la remise et les dates de la promotion.');
    }
    $model->createPromotion([
        'name' => $name,
        'description' => trim($_POST['description'] ?? ''),
        'type' => $type,
        'value' => $value,
        'product_id' => (int) $productId,
        'start_date' => $startDate,
        'end_date' => $endDate,
    ]);
    Flight::redirect('/manager/promotions?created=1');
}));
Flight::route('GET /manager/collections', $only(['gestionnaire'], function () use ($makePagination) {
    $model = new ProductModel(Flight::db());
    $perPage = 8;
    $page = max(1, (int) ($_GET['page'] ?? 1));
    Flight::render('manager/collection-form', [
        'collections' => $model->getCollections($perPage, ($page - 1) * $perPage),
        'pagination' => $makePagination($model->countCollections(), $page, $perPage),
    ]);
}));
Flight::route('GET /manager/collections/new', $only(['gestionnaire'], function () use ($makePagination) {
    $model = new ProductModel(Flight::db());
    $perPage = 8;
    $page = max(1, (int) ($_GET['page'] ?? 1));
    Flight::render('manager/collection-form', [
        'collections' => $model->getCollections($perPage, ($page - 1) * $perPage),
        'pagination' => $makePagination($model->countCollections(), $page, $perPage),
    ]);
}));
Flight::route('POST /manager/collections', $only(['gestionnaire'], function () {
    $name = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $startDate = $_POST['date_debut'] ?? '';
    $endDate = $_POST['date_fin'] ?? '';
    $validDate = static function (string $date): bool {
        if ($date === '') return true;
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        return $parsed && $parsed->format('Y-m-d') === $date;
    };
    if ($name === '' || !$validDate($startDate) || !$validDate($endDate)
        || ($startDate !== '' && $endDate !== '' && $startDate > $endDate)) {
        Flight::halt(400, 'Vérifiez le nom et les dates de la collection.');
    }
    (new ProductModel(Flight::db()))->createCollection([
        'name' => $name,
        'description' => $description,
        'start_date' => $startDate,
        'end_date' => $endDate,
    ]);
    Flight::redirect('/manager/collections?created=1');
}));
Flight::route('GET /manager/discounts/new', $only(['gestionnaire'], function () {
    Flight::render('manager/discount-form');
}));

// Administration uniquement.
Flight::route('GET /admin', $only(['admin'], function () {
    $admin = new AdminModel(Flight::db());
    Flight::render('admin/dashboard', [
        'stats' => $admin->getDashboardStats(),
        'recentOrders' => $admin->getRecentOrders(),
    ]);
}));
Flight::route('GET /admin/trash', $only(['admin'], function () {
    $model = new AdminModel(Flight::db());
    Flight::render('admin/trash', [
        'items' => $model->getTrashEmployees(),
        'restored' => isset($_GET['restored']),
        'deleted' => isset($_GET['permanently_deleted']),
    ]);
}));
Flight::route('GET /admin/journal', $only(['admin'], function () use ($makePagination) {
    $action = trim((string) ($_GET['action'] ?? ''));
    $actorId = filter_var($_GET['user'] ?? null, FILTER_VALIDATE_INT);
    $date = trim((string) ($_GET['date'] ?? ''));
    if ($date !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4)))) $date = '';
    $action = in_array($action, ['auth.login_failed', 'auth.login_unverified', 'user.deleted', 'user.permanently_deleted', 'user.restored', 'user.role_assigned', 'user.role_changed'], true) ? $action : '';
    $actorId = $actorId && $actorId > 0 ? (int) $actorId : null;
    $dateFilter = $date !== '' ? $date : null;
    $page = max(1, (int) ($_GET['page'] ?? 1));
    $perPage = 20;
    $count = AuditLog::count($action ?: null, $actorId, $dateFilter);
    Flight::render('admin/journal', [
        'entries' => AuditLog::search($action ?: null, $actorId, $dateFilter, $perPage, ($page - 1) * $perPage),
        'resultCount' => $count,
        'actors' => AuditLog::actors(),
        'filters' => ['action' => $action, 'user' => $actorId, 'date' => $date],
        'pagination' => $makePagination($count, $page, $perPage),
    ]);
}));
Flight::route('POST /admin/trash/restore', $only(['admin'], function () {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $csrf = (string) ($_SESSION['admin_trash_csrf'] ?? '');
    if ($csrf === '' || !hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) Flight::halt(400, 'Le formulaire a expiré. Rechargez la page.');
    $id = filter_var($_POST['employee_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || !(new AdminModel(Flight::db()))->restoreEmployee((int) $id)) {
        renderNotFoundPage('Cet élément de la corbeille est introuvable ou a déjà été supprimé.');
        return;
    }
    AuditLog::record('user.restored', 'user', (int) $id, null, 'Compte restauré depuis la corbeille.');
    Flight::redirect('/admin/trash?restored=1');
}));
Flight::route('POST /admin/trash/delete', $only(['admin'], function () {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $csrf = (string) ($_SESSION['admin_trash_csrf'] ?? '');
    if ($csrf === '' || !hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) Flight::halt(400, 'Le formulaire a expiré. Rechargez la page.');
    $id = filter_var($_POST['employee_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$id || ($_POST['confirm'] ?? '') !== '1') {
        Flight::halt(400, 'Confirmez la suppression définitive.');
    }
    if (!(new AdminModel(Flight::db()))->permanentlyDeleteEmployee((int) $id)) {
        renderNotFoundPage('Cet élément de la corbeille est introuvable.');
        return;
    }
    AuditLog::record('user.permanently_deleted', 'user', (int) $id, null, 'Compte supprimé définitivement depuis la corbeille.');
    Flight::redirect('/admin/trash?permanently_deleted=1');
}));
Flight::route('GET /admin/employees', $only(['admin'], function () use ($makePagination) {
    $model = new AdminModel(Flight::db());
    $perPage = 8;
    $page = max(1, (int) ($_GET['page'] ?? 1));
    Flight::render('admin/employees', [
        'employees' => $model->getEmployees($perPage, ($page - 1) * $perPage),
        'pagination' => $makePagination($model->countEmployees(), $page, $perPage),
    ]);
}));
Flight::route('GET /admin/employees/new', $only(['admin'], function () {
    Flight::render('admin/employee-form');
}));
Flight::route('POST /admin/employees', $only(['admin'], function () {
    $data = [
        'nom' => trim($_POST['nom'] ?? ''),
        'prenom' => trim($_POST['prenom'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'telephone' => trim($_POST['telephone'] ?? ''),
        'role' => trim($_POST['role'] ?? ''),
        'password' => $_POST['password'] ?? '',
    ];
    $salaryInput = trim($_POST['salary'] ?? '');
    $data['salaire'] = $salaryInput === '' ? null : filter_var($salaryInput, FILTER_VALIDATE_FLOAT);
    $model = new AdminModel(Flight::db());

    $error = null;
    if ($data['nom'] === '' || $data['prenom'] === '' || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Renseignez un nom, un prénom et une adresse e-mail valide.';
    } elseif (!in_array($data['role'], ['employe', 'gestionnaire'], true)) {
        $error = 'Choisissez un rôle valide.';
    } elseif (strlen($data['password']) < 8) {
        $error = 'Le mot de passe temporaire doit contenir au moins 8 caractères.';
    } elseif ($data['salaire'] === false || ($data['salaire'] !== null && $data['salaire'] < 0)) {
        $error = 'Le salaire doit être un montant positif ou nul.';
    } elseif ($model->employeeEmailExists($data['email'])) {
        $error = 'Cette adresse e-mail est déjà utilisée.';
    }

    if ($error !== null) {
        Flight::render('admin/employee-form', ['error' => $error]);
        return;
    }

    $employeeId = $model->createEmployee($data);
    AuditLog::record('user.role_assigned', 'user', $employeeId, $data['prenom'] . ' ' . $data['nom'], 'Compte créé avec le rôle : ' . $data['role'] . '.');
    Flight::redirect('/admin/employees?created=1');
}));
Flight::route('GET /admin/employees/@id:[0-9]+', $only(['admin'], function ($id) {
    $employee = (new AdminModel(Flight::db()))->getEmployee((int) $id);
    if (!$employee) {
        renderNotFoundPage('Cet employé est introuvable.');
        return;
    }
    Flight::render('admin/employee', ['employee' => $employee]);
}));
Flight::route('POST /admin/employees/role', $only(['admin'], function () {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $csrf = (string) ($_SESSION['admin_trash_csrf'] ?? '');
    if ($csrf === '' || !hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) Flight::halt(400, 'Le formulaire a expiré. Rechargez la page.');
    $employeeId = filter_var($_POST['employee_id'] ?? null, FILTER_VALIDATE_INT);
    $newRole = (string) ($_POST['role'] ?? '');
    if (!$employeeId || !in_array($newRole, ['employe', 'gestionnaire'], true)) Flight::halt(400, 'Choisissez un rôle valide.');
    $db = Flight::db();
    $stmt = $db->prepare('SELECT role, nom, prenom FROM users WHERE idUser = :id AND deleted_at IS NULL');
    $stmt->execute(['id' => (int) $employeeId]);
    $before = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$before) { renderNotFoundPage('Cet employé est introuvable.'); return; }
    $result = (new AdminModel($db))->changeEmployeeRole((int) $employeeId, $newRole);
    if ($result === 'last_in_role') {
        Flight::redirect('/admin/employees/' . (int) $employeeId . '?error=last_in_role&operation=role');
        return;
    }
    if ($result === 'not_found') { renderNotFoundPage('Cet employé est introuvable.'); return; }
    if ($result === 'updated') {
        $name = trim(($before['prenom'] ?? '') . ' ' . ($before['nom'] ?? ''));
        AuditLog::record('user.role_changed', 'user', (int) $employeeId, $name, 'Rôle modifié de ' . $before['role'] . ' vers ' . $newRole . '.');
    }
    if ($result === 'unchanged') {
        Flight::redirect('/admin/employees/' . (int) $employeeId . '?role_unchanged=1');
        return;
    }
    Flight::redirect('/admin/employees/' . (int) $employeeId . '?role_updated=1');
}));
Flight::route('POST /admin/employees/delete', $only(['admin'], function () {
    if (session_status() === PHP_SESSION_NONE) session_start();
    $csrf = (string) ($_SESSION['admin_trash_csrf'] ?? '');
    if ($csrf === '' || !hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) Flight::halt(400, 'Le formulaire a expiré. Rechargez la page.');
    $employeeId = filter_var($_POST['employee_id'] ?? null, FILTER_VALIDATE_INT);
    if (!$employeeId || ($_POST['confirm'] ?? '') !== '1') {
        Flight::halt(400, 'Confirmez la suppression du compte employé.');
    }

    $targetStmt = Flight::db()->prepare('SELECT nom, prenom FROM users WHERE idUser = :id');
    $targetStmt->execute(['id' => (int) $employeeId]);
    $target = $targetStmt->fetch(PDO::FETCH_ASSOC) ?: [];
    $result = (new AdminModel(Flight::db()))->deleteEmployee((int) $employeeId);
    if ($result === 'not_found') {
        renderNotFoundPage('Ce compte employé est introuvable.');
        return;
    }
    if ($result === 'last_in_role') {
        Flight::redirect('/admin/employees/' . (int) $employeeId . '?error=last_in_role');
        return;
    }
    AuditLog::record('user.deleted', 'user', (int) $employeeId, trim(($target['prenom'] ?? '') . ' ' . ($target['nom'] ?? '')), 'Compte déplacé dans la corbeille.');
    Flight::redirect('/admin/employees?deleted=1');
}));
