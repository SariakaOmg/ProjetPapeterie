<?php $escape = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Page introuvable · Papier &amp; Plume</title>
<style>
body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f7f8fc;color:#172b4d;font:16px Arial,sans-serif;padding:20px;box-sizing:border-box}.card{width:min(100%,560px);padding:44px 36px;text-align:center;background:#fff;border:1px solid #e8eaf0;border-radius:20px;box-shadow:0 16px 45px rgba(23,43,77,.08)}.code{font-size:76px;font-weight:800;line-height:1;color:#7138c7;margin:0}h1{font-size:27px;margin:18px 0 10px}p{color:#718096;line-height:1.6;margin:0 0 26px}.actions{display:flex;justify-content:center;gap:12px;flex-wrap:wrap}a,button{border:0;border-radius:10px;padding:13px 18px;font-size:15px;font-weight:700;text-decoration:none;cursor:pointer}.primary{background:#7138c7;color:#fff}.secondary{background:#f3effb;color:#7138c7}
</style>
</head>
<body><main class="card">
<p class="code">404</p>
<h1>Page introuvable</h1>
<p><?= $escape($message ?? 'La page demandée est introuvable. Elle a peut-être été déplacée ou supprimée.') ?></p>
<div class="actions"><button class="secondary" type="button" onclick="history.length > 1 ? history.back() : location.assign('/')">Retour</button><a class="primary" href="/">Accueil</a></div>
</main></body>
</html>
