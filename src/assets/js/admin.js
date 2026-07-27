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
             (s.description && s.description.toLowerCase().includes(q))
    );
    rows.innerHTML = list
      .map(
        (s) => `
      <tr>
        <td class="c-ico">${s.icon ? esc(s.icon) : (s.location === 'external' ? '🌐' : '🖥️')}</td>
        <td class="c-name">${esc(s.name)}</td>
        <td class="c-dest"><a href="${esc(s.link)}" target="_blank" rel="noopener">${dest(s)}</a></td>
        <td><span class="badge ${s.location}">${s.location === 'external' ? 'Esterno' : 'Interno'}</span></td>
        <td class="c-desc">${esc(s.description || '')}</td>
        <td class="c-act">
          <button class="mini" data-edit="${s.id}">Modifica</button>
          <button class="mini danger" data-del="${s.id}">Elimina</button>
        </td>
      </tr>`
      )
      .join('');
    $('empty').hidden = list.length > 0;
  }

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
    form.name.focus();
  }
  function closeModal() { modal.hidden = true; }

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
