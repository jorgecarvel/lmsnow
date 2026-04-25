<?php
$pageTitle    = 'Incidentes';
$pageId       = 'incidents';
$extraScripts = '<script src="/lmsnow/js/incidents.js"></script>';
include __DIR__ . '/includes/layout.php';
?>

<!-- Filter bar -->
<div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;margin-bottom:16px">
  <div>
    <label class="form-label" style="margin-bottom:4px">Buscar</label>
    <input type="text" id="filter-q" class="form-control" placeholder="Título, descripción…" style="width:200px">
  </div>
  <div>
    <label class="form-label" style="margin-bottom:4px">Estado</label>
    <select id="filter-status" class="form-control" style="width:150px">
      <option value="">Todos</option>
      <option value="open">Open</option>
      <option value="in_progress">In Progress</option>
      <option value="resolved">Resolved</option>
      <option value="closed">Closed</option>
      <option value="false_positive">False Positive</option>
    </select>
  </div>
  <div>
    <label class="form-label" style="margin-bottom:4px">Severidad</label>
    <select id="filter-severity" class="form-control" style="width:130px">
      <option value="">Todas</option>
      <option value="critical">Critical</option>
      <option value="high">High</option>
      <option value="medium">Medium</option>
      <option value="low">Low</option>
      <option value="info">Info</option>
    </select>
  </div>
  <div>
    <label class="form-label" style="margin-bottom:4px">Agente</label>
    <select id="filter-agent" class="form-control" style="width:160px">
      <option value="">Todos</option>
    </select>
  </div>
  <div>
    <label class="form-label" style="margin-bottom:4px">KNN</label>
    <select id="filter-knn" class="form-control" style="width:140px">
      <option value="">Todos</option>
      <option value="unclassified">Sin validar</option>
      <option value="confirmed">Confirmado</option>
      <option value="reclassified">Reclasificado</option>
    </select>
  </div>
  <div>
    <label class="form-label" style="margin-bottom:4px">Desde</label>
    <input type="date" id="filter-from" class="form-control" style="width:140px">
  </div>
  <div>
    <label class="form-label" style="margin-bottom:4px">Hasta</label>
    <input type="date" id="filter-to"   class="form-control" style="width:140px">
  </div>
  <button class="btn btn-secondary" id="btn-apply">Filtrar</button>
  <div style="margin-left:auto;display:flex;gap:8px">
    <button class="btn btn-secondary" id="btn-knn-classify-all" title="Clasificar todos los incidentes sin predicción KNN">
      <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
      Clasificar KNN
    </button>
    <button class="btn btn-primary" id="btn-create">
      <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
      Nuevo Incidente
    </button>
  </div>
</div>

<!-- Incidents Table -->
<div class="table-card">
  <div class="table-header">
    <span class="table-title">Incidentes <span id="incidents-count" style="color:var(--text-muted);font-weight:400"></span></span>
  </div>
  <div style="overflow-x:auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>#ID</th>
          <th>Título</th>
          <th>Severidad</th>
          <th>Estado</th>
          <th>Agente</th>
          <th>Asignado a</th>
          <th>MITRE</th>
          <th>
            Categoría KNN
            <span title="Clasificación automática por K-Nearest Neighbours. Haz clic en la etiqueta para confirmar o reclasificar." style="cursor:help;color:var(--text-muted);font-size:.7rem;margin-left:4px">ⓘ</span>
          </th>
          <th>Creado</th>
          <th>Acciones</th>
        </tr>
      </thead>
      <tbody id="incidents-tbody">
        <tr><td colspan="10" style="text-align:center;padding:20px;color:var(--text-muted)">Cargando…</td></tr>
      </tbody>
    </table>
  </div>
  <div class="pagination" id="pagination"></div>
</div>

<!-- Modal: Create Incident -->
<div class="modal-overlay" id="modal-create">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">Nuevo Incidente</span>
      <button class="modal-close">&times;</button>
    </div>
    <form id="form-create">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Título *</label>
          <input name="title" type="text" class="form-control" placeholder="Descripción breve del incidente" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Severidad</label>
            <select name="severity" class="form-control">
              <option value="medium">Medium</option>
              <option value="critical">Critical</option>
              <option value="high">High</option>
              <option value="low">Low</option>
              <option value="info">Info</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Estado</label>
            <select name="status" class="form-control">
              <option value="open">Open</option>
              <option value="in_progress">In Progress</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Categoría</label>
            <input name="category" type="text" class="form-control" placeholder="p.ej. Brute Force">
          </div>
          <div class="form-group">
            <label class="form-label">Agente Moodle</label>
            <select name="agent_id" id="form-agent" class="form-control">
              <option value="">Sin agente específico</option>
            </select>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Técnica MITRE</label>
            <input name="mitre_technique" type="text" class="form-control" placeholder="T1110">
          </div>
          <div class="form-group">
            <label class="form-label">Táctica MITRE</label>
            <input name="mitre_tactic" type="text" class="form-control" placeholder="Credential Access">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">Descripción</label>
          <textarea name="description" class="form-control" rows="3" placeholder="Descripción detallada del incidente…"></textarea>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary modal-close">Cancelar</button>
        <button type="submit" class="btn btn-primary">Crear Incidente</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: Edit Incident -->
<div class="modal-overlay" id="modal-edit">
  <div class="modal">
    <div class="modal-header">
      <span class="modal-title">Editar Incidente</span>
      <button class="modal-close">&times;</button>
    </div>
    <form id="form-edit">
      <input type="hidden" name="id" id="edit-id">
      <div class="modal-body">
        <div class="form-group">
          <label class="form-label">Título</label>
          <input name="title" id="edit-title" type="text" class="form-control" required>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label class="form-label">Estado</label>
            <select name="status" id="edit-status" class="form-control">
              <option value="open">Open</option>
              <option value="in_progress">In Progress</option>
              <option value="resolved">Resolved</option>
              <option value="closed">Closed</option>
              <option value="false_positive">False Positive</option>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">Severidad</label>
            <select name="severity" id="edit-severity" class="form-control">
              <option value="critical">Critical</option>
              <option value="high">High</option>
              <option value="medium">Medium</option>
              <option value="low">Low</option>
              <option value="info">Info</option>
            </select>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary modal-close">Cancelar</button>
        <button type="submit" class="btn btn-primary">Guardar cambios</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal: KNN Classify All -->
<div class="modal-overlay" id="modal-knn-classify">
  <div class="modal" style="max-width:500px">
    <div class="modal-header">
      <span class="modal-title">Clasificación KNN — Lote</span>
      <button class="modal-close">&times;</button>
    </div>
    <div class="modal-body">
      <p style="color:var(--text-secondary);margin-bottom:12px">
        El algoritmo <strong>K-Nearest Neighbours (k=5)</strong> clasificará automáticamente los incidentes sin predicción,
        usando los incidentes con categoría ya validada o asignada como conjunto de entrenamiento.
      </p>
      <div style="background:var(--bg-secondary);border-radius:6px;padding:12px;font-size:.85rem;color:var(--text-muted)">
        <strong>Características usadas:</strong> severidad, origen (source), presencia de técnica MITRE y ~40 palabras clave del título y descripción.<br>
        <strong>Voto ponderado:</strong> los vecinos más cercanos tienen mayor peso.
      </div>
      <div>
        <label style="display:flex;align-items:center;gap:8px;margin-top:14px;cursor:pointer;color:var(--text-secondary);font-size:.9rem">
          <input type="checkbox" id="knn-force-reclassify">
          Reclasificar también los que ya tienen predicción
        </label>
      </div>
      <div id="knn-classify-result" style="margin-top:14px;display:none">
        <div id="knn-classify-result-content"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary modal-close">Cerrar</button>
      <button type="button" class="btn btn-primary" id="btn-knn-run">
        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        Ejecutar KNN
      </button>
    </div>
  </div>
</div>

<!-- Modal: KNN Validate Category -->
<div class="modal-overlay" id="modal-knn-validate">
  <div class="modal" style="max-width:480px">
    <div class="modal-header">
      <span class="modal-title">Validar Clasificación KNN</span>
      <button class="modal-close">&times;</button>
    </div>
    <div class="modal-body">
      <!-- Prediction info banner -->
      <div id="knn-predict-banner" style="background:var(--bg-secondary);border-left:3px solid var(--accent);border-radius:4px;padding:12px;margin-bottom:16px;font-size:.9rem">
        <div style="color:var(--text-muted);font-size:.75rem;margin-bottom:4px">PREDICCIÓN KNN</div>
        <div id="knn-predict-label" style="font-weight:600;color:var(--text-primary);font-size:1rem"></div>
        <div id="knn-predict-conf"  style="color:var(--text-secondary);font-size:.8rem;margin-top:2px"></div>
      </div>

      <input type="hidden" id="knn-validate-incident-id">

      <div class="form-group">
        <label class="form-label">Categoría validada</label>
        <select id="knn-validate-category" class="form-control">
          <option value="Brute Force">Brute Force</option>
          <option value="Account Takeover">Account Takeover</option>
          <option value="Credential Theft">Credential Theft</option>
          <option value="SQL Injection">SQL Injection</option>
          <option value="XSS / Code Injection">XSS / Code Injection</option>
          <option value="Command Injection / RCE">Command Injection / RCE</option>
          <option value="Phishing">Phishing</option>
          <option value="Malware / Ransomware">Malware / Ransomware</option>
          <option value="Reconnaissance / Scanning">Reconnaissance / Scanning</option>
          <option value="DDoS / DoS">DDoS / DoS</option>
          <option value="Privilege Escalation">Privilege Escalation</option>
          <option value="Lateral Movement">Lateral Movement</option>
          <option value="Data Exfiltration">Data Exfiltration</option>
          <option value="Unauthorized Access">Unauthorized Access</option>
          <option value="Insider Threat">Insider Threat</option>
          <option value="Academic Fraud">Academic Fraud</option>
          <option value="False Positive">False Positive</option>
          <option value="Other">Other</option>
        </select>
      </div>

      <div class="form-group">
        <label class="form-label" style="font-size:.8rem;color:var(--text-muted)">O escribe una categoría personalizada</label>
        <input type="text" id="knn-validate-custom" class="form-control" placeholder="Categoría personalizada…" style="font-size:.88rem">
      </div>

      <p style="font-size:.8rem;color:var(--text-muted);margin-top:4px">
        <strong>Confirmar</strong> acepta la predicción KNN tal cual.<br>
        <strong>Reclasificar</strong> guarda la categoría seleccionada/escrita y marca el incidente como corregido.<br>
        Ambas acciones incorporan el incidente al conjunto de entrenamiento futuro.
      </p>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-secondary modal-close">Cancelar</button>
      <button type="button" class="btn btn-primary"  id="btn-knn-confirm">
        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
        Confirmar
      </button>
      <button type="button" class="btn btn-secondary" id="btn-knn-reclassify" style="border-color:var(--warning);color:var(--warning)">
        <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
        Reclasificar
      </button>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/layout_end.php'; ?>
