<?php
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$crumbs = [];
if ($path === '/account') {
    $crumbs = [['Mon compte', null]];
} elseif ($path === '/orders/create') {
    $crumbs = [['Commandes', '/orders/listeCommandes'], ['Nouvelle commande', null]];
} elseif (preg_match('#^/orders/detail/(\d+)$#', $path, $match)) {
    $crumbs = [['Commandes', '/orders/listeCommandes'], ['Commande n° ' . $match[1], null]];
} elseif (preg_match('#^/manager/orders/(\d+)$#', $path, $match)) {
    $crumbs = [['Gestionnaire', '/manager'], ['Commandes', '/manager/orders'], ['Commande n° ' . $match[1], null]];
} elseif ($path === '/manager/products/new') {
    $crumbs = [['Tableau de bord', '/manager'], ['Produits', '/manager/products'], ['Nouveau produit', null]];
} elseif (preg_match('#^/manager/products/([^/]+)$#', $path, $match)) {
    $crumbs = [['Tableau de bord', '/manager'], ['Produits', '/manager/products'], ['Produit ' . rawurldecode($match[1]), null]];
} elseif ($path === '/manager/collections/new') {
    $crumbs = [['Tableau de bord', '/manager'], ['Collections', '/manager/collections'], ['Nouvelle collection', null]];
} elseif ($path === '/manager/promotions/new') {
    $crumbs = [['Tableau de bord', '/manager'], ['Promotions', '/manager/promotions'], ['Nouvelle promotion', null]];
} elseif ($path === '/manager/discounts/new') {
    $crumbs = [['Tableau de bord', '/manager'], ['Promotions', '/manager/promotions'], ['Associer une réduction', null]];
} elseif ($path === '/admin/employees/new') {
    $crumbs = [['Administration', '/admin'], ['Équipe', '/admin/employees'], ['Nouveau compte', null]];
} elseif (preg_match('#^/admin/employees/(\d+)$#', $path, $match)) {
    $crumbs = [['Administration', '/admin'], ['Équipe', '/admin/employees'], ['Compte n° ' . $match[1], null]];
} elseif (preg_match('#^/produits/detail/(\d+)$#', $path, $match)) {
    $crumbs = [['Catalogue', '/produits'], ['Produit n° ' . $match[1], null]];
} elseif ($path === '/login') {
    $crumbs = [['Connexion', null]];
} elseif ($path === '/register') {
    $crumbs = [['Inscription', null]];
} elseif ($path === '/forgot-password') {
    $crumbs = [['Connexion', '/login'], ['Mot de passe oublié', null]];
} elseif ($path === '/reset-password') {
    $crumbs = [['Connexion', '/login'], ['Nouveau mot de passe', null]];
} elseif ($path === '/admin/journal') {
    $crumbs = [['Administration', '/admin'], ['Journal des actions', null]];
} elseif ($path === '/verify-email/resend') {
    $crumbs = [['Connexion', '/login'], ['Renvoyer le lien de confirmation', null]];
} elseif ($path === '/verify-email') {
    $crumbs = [['Confirmation de l’adresse e-mail', null]];
}

if ($crumbs):
    $escapeCrumb = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<nav class="breadcrumbs" aria-label="Fil d’Ariane">
<a href="/">Accueil</a>
<?php foreach ($crumbs as [$label, $href]): ?><span class="separator" aria-hidden="true">›</span><?php if ($href): ?><a href="<?= $escapeCrumb($href) ?>"><?= $escapeCrumb($label) ?></a><?php else: ?><span aria-current="page"><?= $escapeCrumb($label) ?></span><?php endif; ?><?php endforeach; ?>
</nav>
<style>.breadcrumbs{display:flex;flex-wrap:wrap;align-items:center;gap:9px;margin:0 0 18px;color:#718096;font-size:13px}.breadcrumbs a{color:#7138c7;text-decoration:none}.breadcrumbs a:hover{text-decoration:underline}.breadcrumbs [aria-current="page"]{color:#172b4d;font-weight:600}.breadcrumbs .separator{color:#a0a8b6}</style>
<?php endif; ?>
