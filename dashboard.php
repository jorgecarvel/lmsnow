<?php
$pageTitle      = 'Dashboard';
$pageId         = 'dashboard';
$showDateFilter = true;
$extraScripts   = '<script src="/lmsnow/js/dashboard.js"></script>';
include __DIR__ . '/includes/layout.php';
?>

<!-- Summary stats -->
<div class="stats-grid">
  <div class="stat-card">
    <div class="stat-label">Total Alertas</div>
    <div class="stat-value" id="stat-total"><div class="skeleton" style="height:2rem;width:80px"></div></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Nivel 12+ Alertas</div>
    <div class="stat-value critical" id="stat-level12"><div class="skeleton" style="height:2rem;width:40px"></div></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Fallos de Autenticación</div>
    <div class="stat-value warning" id="stat-failures"><div class="skeleton" style="height:2rem;width:60px"></div></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Auth Exitosa</div>
    <div class="stat-value success" id="stat-success"><div class="skeleton" style="height:2rem;width:40px"></div></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Incidentes Abiertos</div>
    <div class="stat-value info" id="stat-open"><div class="skeleton" style="height:2rem;width:30px"></div></div>
  </div>
  <div class="stat-card">
    <div class="stat-label">Incidentes Críticos</div>
    <div class="stat-value critical" id="stat-critical"><div class="skeleton" style="height:2rem;width:20px"></div></div>
  </div>
</div>

<!-- Charts row 1: Evolution + MITRE -->
<div class="charts-row">
  <div class="chart-card">
    <div class="chart-header">
      <span class="chart-title">Evolución del nivel de alertas</span>
      <span class="chart-meta" id="evo-meta">timestamp por 50 minutos</span>
    </div>
    <div class="chart-container" style="height:220px">
      <canvas id="chart-evolution"></canvas>
    </div>
  </div>

  <div class="chart-card">
    <div class="chart-header">
      <span class="chart-title">MITRE ATT&CK</span>
    </div>
    <div style="display:flex;gap:16px;align-items:flex-start">
      <div class="chart-container" style="height:180px;width:180px;flex-shrink:0">
        <canvas id="chart-mitre"></canvas>
      </div>
      <div class="chart-legend" id="mitre-legend" style="flex:1;padding-top:8px"></div>
    </div>
  </div>
</div>

<!-- Charts row 2: Top Agents + Agent Evolution -->
<div class="charts-row">
  <div class="chart-card">
    <div class="chart-header">
      <span class="chart-title">Evolución de alertas – Top 5 agentes</span>
      <span class="chart-meta">timestamp por 30 minutos</span>
    </div>
    <div class="chart-container" style="height:220px">
      <canvas id="chart-agent-evo"></canvas>
    </div>
  </div>

  <div class="chart-card">
    <div class="chart-header">
      <span class="chart-title">Top 5 agentes</span>
    </div>
    <div style="display:flex;gap:16px;align-items:flex-start">
      <div class="chart-container" style="height:180px;width:180px;flex-shrink:0">
        <canvas id="chart-agents"></canvas>
      </div>
      <div class="chart-legend" id="agents-legend" style="flex:1;padding-top:8px"></div>
    </div>
  </div>
</div>

<!-- Security Alerts Table -->
<div class="table-card" style="margin-bottom:16px">
  <div class="table-header">
    <span class="table-title">Alertas de seguridad</span>
    <a href="/lmsnow/alerts.php" class="btn btn-secondary btn-sm">Ver todas</a>
  </div>
  <div style="overflow-x:auto">
    <table class="data-table">
      <thead>
        <tr>
          <th>Tiempo</th>
          <th>Nivel</th>
          <th>Agente</th>
          <th>Rule ID</th>
          <th>Técnica(s)</th>
          <th>Táctica(s)</th>
          <th>Descripción</th>
          <th>Acción</th>
        </tr>
      </thead>
      <tbody id="alerts-tbody">
        <tr><td colspan="8" style="text-align:center;padding:20px;color:var(--text-muted)">Cargando…</td></tr>
      </tbody>
    </table>
  </div>
</div>

<!-- Incidents by Severity mini chart -->
<div class="charts-row-equal">
  <div class="chart-card">
    <div class="chart-header">
      <span class="chart-title">Incidentes por severidad</span>
    </div>
    <div class="chart-container" style="height:180px">
      <canvas id="chart-severity"></canvas>
    </div>
  </div>

  <div class="chart-card">
    <div class="chart-header">
      <span class="chart-title">Acciones rápidas</span>
    </div>
    <div style="display:flex;flex-direction:column;gap:10px;padding-top:4px">
      <a href="/lmsnow/incidents.php" class="btn btn-secondary">
        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>
        Gestionar Incidentes
      </a>
      <a href="/lmsnow/alerts.php" class="btn btn-secondary">
        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        Ver Alertas
      </a>
      <a href="/lmsnow/agents.php" class="btn btn-secondary">
        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2"/></svg>
        Agentes Moodle
      </a>
      <a href="/lmsnow/moodle-events.php" class="btn btn-secondary">
        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
        Eventos Moodle
      </a>
    </div>
  </div>
</div>

<?php include __DIR__ . '/includes/layout_end.php'; ?>
