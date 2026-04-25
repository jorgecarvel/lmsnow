<?php
$pageTitle = 'Agentes Moodle';
$pageId    = 'agents';
include __DIR__ . '/includes/layout.php';
?>

<div style="display:flex;justify-content:flex-end;margin-bottom:16px">
  <button class="btn btn-primary" id="btn-add-agent">
    <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
    Registrar Agente
  </button>
</div>

<div class="table-card">
  <div class="table-header"><span class="table-title">Instancias Moodle registradas</span></div>
  <div style="overflow-x:auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Nombre</th>
          <th>URL</th>
          <th>OS</th>
          <th>Versión</th>
          <th>Estado</th>
          <th>Última conexión</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody id="agents-tbody">
        <tr><td colspan="7" style="text-align:center;padding:20px;color:var(--text-muted)">Cargando…</td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Modal: Add Agent -->
<div class="modal-overlay" id="modal-agent">
  <div class="modal" style="max-width:480px">
    <div class="modal-header">
      <span class="modal-title">Registrar Agente Moodle</span>
      <button class="modal-close">&times;</button>
    </div>
    <form id="form-agent">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Nombre *</label>
          <input name="name" type="text" class="form-control" placeholder="Moodle Campus Principal" required>
        </div>
        <div class="form-group">
          <label class="form-label">URL *</label>
          <input name="url" type="url" class="form-control" placeholder="https://moodle.universidad.edu" required>
        </div>
        <div class="form-group">
          <label class="form-label">Token Moodle REST *</label>
          <input name="token" type="text" class="form-control" placeholder="Token del servicio web Moodle" required>
        </div>
        <div class="form-group">
          <label class="form-label">Sistema Operativo</label>
          <select name="os_type" class="form-control">
            <option value="Linux">Linux</option>
            <option value="Windows">Windows</option>
            <option value="macOS">macOS</option>
            <option value="Other">Otro</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary modal-close">Cancelar</button>
        <button type="submit" class="btn btn-primary">Registrar</button>
      </div>
    </form>
  </div>
</div>

<?php include __DIR__ . '/includes/layout_end.php'; ?>
<script>
async function loadAgents() {
  const res = await API.get('/moodle/agents');
  if (!res?.ok) { Toast.error('Error cargando agentes'); return; }

  const tbody = document.getElementById('agents-tbody');
  const agents = res.data.data || [];

  if (!agents.length) {
    tbody.innerHTML = '<tr><td colspan="7"><div class="empty-state"><p>No hay agentes registrados</p></div></td></tr>';
    return;
  }

  tbody.innerHTML = agents.map(a => `
    <tr>
      <td style="font-weight:500;color:var(--text-primary)">${escHtml(a.name)}</td>
      <td><a href="${escHtml(a.url)}" target="_blank" style="color:var(--accent)">${escHtml(a.url)}</a></td>
      <td><span class="badge badge-info">${escHtml(a.os_type)}</span></td>
      <td style="color:var(--text-muted)">${escHtml(a.moodle_version || '–')}</td>
      <td><span class="badge badge-${a.status}">${a.status}</span></td>
      <td style="color:var(--text-muted)">${a.last_seen ? new Date(a.last_seen).toLocaleString() : 'Nunca'}</td>
      <td>
        <div style="display:flex;gap:6px">
          <button class="btn btn-xs btn-secondary" onclick="testAgent(${a.id})">Test</button>
          <button class="btn btn-xs btn-secondary" onclick="pullLogs(${a.id})">Pull logs</button>
        </div>
      </td>
    </tr>
  `).join('');
}

async function testAgent(id) {
  Toast.info('Probando conexión…');
  const res = await API.get(`/moodle/agents/${id}/test`);
  if (res?.data?.data?.success) {
    Toast.success('Conexión exitosa con Moodle');
    loadAgents();
  } else {
    Toast.error(res?.data?.data?.error || 'Error de conexión');
  }
}

async function pullLogs(id) {
  Toast.info('Descargando logs de Moodle…');
  const res = await API.get(`/moodle/agents/${id}/logs`);
  if (res?.ok) Toast.success('Logs descargados correctamente');
  else Toast.error('Error al descargar logs');
}

document.getElementById('btn-add-agent').addEventListener('click', () => openModal('modal-agent'));
document.getElementById('form-agent').addEventListener('submit', async e => {
  e.preventDefault();
  const form = e.target;
  const body = {
    name:    form.querySelector('[name=name]').value,
    url:     form.querySelector('[name=url]').value,
    token:   form.querySelector('[name=token]').value,
    os_type: form.querySelector('[name=os_type]').value,
  };
  const res = await API.post('/moodle/agents', body);
  if (res?.ok) {
    Toast.success('Agente registrado');
    closeModal('modal-agent');
    form.reset();
    loadAgents();
  } else {
    Toast.error(res?.data?.message || 'Error registrando agente');
  }
});

loadAgents();
</script>
