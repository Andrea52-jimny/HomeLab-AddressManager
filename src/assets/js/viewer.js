'use strict';
(() => {
  let all = [];             // indirizzi + cartelle (i privati arrivano solo dopo l'accesso)
  let cats = [];            // categorie salvate, nell'ordine scelto
  let status = {};          // id -> esito dell'ultimo controllo
  let checked = false;      // true quando è arrivato almeno un esito
  let category = null;      // filtro attivo; '' = senza categoria
  const open = new Set();   // id delle cartelle aperte

  const search = $('#search');
  const childrenOf = (id) => all.filter((s) => s.parent_id === id);
  const links = () => all.filter((s) => s.kind === 'link');
  const isBad = (s) => status[s.id] && status[s.id].state !== 'up';

  function tile(s) {
    const address = shortAddress(s);
    const bad = isBad(s);
    return `<div class="tile${bad ? ` is-${esc(status[s.id].state)}` : ''}" data-id="${s.id}">
        ${serviceIcon(s)}
        <a class="tile-text" href="${esc(s.link)}" target="_blank" rel="noopener" title="${esc([s.name, s.description].filter(Boolean).join(' · '))}">
          <b>${esc(s.name)}${s.is_private ? `<span class="lock" title="Solo dopo l'accesso">${svg('lock')}</span>` : ''}</b>
          <small>${bad ? `<em>${esc(stateText(status[s.id]))}</em> · ` : ''}${esc(address)}</small>
        </a>
        ${checked && s.check_status ? stateDot(status[s.id]) : ''}
        <button type="button" class="icon-btn tile-copy" data-copy="${esc(s.link)}" aria-label="Copia l'indirizzo di ${esc(s.name)}" title="Copia indirizzo">${svg('copy')}</button>
      </div>`;
  }

  // Cartella: mattonella che apre e chiude il pannello con gli indirizzi dentro.
  function folder(f, kids, forceOpen) {
    const isOpen = forceOpen || open.has(f.id);
    const bad = kids.filter(isBad).length;
    return `<button type="button" class="tile tile-folder" data-folder="${f.id}" aria-expanded="${isOpen}" title="${esc([f.name, f.description].filter(Boolean).join(' · '))}">
        ${serviceIcon(f)}
        <span class="tile-text"><b>${esc(f.name)}${f.is_private ? `<span class="lock" title="Solo dopo l'accesso">${svg('lock')}</span>` : ''}</b>
          <small>${bad ? `<em>${plural(bad, 'non risponde', 'non rispondono')}</em> · ` : ''}${plural(kids.length, 'indirizzo', 'indirizzi')}</small></span>
        <span class="caret">${svg('caret')}</span>
      </button>
      ${isOpen ? `<div class="folder-panel">${kids.length ? `<div class="cards">${kids.map(tile).join('')}</div>` : '<p class="hint">Cartella vuota.</p>'}</div>` : ''}`;
  }

  // Mattonelle di una (posizione, categoria), nell'ordine salvato.
  function group(loc, cat, q) {
    let html = '';
    let count = 0;
    for (const node of all) {
      if (node.parent_id !== null || node.location !== loc || catOf(node) !== cat) continue;
      if (node.kind === 'folder') {
        const self = matches(node, q);
        const kids = childrenOf(node.id).filter((k) => self || matches(k, q));
        if (!self && !kids.length) continue;
        html += folder(node, kids, !!q && kids.length > 0);   // in ricerca si apre da sola
        count += kids.length;
      } else if (matches(node, q)) {
        html += tile(node);
        count += 1;
      }
    }
    return { html, count };
  }

  function column(loc, names, q) {
    let html = '';
    let count = 0;
    for (const cat of [...names, '']) {
      if (category !== null && cat !== category) continue;
      const g = group(loc, cat, q);
      if (!g.html) continue;
      const title = cat || (html || category !== null ? 'Senza categoria' : '');
      html += `${title ? `<h3 class="group-title">${esc(title)}</h3>` : ''}<div class="cards">${g.html}</div>`;
      count += g.count;
    }
    $(`#col-${loc}`).innerHTML = html;
    $(`#count-${loc}`).textContent = count;
    $(`#sec-${loc}`).hidden = !html;
    return !!html;
  }

  function renderCats(names) {
    const items = [[null, 'Tutti', links().length]];
    for (const name of [...names, '']) {
      const n = links().filter((s) => catOf(s) === name).length;
      if (n) items.push([name, name || 'Senza categoria', n]);
    }
    if (!items.some(([key]) => key === category)) category = null;
    const html = items.length < 3 ? '' : items.map(([key, label, n]) =>
      `<button type="button" data-cat="${key === null ? '*' : `=${esc(key)}`}" aria-pressed="${key === category}"><span>${esc(label)}</span> <small>${n}</small></button>`).join('');
    document.querySelectorAll('.js-cats').forEach((box) => { box.innerHTML = html; });
  }

  function renderVerdict() {
    const seen = links().filter((s) => status[s.id]);
    const bad = seen.filter(isBad);
    const total = plural(links().length, 'servizio', 'servizi');
    $('#verdict').textContent = !checked || !seen.length ? total[0].toUpperCase() + total.slice(1)
      : !bad.length ? 'Tutto risponde'
        : bad.length === 1 ? `${bad[0].name} non va` : `${bad.length} servizi non vanno`;
    $('#lead').textContent = checked && seen.length
      ? `${plural(seen.length, 'servizio controllato', 'servizi controllati')} alle ${new Date(Math.max(...seen.map((s) => status[s.id].checked_at)) * 1000).toLocaleTimeString('it-IT', { hour: '2-digit', minute: '2-digit' })}`
      : '';
    $('#issues').innerHTML = bad.map((s) =>
      `<li class="${status[s.id].state === 'down' ? 'is-crit' : ''}"><a href="${esc(s.link)}" target="_blank" rel="noopener">${esc(s.name)}: ${esc(stateText(status[s.id]))}</a></li>`).join('');
  }

  function render() {
    const q = search.value.trim().toLowerCase();
    const names = categoryNames(cats, all);
    renderCats(names);

    const pinned = q || category !== null ? [] : links().filter((s) => s.is_pinned);
    $('#pinned').hidden = !pinned.length;
    $('#pinned-cards').innerHTML = pinned.map(tile).join('');

    const shown = ['internal', 'external'].map((loc) => column(loc, names, q)).filter(Boolean).length;
    $('#board').classList.toggle('is-single', shown === 1);
    $('#empty').hidden = shown > 0;
    $('#empty').textContent = q ? `Nessun servizio corrisponde a "${search.value.trim()}".`
      : 'Ancora nessun servizio. Si aggiungono dalla pagina Gestione.';

    const first = q && $('#board .tile[data-id]');
    if (first) first.classList.add('is-first');
    $('#search-hint').hidden = !first;
    renderVerdict();
  }

  document.addEventListener('click', (e) => {
    const cat = e.target.closest('[data-cat]');
    if (cat) {
      category = cat.dataset.cat === '*' ? null : cat.dataset.cat.slice(1);
      const box = cat.parentElement;
      const at = [...box.children].indexOf(cat);
      render();
      box.children[at]?.focus({ preventScroll: true });
      return;
    }
    const btn = e.target.closest('[data-folder]');
    if (!btn) return;
    const id = Number(btn.dataset.folder);
    open.has(id) ? open.delete(id) : open.add(id);
    render();
    $(`[data-folder="${id}"]`)?.focus({ preventScroll: true });
  });

  search.addEventListener('input', render);
  search.addEventListener('keydown', (e) => {
    if (e.key === 'Enter') $('.tile.is-first a')?.click();
    if (e.key === 'Escape') { search.value = ''; render(); }
  });

  (async () => {
    try {
      const data = await api('api/services.php');
      all = data.services;
      cats = data.categories;
      render();
      if (!data.checks) return;
      watchStatus((r) => {
        checked = !!r?.enabled;
        status = r?.status || {};
        render();
      });
    } catch (err) {
      $('#board').hidden = true;
      $('#empty').hidden = false;
      $('#empty').textContent = err.message;
    }
  })();
})();
