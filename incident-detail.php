<?php
$pageTitle = 'Detalle de Incidente';
$pageId    = 'incidents';
include __DIR__ . '/includes/layout.php';
?>

<div id="detail-container">
  <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px">
    <a href="/lmsnow/incidents.php" class="btn btn-secondary btn-sm">
      <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
      Volver
    </a>
    <h2 id="detail-title" style="font-size:1.1rem;font-weight:600;color:var(--text-primary)">Cargando…</h2>
    <span id="detail-severity" style="margin-left:8px"></span>
    <span id="detail-status"   style="margin-left:4px"></span>
    <div style="margin-left:auto;display:flex;gap:8px">
      <button class="btn btn-secondary btn-sm" id="btn-edit-status">Cambiar estado</button>
      <button class="btn btn-primary btn-sm"   id="btn-add-comment">Añadir comentario</button>
    </div>
  </div>

  <div style="display:grid;grid-template-columns:2fr 1fr;gap:16px">
    <!-- Left column -->
    <div>
      <!-- Description -->
      <div class="chart-card" style="margin-bottom:16px">
        <div class="chart-header"><span class="chart-title">Descripción</span></div>
        <p id="detail-description" style="color:var(--text-secondary);font-size:.88rem;line-height:1.6"></p>
      </div>

      <!-- Comments / Timeline -->
      <div class="chart-card" style="margin-bottom:16px">
        <div class="chart-header">
          <span class="chart-title">Línea de tiempo</span>
        </div>
        <div class="timeline" id="timeline">
          <div style="color:var(--text-muted);font-size:.85rem">Cargando comentarios…</div>
        </div>
      </div>

      <!-- Related Alerts -->
      <div class="table-card">
        <div class="table-header"><span class="table-title">Alertas relacionadas</span></div>
        <div style="overflow-x:auto">
          <table class="data-table">
            <thead>
              <tr>
                <th>Tiempo</th>
                <th>Nivel</th>
                <th>Rule ID</th>
                <th>Táctica</th>
                <th>Usuario</th>
                <th>IP</th>
              </tr>
            </thead>
            <tbody id="alerts-tbody">
              <tr><td colspan="6" style="text-align:center;color:var(--text-muted)">Sin alertas</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Right column: details -->
    <div>
      <div class="chart-card" style="margin-bottom:16px">
        <div class="chart-header"><span class="chart-title">Detalles</span></div>
        <div class="detail-grid" id="detail-fields"></div>
      </div>

      <!-- MITRE info -->
      <div class="chart-card" style="margin-bottom:16px">
        <div class="chart-header"><span class="chart-title">MITRE ATT&CK</span></div>
        <div id="mitre-info" style="font-size:.85rem;color:var(--text-secondary)">–</div>
      </div>

      <!-- Raw log -->
      <div class="chart-card">
        <div class="chart-header"><span class="chart-title">Raw Log</span></div>
        <pre id="raw-log" style="font-size:.75rem;color:var(--text-muted);white-space:pre-wrap;word-break:break-all;max-height:200px;overflow-y:auto">–</pre>
      </div>
    </div>
  </div>
</div>

<!-- Modal: Change Status -->
<div class="modal-overlay" id="modal-status">
  <div class="modal" style="max-width:400px">
    <div class="modal-header">
      <span class="modal-title">Cambiar Estado</span>
      <button class="modal-close">&times;</button>
    </div>
    <form id="form-status">
      <input type="hidden" name="id" id="status-id">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Nuevo Estado</label>
          <select name="status" id="status-new" class="form-control">
            <option value="open">Open</option>
            <option value="in_progress">In Progress</option>
            <option value="resolved">Resolved</option>
            <option value="closed">Closed</option>
            <option value="false_positive">False Positive</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary modal-close">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Add Comment -->
<div class="modal-overlay" id="modal-comment">
  <div class="modal" style="max-width:480px">
    <div class="modal-header">
      <span class="modal-title">Añadir Comentario</span>
      <button class="modal-close">&times;</button>
    </div>
    <form id="form-comment">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Comentario *</label>
          <textarea name="comment" class="form-control" rows="4" placeholder="Escribe tu comentario o actualización…" required></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary modal-close">Cancelar</button>
        <button type="submit" class="btn btn-primary">Publicar</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/includes/layout_end.php'; ?>
<script>
const incidentId = new URLSearchParams(window.location.search).get('id');

async function loadIncident() {
  if (!incidentId) { Toast.error('No incident ID provided'); return; }

  const res = await API.get(`/incidents/${incidentId}`);
  if (!res?.ok) { Toast.error('Incident not found'); return; }

  const inc = res.data.data;

  // Header
  document.getElementById('detail-title').textContent    = inc.title;
  document.getElementById('detail-severity').innerHTML   = severityBadge(inc.severity);
  document.getElementById('detail-status').innerHTML     = statusBadge(inc.status);
  document.getElementById('detail-description').textContent = inc.description || 'Sin descripción.';
  document.title = `#${inc.id} ${inc.title} — LMSNow`;

  // Status modal defaults
  document.getElementById('status-id').value  = inc.id;
  document.getElementById('status-new').value = inc.status;

  // Details grid
  const fields = [
    { label: 'ID',         value: `#${inc.id}` },
    { label: 'Fuente',     value: inc.source },
    { label: 'Agente',     value: inc.agent_name || '-' },
    { label: 'Asignado a', value: inc.assigned_name || 'Sin asignar' },
    { label: 'Creado por', value: inc.creator_name || '-' },
    { label: 'Creado',     value: new Date(inc.created_at).toLocaleString() },
    { label: 'Actualizado',value: new Date(inc.updated_at).toLocaleString() },
    { label: 'Resuelto',   value: inc.resolved_at ? new Date(inc.resolved_at).toLocaleString() : '-' },
    { label: 'Rule ID',    value: inc.rule_id || '-' },
    { label: 'Categoría',  value: inc.category || '-' },
  ];

  document.getElementById('detail-fields').innerHTML = fields.map(f => `
    <div class="detail-item">
      <div class="detail-label">${escHtml(f.label)}</div>
      <div class="detail-value">${escHtml(String(f.value))}</div>
    </div>
  `).join('');

  // MITRE
  const mitreEl = document.getElementById('mitre-info');
  if (inc.mitre_technique || inc.mitre_tactic) {
    mitreEl.innerHTML = `
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:6px">
        ${inc.mitre_technique ? `<span class="badge badge-info">${escHtml(inc.mitre_technique)}</span>` : ''}
        ${inc.mitre_tactic ? `<span class="badge badge-medium">${escHtml(inc.mitre_tactic)}</span>` : ''}
      </div>`;
  } else {
    mitreEl.textContent = 'No MITRE information available';
  }

  // Raw log
  const rawEl = document.getElementById('raw-log');
  if (inc.raw_log) {
    try { rawEl.textContent = JSON.stringify(JSON.parse(inc.raw_log), null, 2); }
    catch { rawEl.textContent = inc.raw_log; }
  } else {
    rawEl.textContent = 'No raw log data';
  }

  // Timeline / comments
  renderTimeline(inc.comments || [], inc);

  // Related alerts
  renderRelatedAlerts(inc.alerts || []);
}

function renderTimeline(comments, inc) {
  const el = document.getElementById('timeline');
  let html  = `
    <div class="timeline-item">
      <div class="timeline-dot" style="background:rgba(229,62,62,.2);border-color:var(--critical);color:var(--critical)">!</div>
      <div class="timeline-body">
        <div class="timeline-meta">Incidente creado · ${new Date(inc.created_at).toLocaleString()}</div>
        <div>Incidente registrado como <strong>${inc.status}</strong> con severidad <strong>${inc.severity}</strong></div>
      </div>
    </div>`;

  comments.forEach(c => {
    html += `
      <div class="timeline-item">
        <div class="timeline-dot" style="background:rgba(0,173,239,.12);border-color:var(--accent);color:var(--accent)">
          ${escHtml((c.full_name || c.username || '?')[0].toUpperCase())}
        </div>
        <div class="timeline-body">
          <div class="timeline-meta">${escHtml(c.full_name || c.username)} · ${new Date(c.created_at).toLocaleString()}</div>
          <div>${escHtml(c.comment)}</div>
        </div>
      </div>`;
  });

  el.innerHTML = html;
}

function renderRelatedAlerts(alerts) {
  const tbody = document.getElementById('alerts-tbody');
  if (!alerts.length) {
    tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:12px;color:var(--text-muted)">Sin alertas relacionadas</td></tr>`;
    return;
  }
  tbody.innerHTML = alerts.map(a => `
    <tr>
      <td style="color:var(--text-muted)">${new Date(a.event_time).toLocaleString()}</td>
      <td>${levelBadge(a.rule_level)}</td>
      <td style="font-family:monospace">${escHtml(a.rule_id || '-')}</td>
      <td>${a.mitre_tactic ? `<span class="badge badge-info">${escHtml(a.mitre_tactic)}</span>` : '-'}</td>
      <td>${escHtml(a.user_name || '-')}</td>
      <td style="font-family:monospace">${escHtml(a.source_ip || '-')}</td>
    </tr>
  `).join('');
}

// Change status
document.getElementById('btn-edit-status').addEventListener('click', () => openModal('modal-status'));
document.getElementById('form-status').addEventListener('submit', async e => {
  e.preventDefault();
  const status = document.getElementById('status-new').value;
  const res = await API.put(`/incidents/${incidentId}`, { status });
  if (res?.ok) {
    Toast.success('Estado actualizado');
    closeModal('modal-status');
    loadIncident();
  } else {
    Toast.error(res?.data?.message || 'Error');
  }
});

// Add comment
document.getElementById('btn-add-comment').addEventListener('click', () => openModal('modal-comment'));
document.getElementById('form-comment').addEventListener('submit', async e => {
  e.preventDefault();
  const comment = e.target.querySelector('[name=comment]').value.trim();
  const res = await API.post(`/incidents/${incidentId}/comments`, { comment });
  if (res?.ok) {
    Toast.success('Comentario añadido');
    closeModal('modal-comment');
    e.target.reset();
    loadIncident();
  } else {
    Toast.error(res?.data?.message || 'Error');
  }
});

// Init
loadIncident();
</script>
