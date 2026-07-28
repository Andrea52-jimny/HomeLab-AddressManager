(() => {
  'use strict';
  const CSRF = document.querySelector('meta[name="csrf"]').content;
  let all = [];

  const $ = (id) => document.getElementById(id);
  const modal = $('modal');
  const form = $('svc-form');
  const board = $('board');
  const formError = $('form-error');

  const LOCS = [['internal', '🖥️ Interni'], ['external', '🌐 Esterni']];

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
      ['🔒', 'lucchetto chiuso sicurezza'], ['🔓', 'lucchetto aperto'],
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
    { name: 'Comunicazione & Lavoro', items: [
      ['📧', 'email posta mail'], ['✉️', 'busta lettera mail'], ['📨', 'posta in arrivo'],
      ['💬', 'chat messaggio'], ['📞', 'telefono chiamata'], ['☎️', 'telefono fisso'],
      ['📱', 'smartphone cellulare'], ['📅', 'calendario agenda'], ['📇', 'rubrica contatti'],
      ['📝', 'appunti note nota'], ['✅', 'spunta completato ok'],
      ['📊', 'grafico statistiche dashboard'], ['📈', 'grafico crescita'],
      ['🗂️', 'cartelle organizer'], ['📌', 'puntina pin'], ['📍', 'posizione luogo location'],
      ['🏷️', 'etichetta tag'], ['🔖', 'segnalibro bookmark'],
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

  async function api(payload) {
    const res = await fetch('api/services.php', {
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
    render();
    refreshCategories();
  }

  // Popola il datalist con le categorie esistenti
  function refreshCategories() {
    const cats = [...new Set(all.map((s) => (s.category || '').trim()).filter(Boolean))].sort();
    document.getElementById('cat-list').innerHTML =
      cats.map((c) => `<option value="${esc(c)}">`).join('');
  }

  function dest(s) {
    if (s.url) return esc(s.link);
    if (s.ip) return esc((s.scheme || 'http') + '://' + s.ip + (s.port ? ':' + s.port : ''));
    return '—';
  }

  function itemCard(s, dragEnabled) {
    // Emoji personalizzata se presente, altrimenti la favicon del servizio;
    // se la favicon non carica, il fallback è l'emoji per tipo (gestito on-error).
    const fb = s.location === 'external' ? '🌐' : '🖥️';
    let iconHtml;
    if (s.icon) {
      iconHtml = `<span class="adm-ico">${esc(s.icon)}</span>`;
    } else {
      const fav = faviconUrl(s);
      iconHtml = fav
        ? `<img class="adm-ico adm-ico-logo favicon" src="${esc(fav)}" alt="" loading="lazy" data-fallback="${fb}">`
        : `<span class="adm-ico">${fb}</span>`;
    }
    return `
      <div class="adm-item" data-id="${s.id}" draggable="${dragEnabled}" title="${esc(dest(s))}">
        <span class="adm-grip">⠿</span>
        ${iconHtml}
        <span class="adm-info">
          <span class="adm-name">${esc(s.name)}</span>
          <a class="adm-dest" href="${esc(s.link)}" target="_blank" rel="noopener">${dest(s)}</a>
        </span>
        <span class="adm-acts">
          <button class="icon-btn" data-edit="${s.id}" title="Modifica" aria-label="Modifica">${ICON_EDIT}</button>
          <button class="icon-btn danger" data-del="${s.id}" title="Elimina" aria-label="Elimina">${ICON_DEL}</button>
        </span>
      </div>`;
  }

  function catGrid(loc, catKey, catLabel, muted, items, dragEnabled) {
    const cards = items.map((s) => itemCard(s, dragEnabled)).join('');
    return `
      <div class="adm-cat">
        <div class="adm-cat-head ${muted ? 'muted' : ''}">${esc(catLabel)}<span class="adm-cat-n">${items.length}</span></div>
        <div class="adm-grid" data-loc="${loc}" data-cat="${esc(catKey)}">
          ${cards || '<div class="adm-drop">Trascina qui</div>'}
        </div>
      </div>`;
  }

  function render() {
    const q = $('filter').value.trim().toLowerCase();
    const dragEnabled = !q; // riordino/spostamento solo senza filtro attivo
    const match = (s) =>
      !q || (s.name && s.name.toLowerCase().includes(q)) ||
      (s.description && s.description.toLowerCase().includes(q)) ||
      (s.category && s.category.toLowerCase().includes(q));

    // Elenco categorie presenti (unione globale) per creare griglie simmetriche
    const cats = [...new Set(all.map((s) => (s.category || '').trim()).filter(Boolean))]
      .sort((a, b) => a.localeCompare(b));

    let html = '';
    let total = 0;
    for (const [loc, locLabel] of LOCS) {
      let sections = '';
      for (const cat of cats) {
        const items = all.filter((s) => s.location === loc && (s.category || '').trim() === cat && match(s));
        if (q && items.length === 0) continue; // in ricerca nascondi griglie vuote
        sections += catGrid(loc, cat, cat, false, items, dragEnabled);
      }
      // Bucket "senza categoria"
      const none = all.filter((s) => s.location === loc && !(s.category || '').trim() && match(s));
      if (!(q && none.length === 0)) {
        sections += catGrid(loc, '', 'Senza categoria', true, none, dragEnabled);
      }
      total += all.filter((s) => s.location === loc && match(s)).length;
      html += `
        <section class="adm-loc">
          <h2 class="adm-loc-head"><span class="dot dot-${loc === 'external' ? 'ext' : 'int'}"></span> ${locLabel}</h2>
          ${sections}
        </section>`;
    }
    board.innerHTML = html;
    $('empty').hidden = all.length > 0;
  }

  // ---- Drag & drop tra griglie (sposta + cambia categoria/tipo) ----
  // Trova l'elemento davanti al quale inserire, dato il puntatore.
  function itemAfter(grid, x, y) {
    const items = [...grid.querySelectorAll('.adm-item:not(.dragging)')];
    for (const it of items) {
      const r = it.getBoundingClientRect();
      const cx = r.left + r.width / 2;
      const cy = r.top + r.height / 2;
      if (y < cy - r.height / 2) return it;                 // riga superiore
      if (Math.abs(y - cy) <= r.height / 2 && x < cx) return it; // stessa riga, a sinistra
    }
    return null;
  }

  board.addEventListener('dragstart', (e) => {
    const it = e.target.closest('.adm-item');
    if (!it || it.getAttribute('draggable') !== 'true') return;
    it.classList.add('dragging');
    e.dataTransfer.effectAllowed = 'move';
  });
  board.addEventListener('dragend', (e) => {
    const it = e.target.closest('.adm-item');
    if (it) it.classList.remove('dragging');
    board.querySelectorAll('.adm-grid.over').forEach((g) => g.classList.remove('over'));
  });
  board.addEventListener('dragover', (e) => {
    const grid = e.target.closest('.adm-grid');
    const dragging = board.querySelector('.dragging');
    if (!grid || !dragging) return;
    e.preventDefault();
    board.querySelectorAll('.adm-grid.over').forEach((g) => g.classList.remove('over'));
    grid.classList.add('over');
    const ph = grid.querySelector('.adm-drop');
    if (ph) ph.remove();
    const after = itemAfter(grid, e.clientX, e.clientY);
    if (after) grid.insertBefore(dragging, after);
    else grid.appendChild(dragging);
  });
  board.addEventListener('drop', async (e) => {
    e.preventDefault();
    board.querySelectorAll('.adm-grid.over').forEach((g) => g.classList.remove('over'));
    const items = [];
    for (const g of board.querySelectorAll('.adm-grid')) {
      const loc = g.dataset.loc;
      const cat = g.dataset.cat || '';
      for (const el of g.querySelectorAll('.adm-item')) {
        items.push({ id: el.dataset.id, category: cat, location: loc });
      }
    }
    await api({ action: 'reorder', items });
    await load();
  });

  function openModal(svc) {
    formError.hidden = true;
    form.reset();
    $('modal-title').textContent = svc ? 'Modifica servizio' : 'Nuovo servizio';
    form.id.value = svc ? svc.id : '';
    if (svc) {
      form.name.value = svc.name || '';
      form.description.value = svc.description || '';
      form.ip.value = svc.ip || '';
      form.port.value = svc.port ?? '';
      form.url.value = svc.url || '';
      form.icon.value = svc.icon || '';
      form.icon_url.value = svc.icon_url || '';
      form.scheme.value = svc.scheme || 'http';
      form.querySelector(`input[name="location"][value="${svc.location}"]`).checked = true;
    }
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

  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    formError.hidden = true;
    const fd = new FormData(form);
    const payload = Object.fromEntries(fd.entries());
    payload.action = payload.id ? 'update' : 'create';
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
    const edit = e.target.closest('[data-edit]');
    const del = e.target.closest('[data-del]');
    if (edit) {
      const s = all.find((x) => x.id == edit.dataset.edit);
      openModal(s);
    } else if (del) {
      const s = all.find((x) => x.id == del.dataset.del);
      if (confirm(`Eliminare "${s.name}"?`)) {
        await api({ action: 'delete', id: s.id });
        load();
      }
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
    emojiCurrent.textContent = v || '🙂';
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

  $('btn-add').addEventListener('click', () => openModal(null));
  $('cancel').addEventListener('click', closeModal);
  $('modal-close').addEventListener('click', closeModal);
  modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
  document.addEventListener('keydown', (e) => {
    if (e.key !== 'Escape') return;
    if (!emojiPop.hidden) { closeEmojiPop(); return; }
    closeModal();
  });
  $('filter').addEventListener('input', render);

  load();
})();
