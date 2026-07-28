(() => {
  'use strict';
  let all = [];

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
        <div class="tile-ico">${ico}</div>
        <div class="tile-name">${esc(s.name)}</div>
        <div class="tile-host">${host}</div>
      </a>`;
  }

  // Favicon non caricata -> ripiego sull'emoji (l'evento 'error' non fa bubbling).
  document.addEventListener('error', (e) => {
    const img = e.target;
    if (img.tagName === 'IMG' && img.classList.contains('favicon')) {
      img.replaceWith(document.createTextNode(img.dataset.fallback || ''));
    }
  }, true);

  // Raggruppa mantenendo l'ordine di sort_order; le voci senza categoria vanno in coda.
  function grouped(list) {
    const groups = new Map();
    for (const s of list) {
      const key = (s.category || '').trim();
      if (!groups.has(key)) groups.set(key, []);
      groups.get(key).push(s);
    }
    // categorie con nome prima (ordine di apparizione), "" per ultimo
    const named = [...groups.keys()].filter((k) => k !== '');
    const html = [];
    for (const key of named) {
      html.push(`<div class="group-title">${esc(key)}</div>`);
      html.push(`<div class="cards">${groups.get(key).map(card).join('')}</div>`);
    }
    if (groups.has('')) {
      if (named.length) html.push(`<div class="group-title muted-title">Altri</div>`);
      html.push(`<div class="cards">${groups.get('').map(card).join('')}</div>`);
    }
    return html.join('');
  }

  function render() {
    const q = els.search.value.trim().toLowerCase();
    const match = (s) =>
      !q ||
      (s.name && s.name.toLowerCase().includes(q)) ||
      (s.description && s.description.toLowerCase().includes(q)) ||
      (s.category && s.category.toLowerCase().includes(q)) ||
      (s.ip && s.ip.toLowerCase().includes(q)) ||
      (s.url && s.url.toLowerCase().includes(q));

    const internal = all.filter((s) => s.location === 'internal' && match(s));
    const external = all.filter((s) => s.location === 'external' && match(s));

    els.internal.innerHTML = grouped(internal);
    els.external.innerHTML = grouped(external);
    els.countInt.textContent = internal.length;
    els.countExt.textContent = external.length;
    els.emptyInt.hidden = internal.length > 0;
    els.emptyExt.hidden = external.length > 0;
    els.noRes.hidden = !(q && internal.length === 0 && external.length === 0);
  }

  async function load() {
    try {
      const res = await fetch('api/services.php');
      const data = await res.json();
      all = data.services || [];
      render();
    } catch (e) {
      els.internal.innerHTML = '<p class="empty">Errore di caricamento.</p>';
    }
  }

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
