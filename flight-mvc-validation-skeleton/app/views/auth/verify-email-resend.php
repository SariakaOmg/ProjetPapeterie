<?php $escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<!doctype html><html lang="fr"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Renvoyer le lien · Papier &amp; Plume</title>
<style>body{margin:0;background:#f7f8fc;color:#172b4d;font:15px Arial,sans-serif;min-height:100vh;display:grid;place-items:center;padding:20px}.card{width:min(100%,440px);background:#fff;border:1px solid #e8eaf0;border-radius:18px;padding:32px;box-sizing:border-box}h1{font-size:25px;margin:0 0 10px}p{line-height:1.55;color:#718096}.field{margin:22px 0}.field label{display:block;font-weight:700;margin-bottom:8px}.field input{width:100%;box-sizing:border-box;padding:13px;border:1px solid #dfe3eb;border-radius:10px;font-size:15px}button{width:100%;background:#7138c7;color:white;border:0;border-radius:10px;padding:14px;font-weight:700;font-size:15px;cursor:pointer}.message{padding:12px;border-radius:10px;background:#eaf7f0;color:#246b45;line-height:1.5}.link{display:block;overflow-wrap:anywhere;margin-top:10px;color:#7138c7;font-weight:700}.back{display:block;margin-top:20px;color:#7138c7;text-decoration:none;font-weight:700}</style>
</head><body><main class="card">
<?php require __DIR__ . '/../partials/breadcrumbs.php'; ?>
<h1>Renvoyer le lien de vérification</h1>
<p>Saisissez l’adresse à confirmer. Si un compte attend cette vérification, un nouveau lien sera préparé.</p>
<?php if (!empty($submitted)): ?><p class="message" role="status">Si cette adresse est en attente de vérification, un lien lui a été envoyé ou préparé.</p><?php endif; ?>
<?php if (!empty($verificationUrl)): ?><a class="link" href="<?= $escape($verificationUrl) ?>">Confirmer mon adresse e-mail</a><?php endif; ?>
<form method="post" action="/verify-email/resend">
<input type="hidden" name="csrf" value="<?= $escape($csrf ?? '') ?>">
<div class="field"><label for="email">Adresse e-mail</label><input id="email" name="email" type="email" value="<?= $escape($email ?? '') ?>" required autocomplete="email"></div>
<button type="submit">Renvoyer le lien</button>
</form><a class="back" href="/login">← Retour à la connexion</a>
<script src="/js/prevent-double-submit.js" defer></script>
</main></body></html>
