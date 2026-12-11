<?php
$title = 'Journal des actions';
$active = 'Journal des actions';
$role = 'Espace administrateur';
$escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$actionLabels = [
    'auth.login_failed' => 'Connexion échouée',
    'auth.login_unverified' => 'Connexion refusée : adresse non vérifiée',
    'user.deleted' => 'Compte placé dans la corbeille',
    'user.permanently_deleted' => 'Compte supprimé définitivement',
    'user.restored' => 'Compte restauré',
    'user.role_assigned' => 'Rôle attribué à un compte',
];
require __DIR__ . '/../partials/navigation.php';
?>
<!doctype html>
<html lang="fr"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Journal des actions · Papier &amp; Plume</title>
<style>
body{margin:0;background:#f7f8fc;color:#172b4d;font:14px Arial,sans-serif}.shell{display:grid;grid-template-columns:220px 1fr;min-height:100vh}.side{background:#fff;border-right:1px solid #e8eaf0;padding:26px 16px;display:flex;flex-direction:column;gap:7px}.brand{font-size:21px;font-weight:700;margin:0 8px 28px}.brand span{color:#7138c7}.nav{padding:12px;border-radius:10px;color:#526078;text-decoration:none}.nav.active,.nav:hover{color:#7138c7;background:#f3effb}.spacer{flex:1}.main{padding:32px;min-width:0}h1{margin:0 0 8px}.sub,.muted{color:#718096}.panel{background:#fff;border:1px solid #e8eaf0;border-radius:16px;padding:20px;margin-top:20px}.filters{display:flex;flex-wrap:wrap;gap:12px;align-items:end}.field{display:grid;gap:6px}.field label{font-weight:700}.field select,.field input{min-width:190px;padding:10px;border:1px solid #dfe3eb;border-radius:9px;background:white;color:#172b4d}button{border:0;border-radius:9px;padding:11px 16px;background:#7138c7;color:#fff;font-weight:700;cursor:pointer}table{width:100%;border-collapse:collapse}th,td{text-align:left;padding:12px;border-bottom:1px solid #e8eaf0;vertical-align:top}th{white-space:nowrap}.details{color:#718096}.table-wrap{overflow:auto}.pagination{display:flex;flex-wrap:wrap;justify-content:center;gap:8px;margin-top:20px}.pagination a,.pagination span{padding:9px 12px;border:1px solid #e8eaf0;border-radius:8px;background:#fff;color:#172b4d;text-decoration:none}.pagination .current{background:#7138c7;color:#fff}@media(max-width:760px){.shell{grid-template-columns:1fr}.side{border-right:0;border-bottom:1px solid #e8eaf0}.main{padding:18px}}
</style></head><body><div class="shell">
<aside class="side"><a class="brand" href="/admin">Papier<span>&amp;</span>Plume</a>
<?php foreach ($nav as [$label, $href]): ?><a class="nav <?= $active === $label ? 'active' : '' ?>" href="<?= $escape($href) ?>"><?= $escape($label) ?></a><?php endforeach; ?>
<div class="spacer"></div><span class="muted"><?= $escape($role) ?></span><a class="nav" href="/logout">↗ Se déconnecter</a></aside>
<main class="main"><h1>Journal des actions</h1><p class="sub">Connexions refusées et opérations sensibles sur les comptes.</p>
<section class="panel"><form class="filters" method="get" action="/admin/journal">
<div class="field"><label for="action">Action</label><select id="action" name="action"><option value="">Toutes les actions</option><?php foreach ($actionLabels as $value => $label): ?><option value="<?= $escape($value) ?>" <?= ($filters['action'] ?? '') === $value ? 'selected' : '' ?>><?= $escape($label) ?></option><?php endforeach; ?></select></div>
<div class="field"><label for="user">Utilisateur</label><select id="user" name="user"><option value="">Tous les utilisateurs</option><?php foreach ($actors as $actor): ?><?php if ($actor['actor_id'] !== null): ?><option value="<?= (int) $actor['actor_id'] ?>" <?= (int) ($filters['user'] ?? 0) === (int) $actor['actor_id'] ? 'selected' : '' ?>><?= $escape($actor['actor_name']) ?></option><?php endif; ?><?php endforeach; ?></select></div>
<div class="field"><label for="date">Date</label><input id="date" name="date" type="date" value="<?= $escape($filters['date'] ?? '') ?>"></div>
<button type="submit">Filtrer</button><a class="muted" href="/admin/journal">Effacer</a></form></section>
<section class="panel"><p class="muted"><?= (int) ($resultCount ?? 0) ?> résultat(s)</p>
<?php if (empty($entries)): ?><p class="muted">Aucune action ne correspond à ces filtres.</p><?php else: ?><div class="table-wrap"><table><thead><tr><th>Date et heure</th><th>Action</th><th>Utilisateur</th><th>Élément concerné</th><th>Détail</th></tr></thead><tbody>
<?php foreach ($entries as $entry): ?><tr><td><?= $escape($entry['created_at']) ?></td><td><?= $escape($actionLabels[$entry['action']] ?? $entry['action']) ?></td><td><?= $escape($entry['actor_name']) ?></td><td><?php if ($entry['target_type']): ?><?= $escape(ucfirst($entry['target_type'])) ?><?= $entry['target_id'] ? ' #' . (int) $entry['target_id'] : '' ?><?= $entry['target_name'] ? ' · ' . $escape($entry['target_name']) : '' ?><?php else: ?>—<?php endif; ?></td><td class="details"><?= $escape($entry['details']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<?php require __DIR__ . '/../partials/pagination.php'; ?></section></main></div></body></html>
