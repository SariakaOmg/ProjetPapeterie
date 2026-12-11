<?php
$title = 'Corbeille';
$active = 'Corbeille';
$role = 'Espace administrateur';
if (empty($_SESSION['admin_trash_csrf'])) $_SESSION['admin_trash_csrf'] = bin2hex(random_bytes(32));
$csrf = $_SESSION['admin_trash_csrf'];
$escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
require __DIR__ . '/../partials/navigation.php';
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Corbeille · Papier &amp; Plume</title>
<style>
body{margin:0;background:#f7f8fc;color:#172b4d;font:14px 'DM Sans',Arial,sans-serif}.shell{display:grid;grid-template-columns:220px 1fr;min-height:100vh}.side{background:#fff;border-right:1px solid #e8eaf0;padding:26px 16px;display:flex;flex-direction:column;gap:7px}.brand{font-size:21px;font-weight:700;margin:0 8px 28px}.brand span{color:#7138c7}.nav{padding:12px;border-radius:10px;color:#526078;text-decoration:none}.nav.active,.nav:hover{color:#7138c7;background:#f3effb}.spacer{flex:1}.main{padding:32px;min-width:0}h1{margin:0 0 8px}.sub,.muted{color:#718096}.panel{background:#fff;border:1px solid #e8eaf0;border-radius:16px;padding:20px;margin-top:20px}.notice{background:#eaf7f0;color:#246b45;padding:12px;border-radius:10px;margin:14px 0}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:12px;border-bottom:1px solid #e8eaf0;vertical-align:middle}button{border:0;border-radius:9px;padding:9px 12px;cursor:pointer;font-weight:700}.restore{background:#f3effb;color:#7138c7}.delete{background:#fff0f0;color:#a12f45}.actions{display:flex;gap:8px}.actions form{margin:0}@media(max-width:760px){.shell{grid-template-columns:1fr}.side{border-right:0;border-bottom:1px solid #e8eaf0}.main{padding:18px}.panel{overflow:auto}}
</style>
</head>
<body><div class="shell">
<aside class="side">
<a class="brand" href="/admin">Papier<span>&amp;</span>Plume</a>
<?php foreach ($nav as [$label, $href]): ?><a class="nav <?= $active === $label ? 'active' : '' ?>" href="<?= $escape($href) ?>"><?= $escape($label) ?></a><?php endforeach; ?>
<div class="spacer"></div><span class="muted"><?= $escape($role) ?></span><a class="nav" href="/logout">↗ Se déconnecter</a>
</aside>
<main class="main">
<h1>Corbeille</h1>
<p class="sub">Les comptes du personnel y restent 30 jours avant leur suppression automatique.</p>
<?php if (!empty($restored)): ?><p class="notice" role="status">Le compte a été restauré.</p><?php endif; ?>
<?php if (!empty($deleted)): ?><p class="notice" role="status">Le compte a été supprimé définitivement.</p><?php endif; ?>
<section class="panel">
<?php if (empty($items)): ?>
<p class="muted">La corbeille est vide.</p>
<?php else: ?>
<table><thead><tr><th>Compte</th><th>E-mail</th><th>Rôle</th><th>Supprimé le</th><th>Suppression automatique</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($items as $item): ?>
<tr>
<td><?= $escape(trim(($item['prenom'] ?? '') . ' ' . ($item['nom'] ?? ''))) ?></td>
<td><?= $escape($item['email'] ?? '') ?></td>
<td><?= $escape(ucfirst((string) $item['role'])) ?></td>
<td><?= $escape($item['deleted_at']) ?></td>
<td><?= $escape($item['expires_at']) ?></td>
<td><div class="actions">
<form method="post" action="/admin/trash/restore"><input type="hidden" name="csrf" value="<?= $escape($csrf) ?>"><input type="hidden" name="employee_id" value="<?= (int) $item['id'] ?>"><button class="restore" type="submit">Restaurer</button></form>
<form method="post" action="/admin/trash/delete" onsubmit="return confirm('Supprimer définitivement ce compte ? Cette action est irréversible.')"><input type="hidden" name="csrf" value="<?= $escape($csrf) ?>"><input type="hidden" name="employee_id" value="<?= (int) $item['id'] ?>"><input type="hidden" name="confirm" value="1"><button class="delete" type="submit">Supprimer</button></form>
</div></td>
</tr>
<?php endforeach; ?>
</tbody></table>
<?php endif; ?>
</section>
</main></div><script src="/js/prevent-double-submit.js" defer></script>
</body></html>
