<?php
function e($v){ return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }
function cls_invalid($errors, $field){ return ($errors[$field] ?? '') !== '' ? 'is-invalid' : ''; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Inscription · Papier &amp; Plume</title>
  <style>
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,600;1,600&display=swap');
:root {
    --ink:#172b4d;
    --muted:#718096;
    --purple:#7138c7;
    --pale:#f3effb;
    --line:#e8eaf0;
    --paper:#fff;
    --bg:#f7f8fc;
    --teal:#dff5f4;
    --pink:#fff0f4
}
* {
    box-sizing:border-box
}
body {
    margin:0;
    background:var(--bg);
    color:var(--ink);
    font:14px 'DM Sans',sans-serif
}
a {
    color:inherit;
    text-decoration:none
}
button,.button {
    border:0;
    border-radius:12px;
    background:var(--purple);
    color:white;
    padding:12px 18px;
    font:600 14px inherit;
    cursor:pointer;
    display:inline-block
}
.button.light {
    background:var(--pale);
    color:var(--purple)
}
.button.outline {
    background:white;
    color:var(--ink);
    border:1px solid var(--line)
}
.shell {
    display:grid;
    grid-template-columns:220px 1fr;
    min-height:100vh
}
.side {
    background:white;
    border-right:1px solid var(--line);
    padding:26px 16px;
    display:flex;
    flex-direction:column;
    gap:7px
}
.brand {
    font-size:21px;
    font-weight:700;
    color:var(--ink);
    margin:0 8px 28px
}
.brand span {
    color:var(--purple)
}
.nav {
    padding:12px;
    border-radius:10px;
    color:#526078
}
.nav.active,.nav:hover {
    color:var(--purple);
    background:var(--pale)
}
.side .spacer {
    flex:1
}
.main {
    min-width:0;
    padding:24px 34px 48px
}
.top {
    display:flex;
    align-items:center;
    gap:18px;
    margin-bottom:24px
}
.search {
    flex:1;
    background:white;
    border:1px solid var(--line);
    padding:13px 16px;
    border-radius:14px;
    color:#8892a5
}
.profile {
    font-weight:600
}
.welcome {
    font-size:13px;
    color:var(--muted)
}
h1 {
    font-size:28px;
    margin:5px 0 8px
}
h2 {
    font-size:19px;
    margin:0 0 16px
}
.sub {
    color:var(--muted);
    margin:0 0 23px
}
.hero {
    min-height:220px;
    border-radius:20px;
    padding:34px;
    background:linear-gradient(110deg,#dff4f2,#f5e9fb 56%,#fff3df);
    display:flex;
    align-items:center;
    justify-content:space-between;
    margin-bottom:24px;
    overflow:hidden
}
.hero h1 {
    font-size:38px;
    max-width:410px
}
.script {
    font:italic 27px 'Playfair Display',serif;
    color:var(--purple)
}
.hero-art {
    font-size:74px;
    letter-spacing:8px
}
.chips {
    display:flex;
    gap:10px;
    overflow:auto;
    margin:18px 0 26px
}
.chip {
    background:white;
    border:1px solid var(--line);
    border-radius:24px;
    padding:11px 16px;
    white-space:nowrap
}
.section {
    margin:25px 0
}
.section-head {
    display:flex;
    justify-content:space-between;
    align-items:center;
    margin-bottom:14px
}
.section-head h2 {
    margin:0
}
.link {
    color:var(--purple);
    font-weight:700
}
.grid {
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:14px
}
.card,.panel {
    background:white;
    border:1px solid var(--line);
    border-radius:16px;
    padding:14px
}
.product-art {
    height:140px;
    display:grid;
    place-items:center;
    border-radius:12px;
    background:#f3f1f8;
    font-size:58px;
    margin-bottom:12px
}
.product-name {
    font-weight:700
}
.muted {
    color:var(--muted);
    font-size:12px
}
.price {
    font-weight:700;
    margin-top:8px
}
.old {
    color:#9aa3b2;
    text-decoration:line-through;
    font-size:12px;
    margin-left:6px
}
.badge {
    display:inline-block;
    padding:5px 9px;
    border-radius:20px;
    background:#f1e8ff;
    color:#7040bf;
    font-size:11px;
    font-weight:700
}
.toolbar {
    display:flex;
    gap:10px;
    align-items:center;
    margin:18px 0
}
.toolbar input,.toolbar select {
    padding:12px;
    border:1px solid var(--line);
    border-radius:10px;
    background:white
}
table {
    width:100%;
    border-collapse:collapse;
    background:white;
    border-radius:15px;
    overflow:hidden
}
th,td {
    text-align:left;
    padding:14px;
    border-bottom:1px solid var(--line)
}
th {
    font-size:12px;
    color:var(--muted);
    font-weight:600;
    background:#fbfbfd
}
.status {
    color:#19855b;
    background:#e5f7ee;
    padding:5px 9px;
    border-radius:16px;
    font-size:11px
}
.status.warn {
    color:#a66a09;
    background:#fff4db
}
.status.off {
    color:#a94452;
    background:#ffe9ed
}
.form-grid {
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:14px
}
.field {
    display:flex;
    flex-direction:column;
    gap:7px
}
.field.full {
    grid-column:1/-1
}
.field label {
    font-weight:600
}
.field input,.field textarea,.field select {
    padding:12px;
    border:1px solid var(--line);
    border-radius:10px;
    font:inherit
}
.field textarea {
    min-height:90px
}
.actions {
    display:flex;
    gap:10px;
    margin-top:18px
}
.stats {
    display:grid;
    grid-template-columns:repeat(4,1fr);
    gap:14px
}
.stat strong {
    display:block;
    font-size:25px;
    margin-top:8px
}
.detail {
    display:grid;
    grid-template-columns: minmax(250px, .9fr) 1.1fr;
    gap:24px
}
.detail-art {
    min-height:340px;
    display:grid;
    place-items:center;
    background:#f4eff9;
    border-radius:18px;
    font-size:120px
}
.auth {
    min-height:100vh;
    display:grid;
    grid-template-columns:1fr 1fr;
    background:white
}
.auth-aside {
    background:linear-gradient(145deg,#dff5f4,#eee5fa 70%,#fff0d8);
    padding:7vw;
    display:flex;
    flex-direction:column;
    justify-content:center
}
.auth-form {
    max-width:430px;
    margin:auto;
    padding:30px
}
.auth-form .field {
    margin:14px 0
}
.footer {
    color:var(--muted);
    font-size:12px;
    margin-top:34px
}
.notice {
    padding:13px;
    background:#fff6dc;
    border-radius:10px;
    color:#78591b;
    margin:14px 0
}
@media(max-width:900px) {
    .shell {
    grid-template-columns:1fr
}
.side {
    flex-direction:row;
    overflow:auto;
    padding:12px
}
.brand {
    margin:10px
}
.side .spacer {
    display:none
}
.main {
    padding:18px
}
.grid {
    grid-template-columns:repeat(2,1fr)
}
.stats {
    grid-template-columns:repeat(2,1fr)
}
.hero-art {
    display:none
}
}
@media(max-width:600px) {
    .auth {
    grid-template-columns:1fr
}
.auth-aside {
    display:none
}
.form-grid,.detail {
    grid-template-columns:1fr
}
.top {
    flex-wrap:wrap
}
.grid {
    grid-template-columns:1fr 1fr
}
}
</style>
</head>
<body>
<div class="auth">
  <section class="auth-aside">
<a class="brand" href="/">✿ Papier<span>&amp;</span>Plume</a>
<h1>Les belles idées commencent ici.</h1>
<p class="script">Faites place à la créativité.</p>
</section>
<section class="auth-form">

        <?php require __DIR__ . '/../partials/breadcrumbs.php'; ?>
<h1>Créer un compte</h1>
<p class="sub">Rejoignez notre communauté créative.</p>

          <?php if (!empty($success)): ?>
            <div class="notice">Inscription enregistrée. Confirmez votre adresse e-mail pour activer le compte. <?php if (empty($verificationUrl)): ?>Consultez votre boîte de réception.<?php endif; ?></div>
            <?php if (!empty($verificationUrl)): ?><p><a class="link" href="<?= e($verificationUrl) ?>">Confirmer mon adresse e-mail</a></p><?php endif; ?>
            <p><a class="link" href="/verify-email/resend">Renvoyer le lien de vérification</a></p>
          <?php endif; ?>

          <form id="registerForm" method="post" action="/register" novalidate>
            <div id="formStatus" class="notice">
</div>

            <div class="field">
              <label for="nom" >Nom</label>
              <input id="nom" name="nom" class="<?= cls_invalid($errors,'nom') ?>" value="<?= e($values['nom'] ?? '') ?>">
              <div class="invalid-feedback" id="nomError">
<?= e($errors['nom'] ?? '') ?>
</div>
            </div>

            <div class="field">
              <label for="prenom" >Prénom</label>
              <input id="prenom" name="prenom" class="<?= cls_invalid($errors,'prenom') ?>" value="<?= e($values['prenom'] ?? '') ?>">
              <div class="invalid-feedback" id="prenomError">
<?= e($errors['prenom'] ?? '') ?>
</div>
            </div>

            <div class="field">
              <label for="email" >Email</label>
              <input id="email" name="email" class="<?= cls_invalid($errors,'email') ?>" value="<?= e($values['email'] ?? '') ?>">
              <div class="invalid-feedback" id="emailError">
<?= e($errors['email'] ?? '') ?>
</div>
            </div>

            <div class="field">
              <label for="password" >Mot de passe</label>
              <input id="password" name="password" type="password" class="<?= cls_invalid($errors,'password') ?>">
              <div class="invalid-feedback" id="passwordError">
<?= e($errors['password'] ?? '') ?>
</div>
            </div>

            <div class="field">
              <label for="confirm_password" >Confirmation</label>
              <input id="confirm_password" name="confirm_password" type="password" class="<?= cls_invalid($errors,'confirm_password') ?>">
              <div class="invalid-feedback" id="confirmPasswordError">
<?= e($errors['confirm_password'] ?? '') ?>
</div>
            </div>

            <div class="field">
              <label for="telephone" >Téléphone</label>
              <input id="telephone" name="telephone" class="<?= cls_invalid($errors,'telephone') ?>" value="<?= e($values['telephone'] ?? '') ?>">
              <div class="invalid-feedback" id="telephoneError">
<?= e($errors['telephone'] ?? '') ?>
</div>
            </div>

            <button class="button" style="width:100%" type="submit">S'inscrire</button>
          </form>

          <p class="muted">Vous souhaitez visiter la boutique ? <a class="link" href="/">Retour à l’accueil</a>
</p>
<script src="/flight-mvc-validation-skeleton/public/js/validation-ajax.js" defer>
</script>
        </section>
</div>
<script src="/js/prevent-double-submit.js" defer></script>
<script src="/js/network-resilience.js" defer></script>
</body>
</html>
