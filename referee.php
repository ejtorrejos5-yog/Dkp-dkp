<?php
require_once __DIR__ . '/config/database.php';
dkp_start_session();
$courtId = isset($_GET['court']) ? (int)$_GET['court'] : 0;
$token   = isset($_GET['token']) ? trim((string)$_GET['token']) : '';
$isLoggedIn = !empty($_SESSION['user_id']);
$loggedRole = $_SESSION['role'] ?? '';
$loggedName = htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Referee Digital Scoreboard — Dinking Problems</title>
<link rel="icon" type="image/jpeg" href="assets/logo.jpg">
<meta name="theme-color" content="#0a0c1d">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root {
  --bg-page:       #0a0c1d;
  --bg-surface:    #11152c;
  --bg-elevated:   #181d3d;
  --border-subtle: rgba(244,114,182,0.16);
  --clr-pink:      #ec008c;
  --clr-pink-lt:   #f472b6;
  --clr-blue:      #2563eb;
  --clr-blue-lt:   #60a5fa;
  --clr-green:     #10b981;
  --clr-amber:     #f59e0b;
  --clr-red:       #ef4444;
  --grad-brand:    linear-gradient(135deg, #1d4ed8 0%, #8b5cf6 50%, #ec008c 100%);
  --txt-primary:   #f8fafc;
  --txt-secondary: #a5b4fc;
  --txt-muted:     #7c8bb5;
}
* { box-sizing: border-box; -webkit-tap-highlight-color: transparent; touch-action: manipulation; }
body {
  margin: 0;
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
  background: var(--bg-page);
  background-image:
    radial-gradient(ellipse 90% 50% at 20% 0%, rgba(37,99,235,0.2), transparent 60%),
    radial-gradient(ellipse 90% 50% at 80% 100%, rgba(236,0,140,0.18), transparent 60%);
  color: var(--txt-primary);
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.topbar {
  padding: 12px 16px;
  background: rgba(17,21,44,0.92);
  backdrop-filter: blur(12px);
  border-bottom: 1px solid var(--border-subtle);
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}
.topbar-left { display: flex; align-items: center; gap: 10px; min-width: 0; }
.logo { width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 2px solid var(--clr-pink); }
.court-heading { font-weight: 900; font-size: 1rem; line-height: 1.15; }
.court-sub { font-size: 0.72rem; color: var(--clr-green); font-weight: 700; display: flex; align-items: center; gap: 5px; }
.live-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--clr-green); box-shadow: 0 0 8px var(--clr-green); display: inline-block; }

.topbar-right { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
.court-select {
  background: var(--bg-elevated);
  border: 1px solid rgba(96,165,250,0.35);
  color: var(--txt-primary);
  font-family: inherit;
  font-size: 0.78rem;
  font-weight: 700;
  padding: 7px 10px;
  border-radius: 10px;
  max-width: 190px;
  cursor: pointer;
}
.court-select:focus { outline: none; border-color: var(--clr-pink-lt); }
.icon-btn {
  background: var(--bg-elevated); border: 1px solid var(--border-subtle); color: var(--txt-secondary);
  width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center;
  cursor: pointer; font-size: 0.95rem;
}
.icon-btn:active { transform: scale(0.94); }

.container {
  flex: 1;
  width: 100%;
  max-width: 760px;
  margin: 0 auto;
  padding: 16px;
  display: flex;
  flex-direction: column;
  gap: 14px;
}

.match-pill {
  text-align: center;
  font-size: 0.74rem;
  font-weight: 800;
  letter-spacing: 1.2px;
  text-transform: uppercase;
  padding: 6px 14px;
  border-radius: 999px;
  background: var(--grad-brand);
  color: #fff;
  align-self: center;
}

.score-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 12px;
}

.team-panel {
  background: var(--bg-surface);
  border: 1.5px solid var(--border-subtle);
  border-radius: 18px;
  padding: 16px 12px;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  position: relative;
}
.team-panel.t1 { border-color: rgba(236,0,140,0.45); box-shadow: 0 0 24px rgba(236,0,140,0.1); }
.team-panel.t2 { border-color: rgba(245,158,11,0.45); box-shadow: 0 0 24px rgba(245,158,11,0.1); }
.team-panel.serving { box-shadow: 0 0 0 2px var(--clr-green), 0 0 24px rgba(16,185,129,0.25); }

.team-tag { font-size: 0.68rem; font-weight: 800; letter-spacing: 1px; text-transform: uppercase; color: var(--txt-muted); margin-bottom: 6px; display: flex; align-items: center; justify-content: center; gap: 6px; flex-wrap: wrap; }
.first-serve-pill {
  font-size: 0.62rem; font-weight: 800; padding: 2px 7px; border-radius: 999px;
  border: 1px solid var(--border-subtle); background: var(--bg-elevated); color: var(--txt-muted);
  cursor: pointer; letter-spacing: 0.5px;
}
.first-serve-pill.active {
  background: rgba(16,185,129,0.22); border-color: var(--clr-green); color: var(--clr-green);
}
.player-chips {
  display: flex; flex-wrap: wrap; gap: 6px; justify-content: center; width: 100%; margin-bottom: 4px;
}
.player-chip {
  flex: 1 1 44%;
  padding: 6px 8px;
  border-radius: 10px;
  border: 1px solid var(--border-subtle);
  background: var(--bg-elevated);
  color: var(--txt-secondary);
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
  display: flex; align-items: center; justify-content: center; gap: 5px;
  word-break: break-word;
  transition: all 0.14s ease;
}
.player-chip.is-base {
  border-color: var(--clr-green);
  background: rgba(16,185,129,0.16);
  color: var(--txt-primary);
}
.t1 .player-chip.is-base { border-color: var(--clr-pink-lt); background: rgba(236,0,140,0.2); }
.t2 .player-chip.is-base { border-color: var(--clr-amber); background: rgba(245,158,11,0.2); }
.base-badge {
  font-size: 0.58rem; font-weight: 900; letter-spacing: 0.6px; text-transform: uppercase;
  padding: 2px 5px; border-radius: 5px; background: var(--clr-green); color: #052e16; flex-shrink: 0;
}
.base-side-hint {
  font-size: 0.68rem; color: var(--txt-muted); font-weight: 600; margin-top: 2px;
}
.base-side-hint strong { color: var(--txt-secondary); }
.team-name {
  font-size: 0.95rem; font-weight: 800; line-height: 1.25; min-height: 2.5em;
  display: flex; align-items: center; justify-content: center; word-break: break-word;
}
.t1 .team-name { color: var(--clr-pink-lt); }
.t2 .team-name { color: var(--clr-amber); }

.score-num {
  font-size: clamp(3.6rem, 13vw, 5.2rem);
  font-weight: 900;
  line-height: 1;
  margin: 10px 0 14px;
  font-variant-numeric: tabular-nums;
}

.tap-plus {
  width: 100%;
  padding: 18px 12px;
  border-radius: 14px;
  border: none;
  font-size: 1.35rem;
  font-weight: 900;
  color: #fff;
  cursor: pointer;
  display: flex; align-items: center; justify-content: center; gap: 6px;
  box-shadow: 0 6px 18px rgba(0,0,0,0.35);
}
.t1 .tap-plus { background: linear-gradient(135deg, #be185d, #ec008c); }
.t2 .tap-plus { background: linear-gradient(135deg, #d97706, #f59e0b); }
.tap-plus:active { transform: scale(0.96); }

.sub-controls {
  display: flex;
  gap: 8px;
  width: 100%;
  margin-top: 10px;
}
.tap-minus, .serve-btn {
  flex: 1;
  padding: 10px 6px;
  border-radius: 10px;
  border: 1px solid var(--border-subtle);
  background: var(--bg-elevated);
  color: var(--txt-secondary);
  font-size: 0.82rem;
  font-weight: 800;
  cursor: pointer;
}
.serve-btn.active { background: rgba(16,185,129,0.22); border-color: var(--clr-green); color: var(--clr-green); }
.tap-minus:active, .serve-btn:active { transform: scale(0.95); }

.tools-row {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
}
.tool-btn {
  padding: 10px;
  border-radius: 10px;
  border: 1px solid var(--border-subtle);
  background: var(--bg-surface);
  color: var(--txt-secondary);
  font-size: 0.78rem;
  font-weight: 700;
  cursor: pointer;
  display: flex; align-items: center; justify-content: center; gap: 6px;
}
.tool-btn:active { transform: scale(0.96); }

.submit-btn {
  width: 100%;
  padding: 16px;
  border-radius: 14px;
  border: none;
  background: linear-gradient(135deg, #059669, #10b981);
  color: #fff;
  font-size: 1rem;
  font-weight: 900;
  cursor: pointer;
  display: flex; align-items: center; justify-content: center; gap: 8px;
  box-shadow: 0 8px 24px rgba(16,185,129,0.3);
}
.submit-btn:disabled { opacity: 0.55; cursor: not-allowed; }
.submit-btn:active { transform: scale(0.98); }

.upnext-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 14px;
  padding: 12px 14px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
}
.upnext-label { font-size: 0.68rem; font-weight: 800; text-transform: uppercase; letter-spacing: 1px; color: var(--clr-blue-lt); }
.upnext-teams { font-size: 0.86rem; font-weight: 700; color: var(--txt-primary); margin-top: 2px; }

.idle-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: 18px;
  padding: 34px 20px;
  text-align: center;
}
.idle-icon { font-size: 2.6rem; color: var(--clr-blue-lt); margin-bottom: 12px; }

.toast {
  position: fixed; bottom: 18px; left: 50%; transform: translateX(-50%);
  background: var(--bg-elevated); border: 1px solid var(--clr-green); color: #fff;
  padding: 10px 18px; border-radius: 999px; font-size: 0.82rem; font-weight: 700;
  box-shadow: 0 10px 28px rgba(0,0,0,0.5); z-index: 999; display: none; white-space: nowrap; max-width: 92vw; overflow: hidden; text-overflow: ellipsis;
}
.toast.err { border-color: var(--clr-red); }
</style>
</head>
<body>
<?php $dkpLoaderMsg = 'Connecting to Mobile Scorer…'; include __DIR__ . '/config/loader.php'; ?>

<div class="topbar">
  <div class="topbar-left">
    <img src="assets/logo.jpg" alt="Logo" class="logo">
    <div>
      <div class="court-heading" id="courtTitle">Loading Court...</div>
      <div class="court-sub"><span class="live-dot"></span> <span id="courtSub">Referee Mobile Scorer</span></div>
    </div>
  </div>
  <div class="topbar-right">
    <select id="courtSwitcher" class="court-select" onchange="switchRefereeCourt(this.value)" title="Select Court" style="display:none;"></select>
    <button class="icon-btn" onclick="fetchState(true)" title="Refresh"><i class="fas fa-rotate"></i></button>
    <?php if ($isLoggedIn): ?>
    <button class="icon-btn" onclick="refereeLogout()" title="Sign Out (<?= $loggedName ?>)" style="color:#fca5a5;">
      <i class="fas fa-right-from-bracket"></i>
    </button>
    <?php endif; ?>
  </div>
</div>

<div class="container" id="appRoot">
  <div class="idle-card">
    <div class="idle-icon"><i class="fas fa-spinner fa-spin"></i></div>
    <div style="font-weight:700;">Connecting to court...</div>
  </div>
</div>

<div class="toast" id="toastEl"></div>

<script>
let COURT_ID = <?= $courtId ?>;
let TOKEN    = <?= json_encode($token) ?>;

let state = null;
let courtsList = [];
let score1 = 0;
let score2 = 0;
let activeKey = null; // "type:id" so we don't clobber local taps during polling
let historyStack = [];
let swapped = false;
let servingTeam = 1;
let serverNum = 2; // pickleball starts 0-0-2
let basePlayer = { 1: 0, 2: 0 }; // index 0 or 1 of each pair who is the Base (1st server)
let firstServeTeam = 1;          // which team serves first
let liveSyncTimer = null;

function escHtml(s) {
  return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function showToast(msg, isErr = false) {
  const el = document.getElementById('toastEl');
  el.textContent = msg;
  el.className = 'toast' + (isErr ? ' err' : '');
  el.style.display = 'block';
  clearTimeout(el._t);
  el._t = setTimeout(() => { el.style.display = 'none'; }, 3200);
}

function renderCourtSwitcher(courts) {
  courtsList = courts || [];
  const sel = document.getElementById('courtSwitcher');
  if (!sel) return;
  if (!courtsList.length) { sel.style.display = 'none'; return; }
  sel.style.display = 'block';
  sel.innerHTML = courtsList.map(c => {
    const tag = Number(c.is_open_play) === 1 ? 'Open Play' : (c.bracket_name ? `Bracket ${c.bracket_name}` : 'Any');
    const st  = c.status === 'in_use' ? '🟢 Playing' : (c.status === 'maintenance' ? '🔧 Maint' : '⚪ Idle');
    return `<option value="${c.id}" ${Number(c.id) === Number(COURT_ID) ? 'selected' : ''}>Court ${escHtml(c.name)} • ${tag} (${st})</option>`;
  }).join('');
}

function switchRefereeCourt(newCourtId) {
  const chosen = courtsList.find(c => String(c.id) === String(newCourtId));
  if (!chosen || !chosen.referee_token) return;
  COURT_ID = Number(chosen.id);
  TOKEN    = chosen.referee_token;
  activeKey = null;
  const newUrl = `${window.location.pathname}?court=${COURT_ID}&token=${encodeURIComponent(TOKEN)}`;
  window.history.replaceState({}, '', newUrl);
  fetchState(true);
}

async function fetchState(forceReset = false) {
  if (!COURT_ID || !TOKEN) {
    // Try loading courts if logged in
    try {
      const lr = await fetch('api/referee.php?action=list_courts');
      const ld = await lr.json();
      if (ld.courts && ld.courts.length > 0) {
        renderCourtSwitcher(ld.courts);
        const first = ld.courts.find(c => c.status === 'in_use') || ld.courts[0];
        switchRefereeCourt(first.id);
        return;
      }
    } catch (_) {}
    document.getElementById('appRoot').innerHTML = `<div class="idle-card"><div class="idle-icon" style="color:var(--clr-pink-lt);"><i class="fas fa-user-shield"></i></div><div style="font-weight:800;font-size:1.05rem;margin-bottom:6px;">Referee Sign In Required</div><p style="color:var(--txt-muted);font-size:0.85rem;margin-bottom:16px;">Please sign in with your Referee account or scan a court QR code.</p><a href="login.php" class="submit-btn" style="text-decoration:none;max-width:260px;margin:0 auto;"><i class="fas fa-right-to-bracket"></i> Sign In as Referee</a></div>`;
    return;
  }
  try {
    const res = await fetch(`api/referee.php?court=${COURT_ID}&token=${encodeURIComponent(TOKEN)}`);
    const data = await res.json();
    if (data.error) {
      document.getElementById('appRoot').innerHTML = `<div class="idle-card"><div class="idle-icon" style="color:var(--clr-red);"><i class="fas fa-lock"></i></div><div style="font-weight:800;">${escHtml(data.error)}</div></div>`;
      return;
    }
    applyState(data, forceReset);
  } catch (e) {
    showToast('Connection error — retrying...', true);
  }
}

function applyState(data, forceReset = false) {
  state = data;
  if (Array.isArray(data.available_courts)) {
    renderCourtSwitcher(data.available_courts);
  }
  const c = data.court;
  document.getElementById('courtTitle').textContent = `Court ${c.name}`;
  document.getElementById('courtSub').textContent = c.is_open_play
    ? 'Open Play • Live Mobile Scorer'
    : (c.bracket_name ? `Bracket ${c.bracket_name} • Live Mobile Scorer` : 'Tournament • Live Mobile Scorer');

  const m = data.active_match;
  const newKey = m ? `${m.type}:${m.id}` : null;
  if (newKey !== activeKey || forceReset) {
    activeKey = newKey;
    score1 = m ? parseInt(m.team1_score || 0) : 0;
    score2 = m ? parseInt(m.team2_score || 0) : 0;
    historyStack = [];
    servingTeam = 1;
    serverNum = 2;
    basePlayer = { 1: 0, 2: 0 };
    firstServeTeam = 1;
  }
  render();
}

function render() {
  const root = document.getElementById('appRoot');
  const m = state?.active_match;
  const up = state?.up_next;

  const upNextHtml = up ? `
    <div class="upnext-card">
      <div>
        <div class="upnext-label"><i class="fas fa-forward-step"></i> Up Next on Court ${escHtml(state.court.name)}</div>
        <div class="upnext-teams">${escHtml(up.team1_name)} <span style="color:var(--txt-muted);">vs</span> ${escHtml(up.team2_name)}</div>
      </div>
      <span style="font-size:0.7rem;font-weight:800;color:var(--txt-muted);white-space:nowrap;">${escHtml(up.label)}</span>
    </div>
  ` : `
    <div class="upnext-card">
      <div>
        <div class="upnext-label">Up Next</div>
        <div class="upnext-teams" style="color:var(--txt-muted);font-weight:600;">No waiting match in queue yet</div>
      </div>
    </div>
  `;

  if (!m) {
    const isMaint = state.court.status === 'maintenance';
    root.innerHTML = `
      <div class="idle-card">
        <div class="idle-icon" style="color:${isMaint ? 'var(--clr-amber)' : 'var(--clr-pink-lt)'};">
          <i class="fas ${isMaint ? 'fa-wrench' : 'fa-lock'}"></i>
        </div>
        <div style="font-size:1.15rem;font-weight:900;margin-bottom:8px;">
          Court ${escHtml(state.court.name)} — ${isMaint ? 'Under Maintenance' : 'Scoring Locked'}
        </div>
        <p style="color:var(--txt-muted);font-size:0.86rem;margin:0 auto;max-width:360px;line-height:1.5;">
          This court is not currently playing. The mobile referee scorer will unlock automatically once players are assigned and started on <strong>Court ${escHtml(state.court.name)}</strong>.
        </p>
        <div style="margin-top:16px;font-size:0.74rem;color:var(--clr-green);font-weight:700;">
          <i class="fas fa-circle-notch fa-spin me-1"></i> Auto-checking every 4 seconds...
        </div>
      </div>
      ${upNextHtml}
    `;
    return;
  }

  const left = swapped
    ? { slot: 2, cls: 't2', tag: 'Team 2', name: m.team2_name, score: score2 }
    : { slot: 1, cls: 't1', tag: 'Team 1', name: m.team1_name, score: score1 };
  const right = swapped
    ? { slot: 1, cls: 't1', tag: 'Team 1', name: m.team1_name, score: score1 }
    : { slot: 2, cls: 't2', tag: 'Team 2', name: m.team2_name, score: score2 };

  const renderPanel = (side) => {
    const players = String(side.name || '').split(' / ').map(s => s.trim()).filter(Boolean);
    const baseIdx = basePlayer[side.slot] ?? 0;
    const baseName = players[baseIdx] || players[0] || side.tag;
    const isEven = (side.score % 2 === 0);
    const sidePos = isEven ? 'Right (Even)' : 'Left (Odd)';
    const playersHtml = players.length >= 2 ? `
      <div class="player-chips" title="Tap a player to mark as BASE (First Server)">
        ${players.map((pName, idx) => `
          <button type="button" class="player-chip ${baseIdx === idx ? 'is-base' : ''}" onclick="setBasePlayer(${side.slot}, ${idx})">
            ${baseIdx === idx ? '<span class="base-badge">BASE</span>' : ''}
            <span>${escHtml(pName)}</span>
          </button>
        `).join('')}
      </div>
      <div class="base-side-hint">Base: <strong>${escHtml(baseName)}</strong> • ${sidePos}</div>
    ` : `<div class="team-name">${escHtml(side.name)}</div>`;

    return `
    <div class="team-panel ${side.cls} ${servingTeam === side.slot ? 'serving' : ''}">
      <div class="team-tag">
        <span>${side.tag}</span>
        <button type="button" class="first-serve-pill ${firstServeTeam === side.slot ? 'active' : ''}" onclick="setFirstServeTeam(${side.slot})" title="Tap to set which team serves first">
          <i class="fas fa-flag"></i> ${firstServeTeam === side.slot ? '1st Serve' : 'Set 1st'}
        </button>
      </div>
      ${playersHtml}
      <div class="score-num">${side.score}</div>
      <button class="tap-plus" onclick="changeScore(${side.slot}, 1)">
        <i class="fas fa-plus"></i> 1
      </button>
      <div class="sub-controls">
        <button class="tap-minus" onclick="changeScore(${side.slot}, -1)"><i class="fas fa-minus"></i> 1</button>
        <button class="serve-btn ${servingTeam === side.slot ? 'active' : ''}" onclick="toggleServe(${side.slot})">
          <i class="fas fa-baseball"></i> ${servingTeam === side.slot ? 'S' + serverNum : 'Serve'}
        </button>
      </div>
    </div>
  `;
  };

  root.innerHTML = `
    <div class="match-pill">${escHtml(m.label)} • LIVE SCOREBOARD</div>
    <div class="score-grid">
      ${renderPanel(left)}
      ${renderPanel(right)}
    </div>
    <div class="tools-row">
      <button class="tool-btn" onclick="undoScore()"><i class="fas fa-rotate-left"></i> Undo</button>
      <button class="tool-btn" onclick="swapSides()"><i class="fas fa-arrows-left-right"></i> Swap</button>
      <button class="tool-btn" onclick="resetScores()"><i class="fas fa-eraser"></i> Reset</button>
    </div>
    <button class="submit-btn" id="submitScoreBtn" onclick="submitFinalScore()">
      <i class="fas fa-check-double"></i> Submit Final Score (${score1} - ${score2})
    </button>
    ${upNextHtml}
  `;
}

function changeScore(slot, delta) {
  historyStack.push({ score1, score2, servingTeam, serverNum });
  if (historyStack.length > 50) historyStack.shift();
  if (slot === 1) score1 = Math.max(0, score1 + delta);
  else            score2 = Math.max(0, score2 + delta);
  if (delta > 0) servingTeam = slot;
  render();
  scheduleLiveSync();
}

function setBasePlayer(slot, idx) {
  basePlayer[slot] = idx;
  render();
}

function setFirstServeTeam(slot) {
  firstServeTeam = slot;
  if (score1 === 0 && score2 === 0) {
    servingTeam = slot;
    serverNum = 2;
  }
  render();
}

function toggleServe(slot) {
  if (servingTeam === slot) {
    serverNum = serverNum === 1 ? 2 : 1;
  } else {
    servingTeam = slot;
    serverNum = 1;
  }
  render();
}

function undoScore() {
  if (!historyStack.length) return;
  const prev = historyStack.pop();
  score1 = prev.score1; score2 = prev.score2;
  servingTeam = prev.servingTeam; serverNum = prev.serverNum;
  render();
  scheduleLiveSync();
}

function swapSides() { swapped = !swapped; render(); }

function resetScores() {
  if (!confirm('Reset score to 0 - 0?')) return;
  historyStack.push({ score1, score2, servingTeam, serverNum });
  score1 = 0; score2 = 0;
  render();
  scheduleLiveSync();
}

const syncChannel = typeof BroadcastChannel !== 'undefined' ? new BroadcastChannel('dkp_court_sync') : null;
function notifyDashboard(eventType) {
  try { syncChannel?.postMessage({ type: eventType, court_id: COURT_ID, ts: Date.now() }); } catch (_) {}
}

function scheduleLiveSync() {
  clearTimeout(liveSyncTimer);
  liveSyncTimer = setTimeout(async () => {
    const m = state?.active_match;
    if (!m) return;
    try {
      await fetch(`api/referee.php?action=live_score&court=${COURT_ID}&token=${encodeURIComponent(TOKEN)}`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ court_id: COURT_ID, token: TOKEN, type: m.type, match_id: m.id, team1_score: score1, team2_score: score2 })
      });
      notifyDashboard('live_score');
    } catch (_) {}
  }, 300);
}

async function submitFinalScore() {
  const m = state?.active_match;
  if (!m) return;
  if (!confirm(`Submit final score?\n\n${m.team1_name}: ${score1}\n${m.team2_name}: ${score2}\n\nThis will record the score and finish the game on Court ${state.court.name}.`)) return;

  const btn = document.getElementById('submitScoreBtn');
  if (btn) btn.disabled = true;

  try {
    const res = await fetch(`api/referee.php?action=submit_score&court=${COURT_ID}&token=${encodeURIComponent(TOKEN)}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        court_id: COURT_ID, token: TOKEN,
        type: m.type, match_id: m.id,
        team1_score: score1, team2_score: score2
      })
    });
    const data = await res.json();
    if (data.error) {
      showToast(data.error, true);
      if (btn) btn.disabled = false;
      return;
    }
    showToast(data.message || 'Score submitted!');
    notifyDashboard('score_submitted');
    if (data.state) applyState(data.state, true);
  } catch (e) {
    showToast('Failed to submit score. Please try again.', true);
    if (btn) btn.disabled = false;
  }
}

async function refereeLogout() {
  try { await fetch('api/auth.php?action=logout', { method: 'POST' }); } catch (_) {}
  window.location.href = 'login.php';
}

fetchState(true);
setInterval(() => fetchState(false), 4000);
</script>
</body>
</html>
