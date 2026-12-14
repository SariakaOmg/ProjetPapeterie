<?php

class Translator
{
    private const ENGLISH = [
        'Accueil' => 'Home',
        'Catégories' => 'Categories',
        'Promotions' => 'Promotions',
        'Meilleures ventes' => 'Best sellers',
        'Nouveautés' => 'New arrivals',
        'Collections' => 'Collections',
        'Collections magasin' => 'Shop collections',
        'Promotions magasin' => 'Shop promotions',
        'À propos' => 'About',
        'Vue d’ensemble' => 'Overview',
        'Tableau de bord' => 'Dashboard',
        'Commandes' => 'Orders',
        'Mes commandes' => 'My orders',
        'Stock' => 'Stock',
        'Produits' => 'Products',
        'Employés' => 'Employees',
        'Corbeille' => 'Trash',
        'Journal des actions' => 'Activity log',
        'Mon compte' => 'My account',
        'Préférences' => 'Preferences',
        'Se déconnecter' => 'Log out',
    ];

    public static function language(): string
    {
        $language = (string) ($_SESSION['preferences']['language'] ?? 'fr');

        return in_array($language, ['fr', 'en'], true) ? $language : 'fr';
    }

    public static function translate(string $label): string
    {
        if (self::language() !== 'en') {
            return $label;
        }

        return self::ENGLISH[$label] ?? $label;
    }

    public static function translateNavigation(array $navigation): array
    {
        foreach ($navigation as &$item) {
            $item[0] = self::translate($item[0]);
        }
        unset($item);

        return $navigation;
    }
}
