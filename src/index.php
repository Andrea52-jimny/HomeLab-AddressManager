<?php
declare(strict_types=1);
require __DIR__ . '/lib/config.php';
require __DIR__ . '/lib/layout.php';

// Primo avvio assoluto -> vai alla configurazione password
if (!is_setup_done()) {
    header('Location: setup.php');
    exit;
}
if (view_is_private() && !is_admin()) {
    header('Location: login.php');
    exit;
}

page_head('Servizi');
page_side('view');
?>
<header class="verdict">
  <h1 id="verdict">Servizi</h1>
  <p class="lead" id="lead"></p>
  <ul class="issues" id="issues"></ul>
</header>

<div class="toolbar">
  <div class="search">
    <input type="search" id="search" placeholder="Cerca nome, categoria o indirizzo" aria-label="Cerca un servizio" autofocus>
    <kbd>/</kbd>
  </div>
  <p class="hint" id="search-hint" hidden>Invio apre il primo risultato</p>
</div>
<div class="filters top-cats js-cats" role="group" aria-label="Filtra per categoria"></div>

<section id="pinned" class="pinned" hidden>
  <h2 class="col-title">In evidenza</h2>
  <div class="cards" id="pinned-cards"></div>
</section>

<div class="board" id="board">
  <section id="sec-internal">
    <h2 class="col-title"><?= icon('host') ?> Interni <span class="count" id="count-internal"></span></h2>
    <div id="col-internal"></div>
  </section>
  <section id="sec-external">
    <h2 class="col-title"><?= icon('globe') ?> Esterni <span class="count" id="count-external"></span></h2>
    <div id="col-external"></div>
  </section>
</div>
<p class="empty" id="empty" hidden></p>
<?php
page_foot('viewer.js');
