<?php
$pageTitle = 'Eventos Moodle';
$pageId    = 'moodle-events';
include __DIR__ . '/includes/layout.php';
?>

<div class="table-card">
  <div class="table-header">
    <span class="table-title">Eventos Moodle recibidos <span id="count" style="color:var(--text-muted);font-weight:400"></span></span>
    <button class="btn btn-secondary btn-sm" id="btn-refresh">Actualizar</button>
  </div>
  <div style="overflow-x:auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Tiempo</th>
          <th>Agente</th>
          <th>Evento</th>
          <th>Componente</th>
          <th>Usuario</th>
          <th>IP</th>
          <th>Procesado</th>
        </tr>
      </thead>
      <tbody id="events-tbody">
        <tr><td colspan="7" style="text-align:center;padding:20px;color:var(--text-muted)">Cargando…</td></tr>
      </tbody>
    </table>
  </div>
  <div class="pagination" id="pagination"></div>
</div>

<?php include __DIR__ . '/includes/layout_end.php'; ?>
<script>
let _page = 1;

async function load(page = 1) {
  _page = page;
  const res = await API.get(`/moodle/events?page=${page}&per_page=25`);
  if (!res?.ok) { Toast.error('Error'); return; }

  const { data, pagination } = res.data;
  document.getElementById('count').textContent = `(${pagination.total})`;

  const tbody = document.getElementById('events-tbody');
  if (!data.length) {
    tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><p>Sin eventos registrados</p></div></td></tr>';
    return;
  }

  tbody.innerHTML = data.map(e => `
    <tr>
      <td style="color:var(--text-muted);white-space:nowrap">${new Date(e.timecreated).toLocaleString()}</td>
      <td style="color:var(--accent)">${escHtml(e.agent_name || '–')}</td>
      <td style="font-family:monospace;font-size:.78rem;color:var(--text-secondary)">${escHtml(e.event_name)}</td>
      <td style="color:var(--text-muted)">${escHtml(e.event_component || '–')}</td>
      <td>${escHtml(e.user_fullname || '–')}</td>
      <td style="font-family:monospace">${escHtml(e.ip_address || '–')}</td>
      <td>${e.processed ? '<span class="badge badge-resolved">Sí</span>' : '<span class="badge badge-open">No</span>'}</td>
    </tr>
  `).join('');

  const pag = document.getElementById('pagination');
  let html = `<span class="page-info">Pág. ${pagination.page}/${pagination.total_pages}</span>`;
  html += `<button class="page-btn" onclick="load(${pagination.page-1})" ${pagination.page<=1?'disabled':''}>‹</button>`;
  for(let i=1;i<=Math.min(pagination.total_pages,7);i++){
    html+=`<button class="page-btn ${i===pagination.page?'active':''}" onclick="load(${i})">${i}</button>`;
  }
  html+=`<button class="page-btn" onclick="load(${pagination.page+1})" ${pagination.page>=pagination.total_pages?'disabled':''}>›</button>`;
  pag.innerHTML = html;
}

document.getElementById('btn-refresh').addEventListener('click', () => load(_page));
load(1);
</script>
