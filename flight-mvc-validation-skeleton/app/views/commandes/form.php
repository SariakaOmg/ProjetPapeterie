<?php $title='Commande (web)'; $active='Commandes'; $role='Espace employé'; $nav=[['Accueil','/'],['Mes commandes','/orders/listeCommandes'],['Nouvelle commande API','/commandes/nouveau']]; ?>
<?php require __DIR__ . '/../partials/navigation.php'; ?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($title) ?> · Papier &amp; Plume</title>
<style>
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap');
:root{--ink:#172b4d;--muted:#718096;--purple:#7138c7;--pale:#f3effb;--line:#e8eaf0;--bg:#f7f8fc;--danger:#c0392b}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font:14px 'DM Sans',sans-serif}
.shell{display:grid;grid-template-columns:220px 1fr;min-height:100vh}
.side{background:#fff;border-right:1px solid var(--line);padding:26px 16px;display:flex;flex-direction:column;gap:7px}
.brand{font-size:21px;font-weight:700;margin:0 8px 28px}.brand span{color:var(--purple)}
.nav{padding:12px;border-radius:10px;color:#526078;text-decoration:none}.nav.active,.nav:hover{color:var(--purple);background:var(--pale)}
.spacer{flex:1}.main{padding:24px 34px 48px}.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:24px;max-width:640px}
h1{font-size:28px;margin:5px 0 8px}.sub{color:var(--muted);margin:0 0 20px}
label{display:block;font-weight:600;margin:14px 0 6px}
input,select{width:100%;padding:12px 14px;border:1px solid var(--line);border-radius:10px;font:14px 'DM Sans',sans-serif}
button{margin-top:18px;border:0;border-radius:12px;background:var(--purple);color:#fff;padding:12px 18px;font:600 14px 'DM Sans',sans-serif;cursor:pointer}
.alert{padding:12px 14px;border-radius:10px;margin-bottom:14px}.alert.error{background:#fdecea;color:var(--danger);border:1px solid #f5c6c2}.alert.ok{background:#edf9f0;color:#1e7e45;border:1px solid #cce8d5}
.field-error{color:var(--danger);font-size:12px;margin-top:4px}
.note{margin-top:18px;color:var(--muted);font-size:13px}
</style>
</head>
<body>
<div class="shell">
  <aside class="side">
    <p class="brand"><span>Papier &amp;</span> Plume</p>
    <?php foreach ($nav as $item): ?>
      <a class="nav <?= ($active ?? '') === $item[0] ? 'active' : '' ?>" href="<?= htmlspecialchars($item[1]) ?>"><?= htmlspecialchars($item[0]) ?></a>
    <?php endforeach; ?>
    <div class="spacer"></div>
    <a class="nav" href="/logout">Se déconnecter</a>
  </aside>
  <main class="main">
    <p class="sub">Formulaire web (démonstration TP webservice)</p>
    <h1>Créer une commande</h1>
    <p class="sub">Ce formulaire utilise <code>CommandeModel::valider()</code> — la même règle que l'API.</p>
    <div class="card">
      <?php if (!empty($success)): ?>
        <div class="alert ok">Commande enregistrée avec succès (validation partagée modèle/API/web).</div>
      <?php endif; ?>
      <?php if (!empty($errors) && is_array($errors)): ?>
        <div class="alert error">Veuillez corriger les champs indiqués.</div>
      <?php endif; ?>
      <form method="post" action="/commandes/nouveau">
        <label for="client">Client</label>
        <input id="client" name="client" type="text" value="<?= htmlspecialchars((string) ($old['client'] ?? '')) ?>" required>
        <?php if (!empty($errors['client'])): ?><div class="field-error"><?= htmlspecialchars((string) $errors['client']) ?></div><?php endif; ?>

        <label for="montant">Montant (Ar)</label>
        <input id="montant" name="montant" type="number" min="0" step="1" value="<?= htmlspecialchars((string) ($old['montant'] ?? '')) ?>" required>
        <?php if (!empty($errors['montant'])): ?><div class="field-error"><?= htmlspecialchars((string) $errors['montant']) ?></div><?php endif; ?>

        <label for="statut">Statut</label>
        <select id="statut" name="statut">
          <?php foreach (['en_attente','en cours','terminée','livrée','annulée'] as $s): ?>
            <option value="<?= htmlspecialchars($s) ?>" <?= (($old['statut'] ?? 'en_attente') === $s) ? 'selected' : '' ?>><?= htmlspecialchars($s) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if (!empty($errors['statut'])): ?><div class="field-error"><?= htmlspecialchars((string) $errors['statut']) ?></div><?php endif; ?>

        <label for="date_cmd">Date (AAAA-MM-JJ)</label>
        <input id="date_cmd" name="date_cmd" type="date" value="<?= htmlspecialchars((string) ($old['date_cmd'] ?? date('Y-m-d'))) ?>" required>
        <?php if (!empty($errors['date_cmd'])): ?><div class="field-error"><?= htmlspecialchars((string) $errors['date_cmd']) ?></div><?php endif; ?>

        <button type="submit">Créer la commande</button>
      </form>
      <p class="note">Règle de validation définie une seule fois dans <code>models/CommandeModel.php::valider()</code>.</p>
    </div>
  </main>
</div>
</body>
</html>
