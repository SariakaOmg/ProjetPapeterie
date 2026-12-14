<?php
$title = 'Préférences';
$active = 'Préférences';
$role = 'Espace personnel';
require __DIR__ . '/partials/navigation.php';
$escape = static fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="<?= $escape(Translator::language()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $escape(Translator::translate('Préférences')) ?> · Papier &amp; Plume</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap');
:root{--ink:#172b4d;--muted:#718096;--purple:#7138c7;--pale:#f3effb;--line:#e8eaf0;--bg:#f7f8fc}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:14px 'DM Sans',sans-serif}a{color:inherit;text-decoration:none}
.shell{display:grid;grid-template-columns:220px 1fr;min-height:100vh}.side{background:white;border-right:1px solid var(--line);padding:26px 16px;display:flex;flex-direction:column;gap:7px}.brand{font-size:21px;font-weight:700;margin:0 8px 28px}.brand span{color:var(--purple)}.nav{padding:12px;border-radius:10px;color:#526078}.nav.active,.nav:hover{color:var(--purple);background:var(--pale)}.spacer{flex:1}.main{min-width:0;padding:24px 34px 48px}.top{display:flex;align-items:center;gap:18px;margin-bottom:24px}.profile{font-weight:600}h1{font-size:28px;margin:5px 0 8px}.sub{color:var(--muted);margin:0 0 23px}.panel{max-width:720px;background:white;border:1px solid var(--line);border-radius:16px;padding:24px}.field{display:flex;flex-direction:column;gap:7px;margin:16px 0}.field label{font-weight:600}.field select{padding:12px;border:1px solid var(--line);border-radius:10px;font:inherit}.checkbox{display:flex;align-items:center;gap:10px;margin:16px 0}.hint{font-size:12px;color:var(--muted)}button{border:0;border-radius:12px;background:var(--purple);color:#fff;padding:12px 18px;font:600 14px 'DM Sans',sans-serif;cursor:pointer;margin-top:12px}.notice{padding:13px;background:#e5f7ee;border-radius:10px;color:#176b49;margin:14px 0}@media(max-width:900px){.shell{grid-template-columns:1fr}.side{flex-direction:row;overflow:auto;padding:12px}.brand{margin:10px}.spacer{display:none}.main{padding:18px}}
</style>
</head>
<body><div class="shell">
<aside class="side">
<a class="brand" href="/">✿ Papier<span>&amp;</span>Plume</a>
<?php foreach ($nav as [$label, $href]): ?><a class="nav <?= $active === $label ? 'active' : '' ?>" href="<?= $escape($href) ?>"><?= $escape($label) ?></a><?php endforeach; ?>
<div class="spacer"></div><span class="hint"><?= $escape($role) ?></span><a class="nav" href="/logout"><?= $escape(Translator::translate('Se déconnecter')) ?></a>
</aside>
<main class="main"><header class="top"><span class="profile"><?= $escape($_SESSION['user']['prenom'] ?? $_SESSION['user']['nom'] ?? 'Compte') ?></span></header>
<h1><?= $escape(Translator::translate('Préférences')) ?></h1>
<p class="sub">Ces choix sont enregistrés sur le serveur et restent disponibles après déconnexion ou changement de navigateur.</p>
<?php if (!empty($success)): ?><p class="notice" role="status">Vos préférences ont été enregistrées.</p><?php endif; ?>
<section class="panel"><form method="post" action="/preferences">
<input type="hidden" name="csrf" value="<?= $escape($csrf ?? '') ?>">
<div class="field"><label for="language">Langue des libellés principaux</label>
<select id="language" name="language">
<option value="fr" <?= ($preferences['language'] ?? 'fr') === 'fr' ? 'selected' : '' ?>>Français</option>
<option value="en" <?= ($preferences['language'] ?? 'fr') === 'en' ? 'selected' : '' ?>>English</option>
</select><span class="hint">FR / EN pour la navigation et les pages principales.</span></div>
<label class="checkbox"><input type="checkbox" name="notifications" value="1" <?= !empty($preferences['notifications']) ? 'checked' : '' ?>> Activer les notifications (alertes de stock et de retard)</label>
<button type="submit">Enregistrer les préférences</button>
</form></section>
</main></div>
<script src="/js/prevent-double-submit.js" defer></script>
<script src="/js/network-resilience.js" defer></script>
</body></html>
