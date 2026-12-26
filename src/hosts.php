<?php
declare(strict_types=1);
require __DIR__ . '/lib/config.php';
require __DIR__ . '/lib/layout.php';
require_admin_page();

page_head('Host e porte');
page_side('hosts');
?>
<header class="verdict">
  <h1 id="verdict">Host e porte</h1>
  <p class="lead">Quali porte sono occupate su ogni macchina, ricavate dagli indirizzi salvati.</p>
  <ul class="issues" id="issues"></ul>
</header>
<div class="toolbar">
  <input type="search" id="filter" placeholder="Cerca host, porta o servizio" aria-label="Cerca host, porta o servizio">
</div>
<section class="panel flush" id="hosts" aria-label="Elenco host"><p class="empty">Caricamento…</p></section>
<?php
page_foot('hosts.js');
