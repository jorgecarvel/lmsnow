/* ============================================================
   LMSNow - Chart Utilities (Chart.js wrappers)
   ============================================================ */

// Chart.js global defaults — match dark theme
if (typeof Chart !== 'undefined') {
  Chart.defaults.color          = '#9aa0b8';
  Chart.defaults.borderColor    = '#3a4060';
  Chart.defaults.font.family    = 'Inter, Segoe UI, system-ui, sans-serif';
  Chart.defaults.font.size      = 12;
  Chart.defaults.plugins.legend.labels.boxWidth = 10;
  Chart.defaults.plugins.tooltip.backgroundColor = '#1a1f2e';
  Chart.defaults.plugins.tooltip.borderColor     = '#3a4060';
  Chart.defaults.plugins.tooltip.borderWidth     = 1;
  Chart.defaults.plugins.tooltip.padding         = 10;
  Chart.defaults.plugins.tooltip.titleColor      = '#e8eaf0';
  Chart.defaults.plugins.tooltip.bodyColor       = '#9aa0b8';
}

const CHART_COLORS = {
  blue:   '#00adef',
  red:    '#e53e3e',
  orange: '#dd6b20',
  yellow: '#d69e2e',
  green:  '#38a169',
  purple: '#805ad5',
  cyan:   '#00b5d8',
  pink:   '#d53f8c',
};

const PALETTE = Object.values(CHART_COLORS);

// ---- Alerts Level Evolution (Multi-line area) ----
function buildEvolutionChart(canvasId, labels, datasets) {
  const ctx = document.getElementById(canvasId);
  if (!ctx) return null;

  const existing = Chart.getChart(ctx);
  if (existing) existing.destroy();

  const levelColors = {
    l12: { border: '#e53e3e', bg: 'rgba(229,62,62,.15)' },
    l8:  { border: '#dd6b20', bg: 'rgba(221,107,32,.1)' },
    l4:  { border: '#d69e2e', bg: 'rgba(214,158,46,.1)' },
    l3:  { border: '#38a169', bg: 'rgba(56,161,105,.1)' },
  };

  const chartDatasets = datasets.map((ds, i) => {
    const key = ds.key || Object.keys(levelColors)[i] || 'l3';
    const colors = levelColors[key] || { border: PALETTE[i], bg: PALETTE[i] + '22' };
    return {
      label:           ds.label,
      data:            ds.data,
      borderColor:     colors.border,
      backgroundColor: colors.bg,
      borderWidth:     1.5,
      fill:            true,
      tension:         0.4,
      pointRadius:     0,
      pointHoverRadius: 4,
    };
  });

  return new Chart(ctx, {
    type: 'line',
    data: { labels, datasets: chartDatasets },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { intersect: false, mode: 'index' },
      plugins: {
        legend: { position: 'top', align: 'end' },
      },
      scales: {
        x: {
          grid: { color: 'rgba(58,64,96,.5)' },
          ticks: { maxTicksLimit: 8, maxRotation: 0 },
        },
        y: {
          grid: { color: 'rgba(58,64,96,.5)' },
          beginAtZero: true,
          ticks: { precision: 0 },
        },
      },
    },
  });
}

// ---- MITRE ATT&CK Donut ----
function buildMitreDonut(canvasId, labels, values) {
  const ctx = document.getElementById(canvasId);
  if (!ctx) return null;

  const existing = Chart.getChart(ctx);
  if (existing) existing.destroy();

  return new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{
        data: values,
        backgroundColor: PALETTE,
        borderColor:     '#2d3348',
        borderWidth:     3,
        hoverOffset:     6,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '68%',
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: {
          label: ctx => ` ${ctx.label}: ${ctx.raw}`,
        }},
      },
    },
  });
}

// ---- Top Agents Donut ----
function buildAgentsDonut(canvasId, labels, values) {
  const ctx = document.getElementById(canvasId);
  if (!ctx) return null;

  const existing = Chart.getChart(ctx);
  if (existing) existing.destroy();

  return new Chart(ctx, {
    type: 'doughnut',
    data: {
      labels,
      datasets: [{
        data: values,
        backgroundColor: [CHART_COLORS.blue, CHART_COLORS.orange, CHART_COLORS.yellow, CHART_COLORS.green, CHART_COLORS.purple],
        borderColor: '#2d3348',
        borderWidth: 3,
        hoverOffset: 6,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '68%',
      plugins: { legend: { display: false } },
    },
  });
}

// ---- Agent Evolution Bar Chart ----
function buildAgentEvolutionBar(canvasId, labels, agentData) {
  const ctx = document.getElementById(canvasId);
  if (!ctx) return null;

  const existing = Chart.getChart(ctx);
  if (existing) existing.destroy();

  const agentColors = [CHART_COLORS.blue, CHART_COLORS.orange, CHART_COLORS.yellow, CHART_COLORS.green, CHART_COLORS.purple];

  const datasets = agentData.map((ag, i) => ({
    label:           ag.agent,
    data:            labels.map(ts => {
      const row = ag.data.find(r => r.ts === ts);
      return row ? parseInt(row.cnt) : 0;
    }),
    backgroundColor: agentColors[i % agentColors.length] + 'cc',
    borderColor:     agentColors[i % agentColors.length],
    borderWidth:     0,
    borderRadius:    3,
  }));

  return new Chart(ctx, {
    type: 'bar',
    data: { labels, datasets },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      interaction: { intersect: false, mode: 'index' },
      plugins: { legend: { position: 'top', align: 'end' } },
      scales: {
        x: {
          stacked: false,
          grid: { display: false },
          ticks: { maxTicksLimit: 8, maxRotation: 0 },
        },
        y: {
          grid: { color: 'rgba(58,64,96,.5)' },
          beginAtZero: true,
          ticks: { precision: 0 },
        },
      },
    },
  });
}

// ---- Incidents by Severity Bar ----
function buildSeverityBar(canvasId, labels, values) {
  const ctx = document.getElementById(canvasId);
  if (!ctx) return null;

  const existing = Chart.getChart(ctx);
  if (existing) existing.destroy();

  const colorMap = {
    critical: CHART_COLORS.red,
    high:     CHART_COLORS.orange,
    medium:   CHART_COLORS.yellow,
    low:      CHART_COLORS.green,
    info:     CHART_COLORS.blue,
  };

  return new Chart(ctx, {
    type: 'bar',
    data: {
      labels,
      datasets: [{
        data:            values,
        backgroundColor: labels.map(l => (colorMap[l] || CHART_COLORS.blue) + 'cc'),
        borderColor:     labels.map(l => colorMap[l] || CHART_COLORS.blue),
        borderWidth:     1,
        borderRadius:    4,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: {
        x: { grid: { display: false } },
        y: { grid: { color: 'rgba(58,64,96,.5)' }, beginAtZero: true, ticks: { precision: 0 } },
      },
    },
  });
}
