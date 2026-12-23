<?php
require_once __DIR__ . '/config/database.php';
dkp_start_session();
if (!empty($_SESSION['user_id'])) {
    $dest = (($_SESSION['role'] ?? '') === 'referee') ? 'referee.php' : 'index.php';
    header('Location: ' . $dest);
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sign In — Dinking Problems Tournament</title>
<link rel="icon" type="image/jpeg" href="assets/logo.jpg">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root {
  --grad-brand: linear-gradient(135deg, #1d4ed8 0%, #8b5cf6 48%, #ec008c 100%);
  --bg-page:    #0a0c1d;
  --bg-surface: #11152c;
  --bg-input:   #181d3d;
  --border:     rgba(244,114,182,0.18);
  --txt-main:   #f8fafc;
  --txt-muted:  #7c8bb5;
  --clr-pink:   #f472b6;
  --clr-red:    #ef4444;
  --clr-green:  #10b981;
}
*, *::before, *::after { box-sizing: border-box; }
body {
  margin: 0;
  min-height: 100vh;
  font-family: 'Inter', system-ui, sans-serif;
  background: var(--bg-page);
  background-image:
    radial-gradient(circle at 15% 15%, rgba(37,99,235,0.22), transparent 45%),
    radial-gradient(circle at 85% 85%, rgba(236,0,140,0.22), transparent 45%);
  color: var(--txt-main);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
}
.auth-card {
  width: 100%;
  max-width: 420px;
  background: rgba(17,21,44,0.92);
  backdrop-filter: blur(20px);
  border: 1px solid var(--border);
  border-radius: 20px;
  padding: 32px 28px;
  box-shadow: 0 20px 60px rgba(0,0,0,0.65), 0 0 36px rgba(236,0,140,0.12);
}
.logo-header {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  margin-bottom: 24px;
}
.logo-ring {
  width: 74px;
  height: 74px;
  border-radius: 50%;
  padding: 3px;
  background: var(--grad-brand);
  box-shadow: 0 0 24px rgba(236,0,140,0.4), 0 0 14px rgba(37,99,235,0.35);
  margin-bottom: 12px;
}
.logo-ring img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
  background: #fff;
  display: block;
}
.brand-title {
  font-size: 1.25rem;
  font-weight: 900;
  letter-spacing: 0.5px;
  background: linear-gradient(90deg, #60a5fa, #c084fc, #f472b6);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}
.brand-sub {
  font-size: 0.72rem;
  color: var(--txt-muted);
  text-transform: uppercase;
  letter-spacing: 1.2px;
  margin-top: 3px;
}
.auth-tabs {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 6px;
  background: var(--bg-input);
  padding: 4px;
  border-radius: 12px;
  margin-bottom: 22px;
}
.auth-tab {
  border: none;
  background: transparent;
  color: var(--txt-muted);
  font-family: inherit;
  font-weight: 700;
  font-size: 0.85rem;
  padding: 10px;
  border-radius: 9px;
  cursor: pointer;
  transition: all 0.2s;
}
.auth-tab.active {
  background: var(--grad-brand);
  color: #fff;
  box-shadow: 0 4px 14px rgba(236,0,140,0.3);
}
.field { margin-bottom: 14px; }
.field label {
  display: block;
  font-size: 0.74rem;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  color: var(--txt-muted);
  margin-bottom: 6px;
}
.field input {
  width: 100%;
  padding: 11px 14px;
  border-radius: 10px;
  border: 1px solid rgba(255,255,255,0.12);
  background: var(--bg-input);
  color: var(--txt-main);
  font-family: inherit;
  font-size: 0.9rem;
  outline: none;
  transition: border-color 0.2s, box-shadow 0.2s;
}
.field input:focus {
  border-color: var(--clr-pink);
  box-shadow: 0 0 0 3px rgba(236,0,140,0.2);
}
.btn-submit {
  width: 100%;
  padding: 12px;
  border: none;
  border-radius: 10px;
  background: var(--grad-brand);
  color: #fff;
  font-family: inherit;
  font-weight: 700;
  font-size: 0.92rem;
  cursor: pointer;
  margin-top: 6px;
  box-shadow: 0 6px 20px rgba(236,0,140,0.32);
  transition: transform 0.2s, box-shadow 0.2s;
}
.btn-submit:hover {
  transform: translateY(-1px);
  box-shadow: 0 8px 24px rgba(236,0,140,0.45);
}
.alert-box {
  display: none;
  padding: 10px 14px;
  border-radius: 10px;
  font-size: 0.82rem;
  font-weight: 600;
  margin-bottom: 14px;
}
.alert-box.error {
  display: block;
  background: rgba(239,68,68,0.15);
  border: 1px solid rgba(239,68,68,0.35);
  color: #fca5a5;
}
.alert-box.success {
  display: block;
  background: rgba(16,185,129,0.15);
  border: 1px solid rgba(16,185,129,0.35);
  color: #6ee7b7;
}
.form-pane { display: none; }
.form-pane.active { display: block; }
.role-picker {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
  margin-top: 2px;
}
.role-opt {
  padding: 10px 10px;
  border-radius: 10px;
  border: 1.5px solid var(--border);
  background: var(--bg-input);
  color: var(--txt-muted);
  font-family: inherit;
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  transition: all 0.16s ease;
}
.role-opt.active {
  border-color: var(--clr-pink);
  background: rgba(236,0,140,0.18);
  color: #fff;
  box-shadow: 0 0 14px rgba(236,0,140,0.2);
}
.role-opt.active.ref-active {
  border-color: var(--clr-green);
  background: rgba(16,185,129,0.18);
  box-shadow: 0 0 14px rgba(16,185,129,0.2);
}
.role-hint {
  font-size: 0.72rem;
  color: var(--txt-muted);
  margin-top: 6px;
}
</style>
</head>
<body>
<?php $dkpLoaderMsg = 'Loading Sign In…'; include __DIR__ . '/config/loader.php'; ?>

<div class="auth-card">
  <div class="logo-header">
    <div class="logo-ring">
      <img src="assets/logo.jpg" alt="Dinking Problems Logo">
    </div>
    <div class="brand-title">DINKING PROBLEMS</div>
    <div class="brand-sub">Pickleball Tournament System &bull; <a href="landing.php" style="color:var(--clr-pink);text-decoration:none;font-weight:700;">Home</a></div>
  </div>

  <div class="auth-tabs">
    <button type="button" class="auth-tab active" id="tabBtnLogin" onclick="switchAuthTab('login')">
      <i class="fas fa-right-to-bracket"></i> Sign In
    </button>
    <button type="button" class="auth-tab" id="tabBtnRegister" onclick="switchAuthTab('register')">
      <i class="fas fa-user-plus"></i> Register
    </button>
  </div>

  <div id="authAlert" class="alert-box"></div>

  <!-- LOGIN FORM -->
  <form id="loginForm" class="form-pane active" onsubmit="handleLogin(event)">
    <div class="field">
      <label>Sign In As (Role)</label>
      <input type="hidden" id="loginRole" value="organizer">
      <div class="role-picker">
        <button type="button" class="role-opt active" id="loginRoleOrg" onclick="selectLoginRole('organizer')">
          <i class="fas fa-trophy"></i> Organizer
        </button>
        <button type="button" class="role-opt" id="loginRoleRef" onclick="selectLoginRole('referee')">
          <i class="fas fa-whistle fa-mobile-screen-button"></i> Referee
        </button>
      </div>
      <div class="role-hint" id="loginRoleHint">Full access to courts, teams, brackets, matches &amp; playoffs.</div>
    </div>
    <div class="field">
      <label>Username</label>
      <input type="text" id="loginUsername" placeholder="Enter your username" required autocomplete="username">
    </div>
    <div class="field">
      <label>Password</label>
      <input type="password" id="loginPassword" placeholder="Enter your password" required autocomplete="current-password">
    </div>
    <button type="submit" class="btn-submit"><i class="fas fa-right-to-bracket"></i> Sign In</button>
  </form>

  <!-- REGISTRATION FORM -->
  <form id="registerForm" class="form-pane" onsubmit="handleRegister(event)">
    <div class="field">
      <label>Account Role</label>
      <input type="hidden" id="regRole" value="organizer">
      <div class="role-picker">
        <button type="button" class="role-opt active" id="regRoleOrg" onclick="selectRegRole('organizer')">
          <i class="fas fa-trophy"></i> Organizer
        </button>
        <button type="button" class="role-opt" id="regRoleRef" onclick="selectRegRole('referee')">
          <i class="fas fa-mobile-screen-button"></i> Referee
        </button>
      </div>
      <div class="role-hint" id="regRoleHint">Organizers manage brackets, teams, courts &amp; schedules.</div>
    </div>
    <div class="field" id="regOrgLinkField" style="display:none;">
      <label>Organizer Username <span style="opacity:0.65;text-transform:none;">(Optional)</span></label>
      <input type="text" id="regOrganizerUsername" placeholder="Leave blank to see all active courts" autocomplete="off">
    </div>
    <div class="field">
      <label>Full Name</label>
      <input type="text" id="regFullName" placeholder="Enter your full name" required autocomplete="name">
    </div>
    <div class="field">
      <label>Username</label>
      <input type="text" id="regUsername" placeholder="Choose a username" required autocomplete="username">
    </div>
    <div class="field">
      <label>Password</label>
      <input type="password" id="regPassword" placeholder="Minimum 6 characters" required autocomplete="new-password">
    </div>
    <div class="field">
      <label>Confirm Password</label>
      <input type="password" id="regConfirm" placeholder="Re-enter your password" required autocomplete="new-password">
    </div>
    <button type="submit" class="btn-submit"><i class="fas fa-user-plus"></i> Create Account</button>
  </form>
</div>

<script>
function showAlert(msg, type = 'error') {
  const el = document.getElementById('authAlert');
  el.className = 'alert-box ' + type;
  el.textContent = msg;
}

function clearAlert() {
  const el = document.getElementById('authAlert');
  el.className = 'alert-box';
  el.textContent = '';
}

function switchAuthTab(tab) {
  clearAlert();
  document.getElementById('tabBtnLogin').classList.toggle('active', tab === 'login');
  document.getElementById('tabBtnRegister').classList.toggle('active', tab === 'register');
  document.getElementById('loginForm').classList.toggle('active', tab === 'login');
  document.getElementById('registerForm').classList.toggle('active', tab === 'register');
}

if (new URLSearchParams(window.location.search).get('tab') === 'register') {
  switchAuthTab('register');
}

async function postAuth(action, payload, btn) {
  const origHtml = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Please wait...';
  try {
    const res = await fetch(`api/auth.php?action=${action}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const raw = await res.text();
    let data = {};
    try { data = JSON.parse(raw); } catch (_) {
      throw new Error(raw || `Server error (${res.status})`);
    }
    if (!res.ok || data.error) {
      throw new Error(data.error || `Request failed (${res.status})`);
    }
    return data;
  } finally {
    btn.disabled = false;
    btn.innerHTML = origHtml;
  }
}

function selectLoginRole(role) {
  document.getElementById('loginRole').value = role;
  document.getElementById('loginRoleOrg').className = 'role-opt' + (role === 'organizer' ? ' active' : '');
  document.getElementById('loginRoleRef').className = 'role-opt' + (role === 'referee' ? ' active ref-active' : '');
  document.getElementById('loginRoleHint').textContent = role === 'referee'
    ? 'Referee access: Court selection & live mobile scoring only.'
    : 'Full access to courts, teams, brackets, matches & playoffs.';
}

function selectRegRole(role) {
  document.getElementById('regRole').value = role;
  document.getElementById('regRoleOrg').className = 'role-opt' + (role === 'organizer' ? ' active' : '');
  document.getElementById('regRoleRef').className = 'role-opt' + (role === 'referee' ? ' active ref-active' : '');
  document.getElementById('regOrgLinkField').style.display = role === 'referee' ? 'block' : 'none';
  document.getElementById('regRoleHint').textContent = role === 'referee'
    ? 'Referees can only select their assigned court and record live scores.'
    : 'Organizers manage brackets, teams, courts & schedules.';
}

async function handleLogin(e) {
  e.preventDefault();
  clearAlert();
  const btn = e.target.querySelector('button[type="submit"]');
  const username = document.getElementById('loginUsername').value.trim();
  const password = document.getElementById('loginPassword').value;
  const role     = document.getElementById('loginRole').value;
  try {
    const data = await postAuth('login', { username, password, role }, btn);
    showAlert('Login successful! Redirecting...', 'success');
    window.location.href = data.redirect || (role === 'referee' ? 'referee.php' : 'index.php');
  } catch (err) {
    showAlert(err.message || 'Login failed', 'error');
  }
}

async function handleRegister(e) {
  e.preventDefault();
  clearAlert();
  const btn = e.target.querySelector('button[type="submit"]');
  const full_name          = document.getElementById('regFullName').value.trim();
  const username           = document.getElementById('regUsername').value.trim();
  const password           = document.getElementById('regPassword').value;
  const confirm_password   = document.getElementById('regConfirm').value;
  const role               = document.getElementById('regRole').value;
  const organizer_username = document.getElementById('regOrganizerUsername').value.trim();

  try {
    const data = await postAuth('register', { full_name, username, password, confirm_password, role, organizer_username }, btn);
    showAlert(data.message || 'Account created! Redirecting...', 'success');
    window.location.href = data.redirect || (role === 'referee' ? 'referee.php' : 'index.php');
  } catch (err) {
    showAlert(err.message || 'Registration failed', 'error');
  }
}
</script>
</body>
</html>
