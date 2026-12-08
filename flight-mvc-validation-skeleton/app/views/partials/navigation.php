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

switch ($currentRole) {
    case 'gestionnaire':
        $nav = array_merge([
            ['Vue d’ensemble', '/manager'],
            ['Stock', '/manager/stock'],
            ['Produits', '/manager/products'],
            ['Collections magasin', '/manager/collections'],
            ['Promotions magasin', '/manager/promotions'],
        ], $publicNavigation);
        break;

    case 'employe':
        $nav = array_merge($publicNavigation, [
            ['Mes commandes', '/orders/listeCommandes'],
        ]);
        $role = 'Espace employé';
        break;

    case 'admin':
        $nav = array_merge([
            ['Tableau de bord', '/admin'],
            ['Employés', '/admin/employees'],
        ], $publicNavigation);
        break;

    default:
        $nav = $publicNavigation;
}
