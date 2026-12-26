<?php
declare(strict_types=1);
require __DIR__ . '/lib/config.php';
require __DIR__ . '/lib/layout.php';
require_admin_page();

page_head('Sistema');
page_side('system');
?>
<header class="verdict"><h1>Sistema</h1></header>
<div class="split">
  <div class="stack">
    <section class="panel">
      <h2>Vista e controlli</h2>
      <label class="switch-row"><input type="checkbox" data-setting="view_private"<?= view_is_private() ? ' checked' : '' ?>>
        <span><b>Chiedi la password anche per la vista</b>
        <small>Se l'app è raggiungibile da Internet, senza password chiunque vede i nomi e gli indirizzi dei servizi pubblici.</small></span></label>
      <label class="switch-row"><input type="checkbox" data-setting="checks_enabled"<?= checks_enabled() ? ' checked' : '' ?>>
        <span><b>Controlla se i servizi rispondono</b>
        <small>Il server contatta ogni indirizzo al massimo una volta al minuto, solo mentre una pagina è aperta. Puoi escludere un singolo indirizzo dal suo modulo.</small></span></label>
    </section>
    <section class="panel">
      <h2>Backup</h2>
      <p class="muted">Un file JSON con categorie, cartelle e indirizzi, compresi quelli privati. Non contiene la password.</p>
      <div class="actions start">
        <a class="btn" href="api/backup.php" download>Scarica backup completo</a>
        <a class="btn" href="admin.php#importa">Importa o scegli cosa esportare</a>
      </div>
    </section>
  </div>
  <div class="stack">
    <section class="panel">
      <h2>Password</h2>
      <form id="pwd-form">
        <label class="field"><span>Password attuale</span><input type="password" name="current" required autocomplete="current-password"></label>
        <label class="field"><span>Nuova password</span><input type="password" name="new" required minlength="8" autocomplete="new-password"><small>Almeno 8 caratteri.</small></label>
        <label class="field"><span>Ripeti la nuova password</span><input type="password" name="repeat" required minlength="8" autocomplete="new-password"></label>
        <p class="form-error" role="alert" hidden></p>
        <div class="actions start"><button class="btn btn-primary">Cambia password</button></div>
      </form>
    </section>
    <p class="hint">Versione <?= APP_VERSION ?>, schema del database <?= SCHEMA_VERSION ?>, PHP <?= h(PHP_VERSION) ?></p>
  </div>
</div>
<?php
page_foot('system.js');
