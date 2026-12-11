<?php $escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Nouveau mot de passe · Papier & Plume</title>
<style>
body{margin:0;background:#f7f8fc;color:#172b4d;font:15px Arial,sans-serif;min-height:100vh;display:grid;place-items:center;padding:20px}.card{width:min(100%,430px);background:#fff;border:1px solid #e8eaf0;border-radius:18px;padding:32px;box-sizing:border-box}h1{font-size:25px;margin:0 0 10px}p{line-height:1.55;color:#718096}.field{margin:20px 0}.field label{display:block;font-weight:700;margin-bottom:8px}.field input{width:100%;box-sizing:border-box;padding:13px;border:1px solid #dfe3eb;border-radius:10px;font-size:15px}button{width:100%;background:#7138c7;color:white;border:0;border-radius:10px;padding:14px;font-weight:700;font-size:15px;cursor:pointer}.error{padding:12px;border-radius:10px;background:#fff0f0;color:#9e3434;line-height:1.5}.back{display:block;margin-top:20px;color:#7138c7;text-decoration:none;font-weight:700}
</style>
</head>
<body><main class="card">
<?php require __DIR__ . '/../partials/breadcrumbs.php'; ?>
<h1>Créer un nouveau mot de passe</h1>
<p>Choisissez un mot de passe d’au moins 8 caractères.</p>
<?php if (!empty($error)): ?><p class="error" role="alert"><?= $escape($error) ?></p><?php endif; ?>
<?php if (!empty($token)): ?>
<form method="post" action="/reset-password">
<input type="hidden" name="csrf" value="<?= $escape($csrf ?? '') ?>"><input type="hidden" name="token" value="<?= $escape($token) ?>">
<div class="field"><label for="password">Nouveau mot de passe</label><input id="password" name="password" type="password" minlength="8" required autocomplete="new-password"></div>
<div class="field"><label for="confirm_password">Confirmer le mot de passe</label><input id="confirm_password" name="confirm_password" type="password" minlength="8" required autocomplete="new-password"></div>
<button type="submit">Enregistrer le nouveau mot de passe</button>
</form>
<?php endif; ?>
<a class="back" href="/login">← Retour à la connexion</a>
</main><script src="/js/prevent-double-submit.js" defer></script>
</body></html>
