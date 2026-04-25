/* ============================================================
   LMSNow - Core App Module
   ============================================================ */

const API = (() => {
  const BASE = window.LMSNOW_API_BASE || '/lmsnow/api';

  function getToken() {
    return sessionStorage.getItem('lmsnow_token') || localStorage.getItem('lmsnow_token');
  }

  function setToken(token, remember = false) {
    sessionStorage.setItem('lmsnow_token', token);
    if (remember) localStorage.setItem('lmsnow_token', token);
  }

  function clearToken() {
    sessionStorage.removeItem('lmsnow_token');
    localStorage.removeItem('lmsnow_token');
  }

  async function request(method, path, body = null, opts = {}) {
    const token = getToken();
    const headers = { 'Content-Type': 'application/json' };
    if (token) headers['Authorization'] = `Bearer ${token}`;

    const config = {
      method,
      headers,
      ...(body ? { body: JSON.stringify(body) } : {}),
    };

    try {
      const resp = await fetch(`${BASE}${path}`, config);
      const data = await resp.json();

      if (resp.status === 401) {
        clearToken();
        if (!opts.noRedirect) window.location.href = '/lmsnow/';
        return null;
      }

      return { ok: resp.ok, status: resp.status, data };
    } catch (err) {
      console.error('API error:', err);
      return { ok: false, status: 0, data: { message: 'Network error' } };
    }
  }

  return {
    get:    (path, opts)       => request('GET',    path, null, opts),
    post:   (path, body, opts) => request('POST',   path, body, opts),
    put:    (path, body, opts) => request('PUT',    path, body, opts),
    delete: (path, opts)       => request('DELETE', path, null, opts),
    getToken, setToken, clearToken,
  };
})();

// ---- Toast notifications ----
const Toast = (() => {
  let container = null;

  function getContainer() {
    if (!container) {
      container = document.createElement('div');
      container.id = 'toast-container';
      document.body.appendChild(container);
    }
    return container;
  }

  function show(message, type = 'info', duration = 4000) {
    const icons = { success: '✓', error: '✕', info: 'ℹ' };
    const el = document.createElement('div');
    el.className = `toast ${type}`;
    el.innerHTML = `<span style="font-weight:700;font-size:1rem">${icons[type] || 'ℹ'}</span>
                    <span>${message}</span>`;
    getContainer().appendChild(el);

    setTimeout(() => {
      el.style.animation = 'slideOut .25s ease forwards';
      el.addEventListener('animationend', () => el.remove());
    }, duration);
  }

  return {
    success: (msg, d) => show(msg, 'success', d),
    error:   (msg, d) => show(msg, 'error',   d),
    info:    (msg, d) => show(msg, 'info',    d),
  };
})();

// ---- Auth state ----
const Auth = (() => {
  function getUser() {
    try {
      const raw = sessionStorage.getItem('lmsnow_user') || localStorage.getItem('lmsnow_user');
      return raw ? JSON.parse(raw) : null;
    } catch { return null; }
  }

  function setUser(user, remember = false) {
    const str = JSON.stringify(user);
    sessionStorage.setItem('lmsnow_user', str);
    if (remember) localStorage.setItem('lmsnow_user', str);
  }

  function clear() {
    sessionStorage.removeItem('lmsnow_user');
    localStorage.removeItem('lmsnow_user');
    API.clearToken();
  }

  function isLoggedIn() { return !!API.getToken() && !!getUser(); }

  async function logout() {
    await API.post('/auth/logout', {}, { noRedirect: true });
    clear();
    window.location.href = '/lmsnow/';
  }

  return { getUser, setUser, clear, isLoggedIn, logout };
})();

// ---- Modal helper ----
function openModal(id) {
  document.getElementById(id)?.classList.add('active');
}

function closeModal(id) {
  document.getElementById(id)?.classList.remove('active');
}

document.addEventListener('click', e => {
  if (e.target.classList.contains('modal-overlay')) {
    e.target.classList.remove('active');
  }
  if (e.target.classList.contains('modal-close')) {
    e.target.closest('.modal-overlay')?.classList.remove('active');
  }
});

// ---- Severity / Status helpers ----
function severityBadge(s) {
  return `<span class="badge badge-${s}">${s}</span>`;
}

function statusBadge(s) {
  const labels = {
    open: 'Open', in_progress: 'In Progress',
    resolved: 'Resolved', closed: 'Closed',
    false_positive: 'False Positive',
  };
  return `<span class="badge badge-${s}">${labels[s] || s}</span>`;
}

function levelBadge(level) {
  const l = parseInt(level);
  return `<span class="level-badge level-${l}">${l}</span>`;
}

function timeAgo(dateStr) {
  const now = Date.now();
  const then = new Date(dateStr).getTime();
  const diff = Math.floor((now - then) / 1000);
  if (diff < 60) return `${diff}s ago`;
  if (diff < 3600) return `${Math.floor(diff/60)}m ago`;
  if (diff < 86400) return `${Math.floor(diff/3600)}h ago`;
  return `${Math.floor(diff/86400)}d ago`;
}

function escHtml(s) {
  return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ---- Init: protect all non-login pages ----
(function protectPage() {
  const publicPages = ['/', '/index.php', '/login.php'];
  const path = window.location.pathname.replace('/lmsnow', '') || '/';
  if (!publicPages.includes(path) && !Auth.isLoggedIn()) {
    window.location.href = '/lmsnow/';
  }
})();

// ---- Populate sidebar user info ----
document.addEventListener('DOMContentLoaded', () => {
  const user = Auth.getUser();
  if (!user) return;

  const nameEl = document.querySelector('.sidebar-user .user-name');
  const roleEl = document.querySelector('.sidebar-user .user-role');
  const avatarEl = document.querySelector('.sidebar-user .avatar');
  if (nameEl) nameEl.textContent = user.full_name || user.username;
  if (roleEl) roleEl.textContent = user.role;
  if (avatarEl) avatarEl.textContent = (user.full_name || user.username || '?')[0].toUpperCase();

  // Logout button
  document.querySelectorAll('[data-action="logout"]').forEach(el => {
    el.addEventListener('click', () => Auth.logout());
  });

  // Active nav
  const current = window.location.pathname;
  document.querySelectorAll('.nav-item[data-page]').forEach(el => {
    if (current.includes(el.dataset.page)) el.classList.add('active');
  });
});
