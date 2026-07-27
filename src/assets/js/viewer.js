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

  function card(s) {
    const icon = s.icon ? esc(s.icon) : (s.location === 'external' ? '🌐' : '🖥️');
    const host = s.url
      ? esc(s.link.replace(/^https?:\/\//, ''))
      : esc([s.ip, s.port].filter(Boolean).join(':'));
    return `
      <a class="card" href="${esc(s.link)}" target="_blank" rel="noopener">
        <div class="card-ico">${icon}</div>
        <div class="card-body">
          <div class="card-name">${esc(s.name)}</div>
          ${s.description ? `<div class="card-desc">${esc(s.description)}</div>` : ''}
          <div class="card-host">${host}</div>
        </div>
        <div class="card-go">↗</div>
      </a>`;
  }

  function render() {
    const q = els.search.value.trim().toLowerCase();
    const match = (s) =>
      !q ||
      (s.name && s.name.toLowerCase().includes(q)) ||
      (s.description && s.description.toLowerCase().includes(q)) ||
      (s.ip && s.ip.toLowerCase().includes(q)) ||
      (s.url && s.url.toLowerCase().includes(q));

    const internal = all.filter((s) => s.location === 'internal' && match(s));
    const external = all.filter((s) => s.location === 'external' && match(s));

    els.internal.innerHTML = internal.map(card).join('');
    els.external.innerHTML = external.map(card).join('');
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
