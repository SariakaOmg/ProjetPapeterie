
<?php $isAdminView = $isAdminView ?? false; $isManagerView = $isManagerView ?? false; $canManageOrder = $canManageOrder ?? false; $statusHistory = $statusHistory ?? []; $title='Détail de la commande'; $active = $isAdminView ? 'Vue d’ensemble' : ($isManagerView ? 'Commandes' : 'Mes commandes'); $role = $isAdminView ? 'Espace administrateur' : ($isManagerView ? 'Espace gestionnaire' : 'Espace employé'); $nav = $isAdminView ? [['Vue d’ensemble','/admin'],['Équipe','/admin/employees']] : [['Accueil','/'],['Catégories','/collections'],['Promotions','/promotions'],['Meilleures ventes','/best-sellers'],['Nouveautés','/new-arrivals'],['Mes commandes','/orders'],['À propos','/about']]; $title = $title ?? 'Papier & Plume';
$active = $active ?? '';
$role = $role ?? 'Espace client';
?>
<?php require __DIR__ . '/../partials/navigation.php'; ?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($title) ?> · Papier &amp; Plume</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;1,600&display=swap');
:root {
    --ink:#172b4d;
    --muted:#718096;
    --purple:#7138c7;
    --pale:#f3effb;
    --line:#e8eaf0;
    --paper:#fff;
    --bg:#f7f8fc;
    --teal:#dff5f4;
    --pink:#fff0f4
}
* {
    box-sizing:border-box
}
body {
    margin:0;
    background:var(--bg);
    color:var(--ink);
    font:14px 'DM Sans',sans-serif
}
a {
    color:inherit;
    text-decoration:none
}
button,.button {
    border:0;
    border-radius:12px;
    background:var(--purple);
    color:white;
    padding:12px 18px;
    font:600 14px 'DM Sans',sans-serif;
    cursor:pointer;
    display:inline-block
}
.button.light {
    background:var(--pale);
    color:var(--purple)
}
.button.outline {
    background:white;
    color:var(--ink);
    border:1px solid var(--line)
}
.shell {
    display:grid;
    grid-template-columns:220px 1fr;
    min-height:100vh
}
.side {
    background:white;
    border-right:1px solid var(--line);
    padding:26px 16px;
    display:flex;
    flex-direction:column;
    gap:7px
}
.brand {
    font-size:21px;
    font-weight:700;
    color:var(--ink);
    margin:0 8px 28px
}
.brand span {
    color:var(--purple)
}
.nav {
    padding:12px;
    border-radius:10px;
    color:#526078
}
.nav.active,.nav:hover {
    color:var(--purple);
    background:var(--pale)
}
.side .spacer {
    flex:1
}
.main {
    min-width:0;
    padding:24px 34px 48px
}
.top {
    display:flex;
    align-items:center;
    gap:18px;
    margin-bottom:24px
}
.search {
    flex:1;
    background:white;
    border:1px solid var(--line);
    padding:13px 16px;
    border-radius:14px;
    color:#8892a5
}
.profile {
    font-weight:600
}
.welcome {
    font-size:13px;
    color:var(--muted)
}
h1 {
    font-size:28px;
    margin:5px 0 8px
}
h2 {
    font-size:19px;
    margin:0 0 16px
}
.sub {
    color:var(--muted);
    margin:0 0 23px
}
.hero {
    min-height:220px;
    border-radius:20px;
    padding:34px;
    background:linear-gradient(110deg,#dff4f2,#f5e9fb 56%,#fff3df);
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-bottom:24px;
    overflow:hidden
}
.hero h1 {
    font-size:38px;
    max-width:410px
}
.script {
    font:italic 27px 'Playfair Display',serif;
    color:var(--purple)
}
.hero-art {
    font-size:74px;
    letter-spacing:8px
}
.chips {
    display:flex;
    gap:10px;
    overflow:auto;
    margin:18px 0 26px
}
.chip {
    background:white;
    border:1px solid var(--line);
    border-radius:24px;
    padding:11px 16px;
    white-space:nowrap
}
.section {
    margin:25px 0
}
.section-head {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:14px
}
.section-head h2 {
    margin:0
}
.link {
    color:var(--purple);
    font-weight:700
}
.grid {
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:14px
}
.card,.panel {
    background:white;
    border:1px solid var(--line);
    border-radius:16px;
    padding:14px
}
.product-art {
    height:140px;
    display:grid;
    place-items:center;
    border-radius:12px;
    background:#f3f1f8;
    font-size:58px;
    margin-bottom:12px
}
.product-name {
    font-weight:700
}
.muted {
    color:var(--muted);
    font-size:12px
}
.price {
    font-weight:700;
    margin-top:8px
}
.old {
    color:#9aa3b2;
    text-decoration:line-through;
    font-size:12px;
    margin-left:6px
}
.badge {
    display:inline-block;
    padding:5px 9px;
    border-radius:20px;
    background:#f1e8ff;
    color:#7040bf;
    font-size:11px;
    font-weight:700
}
.toolbar {
    display:flex;
    gap:10px;
    align-items:center;
    margin:18px 0
}
.toolbar input,.toolbar select {
    padding:12px;
    border:1px solid var(--line);
    border-radius:10px;
    background:white
}
table {
    width:100%;
    border-collapse:collapse;
    background:white;
    border-radius:15px;
    overflow:hidden
}
th,td {
    text-align:left;
    padding:14px;
    border-bottom:1px solid var(--line)
}
th {
    font-size:12px;
    color:var(--muted);
    font-weight:600;
    background:#fbfbfd
}
.status {
    color:#19855b;
    background:#e5f7ee;
    padding:5px 9px;
    border-radius:16px;
    font-size:11px
}
.status.warn {
    color:#a66a09;
    background:#fff4db
}
.status.off {
    color:#a94452;
    background:#ffe9ed
}
.form-grid {
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:14px
}
.field {
    display:flex;
    flex-direction:column;
    gap:7px
}
.field.full {
    grid-column:1/-1
}
.field label {
    font-weight:600
}
.field input,.field textarea,.field select {
    padding:12px;
    border:1px solid var(--line);
    border-radius:10px;
    font:inherit
}
.field textarea {
    min-height:90px
}
.actions {
    display:flex;
    gap:10px;
    margin-top:18px
}
.stats {
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:14px
}
.stat strong {
    display:block;
    font-size:25px;
    margin-top:8px
}
.detail {
    display:grid;
    grid-template-columns: minmax(250px, .9fr) 1.1fr;
    gap:24px
}
.detail-art {
    min-height:340px;
    display:grid;
    place-items:center;
    background:#f4eff9;
    border-radius:18px;
    font-size:120px
}
.auth {
    min-height:100vh;
    display:grid;
    grid-template-columns:1fr 1fr;
    background:white
}
.auth-aside {
    background:linear-gradient(145deg,#dff5f4,#eee5fa 70%,#fff0d8);
    padding:7vw;
    display:flex;
    flex-direction:column;
    justify-content:center
}
.auth-form {
    max-width:430px;
    margin:auto;
    padding:30px
}
.auth-form .field {
    margin:14px 0
}
.footer {
    color:var(--muted);
    font-size:12px;
    margin-top:34px
}
.notice {
    padding:13px;
    background:#fff6dc;
    border-radius:10px;
    color:#78591b;
    margin:14px 0
}
@media(max-width:900px) {
    .shell {
    grid-template-columns:1fr
}
.side {
    flex-direction:row;
    overflow:auto;
    padding:12px
}
.brand {
    margin:10px
}
.side .spacer {
    display:none
}
.main {
    padding:18px
}
.grid {
    grid-template-columns:repeat(2,1fr)
}
.stats {
    grid-template-columns:repeat(2,1fr)
}
.hero-art {
    display:none
}
}
@media(max-width:600px) {
    .auth {
    grid-template-columns:1fr
}
.auth-aside {
    display:none
}
.form-grid,.detail {
    grid-template-columns:1fr
}
.top {
    flex-wrap:wrap
}
.grid {
    grid-template-columns:1fr 1fr
}
}
</style>
</head>
<body>
<div class="shell">
<aside class="side">
<a class="brand" href="/">✿ Papier<span>&amp;</span>Plume</a>
<?php foreach ($nav as [$label, $href]): ?>
<a class="nav <?= $active === $label ? 'active' : '' ?>" href="<?= htmlspecialchars($href) ?>">
<?= htmlspecialchars($label) ?>
</a>
<?php endforeach; ?>
<div class="spacer"></div>
<span class="muted"><?= htmlspecialchars($role) ?></span>
<a class="nav" href="/logout" style="color:#fff;background:linear-gradient(120deg,#64748b,#475569);font-weight:700;box-shadow:0 6px 16px rgba(71,85,105,.18)">↗ Se déconnecter</a>
</aside>
<main class="main">
<header class="top">
<div class="search">⌕ &nbsp; Rechercher un produit, une référence…</div>
<span class="profile"><?= htmlspecialchars($_SESSION['user']['prenom'] ?? $_SESSION['user']['nom'] ?? 'Compte', ENT_QUOTES, 'UTF-8') ?></span>
</header>
<section class="view-content">
<?php require __DIR__ . '/../partials/breadcrumbs.php'; ?>
<a class="muted" href="<?= htmlspecialchars($backUrl ?? '/orders/listeCommandes', ENT_QUOTES, 'UTF-8') ?>">← Retour</a>
<h1>Commande n° <?= (int) $order['idOrder'] ?></h1>
<p class="sub">Client : <?= htmlspecialchars($order['customer'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($order['date'], ENT_QUOTES, 'UTF-8') ?></p>
<?php if (isset($_GET['status_updated'])): ?><p class="notice">Le statut de la commande a été mis à jour.</p><?php endif; ?>
<?php if (isset($_GET['status_unchanged'])): ?><p class="notice">La commande avait déjà ce statut.</p><?php endif; ?>
<?php if (isset($_GET['updated'])): ?><p class="notice">La commande a été mise à jour et son total recalculé.</p><?php endif; ?>
<section class="panel">
<div class="section-head"><h2>Articles commandés</h2><span class="status"><?= htmlspecialchars($order['statut'], ENT_QUOTES, 'UTF-8') ?></span></div>
<?php if (!$isAdminView && !$isManagerView && !in_array($order['statut'], ['annulée', 'livrée'], true) && OrderModel::allowedNextStatuses($order['statut'], 'employe')): ?><form method="post" action="/orders/detail/<?= (int) $order['idOrder'] ?>/status" class="toolbar">
<label for="order-status">Modifier le statut</label>
<select id="order-status" name="status" required>
<?php foreach (array_merge([$order['statut']], OrderModel::allowedNextStatuses($order['statut'], 'employe')) as $status): ?>
<option value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" <?= $status === $order['statut'] ? 'selected' : '' ?>><?= htmlspecialchars(ucfirst($status), ENT_QUOTES, 'UTF-8') ?></option>
<?php endforeach; ?>
</select>
<button class="button" type="submit">Enregistrer le statut</button>
</form><?php endif; ?>
<?php if ($isManagerView && OrderModel::canTransition($order['statut'], 'annulée', 'gestionnaire')): ?><form method="post" action="/manager/orders/<?= (int) $order['idOrder'] ?>/cancel" class="toolbar" onsubmit="return confirm('Confirmer l’annulation de cette commande ?')"><button class="button" type="submit" style="background:#b33c55">Annuler la commande</button></form><?php endif; ?>
<table>
<thead><tr><th>Produit</th><th>Quantité</th><th>Prix unitaire</th><th>Remise</th><th>Sous-total</th><th>Actions</th></tr></thead>
<tbody>
<?php $total = (float) ($total ?? 0); ?>
<?php foreach (($lines ?? []) as $line): ?>
<?php $lineTotal = (float) $line['prix'] * (int) $line['qte'] - (float) $line['remise']; ?>
<tr>
<td><?= htmlspecialchars($line['produit'], ENT_QUOTES, 'UTF-8') ?></td>
<td><?php if ($canManageOrder): ?><form method="post" action="/orders/lines/<?= (int) $line['idOrder_lines'] ?>" style="display:flex;gap:6px;align-items:center"><input type="number" name="qte" min="1" value="<?= (int) $line['qte'] ?>" required style="width:75px;padding:8px;border:1px solid var(--line);border-radius:8px"><button type="submit" class="button light">Modifier</button></form><?php else: ?><?= (int) $line['qte'] ?><?php endif; ?></td>
<td><?= number_format((float) $line['prix'], 0, ',', ' ') ?> Ar</td>
<td><?= number_format((float) $line['remise'], 0, ',', ' ') ?> Ar</td>
<td><?= number_format(max(0, $lineTotal), 0, ',', ' ') ?> Ar</td>
<td><?php if ($canManageOrder): ?><form method="post" action="/orders/lines/<?= (int) $line['idOrder_lines'] ?>/delete" onsubmit="return confirm('Retirer cette ligne ?')"><button type="submit" class="button outline">Retirer</button></form><?php endif; ?></td>
</tr>
<?php endforeach; ?>
<?php if (empty($lines)): ?><tr><td colspan="6" class="muted">Cette commande ne contient encore aucun article.</td></tr><?php endif; ?>
</tbody>
</table>
<?php require __DIR__ . '/../partials/pagination.php'; ?>
<div class="section-head" style="margin-top:18px"><strong>Total</strong><strong><?= number_format($total, 0, ',', ' ') ?> Ar</strong></div>
<?php if ($canManageOrder): ?>
<hr style="border:0;border-top:1px solid var(--line);margin:20px 0">
<h2>Ajouter un article</h2>
<form method="post" action="/orders/add-line" class="toolbar">
<input type="hidden" name="idOrder" value="<?= (int) $order['idOrder'] ?>">
<select name="idProduct" required><option value="">Choisir un produit</option><?php foreach (($products ?? []) as $product): ?><option value="<?= (int) $product['idProduct'] ?>"><?= htmlspecialchars($product['produit'], ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select>
<input type="number" name="qte" min="1" value="1" required style="width:90px;padding:12px;border:1px solid var(--line);border-radius:10px">
<button class="button" type="submit">Ajouter</button>
</form>
<?php endif; ?>
</section>
<section class="panel" style="margin-top:18px">
<div class="section-head"><h2>Historique des changements de statut</h2></div>
<?php if (empty($statusHistory)): ?>
<p class="muted">Aucun changement de statut enregistré pour cette commande.</p>
<?php else: ?>
<table><thead><tr><th>Date</th><th>Ancien statut</th><th>Nouveau statut</th><th>Modifié par</th></tr></thead><tbody>
<?php foreach ($statusHistory as $change): ?>
<tr><td><?= htmlspecialchars($change['changed_at'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($change['from_status'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($change['to_status'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars($change['actor_name'] . ' (' . ucfirst($change['actor_role']) . ')', ENT_QUOTES, 'UTF-8') ?></td></tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
</section>
</section>
<footer class="footer">
Papier &amp; Plume · Écrire, créer, rêver. &nbsp;
<a href="/about">À propos</a>
</footer>
</main>
</div>
<script src="/js/prevent-double-submit.js" defer></script>
</body>
</html>
