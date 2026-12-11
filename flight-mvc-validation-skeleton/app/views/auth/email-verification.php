<?php $escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<!doctype html><html lang="fr"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Vérification e-mail · Papier &amp; Plume</title>
<style>body{margin:0;background:#f7f8fc;color:#172b4d;font:15px Arial,sans-serif;min-height:100vh;display:grid;place-items:center;padding:20px}.card{width:min(100%,440px);background:#fff;border:1px solid #e8eaf0;border-radius:18px;padding:32px;box-sizing:border-box}h1{font-size:25px;margin:0 0 10px}p{line-height:1.55;color:#718096}.message{padding:12px;border-radius:10px;background:#eaf7f0;color:#246b45;line-height:1.5}.error{padding:12px;border-radius:10px;background:#fff0f0;color:#9e3434;line-height:1.5}.link{display:inline-block;margin:18px 8px 0 0;padding:12px 16px;background:#7138c7;color:#fff;border-radius:10px;text-decoration:none;font-weight:700}</style>
</head><body><main class="card">
<?php require __DIR__ . '/../partials/breadcrumbs.php'; ?>
<h1>Vérification de l’adresse e-mail</h1>
<?php if (!empty($success)): ?><p class="message" role="status">Votre adresse e-mail est confirmée.<?php if (!empty($accountChange)): ?> La nouvelle adresse remplace maintenant l’ancienne.<?php endif; ?></p><?php else: ?><p class="error" role="alert"><?= $escape($error ?? 'La vérification n’a pas abouti.') ?></p><?php endif; ?>
<a class="link" href="/login">Connexion</a><a class="link" href="/">Accueil</a>
</main></body></html>
