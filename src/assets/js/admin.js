(() => {
  'use strict';
  const CSRF = document.querySelector('meta[name="csrf"]').content;
  let all = [];

  const $ = (id) => document.getElementById(id);
  const modal = $('modal');
  const form = $('svc-form');
  const rows = $('rows');
  const formError = $('form-error');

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

  function render() {
    const q = $('filter').value.trim().toLowerCase();
    const list = all.filter(
      (s) => !q || (s.name && s.name.toLowerCase().includes(q)) ||
             (s.description && s.description.toLowerCase().includes(q)) ||
             (s.category && s.category.toLowerCase().includes(q))
    );
    const dragEnabled = !q; // riordino solo senza filtro attivo
    rows.innerHTML = list
      .map(
        (s) => `
      <tr data-id="${s.id}" draggable="${dragEnabled}">
        <td class="c-drag" title="${dragEnabled ? 'Trascina per riordinare' : 'Azzera il filtro per riordinare'}">⠿</td>
        <td class="c-ico">${s.icon ? esc(s.icon) : (s.location === 'external' ? '🌐' : '🖥️')}</td>
        <td class="c-name">${esc(s.name)}</td>
        <td class="c-dest"><a href="${esc(s.link)}" target="_blank" rel="noopener">${dest(s)}</a></td>
        <td class="c-cat">${s.category ? `<span class="chip">${esc(s.category)}</span>` : ''}</td>
        <td><span class="badge ${s.location}">${s.location === 'external' ? 'Esterno' : 'Interno'}</span></td>
        <td class="c-act">
          <button class="mini" data-edit="${s.id}">Modifica</button>
          <button class="mini danger" data-del="${s.id}">Elimina</button>
        </td>
      </tr>`
      )
      .join('');
    $('empty').hidden = list.length > 0;
  }

  // ---- Drag & drop reorder ----
  let dragId = null;
  rows.addEventListener('dragstart', (e) => {
    const tr = e.target.closest('tr');
    if (!tr) return;
    dragId = tr.dataset.id;
    tr.classList.add('dragging');
    e.dataTransfer.effectAllowed = 'move';
  });
  rows.addEventListener('dragend', (e) => {
    const tr = e.target.closest('tr');
    if (tr) tr.classList.remove('dragging');
  });
  rows.addEventListener('dragover', (e) => {
    e.preventDefault();
    const after = [...rows.querySelectorAll('tr:not(.dragging)')].find((tr) => {
      const r = tr.getBoundingClientRect();
      return e.clientY < r.top + r.height / 2;
    });
    const dragging = rows.querySelector('.dragging');
    if (!dragging) return;
    if (after) rows.insertBefore(dragging, after);
    else rows.appendChild(dragging);
  });
  rows.addEventListener('drop', async (e) => {
    e.preventDefault();
    dragId = null;
    const ids = [...rows.querySelectorAll('tr')].map((tr) => tr.dataset.id);
    await api({ action: 'reorder', ids });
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
      form.scheme.value = svc.scheme || 'http';
      form.querySelector(`input[name="location"][value="${svc.location}"]`).checked = true;
    }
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

  rows.addEventListener('click', async (e) => {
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

  $('btn-add').addEventListener('click', () => openModal(null));
  $('cancel').addEventListener('click', closeModal);
  $('modal-close').addEventListener('click', closeModal);
  modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });
  $('filter').addEventListener('input', render);

  load();
})();
