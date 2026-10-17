(() => {
  'use strict';
  const CSRF = document.querySelector('meta[name="csrf"]').content;
  let all = [];        // servizi + cartelle
  let cats = [];       // categorie salvate [{id, name, sort_order}]

  const $ = (id) => document.getElementById(id);
  const modal = $('modal');
  const form = $('svc-form');
  const board = $('board');
  const formError = $('form-error');
  const catModal = $('cat-modal');
  const catNew = $('cat-new');

  const LOCS = [['internal', '🖥️ Interni'], ['external', '🌐 Esterni']];
  const NEW_CAT = '__new__';   // voce "nuova categoria" nella select

  // Ricava l'URL della favicon di un servizio.
  //  - icon_url manuale: ha la precedenza
  //  - servizio interno (IP privato / host senza dominio): favicon.ico diretta
  //    (la scarica il browser dell'utente, che è nella stessa rete)
  //  - servizio esterno (dominio pubblico): servizio favicon di Google
  function faviconUrl(s) {
    if (s.icon_url) return s.icon_url;
    let u;
    try { u = new URL(s.link); } catch (e) { return null; }
    if (!/^https?:$/.test(u.protocol)) return null;
    const host = u.hostname;
    const isIp = /^\d{1,3}(\.\d{1,3}){3}$/.test(host);
    const isLocal = isIp || !host.includes('.') ||
      /\.(local|lan|home|internal)$/i.test(host);
    if (isLocal) return u.origin + '/favicon.ico';
    return 'https://www.google.com/s2/favicons?domain=' + encodeURIComponent(host) + '&sz=64';
  }

  const ICON_EDIT =
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" ' +
    'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
    '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>';
  const ICON_DEL =
    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" ' +
    'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' +
    '<path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>' +
    '<path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>';
  const LOCK = '<span class="adm-lock" title="Visibile solo da admin">🔒</span>';

  // Emoji pronte all'uso, raggruppate per tema. Le keyword servono alla ricerca.
  const EMOJI_CATS = [
    { name: 'Sistemi & Server', items: [
      ['🖥️', 'pc computer desktop server'], ['💻', 'laptop portatile notebook'],
      ['🧑‍💻', 'sviluppatore dev developer'], ['🖨️', 'stampante printer'],
      ['⌨️', 'tastiera keyboard'], ['🖱️', 'mouse'], ['🕹️', 'joystick controller retro'],
      ['💾', 'floppy salvataggio backup'], ['💿', 'disco cd'], ['📀', 'dvd disco blu-ray'],
      ['🗄️', 'archivio nas storage cassettiera'], ['🗃️', 'archivio schedario'],
      ['🧰', 'cassetta attrezzi toolbox'], ['⚙️', 'ingranaggio impostazioni settings config'],
      ['🛠️', 'strumenti tools manutenzione'], ['🔧', 'chiave inglese wrench'], ['🔨', 'martello'],
    ] },
    { name: 'Rete & Cloud', items: [
      ['🌐', 'globo web internet rete'], ['📡', 'antenna satellite parabola'],
      ['🛰️', 'satellite'], ['📶', 'segnale wifi rete'], ['🔌', 'spina alimentazione power plug'],
      ['🔗', 'collegamento link url'], ['☁️', 'cloud nuvola'], ['🌩️', 'nuvola temporale cloud'],
      ['🚀', 'razzo veloce deploy launch'], ['📥', 'download in scarica'],
      ['📤', 'upload out carica'], ['🔀', 'shuffle proxy reindirizzamento'],
      ['🧭', 'bussola navigazione dashboard'], ['🌍', 'mondo europa web'],
    ] },
    { name: 'Sicurezza', items: [
      ['🔒', 'lucchetto chiuso sicurezza privato'], ['🔓', 'lucchetto aperto'],
      ['🔐', 'lucchetto chiave sicuro'], ['🔑', 'chiave key password'],
      ['🛡️', 'scudo protezione firewall'], ['🚨', 'allarme sirena alert'],
      ['👮', 'poliziotto guardia'], ['🕵️', 'detective spia'], ['🧱', 'muro firewall mattoni'],
      ['🦠', 'virus malware antivirus'], ['👁️', 'occhio monitoraggio watch'],
      ['🔥', 'fuoco firewall'],
    ] },
    { name: 'Media & Intrattenimento', items: [
      ['🎬', 'ciak film cinema'], ['🎞️', 'pellicola film'], ['📺', 'tv televisione'],
      ['📻', 'radio'], ['🎵', 'nota musica music'], ['🎶', 'musica note'],
      ['🎧', 'cuffie audio'], ['🎙️', 'microfono podcast'], ['🎮', 'videogioco gaming'],
      ['📷', 'fotocamera foto photo'], ['📸', 'fotocamera flash'],
      ['🖼️', 'quadro immagine galleria foto'], ['🎨', 'tavolozza arte'],
      ['📚', 'libri libreria'], ['📖', 'libro lettura'], ['🎥', 'videocamera'],
    ] },
    { name: 'Casa & Domotica', items: [
      ['🏠', 'casa home'], ['🏡', 'casa giardino'], ['💡', 'lampadina luce light'],
      ['🔦', 'torcia'], ['🌡️', 'termometro temperatura'], ['❄️', 'neve freddo clima'],
      ['🚪', 'porta door'], ['🛋️', 'divano salotto'], ['🔔', 'campanello notifica bell'],
      ['🛏️', 'letto camera'], ['🚿', 'doccia'], ['🧹', 'scopa pulizia'], ['🌿', 'pianta verde'],
    ] },
    { name: 'Cartelle & Lavoro', items: [
      ['📁', 'cartella folder gruppo'], ['📂', 'cartella aperta folder'],
      ['🗂️', 'cartelle organizer divisori'], ['📧', 'email posta mail'],
      ['✉️', 'busta lettera mail'], ['📨', 'posta in arrivo'],
      ['💬', 'chat messaggio'], ['📞', 'telefono chiamata'], ['☎️', 'telefono fisso'],
      ['📱', 'smartphone cellulare'], ['📅', 'calendario agenda'], ['📇', 'rubrica contatti'],
      ['📝', 'appunti note nota'], ['✅', 'spunta completato ok'],
      ['📊', 'grafico statistiche dashboard'], ['📈', 'grafico crescita'],
      ['📌', 'puntina pin'], ['📍', 'posizione luogo location'],
      ['🏷️', 'etichetta tag categoria'], ['🔖', 'segnalibro bookmark'],
    ] },
    { name: 'Simboli & Colori', items: [
      ['⭐', 'stella preferito'], ['✨', 'scintille brillante'], ['⚡', 'fulmine energia veloce'],
      ['🎯', 'bersaglio obiettivo target'], ['❤️', 'cuore rosso'], ['🔴', 'pallino rosso'],
      ['🟠', 'pallino arancione'], ['🟡', 'pallino giallo'], ['🟢', 'pallino verde'],
      ['🔵', 'pallino blu'], ['🟣', 'pallino viola'], ['⚫', 'pallino nero'], ['⚪', 'pallino bianco'],
      ['🐳', 'balena docker container'], ['🐧', 'pinguino linux'], ['🦊', 'volpe firefox gitlab'],
      ['🤖', 'robot bot automazione'], ['🧠', 'cervello ai intelligenza'],
      ['🔋', 'batteria energia'], ['📦', 'pacco container box'],
    ] },
  ];

  const esc = (s) =>
    String(s ?? '').replace(/[&<>"']/g, (c) =>
      ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const catOf = (s) => (s.category || '').trim();
  const childrenOf = (id) => all.filter((s) => s.parent_id === id);
  const plural = (n) => (n === 1 ? '1 indirizzo' : n + ' indirizzi');

  async function api(payload) {
    const res = await fetch('api/services.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
      body: JSON.stringify(payload),
    });
    return res.json();
  }

  async function catApi(payload) {
    const res = await fetch('api/categories.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
      body: JSON.stringify(payload),
    });
    return res.json();
  }

  async function load() {
    const res = await fetch('api/services.php');
    const data = await res.json();
    all = data.services || [];
    cats = data.categories || [];
    render();
    if (!catModal.hidden) renderCats();
  }

  // Tutte le categorie da mostrare: quelle salvate, più eventuali nomi
  // ancora presenti sui servizi ma non in tabella (difesa).
  function catNames() {
    const names = cats.map((c) => c.name);
    for (const s of all) {
      const c = catOf(s);
      if (c && !names.includes(c)) names.push(c);
    }
    return names;
  }

  function dest(s) {
    if (s.url) return esc(s.link);
    if (s.ip) return esc((s.scheme || 'http') + '://' + s.ip + (s.port ? ':' + s.port : ''));
    return '—';
  }

  function iconHtml(s, fallback) {
    if (s.icon) return `<span class="adm-ico">${esc(s.icon)}</span>`;
    const fav = s.kind === 'folder' ? null : faviconUrl(s);
    return fav
      ? `<img class="adm-ico adm-ico-logo favicon" src="${esc(fav)}" alt="" loading="lazy" data-fallback="${fallback}">`
      : `<span class="adm-ico">${fallback}</span>`;
  }

  function itemCard(s, dragEnabled) {
    // Emoji personalizzata se presente, altrimenti la favicon del servizio;
    // se la favicon non carica, il fallback è l'emoji per tipo (gestito on-error).
    const fb = s.location === 'external' ? '🌐' : '🖥️';
    return `
      <div class="adm-item" data-id="${s.id}" data-drag="${dragEnabled ? 1 : 0}" title="${esc(dest(s))}">
        <span class="adm-grip">⠿</span>
        ${iconHtml(s, fb)}
        <span class="adm-info">
          <span class="adm-name">${esc(s.name)}</span>
          <a class="adm-dest" href="${esc(s.link)}" target="_blank" rel="noopener">${dest(s)}</a>
        </span>
        ${s.is_private ? LOCK : ''}
        <span class="adm-acts">
          <button class="icon-btn" data-edit="${s.id}" title="Modifica" aria-label="Modifica">${ICON_EDIT}</button>
          <button class="icon-btn danger" data-del="${s.id}" title="Elimina" aria-label="Elimina">${ICON_DEL}</button>
        </span>
      </div>`;
  }

  // Cartella: intestazione trascinabile + griglia interna che accetta indirizzi.
  function folderBlock(f, kids, dragEnabled) {
    const cards = kids.map((k) => itemCard(k, dragEnabled)).join('');
    return `
      <div class="adm-folder" data-id="${f.id}" data-drag="${dragEnabled ? 1 : 0}">
        <div class="adm-fold-head">
          <span class="adm-grip">⠿</span>
          ${iconHtml(f, '📁')}
          <span class="adm-info">
            <span class="adm-name">${esc(f.name)}</span>
            <span class="adm-fold-sub">Cartella · ${plural(kids.length)}</span>
          </span>
          ${f.is_private ? LOCK : ''}
          <span class="adm-acts">
            <button class="icon-btn" data-edit="${f.id}" title="Modifica" aria-label="Modifica">${ICON_EDIT}</button>
            <button class="icon-btn danger" data-del="${f.id}" title="Elimina" aria-label="Elimina">${ICON_DEL}</button>
          </span>
        </div>
        <div class="adm-grid adm-grid-nested" data-loc="${f.location}" data-cat="${esc(catOf(f))}" data-parent="${f.id}">
          ${cards || '<div class="adm-drop">Trascina qui gli indirizzi</div>'}
        </div>
      </div>`;
  }

  function matcher(q) {
    if (!q) return () => true;
    return (s) => [s.name, s.description, s.category, s.ip, s.url]
      .some((v) => v && String(v).toLowerCase().includes(q));
  }

  // Una griglia = (posizione, categoria). Contiene indirizzi e cartelle.
  function catSection(loc, catKey, catLabel, muted, m, q, dragEnabled) {
    const nodes = all.filter((s) => s.parent_id === null && s.location === loc && catOf(s) === catKey);
    let cards = '';
    let count = 0;

    for (const node of nodes) {
      if (node.kind === 'folder') {
        const kids = childrenOf(node.id);
        const selfMatch = m(node);
        const vis = selfMatch ? kids : kids.filter(m);
        if (q && !selfMatch && vis.length === 0) continue;
        cards += folderBlock(node, vis, dragEnabled);
        count += vis.length;
      } else {
        if (!m(node)) continue;
        cards += itemCard(node, dragEnabled);
        count += 1;
      }
    }

    if (q && !cards) return '';   // in ricerca nascondi le griglie vuote
    return `
      <div class="adm-cat">
        <div class="adm-cat-head ${muted ? 'muted' : ''}">${esc(catLabel)}<span class="adm-cat-n">${count}</span></div>
        <div class="adm-grid" data-loc="${loc}" data-cat="${esc(catKey)}" data-parent="">
          ${cards || '<div class="adm-drop">Trascina qui</div>'}
        </div>
      </div>`;
  }

  function render() {
    const q = $('filter').value.trim().toLowerCase();
    const dragEnabled = !q;   // riordino/spostamento solo senza filtro attivo
    const m = matcher(q);

    let html = '';
    for (const [loc, locLabel] of LOCS) {
      let sections = '';
      for (const cat of catNames()) {
        sections += catSection(loc, cat, cat, false, m, q, dragEnabled);
      }
      // Bucket "senza categoria"
      sections += catSection(loc, '', 'Senza categoria', true, m, q, dragEnabled);
      html += `
        <section class="adm-loc">
          <h2 class="adm-loc-head"><span class="dot dot-${loc === 'external' ? 'ext' : 'int'}"></span> ${locLabel}</h2>
          ${sections}
        </section>`;
    }
    board.innerHTML = html;
    $('empty').hidden = all.length > 0;
  }

  // ---- Drag & drop tra griglie (sposta + cambia categoria/tipo/cartella) ----
  // Trova l'elemento davanti al quale inserire, dato il puntatore.
  function itemAfter(grid, x, y) {
    const items = [...grid.querySelectorAll(':scope > .adm-item:not(.dragging), :scope > .adm-folder:not(.dragging)')];
    for (const it of items) {
      const r = it.getBoundingClientRect();
      const cx = r.left + r.width / 2;
      const cy = r.top + r.height / 2;
      if (y < cy - r.height / 2) return it;                      // riga superiore
      if (Math.abs(y - cy) <= r.height / 2 && x < cx) return it; // stessa riga, a sinistra
    }
    return null;
  }

  // Il trascinamento usa i pointer events invece del drag&drop HTML5: il drop
  // nativo non viene accettato quando la pagina si riassesta durante il
  // trascinamento (le griglie cambiano altezza) e su touch non funziona affatto.
  const drag = { node: null, parent: null, next: null, on: false };
  let press = null;        // pressione in corso, prima della soglia di movimento
  let justDragged = false; // evita che il clic finale apra un form

  // Legge la disposizione attuale: solo le griglie di primo livello, i figli
  // prendono categoria/posizione dalla cartella in cui si trovano ora.
  function currentItems() {
    const items = [];
    for (const g of board.querySelectorAll('.adm-grid:not(.adm-grid-nested)')) {
      const loc = g.dataset.loc;
      const cat = g.dataset.cat || '';
      for (const el of g.querySelectorAll(':scope > .adm-item, :scope > .adm-folder')) {
        items.push({ id: el.dataset.id, category: cat, location: loc, parent_id: null });
        if (!el.classList.contains('adm-folder')) continue;
        const nested = el.querySelector(':scope > .adm-grid');
        if (!nested) continue;
        for (const kid of nested.querySelectorAll(':scope > .adm-item')) {
          items.push({ id: kid.dataset.id, category: cat, location: loc, parent_id: el.dataset.id });
        }
      }
    }
    return items;
  }

  // Nessuna griglia resta "vuota e invisibile" durante il trascinamento:
  // il segnaposto tiene l'altezza e resta un bersaglio valido.
  function refreshPlaceholders() {
    for (const g of board.querySelectorAll('.adm-grid')) {
      const hasNodes = g.querySelector(':scope > .adm-item, :scope > .adm-folder');
      const ph = g.querySelector(':scope > .adm-drop');
      if (!hasNodes && !ph) {
        const d = document.createElement('div');
        d.className = 'adm-drop';
        d.textContent = g.dataset.parent ? 'Trascina qui gli indirizzi' : 'Trascina qui';
        g.appendChild(d);
      } else if (hasNodes && ph) {
        ph.remove();
      }
    }
  }

  function dragBegin(node) {
    drag.node = node;
    drag.parent = node.parentElement;
    drag.next = node.nextElementSibling;
    drag.on = true;
    node.classList.add('dragging');
    document.body.classList.add('is-dragging');
  }

  function dragTo(x, y) {
    // il nodo trascinato ha pointer-events:none, quindi non intercetta se stesso
    const el = document.elementFromPoint(x, y);
    const grid = el && el.closest ? el.closest('.adm-grid') : null;
    if (!grid) return;
    // Le cartelle non si annidano: niente drop dentro un'altra cartella.
    if (drag.node.classList.contains('adm-folder') && grid.dataset.parent) return;

    board.querySelectorAll('.adm-grid.over').forEach((g) => g.classList.remove('over'));
    grid.classList.add('over');

    const after = itemAfter(grid, x, y);
    if (after && after !== drag.node) grid.insertBefore(drag.node, after);
    else if (!after && drag.node.parentElement !== grid) grid.appendChild(drag.node);
    else if (!after && grid.lastElementChild !== drag.node) grid.appendChild(drag.node);
    refreshPlaceholders();
  }

  function dragClean() {
    if (drag.node) drag.node.classList.remove('dragging');
    board.querySelectorAll('.adm-grid.over').forEach((g) => g.classList.remove('over'));
    document.body.classList.remove('is-dragging');
    drag.node = null;
    drag.parent = null;
    drag.next = null;
    drag.on = false;
  }

  // Annulla: il nodo torna dove era.
  function dragAbort() {
    if (drag.node && drag.parent) {
      if (drag.next) drag.parent.insertBefore(drag.node, drag.next);
      else drag.parent.appendChild(drag.node);
    }
    dragClean();
    refreshPlaceholders();
  }

  function autoScroll(y) {
    const edge = 90;
    if (y < edge) window.scrollBy(0, -Math.ceil((edge - y) / 4));
    else if (y > window.innerHeight - edge) window.scrollBy(0, Math.ceil((y - window.innerHeight + edge) / 4));
  }

  board.addEventListener('pointerdown', (e) => {
    if (e.button) return;                                  // solo tasto principale
    if (e.target.closest('button, a')) return;             // azioni e link restano cliccabili
    const node = e.target.closest('.adm-item, .adm-folder');
    if (!node || node.dataset.drag !== '1') return;
    // Da touch si parte dalla maniglia ⠿, così la pagina resta scorrevole.
    if (e.pointerType === 'touch' && !e.target.closest('.adm-grip')) return;
    press = { node, x: e.clientX, y: e.clientY };
  });

  window.addEventListener('pointermove', (e) => {
    if (!press) return;
    if (!drag.on) {
      // soglia: sotto i 5px è un clic, non un trascinamento
      if (Math.abs(e.clientX - press.x) < 5 && Math.abs(e.clientY - press.y) < 5) return;
      dragBegin(press.node);
    }
    e.preventDefault();
    autoScroll(e.clientY);
    dragTo(e.clientX, e.clientY);
  }, { passive: false });

  window.addEventListener('pointerup', async () => {
    const wasDragging = drag.on;
    press = null;
    if (!wasDragging) return;
    justDragged = true;
    setTimeout(() => { justDragged = false; }, 0);
    const items = currentItems();
    dragClean();
    await api({ action: 'reorder', items });
    await load();
  });

  window.addEventListener('pointercancel', () => {
    press = null;
    if (drag.on) dragAbort();
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && drag.on) {
      press = null;
      dragAbort();
    }
  });

  // ---- Form ----
  // Opzioni della select categoria (le categorie salvate: niente da riscrivere)
  function fillCatOptions(selected) {
    const sel = form.category;
    const names = catNames();
    let html = '<option value="">— Senza categoria —</option>';
    for (const n of names) html += `<option value="${esc(n)}">${esc(n)}</option>`;
    if (selected && !names.includes(selected)) {
      html += `<option value="${esc(selected)}">${esc(selected)}</option>`;
    }
    html += `<option value="${NEW_CAT}">➕ Nuova categoria…</option>`;
    sel.innerHTML = html;
    sel.value = selected || '';
    catNew.hidden = true;
    catNew.value = '';
  }

  function setCategory(value) {
    fillCatOptions((value || '').trim());
  }

  // Opzioni della select cartella (tutte le cartelle, tranne se stessa)
  function fillFolderOptions(excludeId) {
    const sel = form.parent_id;
    let html = '<option value="">— Nessuna (in griglia) —</option>';
    for (const f of all.filter((s) => s.kind === 'folder' && s.id !== excludeId)) {
      const where = f.location === 'external' ? '🌐' : '🖥️';
      const cat = catOf(f) ? ' · ' + catOf(f) : '';
      html += `<option value="${f.id}">📁 ${esc(f.name)} (${where}${esc(cat)})</option>`;
    }
    sel.innerHTML = html;
  }

  // Mostra/nasconde i campi in base al tipo (indirizzo o cartella)
  function applyKind(kind) {
    const isFolder = kind === 'folder';
    form.querySelectorAll('.fld-addr').forEach((el) => { el.hidden = isFolder; });
    $('fld-folder').hidden = isFolder;
  }

  // Dentro una cartella, categoria e posizione le decide la cartella.
  function applyParent() {
    const inFolder = form.kind.value !== 'folder' && !!form.parent_id.value;
    const folder = inFolder ? all.find((s) => s.id === Number(form.parent_id.value)) : null;
    if (folder) {
      setCategory(catOf(folder));
      const radio = form.querySelector(`input[name="location"][value="${folder.location}"]`);
      if (radio) radio.checked = true;
    }
    form.category.disabled = inFolder;
    catNew.disabled = inFolder;
    form.querySelectorAll('input[name="location"]').forEach((r) => { r.disabled = inFolder; });
    $('fld-cat').classList.toggle('is-locked', inFolder);
    $('fld-loc').classList.toggle('is-locked', inFolder);
    $('inherit-hint').hidden = !inFolder;
  }

  function openModal(svc, kind) {
    const k = svc ? (svc.kind || 'link') : (kind || 'link');
    formError.hidden = true;
    form.reset();
    form.kind.value = k;
    $('modal-title').textContent = svc
      ? (k === 'folder' ? 'Modifica cartella' : 'Modifica indirizzo')
      : (k === 'folder' ? 'Nuova cartella' : 'Nuovo indirizzo');
    form.id.value = svc ? svc.id : '';

    fillFolderOptions(svc ? svc.id : 0);
    setCategory(svc ? svc.category : '');   // la categoria resta anche in modifica

    if (svc) {
      form.name.value = svc.name || '';
      form.description.value = svc.description || '';
      form.ip.value = svc.ip || '';
      form.port.value = svc.port ?? '';
      form.url.value = svc.url || '';
      form.icon.value = svc.icon || '';
      form.icon_url.value = svc.icon_url || '';
      form.scheme.value = svc.scheme || 'http';
      form.parent_id.value = svc.parent_id ? String(svc.parent_id) : '';
      const loc = form.querySelector(`input[name="location"][value="${svc.location}"]`);
      if (loc) loc.checked = true;
      const priv = form.querySelector(`input[name="is_private"][value="${svc.is_private ? '1' : '0'}"]`);
      if (priv) priv.checked = true;
    } else {
      form.parent_id.value = '';
    }

    applyKind(k);
    applyParent();

    // Sincronizza il selettore emoji e chiudine il popover
    emojiPop.hidden = true;
    emojiSearch.value = '';
    syncEmoji();
    modal.hidden = false;
    modal.style.display = 'grid';
    form.name.focus();
  }
  function closeModal() {
    modal.hidden = true;
    modal.style.display = 'none';
  }

  form.category.addEventListener('change', () => {
    const isNew = form.category.value === NEW_CAT;
    catNew.hidden = !isNew;
    if (isNew) catNew.focus();
  });
  form.parent_id.addEventListener('change', applyParent);

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    formError.hidden = true;

    let category = form.category.value;
    if (category === NEW_CAT) category = catNew.value.trim();

    const payload = {
      action: form.id.value ? 'update' : 'create',
      id: form.id.value,
      kind: form.kind.value,
      parent_id: form.kind.value === 'folder' ? '' : (form.parent_id.value || ''),
      name: form.name.value.trim(),
      description: form.description.value.trim(),
      ip: form.ip.value.trim(),
      port: form.port.value,
      url: form.url.value.trim(),
      scheme: form.scheme.value,
      icon: form.icon.value,
      icon_url: form.icon_url.value.trim(),
      category,
      location: form.location.value,
      is_private: form.is_private.value,
    };

    const r = await api(payload);
    if (r.error) {
      formError.textContent = r.error;
      formError.hidden = false;
      return;
    }
    closeModal();
    load();
  });

  // Favicon non caricata -> sostituisci con l'emoji di fallback.
  // (l'evento 'error' delle <img> non fa bubbling: si cattura in fase di capture)
  board.addEventListener('error', (e) => {
    const img = e.target;
    if (img.tagName === 'IMG' && img.classList.contains('favicon')) {
      const span = document.createElement('span');
      span.className = 'adm-ico';
      span.textContent = img.dataset.fallback || '🖥️';
      img.replaceWith(span);
    }
  }, true);

  board.addEventListener('click', async (e) => {
    if (justDragged) return;   // il clic che chiude un trascinamento non apre nulla
    const edit = e.target.closest('[data-edit]');
    const del = e.target.closest('[data-del]');
    if (edit) {
      const s = all.find((x) => x.id == edit.dataset.edit);
      openModal(s);
    } else if (del) {
      const s = all.find((x) => x.id == del.dataset.del);
      if (!s) return;
      const kids = s.kind === 'folder' ? childrenOf(s.id).length : 0;
      const msg = s.kind === 'folder'
        ? `Eliminare la cartella "${s.name}"?` +
          (kids ? `\nI ${kids} indirizzi dentro non vengono cancellati: tornano nella griglia.` : '')
        : `Eliminare "${s.name}"?`;
      if (confirm(msg)) {
        await api({ action: 'delete', id: s.id });
        load();
      }
    }
  });

  // ---- Gestione categorie ----
  function renderCats() {
    const box = $('cat-box');
    if (!cats.length) {
      box.innerHTML = '<p class="empty">Nessuna categoria salvata.</p>';
      return;
    }
    box.innerHTML = cats.map((c, i) => {
      const n = all.filter((s) => catOf(s) === c.name).length;
      return `
        <div class="cat-row" data-id="${c.id}">
          <span class="cat-name">${esc(c.name)}</span>
          <span class="adm-cat-n">${n}</span>
          <span class="adm-acts">
            <button class="icon-btn" data-up="${c.id}" ${i === 0 ? 'disabled' : ''} title="Sposta su" aria-label="Sposta su">▲</button>
            <button class="icon-btn" data-down="${c.id}" ${i === cats.length - 1 ? 'disabled' : ''} title="Sposta giù" aria-label="Sposta giù">▼</button>
            <button class="icon-btn" data-ren="${c.id}" title="Rinomina" aria-label="Rinomina">${ICON_EDIT}</button>
            <button class="icon-btn danger" data-cdel="${c.id}" title="Elimina" aria-label="Elimina">${ICON_DEL}</button>
          </span>
        </div>`;
    }).join('');
  }

  function openCats() {
    $('cat-error').hidden = true;
    $('cat-add-name').value = '';
    renderCats();
    catModal.hidden = false;
    catModal.style.display = 'grid';
    $('cat-add-name').focus();
  }
  function closeCats() {
    catModal.hidden = true;
    catModal.style.display = 'none';
  }

  async function runCat(payload) {
    const r = await catApi(payload);
    if (r.error) {
      $('cat-error').textContent = r.error;
      $('cat-error').hidden = false;
      return false;
    }
    $('cat-error').hidden = true;
    cats = r.categories || cats;
    await load();          // ricarica servizi: le griglie seguono le categorie
    renderCats();
    return true;
  }

  $('cat-add-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const name = $('cat-add-name').value.trim();
    if (!name) return;
    if (await runCat({ action: 'create', name })) $('cat-add-name').value = '';
  });

  $('cat-box').addEventListener('click', async (e) => {
    const btn = e.target.closest('button');
    if (!btn) return;
    const ids = cats.map((c) => c.id);

    if (btn.dataset.up || btn.dataset.down) {
      const id = Number(btn.dataset.up || btn.dataset.down);
      const i = ids.indexOf(id);
      const j = btn.dataset.up ? i - 1 : i + 1;
      if (i < 0 || j < 0 || j >= ids.length) return;
      [ids[i], ids[j]] = [ids[j], ids[i]];
      await runCat({ action: 'reorder', ids });
      return;
    }
    if (btn.dataset.ren) {
      const c = cats.find((x) => x.id === Number(btn.dataset.ren));
      if (!c) return;
      const name = prompt('Nuovo nome della categoria:', c.name);
      if (name === null) return;
      if (name.trim() === '' || name.trim() === c.name) return;
      await runCat({ action: 'rename', id: c.id, name: name.trim() });
      return;
    }
    if (btn.dataset.cdel) {
      const c = cats.find((x) => x.id === Number(btn.dataset.cdel));
      if (!c) return;
      const n = all.filter((s) => catOf(s) === c.name).length;
      const msg = `Eliminare la categoria "${c.name}"?` +
        (n ? `\nI ${n} elementi che la usano restano, in "Senza categoria".` : '');
      if (confirm(msg)) await runCat({ action: 'delete', id: c.id });
    }
  });

  // ---- Selettore emoji ----
  const emojiPop = $('emoji-pop');
  const emojiGrid = $('emoji-grid');
  const emojiSearch = $('emoji-search');
  const emojiCurrent = $('emoji-current');
  const emojiLabel = $('emoji-label');

  function buildEmojiGrid(q) {
    q = (q || '').trim().toLowerCase();
    let html = '';
    for (const cat of EMOJI_CATS) {
      const items = cat.items.filter(([e, k]) => !q || k.includes(q) || e === q);
      if (!items.length) continue;
      html += `<div class="emoji-cat">${esc(cat.name)}</div><div class="emoji-row">`;
      for (const [e, k] of items) {
        const sel = form.icon.value === e ? ' selected' : '';
        html += `<button type="button" class="emoji-item${sel}" data-emoji="${esc(e)}" title="${esc(k)}">${e}</button>`;
      }
      html += '</div>';
    }
    emojiGrid.innerHTML = html || '<div class="emoji-none">Nessuna emoji trovata</div>';
  }

  function syncEmoji() {
    const v = form.icon.value;
    const isFolder = form.kind.value === 'folder';
    emojiCurrent.textContent = v || (isFolder ? '📁' : '🙂');
    emojiCurrent.classList.toggle('is-empty', !v);
    emojiLabel.textContent = v ? 'Emoji selezionata' : "Scegli un'emoji…";
  }
  function setIcon(v) { form.icon.value = v || ''; syncEmoji(); }
  function openEmojiPop() { emojiPop.hidden = false; buildEmojiGrid(emojiSearch.value); emojiSearch.focus(); }
  function closeEmojiPop() { emojiPop.hidden = true; }

  $('emoji-trigger').addEventListener('click', () => {
    emojiPop.hidden ? openEmojiPop() : closeEmojiPop();
  });
  $('emoji-clear').addEventListener('click', () => { setIcon(''); if (!emojiPop.hidden) buildEmojiGrid(emojiSearch.value); });
  emojiSearch.addEventListener('input', () => buildEmojiGrid(emojiSearch.value));
  emojiGrid.addEventListener('click', (e) => {
    const b = e.target.closest('.emoji-item');
    if (!b) return;
    setIcon(b.dataset.emoji);
    closeEmojiPop();
  });
  // Chiudi il popover cliccando fuori dal campo emoji
  document.addEventListener('click', (e) => {
    if (!emojiPop.hidden && !e.target.closest('.emoji-field')) closeEmojiPop();
  });

  $('btn-add').addEventListener('click', () => openModal(null, 'link'));
  $('btn-add-folder').addEventListener('click', () => openModal(null, 'folder'));
  $('btn-cats').addEventListener('click', openCats);
  $('cancel').addEventListener('click', closeModal);
  $('modal-close').addEventListener('click', closeModal);
  $('cat-close').addEventListener('click', closeCats);
  $('cat-done').addEventListener('click', closeCats);
  modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
  catModal.addEventListener('click', (e) => { if (e.target === catModal) closeCats(); });
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    if (!emojiPop.hidden) { closeEmojiPop(); return; }
    if (!catModal.hidden) { closeCats(); return; }
    closeModal();
  });
  $('filter').addEventListener('input', render);

  load();
})();
