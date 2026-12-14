<?php
$publicNavigation = [
    ['Accueil', '/'],
    ['Catégories', '/produits'],
    ['Promotions', '/promotions'],
    ['Meilleures ventes', '/best-sellers'],
    ['Nouveautés', '/new-arrivals'],
    ['Collections', '/collections'],
    ['À propos', '/about'],
];

$currentUser = $_SESSION['user'] ?? null;
$currentRole = is_array($currentUser) ? RoleGuard::normalizeRole((string) ($currentUser['role'] ?? '')) : 'visiteur';
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (class_exists('Translator')) {
    $publicNavigation = Translator::translateNavigation($publicNavigation);
}
$roleArea = preg_match('#^/(manager|admin|orders|account)(/|$)#', $currentPath) === 1;
$visitorOnly = !empty($_SESSION['visitor_mode']) && !$roleArea;

switch ($visitorOnly ? 'visiteur' : $currentRole) {
    case 'gestionnaire':
        $nav = array_merge([
            ['Vue d’ensemble', '/manager'],
            ['Commandes', '/manager/orders'],
            ['Stock', '/manager/stock'],
            ['Produits', '/manager/products'],
            ['Collections magasin', '/manager/collections'],
            ['Promotions magasin', '/manager/promotions'],
            ['Mon compte', '/account'],
            ['Préférences', '/preferences'],
        ], $publicNavigation);
        break;

    case 'employe':
        $nav = array_merge($publicNavigation, [
            ['Mes commandes', '/orders/listeCommandes'],
            ['Mon compte', '/account'],
            ['Préférences', '/preferences'],
        ]);
        $role = 'Espace employé';
        break;

    case 'admin':
        $nav = array_merge([
            ['Tableau de bord', '/admin'],
            ['Employés', '/admin/employees'],
            ['Corbeille', '/admin/trash'],
            ['Journal des actions', '/admin/journal'],
            ['Préférences', '/preferences'],
        ], $publicNavigation);
        break;

    default:
        $nav = $publicNavigation;
}

if (class_exists('Translator')) {
    $nav = Translator::translateNavigation($nav);
}
