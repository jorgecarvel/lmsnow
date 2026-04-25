<?php
$pageTitle = 'Alertas de Seguridad';
$pageId    = 'alerts';
include __DIR__ . '/includes/layout.php';
?>

<div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-bottom:16px">
  <div>
    <label class="form-label" style="margin-bottom:4px">Nivel mínimo</label>
    <select id="filter-level" class="form-control" style="width:120px">
      <option value="">Todos</option>
      <option value="12">≥ 12</option>
      <option value="9">≥ 9</option>
      <option value="6">≥ 6</option>
      <option value="3">≥ 3</option>
    </select>
  </div>
  <div>
    <label class="form-label" style="margin-bottom:4px">Agente</label>
    <select id="filter-agent" class="form-control" style="width:160px">
      <option value="">Todos</option>
    </select>
  </div>
  <div>
    <label class="form-label" style="margin-bottom:4px">Desde</label>
    <input type="date" id="filter-from" class="form-control" style="width:140px">
  </div>
  <div>
    <label class="form-label" style="margin-bottom:4px">Hasta</label>
    <input type="date" id="filter-to" class="form-control" style="width:140px">
  </div>
  <button class="btn btn-secondary" id="btn-apply">Filtrar</button>
</div>

<div class="table-card">
  <div class="table-header">
    <span class="table-title">Alertas <span id="alerts-count" style="color:var(--text-muted);font-weight:400"></span></span>
  </div>
  <div style="overflow-x:auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Tiempo</th>
          <th>Nivel</th>
          <th>Agente</th>
          <th>Rule ID</th>
          <th>Descripción</th>
          <th>Táctica</th>
          <th>Técnica</th>
          <th>Usuario</th>
          <th>IP Origen</th>
          <th>Acción</th>
        </tr>
      </thead>
      <tbody id="alerts-tbody">
        <tr><td colspan="10" style="text-align:center;padding:20px;color:var(--text-muted)">Cargando…</td></tr>
      </tbody>
    </table>
  </div>
  <div class="pagination" id="pagination"></div>
</div>

<?php include __DIR__ . '/includes/layout_end.php'; ?>
<script>
let _page = 1, _filters = {};

async function loadAlerts(page = 1) {
  _page = page;
  document.getElementById('alerts-tbody').innerHTML = '<tr><td colspan="10" style="text-align:center;padding:20px;color:var(--text-muted)"><div class="spinner" style="margin:0 auto"></div></td></tr>';

  const params = new URLSearchParams({ page, per_page: 25 });
  if (_filters.level)    params.set('min_level', _filters.level);
  if (_filters.agent_id) params.set('agent_id',  _filters.agent_id);
  if (_filters.from)     params.set('from',       _filters.from);
  if (_filters.to)       params.set('to',         _filters.to);

  const res = await API.get(`/alerts?${params}`);
  if (!res?.ok) { Toast.error('Error cargando alertas'); return; }

  const { data, pagination } = res.data;
  document.getElementById('alerts-count').textContent = `${pagination.total} alertas`;

  const tbody = document.getElementById('alerts-tbody');
  if (!data.length) {
    tbody.innerHTML = '<tr><td colspan="10"><div class="empty-state"><p>No se encontraron alertas</p></div></td></tr>';
  } else {
    tbody.innerHTML = data.map(a => `
      <tr>
        <td style="color:var(--text-muted);white-space:nowrap">${new Date(a.event_time).toLocaleString()}</td>
        <td>${levelBadge(a.rule_level)}</td>
        <td style="color:var(--accent)">${escHtml(a.agent_name || '-')}</td>
        <td style="font-family:monospace">${escHtml(a.rule_id || '-')}</td>
        <td style="max-width:280px;overflow:hidden;text-overflow:ellipsis">${escHtml(a.rule_description || '-')}</td>
        <td>${a.mitre_tactic ? `<span class="badge badge-info" style="white-space:nowrap">${escHtml(a.mitre_tactic)}</span>` : '-'}</td>
        <td>${a.mitre_technique ? `<span style="color:var(--accent)">${escHtml(a.mitre_technique)}</span>` : '-'}</td>
        <td>${escHtml(a.user_name || '-')}</td>
        <td style="font-family:monospace">${escHtml(a.source_ip || '-')}</td>
        <td>
          ${a.incident_id
            ? `<a href="/lmsnow/incident-detail.php?id=${a.incident_id}" class="btn btn-xs btn-secondary">Ver #${a.incident_id}</a>`
            : `<button class="btn btn-xs btn-primary" onclick="escalate(${a.id})">Escalar</button>`
          }
        </td>
      </tr>
    `).join('');
  }

  // Pagination
  const pag = document.getElementById('pagination');
  let html = `<span class="page-info">Pág. ${pagination.page}/${pagination.total_pages}</span>`;
  html += `<button class="page-btn" onclick="loadAlerts(${pagination.page-1})" ${pagination.page<=1?'disabled':''}>‹</button>`;
  for(let i=1;i<=Math.min(pagination.total_pages,7);i++){
    html+=`<button class="page-btn ${i===pagination.page?'active':''}" onclick="loadAlerts(${i})">${i}</button>`;
  }
  html += `<button class="page-btn" onclick="loadAlerts(${pagination.page+1})" ${pagination.page>=pagination.total_pages?'disabled':''}>›</button>`;
  pag.innerHTML = html;
}

async function escalate(id) {
  const title = prompt('Título del incidente (vacío = automático):') ?? '';
  const res = await API.post(`/alerts/${id}/escalate`, { title: title || undefined });
  if (res?.ok) {
    Toast.success(`Incidente #${res.data.data?.incident_id} creado`);
    loadAlerts(_page);
  } else {
    Toast.error(res?.data?.message || 'Error');
  }
}

// Load agents for filter
(async () => {
  const res = await API.get('/moodle/agents');
  if (res?.ok) {
    const sel = document.getElementById('filter-agent');
    (res.data.data || []).forEach(a => {
      sel.innerHTML += `<option value="${a.id}">${escHtml(a.name)}</option>`;
    });
  }
})();

document.getElementById('btn-apply').addEventListener('click', () => {
  _filters.level    = document.getElementById('filter-level').value;
  _filters.agent_id = document.getElementById('filter-agent').value;
  _filters.from     = document.getElementById('filter-from').value;
  _filters.to       = document.getElementById('filter-to').value;
  loadAlerts(1);
});

loadAlerts(1);
</script>
