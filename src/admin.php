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
<link rel="stylesheet" href="assets/css/style.css?v=<?= ASSET_VER ?>">
</head>
<body>
<header class="topbar">
    <div class="brand"><span class="brand-ico">⚙</span> Admin · HomeLab</div>
    <div class="search-wrap">
        <input id="filter" type="search" placeholder="Filtra servizi…">
    </div>
    <div class="topbar-actions">
        <button id="btn-add" class="btn-primary">+ Nuovo servizio</button>
        <a class="btn-ghost" href="index.php">Vista</a>
        <a class="btn-ghost" href="logout.php">Esci</a>
    </div>
</header>

<main class="admin-wrap">
    <p class="drag-hint">⠿ Trascina le righe per riordinare i servizi. L'ordine è condiviso con la vista.</p>
    <table class="admin-table">
        <thead>
            <tr>
                <th></th>
                <th></th>
                <th>Nome</th>
                <th>Destinazione</th>
                <th>Categoria</th>
                <th>Posizione</th>
                <th></th>
            </tr>
        </thead>
        <tbody id="rows"></tbody>
    </table>
    <p class="empty" id="empty" hidden>Nessun servizio. Aggiungine uno con “+ Nuovo servizio”.</p>
</main>

<!-- Modal form -->
<div id="modal" class="modal" hidden>
  <div class="modal-card">
    <div class="modal-head">
        <h2 id="modal-title">Nuovo servizio</h2>
        <button class="modal-close" id="modal-close">✕</button>
    </div>
    <form id="svc-form">
        <input type="hidden" name="id" value="">

        <label>Nome <span class="req">*</span>
            <input type="text" name="name" required maxlength="120" placeholder="Es. Proxmox">
        </label>

        <label>Descrizione
            <input type="text" name="description" maxlength="500"
                   placeholder="Cosa apre questo link">
        </label>

        <label>Categoria
            <input type="text" name="category" maxlength="80" list="cat-list"
                   placeholder="Es. Media, Rete, Storage…">
            <datalist id="cat-list"></datalist>
        </label>

        <div class="loc-toggle">
            <span>Posizione</span>
            <div class="seg">
                <label><input type="radio" name="location" value="internal" checked> 🖥️ Interno</label>
                <label><input type="radio" name="location" value="external"> 🌐 Esterno</label>
            </div>
        </div>

        <fieldset class="field-group">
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

        <div class="or-sep"><span>oppure</span></div>

        <fieldset class="field-group">
            <legend>URL esterno</legend>
            <label>URL
                <input type="url" name="url" placeholder="https://esempio.com">
            </label>
        </fieldset>

        <label>Icona (emoji, opzionale)
            <input type="text" name="icon" maxlength="4" placeholder="🚀" class="w-icon">
        </label>

        <p class="form-error" id="form-error" hidden></p>

        <div class="modal-actions">
            <button type="button" class="btn-ghost" id="cancel">Annulla</button>
            <button type="submit" class="btn-primary">Salva</button>
        </div>
    </form>
  </div>
</div>

<script src="assets/js/admin.js?v=<?= ASSET_VER ?>"></script>
</body>
</html>
