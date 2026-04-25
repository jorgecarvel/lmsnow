/* ============================================================
   LMSNow - Dashboard Page Logic
   ============================================================ */

let _charts = {};
let _autoRefreshTimer = null;
const AUTO_REFRESH_INTERVAL = 60 * 1000; // 1 minute

async function loadDashboard(from, to) {
  const params = new URLSearchParams({ from, to });
  const res = await API.get(`/dashboard/stats?${params}`);
  if (!res?.ok) {
    Toast.error('Failed to load dashboard data');
    return;
  }

  const d = res.data.data;

  // Summary stats
  setEl('stat-total',    d.summary.total_alerts.toLocaleString());
  setEl('stat-level12',  d.summary.level12_alerts.toLocaleString());
  setEl('stat-failures', d.summary.auth_failures.toLocaleString());
  setEl('stat-success',  d.summary.auth_successes.toLocaleString());
  setEl('stat-open',     d.summary.open_incidents.toLocaleString());
  setEl('stat-critical', d.summary.critical_incidents.toLocaleString());

  // ---- Alerts evolution chart ----
  const evo = d.alerts_evolution;
  if (evo.length) {
    const labels = evo.map(r => r.ts);
    _charts.evolution = buildEvolutionChart('chart-evolution', labels, [
      { key: 'l12', label: 'Level ≥ 12', data: evo.map(r => parseInt(r.l12 || 0)) },
      { key: 'l8',  label: 'Level 8–11', data: evo.map(r => parseInt(r.l8  || 0)) },
      { key: 'l4',  label: 'Level 4–7',  data: evo.map(r => parseInt(r.l4  || 0)) },
      { key: 'l3',  label: 'Level < 4',  data: evo.map(r => parseInt(r.l3  || 0)) },
    ]);
  }

  // ---- MITRE Donut ----
  const mitre = d.mitre_distribution;
  if (mitre.length) {
    _charts.mitre = buildMitreDonut(
      'chart-mitre',
      mitre.map(r => r.tactic),
      mitre.map(r => parseInt(r.cnt))
    );
    buildLegend('mitre-legend', mitre.map(r => r.tactic), mitre.map(r => parseInt(r.cnt)));
  }

  // ---- Top Agents Donut ----
  const agents = d.top_agents;
  if (agents.length) {
    _charts.agents = buildAgentsDonut(
      'chart-agents',
      agents.map(r => r.name),
      agents.map(r => parseInt(r.cnt || 0))
    );
    buildLegend('agents-legend', agents.map(r => r.name), agents.map(r => parseInt(r.cnt || 0)));
  }

  // ---- Agent Evolution Bar ----
  const agentEvo = d.agent_evolution;
  if (agentEvo.length) {
    const allDates = [...new Set(
      agentEvo.flatMap(a => a.data.map(r => r.ts))
    )].sort();
    _charts.agentBar = buildAgentEvolutionBar('chart-agent-evo', allDates, agentEvo);
  }

  // ---- Recent Alerts Table ----
  renderAlertsTable(d.recent_alerts);

  // ---- Incidents by Severity ----
  const incSev = d.incidents_by_severity;
  if (incSev.length) {
    _charts.severity = buildSeverityBar(
      'chart-severity',
      incSev.map(r => r.severity),
      incSev.map(r => parseInt(r.cnt))
    );
  }
}

function buildLegend(containerId, labels, values) {
  const el = document.getElementById(containerId);
  if (!el) return;

  const total = values.reduce((a, b) => a + b, 0);
  const PALETTE = ['#00adef','#dd6b20','#d69e2e','#38a169','#805ad5','#00b5d8','#d53f8c','#e53e3e'];

  el.innerHTML = labels.map((label, i) => `
    <div class="legend-item">
      <span class="legend-dot" style="background:${PALETTE[i % PALETTE.length]}"></span>
      <span class="legend-label">${escHtml(label)}</span>
      <span class="legend-value">${values[i]}</span>
    </div>
  `).join('');
}

function renderAlertsTable(alerts) {
  const tbody = document.getElementById('alerts-tbody');
  if (!tbody) return;

  if (!alerts.length) {
    tbody.innerHTML = `<tr><td colspan="8"><div class="empty-state"><p>No alerts in selected period</p></div></td></tr>`;
    return;
  }

  tbody.innerHTML = alerts.map(a => `
    <tr>
      <td style="color:var(--text-muted)">${new Date(a.event_time).toLocaleString()}</td>
      <td>${levelBadge(a.rule_level)}</td>
      <td style="color:var(--accent)">${escHtml(a.agent_name || '-')}</td>
      <td style="font-family:monospace;color:var(--text-secondary)">${escHtml(a.rule_id || '-')}</td>
      <td style="color:var(--accent)">${a.mitre_technique ? `<span style="color:var(--accent)">${escHtml(a.mitre_technique)}</span>` : '-'}</td>
      <td>${a.mitre_tactic ? `<span class="badge badge-info">${escHtml(a.mitre_tactic)}</span>` : '-'}</td>
      <td style="max-width:300px;overflow:hidden;text-overflow:ellipsis">${escHtml(a.rule_description || '-')}</td>
      <td>
        ${a.incident_id
          ? `<a href="/lmsnow/incident-detail.php?id=${a.incident_id}" class="btn btn-xs btn-secondary">View</a>`
          : `<button class="btn btn-xs btn-secondary" onclick="escalateAlert(${a.id})">Escalate</button>`
        }
      </td>
    </tr>
  `).join('');
}

async function escalateAlert(alertId) {
  const title = prompt('Incident title (leave blank for auto):') ?? '';
  const res = await API.post(`/alerts/${alertId}/escalate`, { title: title || undefined });
  if (res?.ok) {
    Toast.success(`Incident #${res.data.data?.incident_id} created`);
    loadDashboard(getDateFrom(), getDateTo());
  } else {
    Toast.error(res?.data?.message || 'Error escalating alert');
  }
}

function getDateFrom() {
  return document.getElementById('date-from')?.value || dateYMD(new Date(Date.now() - 30 * 86400000));
}

function getDateTo() {
  return document.getElementById('date-to')?.value || dateYMD(new Date());
}

function dateYMD(d) {
  return d.toISOString().slice(0, 10);
}

function setEl(id, val) {
  const el = document.getElementById(id);
  if (el) el.textContent = val;
}

function startAutoRefresh() {
  stopAutoRefresh();
  _autoRefreshTimer = setInterval(() => {
    loadDashboard(getDateFrom(), getDateTo());
  }, AUTO_REFRESH_INTERVAL);
}

function stopAutoRefresh() {
  if (_autoRefreshTimer) clearInterval(_autoRefreshTimer);
}

document.addEventListener('DOMContentLoaded', () => {
  // Set default dates
  const fromEl = document.getElementById('date-from');
  const toEl   = document.getElementById('date-to');
  if (fromEl) fromEl.value = dateYMD(new Date(Date.now() - 30 * 86400000));
  if (toEl)   toEl.value   = dateYMD(new Date());

  // Initial load
  loadDashboard(getDateFrom(), getDateTo());
  startAutoRefresh();

  // Filter apply
  document.getElementById('btn-apply-filters')?.addEventListener('click', () => {
    loadDashboard(getDateFrom(), getDateTo());
  });

  // Sidebar toggle mobile
  document.getElementById('btn-menu')?.addEventListener('click', () => {
    document.querySelector('.sidebar')?.classList.toggle('open');
  });
});
