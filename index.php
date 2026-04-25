<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>LMSNow — Login</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/lmsnow/css/style.css">
  <script>const LMSNOW_API_BASE = '/lmsnow/api';</script>
</head>
<body>

<div class="login-page">
  <div class="login-bg-circles">
    <span></span>
    <span></span>
  </div>

  <div class="login-card">
    <div class="login-logo">
      <div class="logo-icon">W</div>
      <div>
        <div class="brand">LMSNow</div>
        <div class="sub">Gestión de Incidentes Moodle</div>
      </div>
    </div>

    <h1 class="login-title">Iniciar sesión</h1>
    <p class="login-subtitle">Ingresa tus credenciales para acceder al sistema</p>

    <div id="alert-area"></div>

    <form id="login-form" autocomplete="on" novalidate>
      <div class="form-group">
        <label class="form-label" for="username">Usuario o Email</label>
        <input type="text" id="username" name="username" class="form-control"
               placeholder="admin" autocomplete="username" required autofocus>
      </div>

      <div class="form-group">
        <label class="form-label" for="password">Contraseña</label>
        <div style="position:relative">
          <input type="password" id="password" name="password" class="form-control"
                 placeholder="••••••••" autocomplete="current-password" required>
          <button type="button" id="toggle-pass" tabindex="-1"
                  style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);cursor:pointer;font-size:.8rem">
            Mostrar
          </button>
        </div>
      </div>

      <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px">
        <label style="display:flex;align-items:center;gap:6px;font-size:.82rem;color:var(--text-secondary);cursor:pointer">
          <input type="checkbox" id="remember" style="accent-color:var(--accent)">
          Recordar sesión
        </label>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;height:42px" id="btn-login">
        <span id="btn-login-text">Iniciar sesión</span>
        <span id="btn-login-spinner" class="spinner" style="display:none"></span>
      </button>
    </form>

    <p style="margin-top:20px;text-align:center;font-size:.75rem;color:var(--text-muted)">
      LMSNow v1.0 — Integración Wazuh + Moodle
    </p>
  </div>
</div>

<script src="/lmsnow/js/app.js"></script>
<script>
// Redirect if already logged in
if (Auth.isLoggedIn()) window.location.href = '/lmsnow/dashboard.php';

document.getElementById('toggle-pass').addEventListener('click', () => {
  const inp = document.getElementById('password');
  inp.type = inp.type === 'password' ? 'text' : 'password';
  document.getElementById('toggle-pass').textContent = inp.type === 'password' ? 'Mostrar' : 'Ocultar';
});

document.getElementById('login-form').addEventListener('submit', async e => {
  e.preventDefault();
  const alertArea = document.getElementById('alert-area');
  const btn       = document.getElementById('btn-login');
  const text      = document.getElementById('btn-login-text');
  const spin      = document.getElementById('btn-login-spinner');

  alertArea.innerHTML = '';
  btn.disabled  = true;
  text.style.display = 'none';
  spin.style.display = 'inline-block';

  const username = document.getElementById('username').value.trim();
  const password = document.getElementById('password').value;
  const remember = document.getElementById('remember').checked;

  const res = await API.post('/auth/login', { username, password }, { noRedirect: true });

  btn.disabled = false;
  text.style.display = '';
  spin.style.display = 'none';

  if (!res || !res.ok) {
    const msg = res?.data?.message || 'Error de conexión';
    alertArea.innerHTML = `<div class="alert-banner alert-error">${escHtml(msg)}</div>`;
    return;
  }

  const { token, user } = res.data.data;
  API.setToken(token, remember);
  Auth.setUser(user, remember);
  window.location.href = '/lmsnow/dashboard.php';
});
</script>
</body>
</html>
