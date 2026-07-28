<?php
declare(strict_types=1);
require __DIR__ . '/lib/config.php';

// Primo avvio assoluto -> vai alla configurazione password
if (!is_setup_done()) {
    header('Location: setup.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>HomeLab · Servizi</title>
<link rel="icon" href="assets/img/favicon.ico?v=<?= ASSET_VER ?>" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="assets/img/favicon-32.png?v=<?= ASSET_VER ?>">
<link rel="icon" type="image/png" sizes="16x16" href="assets/img/favicon-16.png?v=<?= ASSET_VER ?>">
<link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png?v=<?= ASSET_VER ?>">
<link rel="stylesheet" href="assets/css/style.css?v=<?= ASSET_VER ?>">
</head>
<body>
<header class="topbar">
    <div class="brand"><img class="brand-logo" src="assets/img/logo.png?v=<?= ASSET_VER ?>" alt="Address Manager"> HomeLab</div>
    <div class="search-wrap">
        <input id="search" type="search" placeholder="Cerca un servizio…" autofocus>
        <kbd>/</kbd>
    </div>
    <div class="topbar-actions">
        <?php if (is_admin()): ?>
            <a class="btn-ghost" href="admin.php">⚙ Admin</a>
            <a class="btn-ghost" href="logout.php">Esci</a>
        <?php else: ?>
            <a class="btn-ghost" href="login.php">🔒 Admin</a>
        <?php endif; ?>
    </div>
</header>

<main class="board">
    <section class="column" data-loc="internal">
        <h2 class="col-title"><span class="dot dot-int"></span> Interni <span id="count-int" class="count">0</span></h2>
        <div id="col-internal" class="col-cards"></div>
        <p class="empty" id="empty-internal" hidden>Nessun servizio interno.</p>
    </section>

    <section class="column" data-loc="external">
        <h2 class="col-title"><span class="dot dot-ext"></span> Esterni <span id="count-ext" class="count">0</span></h2>
        <div id="col-external" class="col-cards"></div>
        <p class="empty" id="empty-external" hidden>Nessun servizio esterno.</p>
    </section>
</main>

<div id="no-results" class="no-results" hidden>Nessun risultato per la ricerca.</div>

<script src="assets/js/viewer.js?v=<?= ASSET_VER ?>"></script>
</body>
</html>
