<?php
$title = 'Mon compte';
$active = 'Mon compte';
$role = ($_SESSION['user']['role'] ?? '') === 'gestionnaire' ? 'Espace gestionnaire' : 'Espace employé';
require __DIR__ . '/partials/navigation.php';
$escape = static fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mon compte · Papier &amp; Plume</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap');
:root{--ink:#172b4d;--muted:#718096;--purple:#7138c7;--pale:#f3effb;--line:#e8eaf0;--bg:#f7f8fc}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:14px 'DM Sans',sans-serif}a{color:inherit;text-decoration:none}
.shell{display:grid;grid-template-columns:220px 1fr;min-height:100vh}.side{background:white;border-right:1px solid var(--line);padding:26px 16px;display:flex;flex-direction:column;gap:7px}.brand{font-size:21px;font-weight:700;margin:0 8px 28px}.brand span{color:var(--purple)}.nav{padding:12px;border-radius:10px;color:#526078}.nav.active,.nav:hover{color:var(--purple);background:var(--pale)}.spacer{flex:1}.main{min-width:0;padding:24px 34px 48px}.top{display:flex;align-items:center;gap:18px;margin-bottom:24px}.search{flex:1;background:white;border:1px solid var(--line);padding:13px 16px;border-radius:14px;color:#8892a5}.profile{font-weight:600}h1{font-size:28px;margin:5px 0 8px}.sub{color:var(--muted);margin:0 0 23px}.panel{max-width:720px;background:white;border:1px solid var(--line);border-radius:16px;padding:24px}.grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}.field{display:flex;flex-direction:column;gap:7px}.field.full{grid-column:1/-1}.field label{font-weight:600}.field input{padding:12px;border:1px solid var(--line);border-radius:10px;font:inherit}.hint{font-size:12px;color:var(--muted)}button{border:0;border-radius:12px;background:var(--purple);color:#fff;padding:12px 18px;font:600 14px 'DM Sans',sans-serif;cursor:pointer;margin-top:20px}.notice{padding:13px;background:#e5f7ee;border-radius:10px;color:#176b49;margin:14px 0}.error{padding:13px;background:#ffe9ed;border-radius:10px;color:#a94452;margin:14px 0}hr{border:0;border-top:1px solid var(--line);margin:24px 0}@media(max-width:900px){.shell{grid-template-columns:1fr}.side{flex-direction:row;overflow:auto;padding:12px}.brand{margin:10px}.spacer{display:none}.main{padding:18px}}@media(max-width:600px){.grid{grid-template-columns:1fr}.field.full{grid-column:auto}.top{flex-wrap:wrap}}
</style>
</head>
<body><div class="shell">
<aside class="side">
<a class="brand" href="/">✿ Papier<span>&amp;</span>Plume</a>
<?php foreach ($nav as [$label, $href]): ?><a class="nav <?= $active === $label ? 'active' : '' ?>" href="<?= $escape($href) ?>"><?= $escape($label) ?></a><?php endforeach; ?>
<div class="spacer"></div><span class="hint"><?= $escape($role) ?></span><a class="nav" href="/logout">↗ Se déconnecter</a>
</aside>
<main class="main"><header class="top"><div class="search">⌕ &nbsp; Papier &amp; Plume</div><span class="profile"><?= $escape($_SESSION['user']['prenom'] ?? $_SESSION['user']['nom'] ?? 'Compte') ?></span></header>
<?php require __DIR__ . '/partials/breadcrumbs.php'; ?>
<h1>Mon compte</h1><p class="sub">Modifiez votre nom, votre adresse e-mail ou votre mot de passe.</p>
<?php if (!empty($emailVerified)): ?><p class="notice" role="status">Votre nouvelle adresse e-mail a été confirmée.</p><?php endif; ?>
<?php if (!empty($emailChangePending)): ?><p class="notice" role="status">Votre ancienne adresse est conservée jusqu’à la confirmation de la nouvelle adresse. <?php if (empty($verificationUrl)): ?>Un lien de confirmation a été envoyé.<?php endif; ?></p><?php if (!empty($verificationUrl)): ?><p><a class="link" href="<?= $escape($verificationUrl) ?>">Confirmer la nouvelle adresse e-mail</a></p><?php endif; ?><?php endif; ?>
<?php if (!empty($success)): ?><p class="notice">Vos informations ont été mises à jour.</p><?php endif; ?>
<?php if (!empty($error)): ?><p class="error"><?= $escape($error) ?></p><?php endif; ?>
<section class="panel"><form method="post" action="/account">
<input type="hidden" name="csrf" value="<?= $escape($csrf ?? '') ?>">
<div class="grid">
<div class="field"><label for="nom">Nom</label><input id="nom" name="nom" value="<?= $escape($account['nom'] ?? '') ?>" minlength="2" required></div>
<div class="field"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" value="<?= $escape($account['email'] ?? '') ?>" required></div>
</div><hr><h2>Changer le mot de passe</h2><p class="hint">Laissez ces champs vides si vous ne souhaitez pas le changer.</p>
<div class="grid">
<div class="field full"><label for="current_password">Mot de passe actuel</label><input id="current_password" name="current_password" type="password" autocomplete="current-password"></div>
<div class="field"><label for="new_password">Nouveau mot de passe</label><input id="new_password" name="new_password" type="password" minlength="8" autocomplete="new-password"><span class="hint">8 caractères minimum.</span></div>
<div class="field"><label for="confirm_password">Confirmer le nouveau mot de passe</label><input id="confirm_password" name="confirm_password" type="password" minlength="8" autocomplete="new-password"></div>
</div><button type="submit">Enregistrer les modifications</button>
</form></section>
</main></div><script src="/js/prevent-double-submit.js" defer></script><script src="/js/network-resilience.js" defer></script>
</body></html>
