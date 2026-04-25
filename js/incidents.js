/* ============================================================
   LMSNow - Incidents Page Logic
   ============================================================ */

let _currentPage = 1;
let _totalPages  = 1;
let _filters     = {};
let _agents      = [];

// ---- Loaders --------------------------------------------------

async function loadAgents() {
  const res = await API.get('/moodle/agents');
  if (!res?.ok) return;

  _agents = res.data.data || [];
  const opts = '<option value="">All agents</option>' +
    _agents.map(a => `<option value="${a.id}">${escHtml(a.name)}</option>`).join('');

  const filterSel = document.getElementById('filter-agent');
  const formSel   = document.getElementById('form-agent');
  if (filterSel) filterSel.innerHTML = opts.replace('All agents', 'Todos');
  if (formSel)   formSel.innerHTML   = '<option value="">Sin agente específico</option>' +
    _agents.map(a => `<option value="${a.id}">${escHtml(a.name)}</option>`).join('');
}

async function loadIncidents(page = 1) {
  _currentPage = page;
  document.getElementById('incidents-tbody').innerHTML = skeletonRows(5, 10);

  const params = new URLSearchParams({ page, per_page: 25 });
  if (_filters.status)   params.set('status',     _filters.status);
  if (_filters.severity) params.set('severity',   _filters.severity);
  if (_filters.agent_id) params.set('agent_id',   _filters.agent_id);
  if (_filters.knn)      params.set('knn_status', _filters.knn);
  if (_filters.q)        params.set('q',          _filters.q);
  if (_filters.from)     params.set('from',        _filters.from);
  if (_filters.to)       params.set('to',          _filters.to);

  const res = await API.get(`/incidents?${params}`);
  if (!res?.ok) { Toast.error('Error al cargar incidentes'); return; }

  const { data, pagination } = res.data;
  _totalPages = pagination.total_pages;

  renderIncidents(data);
  renderPagination(pagination);
  document.getElementById('incidents-count').textContent =
    `${pagination.total} incidente${pagination.total !== 1 ? 's' : ''}`;
}

// ---- Render ---------------------------------------------------

function renderIncidents(rows) {
  const tbody = document.getElementById('incidents-tbody');
  if (!rows.length) {
    tbody.innerHTML = `<tr><td colspan="10"><div class="empty-state"><p>No se encontraron incidentes</p></div></td></tr>`;
    return;
  }

  tbody.innerHTML = rows.map(r => `
    <tr>
      <td style="font-family:monospace;color:var(--text-muted)">#${r.id}</td>
      <td>
        <a href="/lmsnow/incident-detail.php?id=${r.id}" style="color:var(--text-primary);font-weight:500">
          ${escHtml(r.title)}
        </a>
      </td>
      <td>${severityBadge(r.severity)}</td>
      <td>${statusBadge(r.status)}</td>
      <td style="color:var(--text-secondary)">${escHtml(r.agent_name || '-')}</td>
      <td style="color:var(--text-secondary)">${escHtml(r.assigned_name || 'Sin asignar')}</td>
      <td style="color:var(--text-muted)">
        ${r.mitre_technique
          ? `<span style="color:var(--accent)">${escHtml(r.mitre_technique)}</span>`
          : '-'}
      </td>
      <td>${knnCell(r)}</td>
      <td style="color:var(--text-muted)">${timeAgo(r.created_at)}</td>
      <td>
        <div style="display:flex;gap:6px">
          <a href="/lmsnow/incident-detail.php?id=${r.id}" class="btn btn-xs btn-secondary">Ver</a>
          <button class="btn btn-xs btn-secondary" onclick="openEditModal(${r.id})">Editar</button>
          ${Auth.getUser()?.role === 'admin'
            ? `<button class="btn btn-xs btn-danger" onclick="deleteIncident(${r.id})">Borrar</button>` : ''}
        </div>
      </td>
    </tr>
  `).join('');
}

/**
 * Build the content for the KNN column of a single incident row.
 *
 * States:
 *  unclassified + no prediction  → "Clasificar" button
 *  unclassified + has prediction → clickable prediction badge (pending review)
 *  confirmed                     → green confirmed badge
 *  reclassified                  → blue reclassified badge
 */
function knnCell(r) {
  const status = r.knn_status || 'unclassified';

  if (status === 'confirmed') {
    return `<span style="display:inline-flex;align-items:center;gap:4px;background:#064e3b;color:#6ee7b7;
                         padding:2px 8px;border-radius:10px;font-size:.72rem;font-weight:500"
                  title="Confirmado: ${escHtml(r.category || '')}">
              <svg width="10" height="10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
              </svg>
              ${escHtml(r.category || 'Confirmado')}
            </span>`;
  }

  if (status === 'reclassified') {
    return `<span style="display:inline-flex;align-items:center;gap:4px;background:#1e3a5f;color:#93c5fd;
                         padding:2px 8px;border-radius:10px;font-size:.72rem;font-weight:500"
                  title="Reclasificado manualmente: ${escHtml(r.category || '')}">
              <svg width="10" height="10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
              </svg>
              ${escHtml(r.category || 'Reclasificado')}
            </span>`;
  }

  // unclassified: show prediction if available, else classify button
  if (r.knn_predicted_category) {
    const pct = r.knn_confidence ? Math.round(r.knn_confidence * 100) : '?';
    return `<button onclick="openKnnValidate(${r.id},'${escHtml(r.knn_predicted_category)}',${r.knn_confidence || 0})"
                    style="background:transparent;border:1px solid var(--warning);color:var(--warning);
                           border-radius:10px;padding:2px 8px;font-size:.72rem;cursor:pointer;
                           display:inline-flex;align-items:center;gap:4px;white-space:nowrap"
                    title="Predicción KNN — clic para validar">
              <svg width="10" height="10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/>
              </svg>
              ${escHtml(r.knn_predicted_category)} <span style="opacity:.7">${pct}%</span>
            </button>`;
  }

  return `<button class="btn btn-xs btn-secondary" onclick="knnClassify(${r.id})"
                  style="font-size:.7rem;padding:2px 6px;white-space:nowrap">
            Clasificar
          </button>`;
}

function renderPagination(pag) {
  const el = document.getElementById('pagination');
  if (!el) return;

  const maxPages = Math.min(pag.total_pages, 7);
  let html = `<span class="page-info">Página ${pag.page} de ${pag.total_pages}</span>`;
  html += `<button class="page-btn" onclick="loadIncidents(${pag.page - 1})" ${pag.page <= 1 ? 'disabled' : ''}>‹</button>`;

  for (let i = 1; i <= pag.total_pages && i <= maxPages; i++) {
    html += `<button class="page-btn ${i === pag.page ? 'active' : ''}" onclick="loadIncidents(${i})">${i}</button>`;
  }

  html += `<button class="page-btn" onclick="loadIncidents(${pag.page + 1})" ${pag.page >= pag.total_pages ? 'disabled' : ''}>›</button>`;
  el.innerHTML = html;
}

function skeletonRows(rows, cols) {
  return Array.from({ length: rows }, () =>
    `<tr>${Array.from({ length: cols }, () =>
      `<td><div class="skeleton" style="height:14px;width:80%;border-radius:3px"></div></td>`
    ).join('')}</tr>`
  ).join('');
}

// ---- Create Incident ------------------------------------------

async function createIncident(e) {
  e.preventDefault();
  const form = e.target;
  const body = {
    title:           form.querySelector('[name=title]').value,
    description:     form.querySelector('[name=description]').value,
    severity:        form.querySelector('[name=severity]').value,
    status:          form.querySelector('[name=status]').value,
    category:        form.querySelector('[name=category]').value,
    agent_id:        form.querySelector('[name=agent_id]').value || null,
    mitre_technique: form.querySelector('[name=mitre_technique]').value,
    mitre_tactic:    form.querySelector('[name=mitre_tactic]').value,
  };

  const res = await API.post('/incidents', body);
  if (res?.ok) {
    Toast.success('Incidente creado');
    closeModal('modal-create');
    form.reset();
    loadIncidents(1);
  } else {
    Toast.error(res?.data?.message || 'Error al crear incidente');
  }
}

// ---- Delete Incident ------------------------------------------

async function deleteIncident(id) {
  if (!confirm(`¿Eliminar incidente #${id}? Esta acción no se puede deshacer.`)) return;
  const res = await API.delete(`/incidents/${id}`);
  if (res?.ok) {
    Toast.success('Incidente eliminado');
    loadIncidents(_currentPage);
  } else {
    Toast.error(res?.data?.message || 'Error al eliminar');
  }
}

// ---- Edit Incident --------------------------------------------

async function openEditModal(id) {
  const res = await API.get(`/incidents/${id}`);
  if (!res?.ok) return Toast.error('Error al cargar incidente');

  const inc = res.data.data;
  document.getElementById('edit-id').value       = inc.id;
  document.getElementById('edit-title').value    = inc.title;
  document.getElementById('edit-status').value   = inc.status;
  document.getElementById('edit-severity').value = inc.severity;

  openModal('modal-edit');
}

async function updateIncident(e) {
  e.preventDefault();
  const form = e.target;
  const id   = form.querySelector('[name=id]').value;

  const res = await API.put(`/incidents/${id}`, {
    status:   form.querySelector('[name=status]').value,
    severity: form.querySelector('[name=severity]').value,
    title:    form.querySelector('[name=title]').value,
  });

  if (res?.ok) {
    Toast.success('Incidente actualizado');
    closeModal('modal-edit');
    loadIncidents(_currentPage);
  } else {
    Toast.error(res?.data?.message || 'Error al actualizar');
  }
}

// ---- KNN: classify single incident ---------------------------

async function knnClassify(id) {
  const btn = event.target;
  btn.disabled  = true;
  btn.textContent = '…';

  const res = await API.post(`/incidents/${id}/knn-classify`, {});
  btn.disabled    = false;

  if (res?.ok) {
    Toast.success(`KNN: ${res.data.data.category} (${Math.round(res.data.data.confidence * 100)}%)`);
    loadIncidents(_currentPage);
  } else {
    btn.textContent = 'Clasificar';
    Toast.error(res?.data?.message || 'No hay suficientes datos de entrenamiento');
  }
}

// ---- KNN: batch classify all ---------------------------------

async function knnClassifyAll() {
  const resultDiv     = document.getElementById('knn-classify-result');
  const resultContent = document.getElementById('knn-classify-result-content');
  const runBtn        = document.getElementById('btn-knn-run');
  const force         = document.getElementById('knn-force-reclassify')?.checked ?? false;

  runBtn.disabled     = true;
  runBtn.textContent  = 'Ejecutando…';
  resultDiv.style.display   = 'none';

  const res = await API.post('/incidents/knn-classify-all', { force });
  runBtn.disabled    = false;
  runBtn.innerHTML   = `<svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
          d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/>
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
  </svg> Ejecutar KNN`;

  resultDiv.style.display = 'block';

  if (res?.ok) {
    const d = res.data.data;
    resultContent.innerHTML = `
      <div style="background:#064e3b;border-radius:6px;padding:12px;color:#6ee7b7;font-size:.9rem">
        <strong>Clasificados:</strong> ${d.classified} de ${d.total} incidentes.<br>
        <strong>Datos de entrenamiento:</strong> ${d.training_size} incidentes etiquetados.
      </div>`;
    Toast.success(`KNN: ${d.classified} incidentes clasificados`);
    loadIncidents(_currentPage);
  } else {
    resultContent.innerHTML = `
      <div style="background:#450a0a;border-radius:6px;padding:12px;color:#fca5a5;font-size:.9rem">
        ${escHtml(res?.data?.message || 'Error al ejecutar KNN')}
      </div>`;
  }
}

// ---- KNN: open validation modal ------------------------------

function openKnnValidate(incidentId, predictedCategory, confidence) {
  document.getElementById('knn-validate-incident-id').value = incidentId;

  // Populate prediction banner
  document.getElementById('knn-predict-label').textContent = predictedCategory;
  const pct = confidence ? Math.round(confidence * 100) : '?';
  document.getElementById('knn-predict-conf').textContent  = `Confianza: ${pct}%`;

  // Pre-select predicted category in dropdown (or closest match)
  const sel = document.getElementById('knn-validate-category');
  let matched = false;
  for (const opt of sel.options) {
    if (opt.value.toLowerCase() === predictedCategory.toLowerCase()) {
      sel.value = opt.value;
      matched   = true;
      break;
    }
  }
  if (!matched) {
    // Put it in the custom field
    document.getElementById('knn-validate-custom').value = predictedCategory;
  }

  openModal('modal-knn-validate');
}

// ---- KNN: submit validation ----------------------------------

async function submitKnnValidate(action) {
  const id     = document.getElementById('knn-validate-incident-id').value;
  const custom = document.getElementById('knn-validate-custom').value.trim();
  const sel    = document.getElementById('knn-validate-category').value;

  // Custom field takes priority when filled
  const category = custom || sel;
  if (!category) { Toast.error('Selecciona o escribe una categoría'); return; }

  const res = await API.post(`/incidents/${id}/knn-validate`, { action, category });

  if (res?.ok) {
    const label = action === 'confirm' ? 'Confirmado' : 'Reclasificado';
    Toast.success(`${label}: ${category}`);
    closeModal('modal-knn-validate');
    // Reset custom field
    document.getElementById('knn-validate-custom').value = '';
    loadIncidents(_currentPage);
  } else {
    Toast.error(res?.data?.message || 'Error al validar');
  }
}

// ---- Filters --------------------------------------------------

function applyFilters() {
  _filters.status   = document.getElementById('filter-status')?.value;
  _filters.severity = document.getElementById('filter-severity')?.value;
  _filters.agent_id = document.getElementById('filter-agent')?.value;
  _filters.knn      = document.getElementById('filter-knn')?.value;
  _filters.q        = document.getElementById('filter-q')?.value;
  _filters.from     = document.getElementById('filter-from')?.value;
  _filters.to       = document.getElementById('filter-to')?.value;
  loadIncidents(1);
}

// ---- Init ----------------------------------------------------

document.addEventListener('DOMContentLoaded', async () => {
  await loadAgents();
  loadIncidents(1);

  document.getElementById('btn-apply')?.addEventListener('click', applyFilters);
  document.getElementById('btn-create')?.addEventListener('click', () => openModal('modal-create'));
  document.getElementById('form-create')?.addEventListener('submit', createIncident);
  document.getElementById('form-edit')?.addEventListener('submit', updateIncident);

  document.getElementById('filter-q')?.addEventListener('keydown', e => {
    if (e.key === 'Enter') applyFilters();
  });

  // KNN: open batch modal
  document.getElementById('btn-knn-classify-all')?.addEventListener('click', () => {
    document.getElementById('knn-classify-result').style.display = 'none';
    document.getElementById('knn-force-reclassify').checked = false;
    openModal('modal-knn-classify');
  });

  // KNN: run batch
  document.getElementById('btn-knn-run')?.addEventListener('click', knnClassifyAll);

  // KNN: validation actions
  document.getElementById('btn-knn-confirm')?.addEventListener('click', () => submitKnnValidate('confirm'));
  document.getElementById('btn-knn-reclassify')?.addEventListener('click', () => submitKnnValidate('reclassify'));
});
