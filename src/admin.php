<?php
declare(strict_types=1);
require __DIR__ . '/lib/config.php';

if (!is_setup_done()) {
    header('Location: setup.php');
    exit;
}
if (!is_admin()) {
    header('Location: login.php');
    exit;
}
$CSRF = csrf_token();
?>
<!DOCTYPE html>
<html lang="it">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= h($CSRF) ?>">
<title>Admin · HomeLab</title>
<link rel="icon" href="assets/img/favicon.ico?v=<?= ASSET_VER ?>" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="assets/img/favicon-32.png?v=<?= ASSET_VER ?>">
<link rel="icon" type="image/png" sizes="16x16" href="assets/img/favicon-16.png?v=<?= ASSET_VER ?>">
<link rel="apple-touch-icon" href="assets/img/apple-touch-icon.png?v=<?= ASSET_VER ?>">
<link rel="stylesheet" href="assets/css/style.css?v=<?= ASSET_VER ?>">
</head>
<body>
<header class="topbar">
    <div class="brand"><img class="brand-logo" src="assets/img/logo.png?v=<?= ASSET_VER ?>" alt="Address Manager"> Admin · HomeLab</div>
    <div class="search-wrap">
        <input id="filter" type="search" placeholder="Filtra servizi…">
    </div>
    <div class="topbar-actions">
        <button id="btn-add" class="btn-primary">+ Indirizzo</button>
        <button id="btn-add-folder" class="btn-ghost">📁 Cartella</button>
        <button id="btn-cats" class="btn-ghost">🏷 Categorie</button>
        <a class="btn-ghost" href="index.php">Vista</a>
        <a class="btn-ghost" href="logout.php">Esci</a>
    </div>
</header>

<main class="admin-wrap">
    <p class="drag-hint">⠿ Trascina le mattonelle tra le griglie: sposti l'oggetto e ne cambi categoria e tipo (interno/esterno). Trascinandolo dentro una 📁 cartella lo metti nella cartella, che nella vista si apre con un clic. Da telefono trascina dalla maniglia ⠿; <kbd>Esc</kbd> annulla. 🔒 = visibile solo qui nell'admin.</p>
    <div id="board" class="adm-board"></div>
    <p class="empty" id="empty" hidden>Nessun servizio. Aggiungine uno con “+ Indirizzo”.</p>
</main>

<!-- Modal form -->
<div id="modal" class="modal" hidden>
  <div class="modal-card">
    <div class="modal-head">
        <h2 id="modal-title">Nuovo indirizzo</h2>
        <button class="modal-close" id="modal-close">✕</button>
    </div>
    <form id="svc-form">
        <input type="hidden" name="id" value="">
        <input type="hidden" name="kind" value="link">

        <label>Nome <span class="req">*</span>
            <input type="text" name="name" required maxlength="120" placeholder="Es. Proxmox">
        </label>

        <label>Descrizione
            <input type="text" name="description" maxlength="500"
                   placeholder="Cosa apre questo link">
        </label>

        <label class="fld-folder" id="fld-folder">Cartella
            <select name="parent_id">
                <option value="">— Nessuna (in griglia) —</option>
            </select>
            <span class="field-hint">Se scegli una cartella, l'indirizzo compare dentro di essa ed eredita categoria e posizione.</span>
        </label>

        <label id="fld-cat">Categoria
            <select name="category">
                <option value="">— Senza categoria —</option>
            </select>
            <input type="text" id="cat-new" maxlength="80" hidden
                   placeholder="Nome della nuova categoria">
            <span class="field-hint" id="inherit-hint" hidden>Ereditata dalla cartella scelta.</span>
        </label>

        <div class="loc-toggle" id="fld-loc">
            <span>Posizione</span>
            <div class="seg">
                <label><input type="radio" name="location" value="internal" checked> 🖥️ Interno</label>
                <label><input type="radio" name="location" value="external"> 🌐 Esterno</label>
            </div>
        </div>

        <div class="loc-toggle">
            <span>Visibilità</span>
            <div class="seg">
                <label><input type="radio" name="is_private" value="0" checked> 👁️ Pubblico</label>
                <label><input type="radio" name="is_private" value="1"> 🔒 Solo admin</label>
            </div>
        </div>

        <fieldset class="field-group fld-addr">
            <legend>Indirizzo interno (IP + porta)</legend>
            <div class="row3">
                <label class="w-scheme">Schema
                    <select name="scheme">
                        <option value="http">http</option>
                        <option value="https">https</option>
                    </select>
                </label>
                <label class="w-ip">IP / host
                    <input type="text" name="ip" placeholder="192.168.1.10">
                </label>
                <label class="w-port">Porta
                    <input type="number" name="port" min="1" max="65535" placeholder="8080">
                </label>
            </div>
        </fieldset>

        <div class="or-sep fld-addr"><span>oppure</span></div>

        <fieldset class="field-group fld-addr">
            <legend>URL esterno</legend>
            <label>URL
                <input type="url" name="url" placeholder="https://esempio.com">
            </label>
        </fieldset>

        <label class="lbl">Icona (emoji, opzionale)</label>
        <div class="emoji-field">
            <input type="hidden" name="icon" value="">
            <button type="button" class="emoji-trigger" id="emoji-trigger" aria-haspopup="true">
                <span class="emoji-current is-empty" id="emoji-current">🙂</span>
                <span class="emoji-trigger-label" id="emoji-label">Scegli un'emoji…</span>
                <span class="emoji-caret">▾</span>
            </button>
            <button type="button" class="emoji-clear" id="emoji-clear" title="Nessuna emoji" aria-label="Rimuovi emoji">✕</button>
            <div class="emoji-pop" id="emoji-pop" hidden>
                <input type="search" class="emoji-search" id="emoji-search" placeholder="Cerca emoji…" autocomplete="off">
                <div class="emoji-grid" id="emoji-grid"></div>
            </div>
        </div>

        <label class="fld-addr">URL icona (opzionale)
            <input type="url" name="icon_url" maxlength="512"
                   placeholder="https://.../favicon.ico">
            <span class="field-hint">Se vuoto, la favicon del servizio viene rilevata in automatico. L'emoji, se impostata, ha la precedenza.</span>
        </label>

        <p class="form-error" id="form-error" hidden></p>

        <div class="modal-actions">
            <button type="button" class="btn-ghost" id="cancel">Annulla</button>
            <button type="submit" class="btn-primary">Salva</button>
        </div>
    </form>
  </div>
</div>

<!-- Modal categorie -->
<div id="cat-modal" class="modal" hidden>
  <div class="modal-card">
    <div class="modal-head">
        <h2>Categorie</h2>
        <button class="modal-close" id="cat-close">✕</button>
    </div>
    <p class="field-hint">Le categorie restano salvate anche se nessun servizio le usa: nel form le scegli da elenco, senza riscriverle. L'ordine qui è quello della vista.</p>
    <div id="cat-box" class="cat-list"></div>
    <form id="cat-add-form" class="cat-add">
        <input type="text" id="cat-add-name" maxlength="80" placeholder="Nuova categoria…">
        <button type="submit" class="btn-primary">Aggiungi</button>
    </form>
    <p class="form-error" id="cat-error" hidden></p>
    <div class="modal-actions">
        <button type="button" class="btn-ghost" id="cat-done">Chiudi</button>
    </div>
  </div>
</div>

<script src="assets/js/admin.js?v=<?= ASSET_VER ?>"></script>
</body>
</html>
