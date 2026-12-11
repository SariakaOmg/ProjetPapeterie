<?php $escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mot de passe oublié · Papier & Plume</title>
<style>
body{margin:0;background:#f7f8fc;color:#172b4d;font:15px Arial,sans-serif;min-height:100vh;display:grid;place-items:center;padding:20px}.card{width:min(100%,430px);background:#fff;border:1px solid #e8eaf0;border-radius:18px;padding:32px;box-sizing:border-box}h1{font-size:25px;margin:0 0 10px}p{line-height:1.55;color:#718096}.field{margin:22px 0}.field label{display:block;font-weight:700;margin-bottom:8px}.field input{width:100%;box-sizing:border-box;padding:13px;border:1px solid #dfe3eb;border-radius:10px;font-size:15px}button{width:100%;background:#7138c7;color:white;border:0;border-radius:10px;padding:14px;font-weight:700;font-size:15px;cursor:pointer}.message{padding:12px;border-radius:10px;background:#eaf7f0;color:#246b45;line-height:1.5}.reset-link{display:block;overflow-wrap:anywhere;margin-top:10px;color:#7138c7;font-weight:700}.back{display:block;margin-top:20px;color:#7138c7;text-decoration:none;font-weight:700}
</style>
</head>
<body><main class="card">
<?php require __DIR__ . '/../partials/breadcrumbs.php'; ?>
<h1>Mot de passe oublié ?</h1>
<p>Indiquez l’adresse e-mail associée à votre compte. Nous vous enverrons un lien pour choisir un nouveau mot de passe.</p>
<?php if (!empty($success)): ?><p class="message" role="status"><?= $escape($success) ?></p><?php endif; ?>
<?php if (!empty($resetUrl)): ?><a class="reset-link" href="<?= $escape($resetUrl) ?>">Ouvrir le formulaire de réinitialisation</a><?php endif; ?>
<form method="post" action="/forgot-password">
<input type="hidden" name="csrf" value="<?= $escape($csrf ?? '') ?>">
<div class="field"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" value="<?= $escape($email ?? '') ?>" required autocomplete="email"></div>
<button type="submit">Envoyer le lien</button>
</form>
<a class="back" href="/login">← Retour à la connexion</a>
</main><script src="/js/prevent-double-submit.js" defer></script>
</body></html>
