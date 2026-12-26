<?php
declare(strict_types=1);

/* Parti comuni a tutte le pagine: intestazione, barra laterale, icone. */

function icon(string $name): string
{
    return '<svg class="i" aria-hidden="true"><use href="#i-' . $name . '"/></svg>';
}

function page_head(string $title): void
{
    $v = ASSET_VER;
    ?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if (is_admin()): ?>
<meta name="csrf" content="<?= h(csrf_token()) ?>">
<?php endif; ?>
<title><?= h($title) ?> · HomeLab</title>
<script>
  // Prima del CSS, altrimenti la pagina lampeggia nel tema sbagliato.
  (function () {
    var t = null;
    try { t = localStorage.getItem('hl-theme'); } catch (e) {}
    if (!t) t = matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
    document.documentElement.dataset.theme = t;
  })();
</script>
<link rel="icon" href="assets/img/favicon.ico?v=<?= $v ?>" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="assets/img/favicon-32.png?v=<?= $v ?>">
<link rel="icon" type="image/png" sizes="16x16" href="assets/img/favicon-16.png?v=<?= $v ?>">
<link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png?v=<?= $v ?>">
<link rel="stylesheet" href="assets/css/style.css?v=<?= $v ?>">
</head>
<body>
<svg width="0" height="0" style="position:absolute" aria-hidden="true">
  <symbol id="i-grid" viewBox="0 0 24 24"><path d="M4 4h6.5v6.5H4zM13.5 4H20v6.5h-6.5zM4 13.5h6.5V20H4zM13.5 13.5H20V20h-6.5z"/></symbol>
  <symbol id="i-edit" viewBox="0 0 24 24"><path d="m4 20 1-4.5L16 4.5 19.5 8l-11 11zM14 6.5 17.5 10"/></symbol>
  <symbol id="i-host" viewBox="0 0 24 24"><path d="M4 4.5h16v6H4zM4 13.5h16v6H4zM7.5 7.5h.01M7.5 16.5h.01"/></symbol>
  <symbol id="i-globe" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c5 5 5 12 0 17M12 3.5c-5 5-5 12 0 17"/></symbol>
  <symbol id="i-folder" viewBox="0 0 24 24"><path d="M3 6.5h6.5l2 2.5H21v10H3z"/></symbol>
  <symbol id="i-system" viewBox="0 0 24 24"><path d="M4 7h9M17 7h3M4 17h3M11 17h9M15 5v4M9 15v4"/></symbol>
  <symbol id="i-theme" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><path d="M12 4a8 8 0 0 1 0 16z" fill="currentColor"/></symbol>
  <symbol id="i-exit" viewBox="0 0 24 24"><path d="M14 4H5v16h9M10 12h10M16.5 8.5 20 12l-3.5 3.5"/></symbol>
  <symbol id="i-enter" viewBox="0 0 24 24"><path d="M10 4h9v16h-9M4 12h10M10.5 8.5 14 12l-3.5 3.5"/></symbol>
  <symbol id="i-more" viewBox="0 0 24 24"><path d="M6 12h.01M12 12h.01M18 12h.01" stroke-width="3"/></symbol>
  <symbol id="i-caret" viewBox="0 0 24 24"><path d="m9 6 6 6-6 6"/></symbol>
  <symbol id="i-copy" viewBox="0 0 24 24"><path d="M9 9h11v11H9zM15 9V4H4v11h5"/></symbol>
  <symbol id="i-lock" viewBox="0 0 24 24"><path d="M5 11h14v9H5zM8 11V8a4 4 0 0 1 8 0v3"/></symbol>
  <symbol id="i-pin" viewBox="0 0 24 24"><path d="m12 4 2.4 5 5.6.7-4.1 3.8 1.1 5.5-5-2.8L7 19l1.1-5.5L4 9.7 9.6 9z"/></symbol>
  <symbol id="i-grip" viewBox="0 0 24 24"><path d="M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01" stroke-width="2.6"/></symbol>
  <symbol id="i-del" viewBox="0 0 24 24"><path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13"/></symbol>
</svg>
<div id="toasts" role="status" aria-live="polite"></div>
    <?php
}

/** Barra laterale; chi non ha fatto accesso vede solo le categorie */
function page_side(string $page): void
{
    $nav = [
        ['view', 'index.php', 'grid', 'Servizi'],
        ['admin', 'admin.php', 'edit', 'Gestione'],
        ['hosts', 'hosts.php', 'host', 'Host e porte'],
        ['system', 'system.php', 'system', 'Sistema'],
    ];
    ?>
<div id="app" class="<?= is_admin() ? 'is-admin' : 'is-guest' ?>">
  <aside class="side">
    <a class="brand" href="index.php">
      <span class="brand-name">Indirizzi</span>
      <span class="brand-sub">I servizi<br>del mio HomeLab</span>
    </a>
    <?php if (is_admin()): ?>
    <nav class="nav" aria-label="Sezioni">
      <?php foreach ($nav as [$id, $url, $ico, $label]): ?>
      <a class="nav-btn<?= $id === $page ? ' active' : '' ?>" href="<?= $url ?>"<?= $id === $page ? ' aria-current="page"' : '' ?>><?= icon($ico) ?><span><?= $label ?></span></a>
      <?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <?php if ($page === 'view'): ?>
    <div class="side-cats js-cats" role="group" aria-label="Filtra per categoria"></div>
    <?php endif; ?>
    <div class="side-foot">
      <?php if (is_admin()): ?>
      <span class="who">Amministratore</span>
      <?php else: ?>
      <a class="who" href="login.php">Accedi</a>
      <?php endif; ?>
      <button type="button" class="icon-btn" id="theme-btn" aria-label="Cambia tema chiaro o scuro" title="Tema chiaro / scuro"><?= icon('theme') ?></button>
      <?php if (is_admin()): ?>
      <a class="icon-btn" href="logout.php" aria-label="Esci" title="Esci"><?= icon('exit') ?></a>
      <?php endif; ?>
    </div>
  </aside>
  <main class="main">
    <?php
}

function page_foot(string ...$scripts): void
{
    ?>
  </main>
</div>
<script src="assets/js/common.js?v=<?= ASSET_VER ?>"></script>
<?php foreach ($scripts as $script): ?>
<script src="assets/js/<?= $script ?>?v=<?= ASSET_VER ?>"></script>
<?php endforeach; ?>
</body>
</html>
    <?php
}
