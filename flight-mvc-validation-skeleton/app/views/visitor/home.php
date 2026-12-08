<?php $title='Accueil'; $active='Accueil'; $role='Espace client'; $nav=[['Accueil','/'],['Catégories','/collections'],['Promotions','/promotions'],['Meilleures ventes','/best-sellers'],['Nouveautés','/new-arrivals'],['Mes commandes','/orders'],['À propos','/about']]; $title = $title ?? 'Papier & Plume';
$active = $active ?? '';
$role = $role ?? 'Espace client';
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($title) ?> · Papier &amp; Plume</title>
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
    font:600 14px 'DM Sans',sans-serif;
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
<div class="shell">
<aside class="side">
<a class="brand" href="/">✿ Papier<span>&amp;</span>Plume</a>
<?php foreach ($nav as [$label, $href]): ?>
<a class="nav <?= $active === $label ? 'active' : '' ?>" href="<?= htmlspecialchars($href) ?>">
<?= htmlspecialchars($label) ?>
</a>
<?php endforeach; ?>
<div class="spacer"></div>
<span class="muted"><?= htmlspecialchars($role) ?></span>
<a class="nav" href="/login">↗ Connexion</a>
</aside>
<main class="main">
<header class="top">
<div class="search">⌕ &nbsp; Rechercher un produit, une référence…</div>
<span class="profile">♡ &nbsp; 🛒 &nbsp; Bonjour !</span>
</header>
<section class="view-content">
<section class="hero">
<div>
<span class="badge">LA PAPETERIE QUI DONNE DES IDÉES</span>
<h1>Une page blanche,<br>
<span class="script">mille possibles.</span>
</h1>
<p>Planifier · Créer · Apprendre</p>
<a class="button" href="/produits">Découvrir la boutique →</a> &nbsp; <a class="button light" href="/about">Notre histoire</a>
</div>
<div class="hero-art">✏️ 📚 🌿</div>
</section>
<form class="toolbar" method="get" action="/produits">
<input name="q" placeholder="Rechercher un produit par nom…">
<select name="sort">
<option value="date">Plus récents</option>
<option value="price_asc">Prix croissant</option>
<option value="price_desc">Prix décroissant</option>
</select>
<button>Rechercher</button>
</form>
<div class="chips">
<span class="chip">📓 Cahiers</span>
<span class="chip">🖊️ Écriture</span>
<span class="chip">🎨 Arts créatifs</span>
<span class="chip">🗂️ Organisation</span>
<span class="chip">🎁 Cadeaux</span>
</div>
<section class="section">
<div class="section-head">
<h2>⚡ Promotions du moment</h2>
<a class="link" href="/promotions">Tout voir →</a>
</div>
<div class="grid">
<?php foreach(($products ?? [['name'=>'Set de feutres pastel','price'=>'12 000 Ar','icon'=>'🖍️','badge'=>'-20%'],['name'=>'Carnet à spirale','price'=>'8 500 Ar','icon'=>'📒','badge'=>'-15%'],['name'=>'Notes adhésives','price'=>'4 000 Ar','icon'=>'🗒️','badge'=>'-10%'],['name'=>'Pot à crayons','price'=>'15 000 Ar','icon'=>'🖊️','badge'=>'OFFRE']]) as $p): ?>
<article class="card">
<span class="badge">
<?= htmlspecialchars($p['badge'] ?? 'Nouveau') ?>
</span>
<div class="product-art">
<?= $p['icon'] ?? '📚' ?>
</div>
<div class="product-name">
<?= htmlspecialchars($p['name']) ?>
</div>
<div class="price">
<?= htmlspecialchars($p['price']) ?>
</div>
<a class="button light" href="/produits/detail/1">Voir le produit →</a>
</article>
<?php endforeach ?>
</div>
</section>
<section class="section">
<div class="section-head">
<h2>✦ Les plus vendus</h2>
<a class="link" href="/best-sellers">Tout voir →</a>
</div>
<div class="grid">
<?php foreach(['Stylo plume élégant','Ruban correcteur','Bloc de notes coloré','Trousse en toile'] as $i=>$n): ?>
<article class="card">
<div class="product-art">
<?= ['🖋️','🧷','🗒️','👝'][$i] ?>
</div>
<div class="product-name">
<?= $n ?>
</div>
<div class="price">
<?= [18500,4200,6800,12500][$i] ?> Ar</div>
</article>
<?php endforeach ?>
</div>
</section>
<section class="section">
<div class="section-head">
<h2>✧ Nouveautés</h2>
<a class="link" href="/new-arrivals">Tout voir →</a>
</div>
<div class="grid">
<?php foreach(['Agenda 2026','Crayons de couleur','Calendrier de bureau','Lampe de lecture'] as $i=>$n): ?>
<article class="card">
<div class="product-art">
<?= ['📔','✏️','🗓️','💡'][$i] ?>
</div>
<div class="product-name">
<?= $n ?>
</div>
<div class="muted">Tout juste arrivé</div>
</article>
<?php endforeach ?>
</div>
</section>
<section class="panel">
<h2>Inscrivez-vous à notre communauté créative ✉</h2>
<p class="muted">Nouveautés, idées et offres dans votre boîte mail.</p>
<a class="button" href="/register">Créer mon compte →</a>
</section>
</main>
<footer class="footer">
Papier &amp; Plume · Écrire, créer, rêver. &nbsp;
<a href="/about">À propos</a>
</footer>
</main>
</div>
</body>
</html>
