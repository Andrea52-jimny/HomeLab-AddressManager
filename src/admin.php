<?php
declare(strict_types=1);
require __DIR__ . '/lib/config.php';
require __DIR__ . '/lib/layout.php';
require_admin_page();

page_head('Gestione');
page_side('admin');
?>
<header class="verdict">
  <h1>Gestione</h1>
  <p class="lead">Trascina un indirizzo per spostarlo in un'altra categoria o dentro una cartella.</p>
</header>
<div class="toolbar">
  <input type="search" id="filter" placeholder="Cerca nome o indirizzo" aria-label="Cerca un indirizzo">
  <button type="button" class="btn push" id="btn-transfer">Importa ed esporta</button>
  <button type="button" class="btn" id="btn-cats">Categorie</button>
  <button type="button" class="btn" id="btn-add-folder">Nuova cartella</button>
  <button type="button" class="btn btn-primary" id="btn-add">Nuovo indirizzo</button>
</div>
<div id="board" class="board adm-board"></div>
<p class="empty" id="empty" hidden></p>

<dialog id="svc-dialog"><form id="svc-form" method="dialog">
  <h2 id="svc-title"></h2>
  <input type="hidden" name="id"><input type="hidden" name="kind"><input type="hidden" name="icon">
  <label class="field"><span>Nome</span><input type="text" name="name" required maxlength="120" autocomplete="off"></label>
  <label class="field"><span>Descrizione</span><input type="text" name="description" maxlength="500" autocomplete="off"></label>

  <fieldset class="seg fld-addr"><legend>Come si raggiunge</legend>
    <label><input type="radio" name="mode" value="ip"><span>IP e porta</span></label>
    <label><input type="radio" name="mode" value="url"><span>URL</span></label>
  </fieldset>
  <div class="row3 fld-addr" id="fld-ip">
    <label class="field"><span>Schema</span><select name="scheme"><option>http</option><option>https</option></select></label>
    <label class="field"><span>IP o host</span><input type="text" name="ip" maxlength="64" placeholder="192.168.1.10" autocapitalize="none" autocomplete="off" spellcheck="false"></label>
    <label class="field"><span>Porta</span><input type="number" name="port" min="1" max="65535" placeholder="8080"></label>
  </div>
  <label class="field fld-addr" id="fld-url"><span>URL</span><input type="text" inputmode="url" name="url" maxlength="512" placeholder="https://esempio.com" autocapitalize="none" autocomplete="off" spellcheck="false"></label>
  <p class="note" id="dup-note" role="status" hidden></p>

  <label class="field" id="fld-folder"><span>Cartella</span><select name="parent_id"></select></label>
  <div id="fld-place">
    <label class="field"><span>Categoria</span><select name="category"></select></label>
    <input type="text" id="cat-new" maxlength="80" placeholder="Nome della nuova categoria" aria-label="Nome della nuova categoria" hidden>
    <fieldset class="seg"><legend>Posizione</legend>
      <label><input type="radio" name="location" value="internal"><span>Interno</span></label>
      <label><input type="radio" name="location" value="external"><span>Esterno</span></label>
    </fieldset>
  </div>
  <p class="hint" id="inherit-hint" hidden>Categoria e posizione sono quelle della cartella.</p>

  <div class="field emoji-field"><span>Icona</span>
    <div class="with-btn">
      <button type="button" class="btn" id="emoji-trigger" aria-expanded="false"></button>
      <button type="button" class="btn" id="emoji-clear">Togli</button>
    </div>
    <div class="emoji-pop" id="emoji-pop" hidden>
      <input type="search" id="emoji-search" placeholder="Cerca, per esempio film" aria-label="Cerca un'emoji" autocomplete="off">
      <div class="emoji-grid" id="emoji-grid"></div>
    </div>
  </div>
  <label class="field fld-addr"><span>Immagine dell'icona</span><input type="url" name="icon_url" maxlength="512" placeholder="https://…/icona.png">
    <small>Facoltativa. Senza emoji né immagine si usa l'icona del sito.</small></label>

  <label class="check"><input type="checkbox" name="is_private"> Visibile solo dopo l'accesso</label>
  <label class="check fld-addr"><input type="checkbox" name="is_pinned"> In evidenza in cima alla vista</label>
  <label class="check fld-addr"><input type="checkbox" name="check_status"> Controlla se risponde</label>
  <p class="form-error" role="alert" hidden></p>
  <div class="actions"><button type="button" class="btn" data-close>Annulla</button><button class="btn btn-primary">Salva</button></div>
</form></dialog>

<dialog id="cat-dialog">
  <h2>Categorie</h2>
  <p class="muted">L'ordine è quello della vista. Le categorie restano anche quando sono vuote.</p>
  <div id="cat-box"></div>
  <form id="cat-form" class="with-btn">
    <input type="text" name="name" maxlength="80" required placeholder="Nuova categoria" aria-label="Nuova categoria" autocomplete="off">
    <button class="btn">Aggiungi</button>
  </form>
  <p class="form-error" role="alert" hidden></p>
  <div class="actions"><button type="button" class="btn btn-primary" data-close>Fatto</button></div>
</dialog>

<dialog id="tr-dialog"><form id="tr-form" method="dialog">
  <h2>Importa ed esporta</h2>
  <fieldset class="seg"><legend class="sr">Operazione</legend>
    <label><input type="radio" name="op" value="export"><span>Esporta</span></label>
    <label><input type="radio" name="op" value="import"><span>Importa</span></label>
  </fieldset>
  <div id="tr-file" class="field">
    <div class="with-btn"><button type="button" class="btn" id="tr-pick">Scegli un file</button><span class="muted" id="tr-name"></span></div>
    <input type="file" id="tr-input" accept=".json,.html,.htm" hidden>
    <small>Un file esportato da qui (JSON) o i preferiti esportati da un browser (HTML).</small>
  </div>
  <div id="tr-tools" class="tr-tools"><label class="check"><input type="checkbox" id="tr-all"> <b id="tr-count"></b></label></div>
  <div id="tr-tree" class="tr-tree"></div>
  <fieldset class="seg" id="tr-format"><legend>Formato</legend>
    <label><input type="radio" name="format" value="json" checked><span>Completo (JSON)</span></label>
    <label><input type="radio" name="format" value="html"><span>Per il browser (HTML)</span></label>
  </fieldset>
  <p class="hint" id="tr-hint"></p>
  <label class="check" id="tr-private"><input type="checkbox" name="private"> Rendi tutto visibile solo dopo l'accesso</label>
  <p class="form-error" role="alert" hidden></p>
  <div class="actions"><button type="button" class="btn" data-close>Annulla</button><button class="btn btn-primary" id="tr-go"></button></div>
</form></dialog>

<dialog id="del-dialog"><form method="dialog">
  <h2 id="del-title"></h2>
  <p id="del-text"></p>
  <div class="actions"><button type="button" class="btn" data-close>Annulla</button><button class="btn btn-danger" value="ok">Elimina</button></div>
</form></dialog>
<?php
page_foot('transfer.js', 'admin.js');
