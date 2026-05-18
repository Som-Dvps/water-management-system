<?php
require_once __DIR__ . '/../includes/auth.php';

if (current_user()) {
    redirect(current_user()['role'] . '/dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = db()->prepare('SELECT * FROM users WHERE username = ? AND status = "active" LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        login_user($user, !empty($_POST['remember']));
        redirect($user['role'] . '/dashboard.php');
    }
    $error = 'Invalid username or password, or the account is inactive.';
}
$title = 'Login';
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login — <?= e(setting('company_name', 'Water Management System')) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    /* ── CSS Variables ── */
    :root {
      --bg:        #0b1120;
      --panel-bg:  #111827;
      --card-bg:   rgba(17,24,39,0.85);
      --border:    rgba(99,179,237,0.18);
      --text:      #e5f0ff;
      --muted:     #7ca3c8;
      --accent:    #38bdf8;
      --accent2:   #0ea5e9;
      --btn-from:  #0284c7;
      --btn-to:    #0ea5e9;
      --input-bg:  rgba(255,255,255,0.05);
      --input-bdr: rgba(99,179,237,0.25);
      --err-bg:    rgba(239,68,68,0.12);
      --err-bdr:   rgba(239,68,68,0.4);
      --err-txt:   #fca5a5;
      --shadow:    0 32px 80px rgba(0,0,0,0.55);
      --wave1:     #1e3a5f;
      --wave2:     #164e63;
      --wave3:     #0c4a6e;
      --sky-from:  #0f2942;
      --sky-to:    #1e4976;
    }
    [data-theme="light"] {
      --bg:        #e8f4fd;
      --panel-bg:  #bae6fd;
      --card-bg:   rgba(255,255,255,0.92);
      --border:    rgba(14,165,233,0.22);
      --text:      #0c2a42;
      --muted:     #4a7fa5;
      --accent:    #0284c7;
      --accent2:   #0369a1;
      --btn-from:  #0284c7;
      --btn-to:    #0369a1;
      --input-bg:  rgba(14,165,233,0.06);
      --input-bdr: rgba(14,165,233,0.3);
      --err-bg:    rgba(239,68,68,0.08);
      --err-bdr:   rgba(239,68,68,0.35);
      --err-txt:   #dc2626;
      --shadow:    0 32px 80px rgba(14,165,233,0.18);
      --wave1:     #7dd3fc;
      --wave2:     #38bdf8;
      --wave3:     #bae6fd;
      --sky-from:  #7dd3fc;
      --sky-to:    #e0f2fe;
    }

    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      min-height: 100vh;
      background: var(--bg);
      color: var(--text);
      font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
      transition: background .35s, color .35s;
    }

    /* ── Theme Toggle (top-right) ── */
    .theme-toggle {
      position: fixed;
      top: 18px;
      right: 18px;
      z-index: 9999;
      width: 44px;
      height: 44px;
      border-radius: 50%;
      border: 1.5px solid var(--border);
      background: var(--card-bg);
      backdrop-filter: blur(10px);
      cursor: pointer;
      display: grid;
      place-items: center;
      font-size: 1.15rem;
      color: var(--text);
      transition: transform .2s, box-shadow .2s, background .35s, border-color .35s;
      box-shadow: 0 4px 16px rgba(0,0,0,0.3);
    }
    .theme-toggle:hover { transform: rotate(20deg) scale(1.12); box-shadow: 0 6px 24px rgba(56,189,248,0.35); }

    /* ── Login Card ── */
    .login-wrap {
      width: min(920px, 100%);
      min-height: 540px;
      display: grid;
      grid-template-columns: 1fr 1fr;
      border-radius: 24px;
      overflow: hidden;
      box-shadow: var(--shadow);
      border: 1px solid var(--border);
      backdrop-filter: blur(6px);
      transition: box-shadow .35s;
    }

    /* ── Left Panel — Illustration ── */
    .illus-panel {
      position: relative;
      overflow: hidden;
      background: linear-gradient(175deg, var(--sky-from), var(--sky-to));
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: flex-end;
      padding: 28px 28px 36px;
      transition: background .35s;
    }
    .illus-panel svg { width: 100%; max-height: 340px; }

    /* Floating water drops */
    .drops { position: absolute; inset: 0; pointer-events: none; }
    .drop {
      position: absolute;
      width: 8px; height: 8px;
      border-radius: 50%;
      background: rgba(56,189,248,0.45);
      animation: floatDrop linear infinite;
    }
    @keyframes floatDrop {
      0%   { transform: translateY(100%) scale(.6); opacity: 0; }
      20%  { opacity: 1; }
      100% { transform: translateY(-120%) scale(1.1); opacity: 0; }
    }

    .illus-label {
      text-align: center;
      color: var(--accent);
      font-weight: 800;
      font-size: 1.25rem;
      letter-spacing: .01em;
      margin-top: 16px;
      text-shadow: 0 2px 12px rgba(14,165,233,0.4);
      transition: color .35s;
    }
    .illus-sub {
      font-size: .82rem;
      color: var(--muted);
      text-align: center;
      margin-top: 4px;
      transition: color .35s;
    }

    /* ── Right Panel — Form ── */
    .form-panel {
      background: var(--card-bg);
      backdrop-filter: blur(20px);
      padding: 44px 40px;
      display: flex;
      flex-direction: column;
      justify-content: center;
      gap: 0;
      transition: background .35s;
    }

    .brand-row {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 28px;
    }
    .brand-icon {
      width: 46px; height: 46px;
      border-radius: 12px;
      background: linear-gradient(135deg, var(--btn-from), var(--btn-to));
      display: grid;
      place-items: center;
      font-size: 1.3rem;
      color: #fff;
      flex-shrink: 0;
      box-shadow: 0 4px 18px rgba(14,165,233,0.45);
    }
    .brand-name {
      font-size: 1rem;
      font-weight: 700;
      color: var(--text);
      line-height: 1.2;
      transition: color .35s;
    }
    .brand-sub { font-size: .74rem; color: var(--muted); margin-top: 1px; transition: color .35s; }

    .welcome-title {
      font-size: 1.55rem;
      font-weight: 800;
      color: var(--text);
      margin-bottom: 4px;
      transition: color .35s;
    }
    .welcome-sub {
      font-size: .83rem;
      color: var(--muted);
      margin-bottom: 28px;
      transition: color .35s;
    }

    /* ── Error Alert ── */
    .err-alert {
      background: var(--err-bg);
      border: 1px solid var(--err-bdr);
      border-radius: 10px;
      color: var(--err-txt);
      padding: 11px 14px;
      font-size: .83rem;
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 18px;
      transition: background .35s, border-color .35s, color .35s;
    }

    /* ── Input Group ── */
    .field {
      position: relative;
      margin-bottom: 16px;
    }
    .field-icon {
      position: absolute;
      left: 15px;
      top: 50%;
      transform: translateY(-50%);
      color: var(--muted);
      font-size: .95rem;
      pointer-events: none;
      transition: color .2s;
      z-index: 2;
    }
    .field input {
      width: 100%;
      padding: 14px 44px 14px 42px;
      border-radius: 12px;
      border: 1.5px solid var(--input-bdr);
      background: var(--input-bg);
      color: var(--text);
      font-size: .93rem;
      outline: none;
      transition: border-color .2s, box-shadow .2s, background .35s, color .35s;
      -webkit-appearance: none;
    }
    .field input::placeholder { color: var(--muted); opacity: .8; }
    .field input:focus {
      border-color: var(--accent);
      box-shadow: 0 0 0 3px rgba(56,189,248,0.18);
    }
    .field input:focus ~ .field-icon,
    .field:focus-within .field-icon { color: var(--accent); }
    .pwd-toggle {
      position: absolute;
      right: 14px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      cursor: pointer;
      color: var(--muted);
      font-size: .95rem;
      padding: 2px;
      z-index: 2;
      transition: color .2s;
    }
    .pwd-toggle:hover { color: var(--accent); }

    /* ── Remember + Forgot ── */
    .row-between {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 22px;
    }
    .check-label {
      display: flex;
      align-items: center;
      gap: 7px;
      font-size: .82rem;
      color: var(--muted);
      cursor: pointer;
      user-select: none;
      transition: color .35s;
    }
    .check-label input[type="checkbox"] {
      width: 16px; height: 16px;
      accent-color: var(--accent);
      cursor: pointer;
    }

    /* ── Login Button ── */
    .btn-login {
      width: 100%;
      padding: 14px;
      border: none;
      border-radius: 12px;
      background: linear-gradient(135deg, var(--btn-from), var(--btn-to));
      color: #fff;
      font-size: .95rem;
      font-weight: 700;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 9px;
      letter-spacing: .01em;
      box-shadow: 0 6px 24px rgba(14,165,233,0.4);
      transition: transform .15s, box-shadow .15s, opacity .15s;
      position: relative;
      overflow: hidden;
    }
    .btn-login::after {
      content: '';
      position: absolute;
      inset: 0;
      background: rgba(255,255,255,0.08);
      opacity: 0;
      transition: opacity .2s;
    }
    .btn-login:hover { transform: translateY(-2px); box-shadow: 0 10px 32px rgba(14,165,233,0.5); }
    .btn-login:hover::after { opacity: 1; }
    .btn-login:active { transform: translateY(0); box-shadow: 0 4px 14px rgba(14,165,233,0.35); }



    /* ── Responsive ── */
    @media (max-width: 640px) {
      .login-wrap { grid-template-columns: 1fr; }
      .illus-panel { display: none; }
      .form-panel { padding: 36px 26px; }
    }
  </style>
</head>
<body>

  <!-- Theme Toggle -->
  <button class="theme-toggle" id="themeToggle" title="Toggle theme" aria-label="Toggle dark/light theme">
    <i class="bi bi-moon-stars-fill" id="themeIcon"></i>
  </button>

  <div class="login-wrap">

    <!-- LEFT: Illustration Panel -->
    <div class="illus-panel">
      <div class="drops" id="drops"></div>

      <!-- SVG Water / Pipeline illustration -->
      <svg viewBox="0 0 320 310" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <!-- Sky gradient -->
        <defs>
          <linearGradient id="skyG" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#0c2a42" class="sky-stop-1"/>
            <stop offset="100%" stop-color="#1a4f72" class="sky-stop-2"/>
          </linearGradient>
          <linearGradient id="waterG" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#1d6fa4" stop-opacity=".9"/>
            <stop offset="100%" stop-color="#0a3d5e"/>
          </linearGradient>
          <linearGradient id="wave1G" x1="0" y1="0" x2="1" y2="0">
            <stop offset="0%" stop-color="#1e4976"/>
            <stop offset="100%" stop-color="#0c3d5e"/>
          </linearGradient>
        </defs>

        <!-- Background sky -->
        <rect width="320" height="310" rx="0" fill="url(#skyG)"/>

        <!-- Stars -->
        <circle cx="30" cy="28" r="1.2" fill="#e0f2fe" opacity=".7"/>
        <circle cx="80" cy="15" r="1.5" fill="#e0f2fe" opacity=".5"/>
        <circle cx="150" cy="22" r="1" fill="#e0f2fe" opacity=".6"/>
        <circle cx="210" cy="12" r="1.3" fill="#e0f2fe" opacity=".4"/>
        <circle cx="265" cy="30" r="1.1" fill="#e0f2fe" opacity=".65"/>
        <circle cx="295" cy="10" r=".9" fill="#e0f2fe" opacity=".5"/>

        <!-- Moon -->
        <circle cx="268" cy="52" r="22" fill="#1e4976"/>
        <circle cx="258" cy="44" r="18" fill="#0c2a42"/>

        <!-- Mountain silhouette far -->
        <path d="M0 200 L60 110 L120 175 L180 90 L240 155 L320 80 L320 310 L0 310Z" fill="#0a2a45" opacity=".6"/>
        <!-- Mountain silhouette near -->
        <path d="M0 240 L80 155 L145 210 L220 135 L290 195 L320 155 L320 310 L0 310Z" fill="#0b1f35" opacity=".85"/>

        <!-- Water reservoir / pipe top -->
        <rect x="100" y="188" width="120" height="12" rx="6" fill="#1d6fa4"/>
        <rect x="130" y="196" width="60" height="70" rx="4" fill="url(#waterG)"/>

        <!-- Water shine -->
        <ellipse cx="160" cy="196" rx="30" ry="5" fill="#38bdf8" opacity=".25"/>

        <!-- Pipe left -->
        <rect x="62" y="215" width="72" height="10" rx="5" fill="#1d4e6b"/>
        <rect x="58" y="210" width="12" height="20" rx="4" fill="#1d6fa4"/>

        <!-- Pipe right -->
        <rect x="186" y="215" width="72" height="10" rx="5" fill="#1d4e6b"/>
        <rect x="250" y="210" width="12" height="20" rx="4" fill="#1d6fa4"/>

        <!-- Animated water drip 1 -->
        <circle cx="74" cy="240" r="4" fill="#38bdf8" opacity=".75">
          <animate attributeName="cy" values="240;285;240" dur="2.1s" repeatCount="indefinite"/>
          <animate attributeName="opacity" values=".75;0;.75" dur="2.1s" repeatCount="indefinite"/>
        </circle>
        <!-- Animated water drip 2 -->
        <circle cx="246" cy="240" r="3.5" fill="#38bdf8" opacity=".7">
          <animate attributeName="cy" values="240;285;240" dur="1.8s" begin=".4s" repeatCount="indefinite"/>
          <animate attributeName="opacity" values=".7;0;.7" dur="1.8s" begin=".4s" repeatCount="indefinite"/>
        </circle>
        <!-- Animated water drip 3 -->
        <circle cx="160" cy="266" r="3" fill="#7dd3fc" opacity=".6">
          <animate attributeName="cy" values="266;295;266" dur="1.5s" begin=".8s" repeatCount="indefinite"/>
          <animate attributeName="opacity" values=".6;0;.6" dur="1.5s" begin=".8s" repeatCount="indefinite"/>
        </circle>

        <!-- Ground pool -->
        <ellipse cx="74" cy="288" rx="18" ry="5" fill="#38bdf8" opacity=".3">
          <animate attributeName="rx" values="18;24;18" dur="2.1s" repeatCount="indefinite"/>
        </ellipse>
        <ellipse cx="246" cy="288" rx="16" ry="4.5" fill="#38bdf8" opacity=".28">
          <animate attributeName="rx" values="16;22;16" dur="1.8s" begin=".4s" repeatCount="indefinite"/>
        </ellipse>

        <!-- Wave lines at bottom -->
        <path d="M0 295 Q40 288 80 295 Q120 302 160 295 Q200 288 240 295 Q280 302 320 295 L320 310 L0 310Z" fill="#0d2d48" opacity=".8"/>
        <path d="M0 300 Q50 293 100 300 Q150 307 200 300 Q250 293 320 300 L320 310 L0 310Z" fill="#0b1f35" opacity=".9"/>

        <!-- Meter gauge -->
        <circle cx="160" cy="178" r="14" fill="#0c3d5e" stroke="#38bdf8" stroke-width="2"/>
        <line x1="160" y1="178" x2="160" y2="168" stroke="#38bdf8" stroke-width="2" stroke-linecap="round">
          <animateTransform attributeName="transform" type="rotate" from="0 160 178" to="360 160 178" dur="4s" repeatCount="indefinite"/>
        </line>
        <circle cx="160" cy="178" r="2.5" fill="#38bdf8"/>
      </svg>

      <div class="illus-label">Smart Water Management</div>
      <div class="illus-sub">Monitor · Bill · Collect — All in one place</div>
    </div>

    <!-- RIGHT: Login Form -->
    <div class="form-panel">

      <!-- Brand -->
      <div class="brand-row">
        <div class="brand-icon"><i class="bi bi-droplet-fill"></i></div>
        <div>
          <div class="brand-name"><?= e(setting('company_name', 'Water Management System')) ?></div>
          <div class="brand-sub">Staff &amp; Admin Portal</div>
        </div>
      </div>

      <div class="welcome-title">Welcome back 👋</div>
      <div class="welcome-sub">Sign in to your account to continue</div>

      <?php if ($error): ?>
      <div class="err-alert">
        <i class="bi bi-exclamation-circle-fill"></i>
        <?= e($error) ?>
      </div>
      <?php endif; ?>

      <form method="post" autocomplete="off" id="loginForm">
        <?= csrf_field() ?>

        <!-- Username -->
        <div class="field">
          <i class="bi bi-person field-icon"></i>
          <input
            type="text"
            name="username"
            id="username"
            placeholder="Username"
            required
            autofocus
            autocomplete="username"
          >
        </div>

        <!-- Password -->
        <div class="field">
          <i class="bi bi-lock field-icon"></i>
          <input
            type="password"
            name="password"
            id="password"
            placeholder="Password"
            required
            autocomplete="current-password"
          >
          <button type="button" class="pwd-toggle" id="pwdToggle" aria-label="Show/hide password">
            <i class="bi bi-eye" id="pwdIcon"></i>
          </button>
        </div>

        <!-- Remember me -->
        <div class="row-between">
          <label class="check-label">
            <input type="checkbox" name="remember" id="remember">
            Remember me
          </label>
        </div>

        <button class="btn-login" type="submit" id="loginBtn">
          <i class="bi bi-box-arrow-in-right"></i>
          Sign In
        </button>
      </form>



    </div>
  </div><!-- /login-wrap -->

  <script>
    // ── Theme Toggle ──────────────────────────────────────────────
    const html       = document.documentElement;
    const toggleBtn  = document.getElementById('themeToggle');
    const themeIcon  = document.getElementById('themeIcon');

    const saved = localStorage.getItem('wms_theme') || 'dark';
    applyTheme(saved);

    toggleBtn.addEventListener('click', () => {
      const next = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      applyTheme(next);
      localStorage.setItem('wms_theme', next);
    });

    function applyTheme(t) {
      html.setAttribute('data-theme', t);
      themeIcon.className = t === 'dark' ? 'bi bi-sun-fill' : 'bi bi-moon-stars-fill';
    }

    // ── Password Show/Hide ────────────────────────────────────────
    const pwdInput  = document.getElementById('password');
    const pwdToggle = document.getElementById('pwdToggle');
    const pwdIcon   = document.getElementById('pwdIcon');

    pwdToggle.addEventListener('click', () => {
      const show = pwdInput.type === 'password';
      pwdInput.type     = show ? 'text' : 'password';
      pwdIcon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    });

    // ── Floating water drops (illustration panel) ─────────────────
    const container = document.getElementById('drops');
    const positions = [8, 18, 35, 55, 72, 88];
    positions.forEach((left, i) => {
      const d = document.createElement('div');
      d.className = 'drop';
      d.style.cssText = `
        left: ${left}%;
        bottom: 0;
        animation-duration: ${3.5 + i * 0.7}s;
        animation-delay: ${i * 0.45}s;
        width: ${6 + (i % 3) * 3}px;
        height: ${6 + (i % 3) * 3}px;
        opacity: 0;
      `;
      container.appendChild(d);
    });

    // ── Login button loading state ────────────────────────────────
    document.getElementById('loginForm').addEventListener('submit', () => {
      const btn = document.getElementById('loginBtn');
      btn.disabled = true;
      btn.innerHTML = '<i class="bi bi-arrow-repeat" style="animation:spin .7s linear infinite;display:inline-block"></i> Signing in…';
    });
  </script>
  <style>
    @keyframes spin { to { transform: rotate(360deg); } }
  </style>
</body>
</html>
