(() => {
  'use strict';
  let all = [];        // indirizzi + cartelle (i privati arrivano solo se admin)
  let cats = [];       // categorie salvate, nell'ordine scelto in admin
  let isAdmin = false;
  const open = new Set();   // id delle cartelle aperte

  const els = {
    search: document.getElementById('search'),
    internal: document.getElementById('col-internal'),
    external: document.getElementById('col-external'),
    emptyInt: document.getElementById('empty-internal'),
    emptyExt: document.getElementById('empty-external'),
    countInt: document.getElementById('count-int'),
    countExt: document.getElementById('count-ext'),
    noRes: document.getElementById('no-results'),
  };

  const esc = (s) =>
    String(s ?? '').replace(/[&<>"']/g, (c) =>
      ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  const catOf = (s) => (s.category || '').trim();
  const childrenOf = (id) => all.filter((s) => s.parent_id === id);
  const LOCK = '<span class="tile-lock" title="Visibile solo da admin">🔒</span>';

  // URL della favicon del servizio (icon_url manuale, altrimenti auto-rilevata).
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

  function card(s) {
    const host = s.url
      ? esc(s.link.replace(/^https?:\/\//, ''))
      : esc([s.ip, s.port].filter(Boolean).join(':'));
    const tip = esc([s.name, s.description, host].filter(Boolean).join(' · '));
    const fb = s.location === 'external' ? '🌐' : '🖥️';
    let ico;
    if (s.icon) {
      ico = esc(s.icon);
    } else {
      const fav = faviconUrl(s);
      ico = fav
        ? `<img class="favicon" src="${esc(fav)}" alt="" loading="lazy" data-fallback="${fb}">`
        : fb;
    }
    return `
      <a class="tile" href="${esc(s.link)}" target="_blank" rel="noopener" title="${tip}">
        ${isAdmin && s.is_private ? LOCK : ''}
        <div class="tile-ico">${ico}</div>
        <div class="tile-name">${esc(s.name)}</div>
        <div class="tile-host">${host}</div>
      </a>`;
  }

  // Cartella: mattonella che apre/chiude il pannello con gli indirizzi dentro.
  function folderCard(f, kids, forceOpen) {
    const isOpen = forceOpen || open.has(f.id);
    const ico = f.icon ? esc(f.icon) : '📁';
    const n = kids.length;
    const sub = n === 1 ? '1 indirizzo' : n + ' indirizzi';
    const inner = kids.length
      ? `<div class="cards">${kids.map(card).join('')}</div>`
      : '<p class="folder-empty">Cartella vuota.</p>';
    return `
      <button type="button" class="tile tile-folder${isOpen ? ' open' : ''}"
              data-folder="${f.id}" aria-expanded="${isOpen}" title="${esc(f.name)}">
        ${isAdmin && f.is_private ? LOCK : ''}
        <span class="fold-caret">▾</span>
        <div class="tile-ico">${ico}</div>
        <div class="tile-name">${esc(f.name)}</div>
        <div class="tile-host">${sub}</div>
      </button>
      <div class="folder-panel"${isOpen ? '' : ' hidden'} data-panel="${f.id}">${inner}</div>`;
  }

  // Tutte le categorie da mostrare, nell'ordine salvato in admin.
  function catNames() {
    const names = cats.map((c) => c.name);
    for (const s of all) {
      const c = catOf(s);
      if (c && !names.includes(c)) names.push(c);
    }
    return names;
  }

  // Mattonelle di una (posizione, categoria): indirizzi e cartelle, in ordine.
  function group(loc, catKey, m, q) {
    const nodes = all.filter((s) => s.parent_id === null && s.location === loc && catOf(s) === catKey);
    let cards = '';
    let count = 0;
    for (const node of nodes) {
      if (node.kind === 'folder') {
        const kids = childrenOf(node.id);
        const selfMatch = m(node);
        const vis = selfMatch ? kids : kids.filter(m);
        if (q && !selfMatch && vis.length === 0) continue;
        // in ricerca la cartella si apre da sola per mostrare i risultati dentro
        cards += folderCard(node, vis, !!q && vis.length > 0);
        count += vis.length;
      } else {
        if (!m(node)) continue;
        cards += card(node);
        count += 1;
      }
    }
    return { cards, count };
  }

  // Raggruppa per categoria; le voci senza categoria vanno in coda sotto "Altri".
  function column(loc, m, q) {
    const html = [];
    let count = 0;
    for (const cat of catNames()) {
      const g = group(loc, cat, m, q);
      if (!g.cards) continue;
      html.push(`<div class="group-title">${esc(cat)}</div>`);
      html.push(`<div class="cards">${g.cards}</div>`);
      count += g.count;
    }
    const rest = group(loc, '', m, q);
    if (rest.cards) {
      if (html.length) html.push('<div class="group-title muted-title">Altri</div>');
      html.push(`<div class="cards">${rest.cards}</div>`);
      count += rest.count;
    }
    return { html: html.join(''), count };
  }

  // Favicon non caricata -> ripiego sull'emoji (l'evento 'error' non fa bubbling).
  document.addEventListener('error', (e) => {
    const img = e.target;
    if (img.tagName === 'IMG' && img.classList.contains('favicon')) {
      img.replaceWith(document.createTextNode(img.dataset.fallback || ''));
    }
  }, true);

  function render() {
    const q = els.search.value.trim().toLowerCase();
    const m = (s) =>
      !q ||
      (s.name && s.name.toLowerCase().includes(q)) ||
      (s.description && s.description.toLowerCase().includes(q)) ||
      (s.category && s.category.toLowerCase().includes(q)) ||
      (s.ip && s.ip.toLowerCase().includes(q)) ||
      (s.url && s.url.toLowerCase().includes(q));

    const internal = column('internal', m, q);
    const external = column('external', m, q);

    els.internal.innerHTML = internal.html;
    els.external.innerHTML = external.html;
    els.countInt.textContent = internal.count;
    els.countExt.textContent = external.count;
    els.emptyInt.hidden = internal.count > 0;
    els.emptyExt.hidden = external.count > 0;
    els.noRes.hidden = !(q && internal.count === 0 && external.count === 0);
  }

  async function load() {
    try {
      const res = await fetch('api/services.php');
      const data = await res.json();
      all = data.services || [];
      cats = data.categories || [];
      isAdmin = !!data.admin;
      render();
    } catch (e) {
      els.internal.innerHTML = '<p class="empty">Errore di caricamento.</p>';
    }
  }

  // Clic su una cartella: apre/chiude (lo stato resta anche dopo la ricerca)
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.tile-folder');
    if (!btn) return;
    const id = Number(btn.dataset.folder);
    if (open.has(id)) open.delete(id);
    else open.add(id);
    render();
  });

  els.search.addEventListener('input', render);
  // "/" mette il focus sulla ricerca
  document.addEventListener('keydown', (e) => {
    if (e.key === '/' && document.activeElement !== els.search) {
      e.preventDefault();
      els.search.focus();
    }
  });

  load();
})();
