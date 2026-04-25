<?php
// ============================================================
// LMSNow - Shared Layout (sidebar + topbar)
// Usage: include after setting $pageTitle and $pageId
// ============================================================

$pageTitle = $pageTitle ?? 'LMSNow';
$pageId    = $pageId    ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?> — LMSNow</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/lmsnow/css/style.css">
  <script>const LMSNOW_API_BASE = '/lmsnow/api';</script>
  <?= $extraHead ?? '' ?>
</head>
<body>
<div class="app-wrapper">

  <!-- Sidebar -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <div class="logo-icon">W</div>
      <div>
        <div class="brand-name">LMSNow</div>
        <div class="brand-sub">Incident Management</div>
      </div>
    </div>

    <nav class="sidebar-nav">
      <div class="nav-section-label">Principal</div>

      <a href="/lmsnow/dashboard.php" class="nav-item <?= $pageId === 'dashboard' ? 'active' : '' ?>" data-page="dashboard">
        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v5a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v2a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10-3a1 1 0 011-1h4a1 1 0 011 1v7a1 1 0 01-1 1h-4a1 1 0 01-1-1v-7z"/></svg>
        Dashboard
      </a>

      <a href="/lmsnow/events.php" class="nav-item <?= $pageId === 'events' ? 'active' : '' ?>" data-page="events">
        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
        Events
      </a>

      <div class="nav-section-label">Incidentes</div>

      <a href="/lmsnow/incidents.php" class="nav-item <?= $pageId === 'incidents' ? 'active' : '' ?>" data-page="incidents">
        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
        Incidentes
        <span class="nav-badge" id="sidebar-open-count">–</span>
      </a>

      <a href="/lmsnow/alerts.php" class="nav-item <?= $pageId === 'alerts' ? 'active' : '' ?>" data-page="alerts">
        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        Alertas
      </a>

      <div class="nav-section-label">Moodle</div>

      <a href="/lmsnow/agents.php" class="nav-item <?= $pageId === 'agents' ? 'active' : '' ?>" data-page="agents">
        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2"/></svg>
        Agentes Moodle
      </a>

      <a href="/lmsnow/moodle-events.php" class="nav-item <?= $pageId === 'moodle-events' ? 'active' : '' ?>">
        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        Eventos Moodle
      </a>

    </nav>

    <div class="sidebar-footer">
      <div class="sidebar-user" data-action="logout" title="Click to logout">
        <div class="avatar">A</div>
        <div class="user-info">
          <div class="user-name">Loading…</div>
          <div class="user-role">–</div>
        </div>
      </div>
    </div>
  </aside>

  <!-- Main -->
  <div class="main-content">
    <!-- Topbar -->
    <header class="topbar">
      <button class="btn-icon" id="btn-menu" title="Toggle sidebar" style="display:none">
        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
      </button>

      <div>
        <div class="topbar-title"><?= htmlspecialchars($pageTitle) ?></div>
      </div>

      <div class="topbar-spacer"></div>

      <?php if ($showDateFilter ?? false): ?>
      <div style="display:flex;align-items:center;gap:8px">
        <input type="date" id="date-from" class="form-control" style="width:140px;height:34px;padding:5px 8px">
        <span style="color:var(--text-muted);font-size:.8rem">–</span>
        <input type="date" id="date-to"   class="form-control" style="width:140px;height:34px;padding:5px 8px">
        <button class="btn btn-secondary btn-sm" id="btn-apply-filters">Apply</button>
      </div>
      <?php endif; ?>

      <button class="btn-icon" title="Notifications">
        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
        <span class="badge-dot"></span>
      </button>

      <button class="btn btn-secondary btn-sm" data-action="logout">
        <svg width="14" height="14" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
        Salir
      </button>
    </header>

    <!-- Page content injected here -->
    <main class="page-content">
