<?php
require_once __DIR__ . '/config/database.php';
dkp_start_session();
if (empty($_SESSION['user_id'])) {
    header('Location: landing.php');
    exit;
}
if (($_SESSION['role'] ?? '') === 'referee') {
    header('Location: referee.php');
    exit;
}
$loggedInName = htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dinking Problems — Open Play</title>
<link rel="icon" type="image/jpeg" href="assets/logo.jpg">
<link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#ec008c">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root {
  --clr-brand:        #ec008c;
  --clr-brand-light:  #f472b6;
  --clr-brand-dark:   #1d4ed8;
  --clr-blue:         #2563eb;
  --clr-blue-light:   #60a5fa;
  --clr-pink:         #ec008c;
  --clr-pink-light:   #f472b6;
  --grad-brand:       linear-gradient(135deg, #1d4ed8 0%, #8b5cf6 48%, #ec008c 100%);
  --grad-brand-soft:  linear-gradient(135deg, rgba(37,99,235,0.18), rgba(236,0,140,0.18));
  --clr-green:        #10b981;
  --clr-amber:        #f59e0b;
  --clr-red:          #ef4444;
  --bg-page:          #0a0c1d;
  --bg-surface:       #11152c;
  --bg-elevated:      #181d3d;
  --bg-hover:         #222854;
  --border-subtle:    rgba(244,114,182,0.12);
  --border-medium:    rgba(96,165,250,0.24);
  --txt-primary:      #f8fafc;
  --txt-secondary:    #a5b4fc;
  --txt-muted:        #7c8bb5;
  --radius-sm:        8px;
  --radius-md:        12px;
  --radius-lg:        16px;
}

*, *::before, *::after { box-sizing: border-box; }
body {
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
  background: var(--bg-page);
  background-image:
    radial-gradient(ellipse 80% 50% at 15% -10%, rgba(37,99,235,0.16), transparent 60%),
    radial-gradient(ellipse 70% 50% at 88% 0%, rgba(236,0,140,0.14), transparent 55%);
  color: var(--txt-primary);
  min-height: 100vh;
  margin: 0;
  overflow-x: hidden;
}

.site-header {
  position: sticky; top: 0; z-index: 100;
  background: rgba(10,12,29,0.88);
  backdrop-filter: blur(18px);
  border-bottom: 1px solid var(--border-subtle);
  padding: 0 24px;
}
.site-header-inner {
  max-width: 1400px; margin: 0 auto; height: 64px;
  display: flex; align-items: center; justify-content: space-between; gap: 12px;
}
.brand { display: flex; align-items: center; gap: 12px; text-decoration: none; color: inherit; }
.brand-logo-wrap { width: 42px; height: 42px; border-radius: 50%; padding: 2px; background: var(--grad-brand); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.brand-logo-img { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; }
.brand-title { font-size: 1rem; font-weight: 900; letter-spacing: 0.4px; background: var(--grad-brand); -webkit-background-clip: text; -webkit-text-fill-color: transparent; display: block; line-height: 1.1; }
.brand-sub { font-size: 0.7rem; font-weight: 700; color: var(--clr-green); letter-spacing: 0.8px; text-transform: uppercase; }
.header-right { display: flex; align-items: center; gap: 10px; font-size: 0.8rem; color: var(--txt-muted); flex-wrap: wrap; }

.app-wrapper { max-width: 1400px; margin: 0 auto; display: flex; min-height: calc(100vh - 64px); }
.sidebar {
  width: 228px; flex-shrink: 0; padding: 24px 12px;
  border-right: 1px solid var(--border-subtle);
  position: sticky; top: 64px; height: calc(100vh - 64px); overflow-y: auto;
}
.sidebar-label { font-size: 0.65rem; font-weight: 700; text-transform: uppercase; letter-spacing: 1.4px; color: var(--txt-muted); padding: 0 12px; margin: 16px 0 8px; }
.sidebar-label:first-child { margin-top: 0; }
.sidebar-item {
  display: flex; align-items: center; gap: 10px; width: 100%;
  padding: 10px 12px; border-radius: var(--radius-sm);
  border: 1px solid transparent; background: transparent;
  color: var(--txt-secondary); font-size: 0.86rem; font-weight: 600;
  cursor: pointer; transition: all 0.16s ease; text-align: left; text-decoration: none;
  margin-bottom: 4px;
}
.sidebar-item:hover { background: var(--bg-elevated); color: var(--txt-primary); }
.sidebar-item.active { background: var(--grad-brand-soft); border-color: rgba(244,114,182,0.35); color: var(--txt-primary); }
.sidebar-item i { width: 18px; text-align: center; }

.mobile-nav { display: none; padding: 10px 14px; gap: 6px; overflow-x: auto; border-bottom: 1px solid var(--border-subtle); background: var(--bg-surface); }
.mobile-nav-btn { flex-shrink: 0; padding: 7px 12px; border-radius: 999px; border: 1px solid var(--border-subtle); background: var(--bg-elevated); color: var(--txt-secondary); font-size: 0.78rem; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
.mobile-nav-btn.active { background: var(--grad-brand); border-color: transparent; color: #fff; }

.main-content { flex: 1; padding: 28px; min-width: 0; }
.tab-panel { display: none; }
.tab-panel.active { display: block; }
.page-header { margin-bottom: 22px; }
.page-title { font-size: 1.55rem; font-weight: 900; margin: 0 0 4px; letter-spacing: -0.4px; }
.page-desc { font-size: 0.85rem; color: var(--txt-muted); margin: 0; }

.btn { display: inline-flex; align-items: center; justify-content: center; gap: 7px; font-weight: 700; border-radius: var(--radius-sm); transition: all 0.16s ease; border: 1px solid transparent; }
.btn-brand { background: var(--grad-brand); color: #fff; }
.btn-brand:hover { filter: brightness(1.1); color: #fff; }
.btn-green { background: linear-gradient(135deg, #059669, #10b981); color: #fff; }
.btn-green:hover { filter: brightness(1.1); color: #fff; }
.btn-ghost { background: var(--bg-elevated); border-color: var(--border-subtle); color: var(--txt-secondary); }
.btn-ghost:hover { background: var(--bg-hover); color: var(--txt-primary); }
.btn-danger { background: rgba(239,68,68,0.16); border-color: rgba(239,68,68,0.35); color: #fca5a5; }
.btn-danger:hover { background: #ef4444; color: #fff; }
.btn-xs { padding: 4px 10px; font-size: 0.74rem; }
.btn-icon { width: 30px; height: 30px; padding: 0; }

.stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 22px; }
.stat-card { background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); padding: 16px 18px; display: flex; align-items: center; gap: 14px; }
.stat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; }
.si-blue { background: rgba(37,99,235,0.2); color: var(--clr-blue-light); }
.si-green { background: rgba(16,185,129,0.2); color: var(--clr-green); }
.si-amber { background: rgba(245,158,11,0.2); color: var(--clr-amber); }
.si-purple { background: rgba(236,0,140,0.2); color: var(--clr-pink-light); }
.stat-num { font-size: 1.45rem; font-weight: 900; line-height: 1.1; }
.stat-label { font-size: 0.75rem; color: var(--txt-muted); font-weight: 600; }

.courts-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(330px, 1fr)); gap: 18px; }
.court-card { background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: var(--radius-lg); overflow: hidden; display: flex; flex-direction: column; }
.court-card.st-in_use { border-color: rgba(16,185,129,0.45); box-shadow: 0 0 24px rgba(16,185,129,0.08); }
.court-card.st-available { border-color: rgba(96,165,250,0.28); }
.court-head { padding: 14px 18px; background: var(--bg-elevated); display: flex; align-items: center; justify-content: space-between; gap: 10px; border-bottom: 1px solid var(--border-subtle); }
.court-title { display: flex; align-items: center; gap: 9px; font-weight: 800; font-size: 1.02rem; }
.court-dot { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
.op-pill { display: inline-flex; align-items: center; justify-content: center; padding: 2px 8px; border-radius: 6px; font-size: 0.68rem; font-weight: 800; background: rgba(16,185,129,0.2); color: var(--clr-green); border: 1px solid rgba(16,185,129,0.35); }

.court-live { padding: 16px 18px; flex: 1; display: flex; flex-direction: column; }
.court-live-header { display: flex; align-items: center; gap: 8px; font-size: 0.76rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px; color: var(--clr-green); margin-bottom: 12px; }
.live-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--clr-green); box-shadow: 0 0 10px var(--clr-green); }
.court-vs-display { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 10px; padding: 14px 12px; background: var(--bg-elevated); border-radius: var(--radius-md); border: 1px solid var(--border-subtle); }
.court-vs-team { font-weight: 800; font-size: 0.9rem; word-break: break-word; }
.court-vs-sep { font-size: 0.72rem; font-weight: 900; padding: 4px 8px; border-radius: 999px; background: var(--grad-brand); color: #fff; }
.court-team-pick-row { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-top: 12px; }
.court-team-pick-btn { padding: 8px 10px; border-radius: var(--radius-sm); font-size: 0.78rem; font-weight: 700; cursor: pointer; border: 1px solid var(--border-subtle); background: var(--bg-elevated); color: var(--txt-primary); transition: all 0.15s ease; display: flex; align-items: center; justify-content: center; gap: 6px; }
.court-team-pick-btn.team1:hover { background: rgba(236,0,140,0.22); border-color: var(--clr-pink-light); }
.court-team-pick-btn.team2:hover { background: rgba(245,158,11,0.22); border-color: var(--clr-amber); }

.card { background: var(--bg-surface); border: 1px solid var(--border-subtle); border-radius: var(--radius-md); overflow: hidden; }
.data-table { width: 100%; border-collapse: collapse; font-size: 0.86rem; }
.data-table th { text-align: left; padding: 12px 16px; font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.8px; color: var(--txt-muted); background: var(--bg-elevated); border-bottom: 1px solid var(--border-subtle); }
.data-table td { padding: 12px 16px; border-bottom: 1px solid var(--border-subtle); vertical-align: middle; }
.data-table tr:last-child td { border-bottom: none; }
.data-table tbody tr:hover { background: rgba(255,255,255,0.02); }

.badge { font-weight: 700; font-size: 0.72rem; padding: 4px 9px; border-radius: 999px; }
.badge-available, .badge-completed { background: rgba(16,185,129,0.18); color: var(--clr-green); }
.badge-in_use, .badge-in_progress { background: rgba(56,189,248,0.18); color: #38bdf8; }
.badge-pending { background: rgba(148,163,184,0.16); color: var(--txt-secondary); }
.badge-limit { background: rgba(236,0,140,0.2); color: var(--clr-pink-light); }
.badge-maintenance { background: rgba(245,158,11,0.2); color: var(--clr-amber); }

.empty-state { text-align: center; padding: 36px 20px; color: var(--txt-muted); }
.empty-icon { font-size: 2rem; margin-bottom: 10px; opacity: 0.55; }

.modal-content { background: var(--bg-surface); border: 1px solid var(--border-medium); color: var(--txt-primary); border-radius: var(--radius-lg); }
.modal-header, .modal-footer { border-color: var(--border-subtle); }
.btn-close { filter: invert(1); }
.form-control, .form-select { background: var(--bg-elevated) !important; border: 1px solid var(--border-subtle) !important; color: var(--txt-primary) !important; border-radius: var(--radius-sm) !important; }
.form-label { font-size: 0.78rem; font-weight: 700; color: var(--txt-secondary); }

#toast-container { position: fixed; bottom: 20px; right: 20px; z-index: 9999; display: flex; flex-direction: column; gap: 8px; }
.toast-msg { padding: 11px 16px; border-radius: var(--radius-sm); font-size: 0.84rem; font-weight: 700; color: #fff; background: var(--bg-elevated); border: 1px solid var(--border-medium); box-shadow: 0 10px 30px rgba(0,0,0,0.45); display: flex; align-items: center; gap: 8px; }
.toast-msg.t-success { border-color: rgba(16,185,129,0.5); }
.toast-msg.t-error { border-color: rgba(239,68,68,0.6); }

@media (max-width: 900px) {
  .sidebar { display: none; }
  .mobile-nav { display: flex; }
  .main-content { padding: 18px 14px; }
  .stats-row { grid-template-columns: repeat(2, 1fr); }
}
</style>
</head>
<body>
<?php $dkpLoaderMsg = 'Loading Open Play Courts…'; include __DIR__ . '/config/loader.php'; ?>

<header class="site-header">
  <div class="site-header-inner">
    <a class="brand" href="open-play.php">
      <div class="brand-logo-wrap">
        <img src="assets/logo.jpg" alt="Dinking Problems Logo" class="brand-logo-img">
      </div>
      <div>
        <span class="brand-title">DINKING PROBLEMS</span>
        <span class="brand-sub">Open Play Mode</span>
      </div>
    </a>
    <div class="header-right">
      <a href="index.php" class="btn btn-ghost btn-sm">
        <i class="fas fa-trophy"></i> Switch to Tournament
      </a>
      <span style="display:inline-flex;align-items:center;gap:6px;">
        <i class="far fa-clock"></i>
        <span id="live-clock"></span>
      </span>
      <button class="btn btn-ghost btn-sm" onclick="logoutUser()" title="Sign Out">
        <i class="fas fa-right-from-bracket"></i> <?= $loggedInName ?>
      </button>
    </div>
  </div>
</header>

<div class="mobile-nav">
  <button class="mobile-nav-btn active" onclick="switchOpTab('courts',this)"><i class="fas fa-th-large"></i> Courts</button>
  <button class="mobile-nav-btn" onclick="switchOpTab('queue',this)"><i class="fas fa-layer-group"></i> Players &amp; Queue</button>
  <button class="mobile-nav-btn" onclick="switchOpTab('history',this)"><i class="fas fa-clock-rotate-left"></i> History</button>
  <button class="mobile-nav-btn" onclick="switchOpTab('leaderboard',this)"><i class="fas fa-ranking-star"></i> Leaderboard</button>
  <a class="mobile-nav-btn" href="index.php"><i class="fas fa-trophy"></i> Tournament</a>
</div>

<div class="app-wrapper">
  <aside class="sidebar">
    <div class="sidebar-label">Open Play</div>
    <button class="sidebar-item active" id="nav-courts" onclick="switchOpTab('courts',this)">
      <i class="fas fa-th-large"></i> Courts
    </button>
    <button class="sidebar-item" id="nav-queue" onclick="switchOpTab('queue',this)">
      <i class="fas fa-layer-group"></i> Players &amp; Queue
    </button>
    <div class="sidebar-label">Records</div>
    <button class="sidebar-item" id="nav-history" onclick="switchOpTab('history',this)">
      <i class="fas fa-clock-rotate-left"></i> Game History
    </button>
    <button class="sidebar-item" id="nav-leaderboard" onclick="switchOpTab('leaderboard',this)">
      <i class="fas fa-ranking-star"></i> Leaderboard
    </button>
    <div class="sidebar-label">Switch Mode</div>
    <a class="sidebar-item" href="index.php">
      <i class="fas fa-trophy"></i> Tournament Mode
    </a>
  </aside>

  <main class="main-content">

    <!-- ═══ COURTS TAB ═══ -->
    <div class="tab-panel active" id="tab-courts">
      <div class="page-header d-flex align-items-start justify-content-between flex-wrap gap-3">
        <div>
          <h1 class="page-title">Open Play Courts</h1>
          <p class="page-desc">Courts assigned to Open Play — same fast court-side scoring &amp; automatic paddle rotation</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
          <button class="btn btn-ghost btn-sm" onclick="openAddOpCourtModal()">
            <i class="fas fa-plus"></i> Add Open Play Court
          </button>
          <button class="btn btn-brand" onclick="openAddPlayerModal()">
            <i class="fas fa-user-plus"></i> Add Player(s)
          </button>
        </div>
      </div>

      <div id="opStatsRow" class="stats-row"></div>
      <div id="opCourtsGrid" class="courts-grid mb-4"></div>

      <!-- Up Next Queue Preview -->
      <div>
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
          <div style="font-size:0.8rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--clr-pink-light);display:flex;align-items:center;gap:8px;">
            <i class="fas fa-hourglass-half"></i>
            <span>Up Next — Paddle Queue</span>
            <span id="opQueuePreviewCount" class="badge badge-in_progress">0</span>
          </div>
          <button class="btn btn-ghost btn-xs" onclick="switchOpTab('queue', document.getElementById('nav-queue'))">Manage Full Queue →</button>
        </div>
        <div class="card"><div class="card-body" style="padding:0;overflow-x:auto;" id="opQueuePreviewContainer"></div></div>
      </div>
    </div>

    <!-- ═══ PLAYERS & QUEUE TAB ═══ -->
    <div class="tab-panel" id="tab-queue">
      <div class="page-header d-flex align-items-start justify-content-between flex-wrap gap-3">
        <div>
          <h1 class="page-title">Players &amp; Paddle Queue</h1>
          <p class="page-desc">Drop-in player check-in ordered by longest wait time &amp; fewest games played</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
          <button class="btn btn-ghost btn-sm" onclick="clearOpSession()">
            <i class="fas fa-broom"></i> Clear Session
          </button>
          <button class="btn btn-brand" onclick="openAddPlayerModal()">
            <i class="fas fa-user-plus"></i> Add Player(s)
          </button>
        </div>
      </div>

      <div class="mb-4">
        <div style="font-size:0.8rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--clr-green);margin-bottom:10px;">
          <i class="fas fa-layer-group me-1"></i> Waiting in Queue (<span id="opFullQueueCount">0</span>)
        </div>
        <div class="card"><div class="card-body" style="padding:0;overflow-x:auto;" id="opFullQueueContainer"></div></div>
      </div>

      <div id="opBenchSection" style="display:none;">
        <div style="font-size:0.8rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--txt-muted);margin-bottom:10px;">
          <i class="fas fa-mug-hot text-amber me-1"></i> Resting / Checked-Out (<span id="opBenchCount">0</span>)
        </div>
        <div class="card"><div class="card-body" style="padding:0;overflow-x:auto;" id="opBenchContainer"></div></div>
      </div>
    </div>

    <!-- ═══ HISTORY TAB ═══ -->
    <div class="tab-panel" id="tab-history">
      <div class="page-header">
        <h1 class="page-title">Open Play Game History</h1>
        <p class="page-desc">Recent completed games and scores</p>
      </div>
      <div class="card"><div class="card-body" style="padding:0;overflow-x:auto;" id="opHistoryContainer"></div></div>
    </div>

    <!-- ═══ LEADERBOARD TAB ═══ -->
    <div class="tab-panel" id="tab-leaderboard">
      <div class="page-header">
        <h1 class="page-title">Open Play Leaderboard</h1>
        <p class="page-desc">Session wins and games played across all drop-in players</p>
      </div>
      <div class="card"><div class="card-body" style="padding:0;overflow-x:auto;" id="opLeaderboardContainer"></div></div>
    </div>

  </main>
</div>

<!-- Add Player(s) Modal -->
<div class="modal fade" id="addPlayerModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-user-plus text-pink me-2"></i>Add Open Play Player(s)</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Player Name(s)</label>
          <textarea class="form-control" id="opPlayerNames" rows="3" placeholder="Enter a name, or paste multiple names (one per line or separated by commas)"></textarea>
        </div>
        <div>
          <label class="form-label">Skill Level</label>
          <select class="form-select" id="opSkillLevel">
            <option value="open">Open / All Levels</option>
            <option value="beginner">Beginner</option>
            <option value="intermediate">Intermediate</option>
            <option value="advanced">Advanced</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-brand" onclick="addOpPlayers()"><i class="fas fa-plus"></i> Add to Queue</button>
      </div>
    </div>
  </div>
</div>

<!-- Add Open Play Court Modal -->
<div class="modal fade" id="addOpCourtModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-plus me-2"></i>Add Open Play Court</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <label class="form-label">Court Name / Number</label>
        <input type="text" class="form-control" id="newOpCourtName" placeholder="e.g., 5 or Open Play 1">
        <div style="font-size:0.75rem;color:var(--txt-muted);margin-top:8px;">This court will be created with <strong>Open Play Exclusive</strong> enabled and will also appear in your Courts list.</div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-brand" onclick="saveNewOpCourt()"><i class="fas fa-save"></i> Add Court</button>
      </div>
    </div>
  </div>
</div>

<!-- Custom Pick Players for Court Modal -->
<div class="modal fade" id="pickPlayersModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-users me-2"></i>Assign Players — <span id="pickCourtTitle">Court</span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="pickCourtId">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <div><label class="form-label">Team 1 — Player 1</label><select class="form-select" id="pickT1P1"></select></div>
          <div><label class="form-label">Team 1 — Player 2</label><select class="form-select" id="pickT1P2"></select></div>
          <div><label class="form-label">Team 2 — Player 1</label><select class="form-select" id="pickT2P1"></select></div>
          <div><label class="form-label">Team 2 — Player 2</label><select class="form-select" id="pickT2P2"></select></div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-green" onclick="submitCustomCourtGame()"><i class="fas fa-play"></i> Start Game</button>
      </div>
    </div>
  </div>
</div>

<!-- Record Score / Finish Game Modal -->
<div class="modal fade" id="scoreModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-volleyball me-2"></i>Record Score &amp; Finish Game</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="scoreGameId">
        <div id="scoreMatchTitle" style="font-weight:800;text-align:center;margin-bottom:14px;font-size:0.92rem;"></div>
        <div style="display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:12px;">
          <div>
            <label class="form-label" id="scoreT1Label" style="text-align:center;display:block;">Team 1</label>
            <input type="number" class="form-control" id="scoreT1" min="0" placeholder="11" style="text-align:center;font-weight:900;font-size:1.25rem;">
          </div>
          <div style="font-weight:900;color:var(--txt-muted);padding-top:18px;">VS</div>
          <div>
            <label class="form-label" id="scoreT2Label" style="text-align:center;display:block;">Team 2</label>
            <input type="number" class="form-control" id="scoreT2" min="0" placeholder="0" style="text-align:center;font-weight:900;font-size:1.25rem;">
          </div>
        </div>
        <div style="font-size:0.75rem;color:var(--txt-muted);text-align:center;margin-top:12px;">Scores are optional. Finishing frees the court and rotates all players back to the queue.</div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-green" onclick="submitScore()"><i class="fas fa-check"></i> Save &amp; Rotate Queue</button>
      </div>
    </div>
  </div>
</div>

<!-- Mobile Referee Scorer QR Modal -->
<div class="modal fade" id="opRefQrModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-mobile-screen-button text-success me-2"></i>Mobile Referee — <span id="opRefCourtName">Court</span></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <p style="font-size:0.84rem;color:var(--txt-secondary);margin-bottom:14px;">
          Scan on the referee's phone. Scoring unlocks once a game is <strong>Playing</strong> on this court, and submitting finishes the game and frees the court.
        </p>
        <div style="display:inline-block;padding:12px;background:#fff;border-radius:14px;margin-bottom:14px;">
          <img id="opRefQrImg" src="" alt="QR Code" style="width:210px;height:210px;display:block;">
        </div>
        <div class="input-group mb-2">
          <input type="text" class="form-control" id="opRefLinkInput" readonly style="font-size:0.78rem;">
          <button class="btn btn-brand btn-sm" type="button" onclick="copyOpRefLink()"><i class="fas fa-copy"></i> Copy</button>
        </div>
        <a id="opRefOpenBtn" href="#" target="_blank" class="btn btn-green btn-sm w-100 mt-1" style="text-decoration:none;">
          <i class="fas fa-arrow-up-right-from-square"></i> Open Mobile Scoreboard
        </a>
      </div>
    </div>
  </div>
</div>

<div id="toast-container"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
let opData = { players: [], active_games: [], recent_games: [], courts: [] };
const SKILL_BADGE = {
  open:         { label: 'Open',         cls: 'badge-in_progress' },
  beginner:     { label: 'Beginner',     cls: 'badge-pending' },
  intermediate: { label: 'Intermediate', cls: 'badge-completed' },
  advanced:     { label: 'Advanced',     cls: 'badge-limit' }
};

function escHtml(s) {
  return String(s ?? '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

async function api(url, method = 'GET', data = null) {
  const opts = { method, headers: { 'Content-Type': 'application/json' } };
  if (data) opts.body = JSON.stringify(data);
  const res = await fetch(url, opts);
  return res.json();
}

function toast(msg, type = 'success') {
  const wrap = document.getElementById('toast-container');
  const el = document.createElement('div');
  el.className = `toast-msg t-${type}`;
  const icon = type === 'error' ? 'fa-circle-xmark' : (type === 'info' ? 'fa-circle-info' : 'fa-circle-check');
  el.innerHTML = `<i class="fas ${icon}"></i> ${escHtml(msg)}`;
  wrap.appendChild(el);
  setTimeout(() => el.remove(), 3200);
}

function openModal(id)  { bootstrap.Modal.getOrCreateInstance(document.getElementById(id)).show(); }
function closeModal(id) { const m = bootstrap.Modal.getInstance(document.getElementById(id)); if (m) m.hide(); }

function switchOpTab(name, btn) {
  document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
  document.querySelectorAll('.sidebar-item, .mobile-nav-btn').forEach(b => b.classList.remove('active'));
  const panel = document.getElementById('tab-' + name);
  if (panel) panel.classList.add('active');
  if (btn) btn.classList.add('active');
  const side = document.getElementById('nav-' + name);
  if (side) side.classList.add('active');
  loadAll();
}

function updateClock() {
  const el = document.getElementById('live-clock');
  if (el) el.textContent = new Date().toLocaleTimeString('en-PH', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
}
setInterval(updateClock, 1000);
updateClock();

async function logoutUser() {
  await api('api/auth.php?action=logout', 'POST');
  window.location.href = 'landing.php';
}

async function loadAll() {
  const res = await api('api/open_play.php');
  if (!res || res.error) return;
  opData = res;
  renderAll();
}

function renderAll() {
  const players = opData.players || [];
  const courts  = opData.courts || [];
  const recent  = opData.recent_games || [];

  const waiting = players.filter(p => p.status === 'waiting');
  const playing = players.filter(p => p.status === 'playing');
  const bench   = players.filter(p => p.status === 'resting' || p.status === 'checked_out');

  // Show courts assigned to Open Play, plus unrestricted courts (no bracket_id)
  const opCourts = courts.filter(c => Number(c.is_open_play) === 1 || !c.bracket_id);
  const activeCount = opCourts.filter(c => c.active_op_id).length;

  document.getElementById('opStatsRow').innerHTML = `
    <div class="stat-card"><div class="stat-icon si-blue"><i class="fas fa-layer-group"></i></div><div><div class="stat-num">${waiting.length}</div><div class="stat-label">Waiting in Queue</div></div></div>
    <div class="stat-card"><div class="stat-icon si-green"><i class="fas fa-person-running"></i></div><div><div class="stat-num">${playing.length}</div><div class="stat-label">On Court Now</div></div></div>
    <div class="stat-card"><div class="stat-icon si-amber"><i class="fas fa-table-tennis-paddle-ball"></i></div><div><div class="stat-num">${activeCount} / ${opCourts.length}</div><div class="stat-label">Open Play Courts</div></div></div>
    <div class="stat-card"><div class="stat-icon si-purple"><i class="fas fa-check-double"></i></div><div><div class="stat-num">${recent.length}</div><div class="stat-label">Completed Games</div></div></div>
  `;

  // Courts grid (same card format as Tournament Courts)
  const grid = document.getElementById('opCourtsGrid');
  if (opCourts.length === 0) {
    grid.innerHTML = `<div class="card" style="grid-column:1/-1;"><div class="card-body"><div class="empty-state">
      <div class="empty-icon"><i class="fas fa-th-large"></i></div>
      <p>No courts assigned to <strong>Open Play</strong> yet.<br>Click <strong>Add Open Play Court</strong> above, or select <strong>Open Play Exclusive</strong> on any court in Tournament Mode.</p>
    </div></div></div>`;
  } else {
    grid.innerHTML = opCourts.map(c => {
      const isOp = Number(c.is_open_play) === 1;
      const isBusyTourney = !c.active_op_id && (c.current_match_id || c.current_playoff_id);
      const isPlayingOp = Boolean(c.active_op_id);
      const dotColor = isPlayingOp || isBusyTourney ? 'var(--clr-green)' : 'var(--clr-blue-light)';
      const t1 = c.op_t1_p2 ? `${escHtml(c.op_t1_p1)} / ${escHtml(c.op_t1_p2)}` : escHtml(c.op_t1_p1 || '');
      const t2 = c.op_t2_p2 ? `${escHtml(c.op_t2_p1)} / ${escHtml(c.op_t2_p2)}` : escHtml(c.op_t2_p1 || '');
      const mins = Math.max(0, parseInt(c.op_elapsed_minutes || 0));

      return `<div class="court-card st-${isPlayingOp || isBusyTourney ? 'in_use' : 'available'}">
        <div class="court-head">
          <div class="court-title">
            <span class="court-dot" style="background:${dotColor};"></span>
            <span>Court ${escHtml(c.name)}</span>
            ${isOp ? `<span class="op-pill">OPEN PLAY</span>` : `<span class="badge badge-pending">UNRESTRICTED</span>`}
          </div>
          <div style="display:flex;align-items:center;gap:6px;">
            <button class="btn btn-xs btn-ghost btn-icon" onclick="openOpRefereeModal(${c.id})" title="Connect Mobile Referee Scorer (QR / Link)">
              <i class="fas fa-mobile-screen-button" style="color:var(--clr-green);"></i>
            </button>
            <span class="badge badge-${isPlayingOp || isBusyTourney ? 'in_use' : 'available'}">${isPlayingOp || isBusyTourney ? 'in use' : 'available'}</span>
          </div>
        </div>

        ${isPlayingOp ? `
          <div class="court-live">
            <div class="court-live-header">
              <span class="live-dot"></span>
              <span>Playing Now • ${mins}m</span>
              <span class="op-pill" style="margin-left:auto;">Open Play</span>
            </div>
            <div class="court-vs-display">
              <div class="court-vs-team" style="color:var(--clr-pink-light);text-align:right;">${t1}</div>
              <div class="court-vs-sep">VS</div>
              <div class="court-vs-team" style="color:var(--clr-amber);text-align:left;">${t2}</div>
            </div>
            <div class="court-team-pick-row">
              <button type="button" class="court-team-pick-btn team1" onclick="openScoreModal(${c.active_op_id}, 1)" title="Team 1 won (11)">
                <i class="fas fa-trophy"></i> Team 1 Won
              </button>
              <button type="button" class="court-team-pick-btn team2" onclick="openScoreModal(${c.active_op_id}, 2)" title="Team 2 won (11)">
                <i class="fas fa-trophy"></i> Team 2 Won
              </button>
            </div>
            <div style="display:flex;gap:8px;margin-top:10px;">
              <button class="btn btn-green btn-sm" style="flex:1;" onclick="openScoreModal(${c.active_op_id})">
                <i class="fas fa-volleyball"></i> Record Score
              </button>
              <button class="btn btn-ghost btn-sm" onclick="cancelGame(${c.active_op_id})" title="Cancel game and return players to queue">
                <i class="fas fa-times"></i>
              </button>
            </div>
          </div>
        ` : isBusyTourney ? `
          <div style="padding:22px 18px;text-align:center;color:var(--txt-muted);font-size:0.84rem;">
            <i class="fas fa-trophy text-amber mb-2" style="font-size:1.3rem;"></i>
            <div>Currently hosting a Tournament match.</div>
          </div>
        ` : `
          <div style="padding:18px;display:flex;flex-direction:column;gap:10px;flex:1;justify-content:center;">
            <div style="font-size:0.8rem;color:var(--txt-muted);text-align:center;">
              ${waiting.length >= 4 ? `<strong>${waiting.length}</strong> players ready in paddle queue` : `Need at least 4 waiting players (${waiting.length}/4)`}
            </div>
            <button class="btn btn-green btn-sm w-100" onclick="autoMatchOnCourt(${c.id})" ${waiting.length < 4 ? 'disabled' : ''}>
              <i class="fas fa-bolt"></i> Auto-Match Next 4
            </button>
            <button class="btn btn-ghost btn-sm w-100" onclick="openPickModal(${c.id}, '${escHtml(c.name)}')" ${waiting.length < 2 ? 'disabled' : ''}>
              <i class="fas fa-users"></i> Pick Players Manually
            </button>
          </div>
        `}
      </div>`;
    }).join('');
  }

  // Queue tables
  document.getElementById('opQueuePreviewCount').textContent = waiting.length;
  document.getElementById('opFullQueueCount').textContent = waiting.length;
  const queueHtml = waiting.length === 0
    ? `<div class="empty-state" style="padding:26px;"><p>No waiting players in queue. Click <strong>Add Player(s)</strong> to check players in.</p></div>`
    : `<table class="data-table">
        <thead><tr>
          <th style="width:72px;">Queue #</th>
          <th>Player</th>
          <th>Skill</th>
          <th style="text-align:center;">Games</th>
          <th style="text-align:center;">Wins</th>
          <th style="text-align:center;">Wait</th>
          <th class="text-right">Actions</th>
        </tr></thead>
        <tbody>
          ${waiting.map((p, i) => {
            const sk = SKILL_BADGE[p.skill_level] || SKILL_BADGE.open;
            const w = Math.max(0, parseInt(p.wait_minutes || 0));
            return `<tr>
              <td><span class="badge ${i < 4 ? 'badge-completed' : 'badge-pending'}">#${i + 1}</span></td>
              <td style="font-weight:700;">${escHtml(p.name)}${i < 4 ? ' <span style="font-size:0.68rem;color:var(--clr-green);margin-left:4px;">NEXT UP</span>' : ''}</td>
              <td><span class="badge ${sk.cls}">${sk.label}</span></td>
              <td style="text-align:center;">${p.games_played}</td>
              <td style="text-align:center;">${p.wins}</td>
              <td style="text-align:center;color:var(--txt-muted);">${w}m</td>
              <td class="text-right" style="white-space:nowrap;">
                <button class="btn btn-ghost btn-xs" onclick="toggleRest(${p.id})"><i class="fas fa-mug-hot"></i> Rest</button>
                <button class="btn btn-ghost btn-xs ms-1" onclick="checkoutPlayer(${p.id})" title="Check Out"><i class="fas fa-right-from-bracket"></i></button>
                <button class="btn btn-danger btn-xs btn-icon ms-1" onclick="deletePlayer(${p.id})" title="Delete"><i class="fas fa-trash"></i></button>
              </td>
            </tr>`;
          }).join('')}
        </tbody>
      </table>`;
  document.getElementById('opQueuePreviewContainer').innerHTML = queueHtml;
  document.getElementById('opFullQueueContainer').innerHTML = queueHtml;

  // Bench (resting / checked out)
  const benchSec = document.getElementById('opBenchSection');
  benchSec.style.display = bench.length > 0 ? 'block' : 'none';
  document.getElementById('opBenchCount').textContent = bench.length;
  if (bench.length > 0) {
    document.getElementById('opBenchContainer').innerHTML = `<table class="data-table">
      <thead><tr><th>Player</th><th>Status</th><th style="text-align:center;">Games</th><th class="text-right">Actions</th></tr></thead>
      <tbody>${bench.map(p => `<tr>
        <td style="font-weight:600;">${escHtml(p.name)}</td>
        <td><span class="badge badge-pending">${p.status === 'resting' ? 'Resting' : 'Checked Out'}</span></td>
        <td style="text-align:center;">${p.games_played}</td>
        <td class="text-right">
          <button class="btn btn-green btn-xs" onclick="rejoinPlayer(${p.id})"><i class="fas fa-rotate-left"></i> Rejoin</button>
          <button class="btn btn-danger btn-xs btn-icon ms-1" onclick="deletePlayer(${p.id})"><i class="fas fa-trash"></i></button>
        </td>
      </tr>`).join('')}</tbody>
    </table>`;
  }

  // History
  document.getElementById('opHistoryContainer').innerHTML = recent.length === 0
    ? `<div class="empty-state"><p>No completed Open Play games yet.</p></div>`
    : `<table class="data-table">
        <thead><tr><th>Court</th><th>Team 1</th><th style="text-align:center;">Score</th><th>Team 2</th><th class="text-right">Ended</th></tr></thead>
        <tbody>${recent.map(g => {
          const t1 = g.team1_p2_name ? `${escHtml(g.team1_p1_name)} / ${escHtml(g.team1_p2_name)}` : escHtml(g.team1_p1_name || '—');
          const t2 = g.team2_p2_name ? `${escHtml(g.team2_p1_name)} / ${escHtml(g.team2_p2_name)}` : escHtml(g.team2_p1_name || '—');
          const has = g.team1_score !== null && g.team2_score !== null;
          const w1 = has && +g.team1_score > +g.team2_score;
          const w2 = has && +g.team2_score > +g.team1_score;
          const dt = g.ended_at ? new Date(g.ended_at).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }) : '—';
          return `<tr>
            <td><span class="badge badge-pending">${escHtml(g.court_name)}</span></td>
            <td style="font-weight:${w1?'800':'500'};color:${w1?'var(--clr-green)':'inherit'};">${w1?'<i class="fas fa-crown text-amber me-1"></i>':''}${t1}</td>
            <td style="text-align:center;font-weight:900;">${has ? `${g.team1_score} : ${g.team2_score}` : '—'}</td>
            <td style="font-weight:${w2?'800':'500'};color:${w2?'var(--clr-green)':'inherit'};">${w2?'<i class="fas fa-crown text-amber me-1"></i>':''}${t2}</td>
            <td class="text-right" style="color:var(--txt-muted);font-size:0.8rem;">${dt}</td>
          </tr>`;
        }).join('')}</tbody>
      </table>`;

  // Leaderboard
  const ranked = [...players].sort((a, b) => (b.wins - a.wins) || (b.games_played - a.games_played) || a.name.localeCompare(b.name));
  document.getElementById('opLeaderboardContainer').innerHTML = ranked.length === 0
    ? `<div class="empty-state"><p>No players yet.</p></div>`
    : `<table class="data-table">
        <thead><tr><th style="width:60px;">Rank</th><th>Player</th><th>Skill</th><th style="text-align:center;">Games</th><th style="text-align:center;">Wins</th><th style="text-align:center;">Win %</th></tr></thead>
        <tbody>${ranked.map((p, i) => {
          const sk = SKILL_BADGE[p.skill_level] || SKILL_BADGE.open;
          const pct = p.games_played > 0 ? Math.round((p.wins / p.games_played) * 100) + '%' : '—';
          return `<tr>
            <td><span class="badge ${i < 3 ? 'badge-completed' : 'badge-pending'}">#${i + 1}</span></td>
            <td style="font-weight:700;">${escHtml(p.name)}</td>
            <td><span class="badge ${sk.cls}">${sk.label}</span></td>
            <td style="text-align:center;">${p.games_played}</td>
            <td style="text-align:center;font-weight:800;color:var(--clr-green);">${p.wins}</td>
            <td style="text-align:center;">${pct}</td>
          </tr>`;
        }).join('')}</tbody>
      </table>`;
}

function openAddPlayerModal() {
  openModal('addPlayerModal');
  setTimeout(() => document.getElementById('opPlayerNames').focus(), 150);
}

async function addOpPlayers() {
  const name = document.getElementById('opPlayerNames').value.trim();
  const skill_level = document.getElementById('opSkillLevel').value;
  if (!name) { toast('Please enter at least one player name', 'error'); return; }
  const res = await api('api/open_play.php?action=add_player', 'POST', { name, skill_level });
  if (res.error) { toast(res.error, 'error'); return; }
  document.getElementById('opPlayerNames').value = '';
  closeModal('addPlayerModal');
  toast(res.message || 'Added!');
  loadAll();
}

function openAddOpCourtModal() {
  openModal('addOpCourtModal');
  setTimeout(() => document.getElementById('newOpCourtName').focus(), 150);
}

async function saveNewOpCourt() {
  const name = document.getElementById('newOpCourtName').value.trim();
  if (!name) { toast('Please enter a court name', 'error'); return; }
  const res = await api('api/courts.php', 'POST', { name, bracket_id: 'open_play' });
  if (res.error) { toast(res.error, 'error'); return; }
  document.getElementById('newOpCourtName').value = '';
  closeModal('addOpCourtModal');
  toast(`Open Play Court "${name}" added!`);
  loadAll();
}

async function autoMatchOnCourt(courtId) {
  const res = await api('api/open_play.php?action=auto_match', 'POST', { court_id: courtId });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'Game started!');
  loadAll();
}

function openPickModal(courtId, courtName) {
  const waiting = (opData.players || []).filter(p => p.status === 'waiting');
  document.getElementById('pickCourtId').value = courtId;
  document.getElementById('pickCourtTitle').textContent = 'Court ' + courtName;
  const opts = `<option value="">-- Select Player --</option>` +
    waiting.map((p, i) => `<option value="${p.id}">#${i + 1} ${escHtml(p.name)} (${p.games_played}g)</option>`).join('');
  ['pickT1P1','pickT1P2','pickT2P1','pickT2P2'].forEach((id, idx) => {
    const sel = document.getElementById(id);
    sel.innerHTML = opts;
    if (waiting[idx]) sel.value = String(waiting[idx].id);
  });
  openModal('pickPlayersModal');
}

async function submitCustomCourtGame() {
  const court_id = document.getElementById('pickCourtId').value;
  const res = await api('api/open_play.php?action=start_game', 'POST', {
    court_id,
    team1_p1_id: document.getElementById('pickT1P1').value,
    team1_p2_id: document.getElementById('pickT1P2').value,
    team2_p1_id: document.getElementById('pickT2P1').value,
    team2_p2_id: document.getElementById('pickT2P2').value
  });
  if (res.error) { toast(res.error, 'error'); return; }
  closeModal('pickPlayersModal');
  toast(res.message || 'Game started!');
  loadAll();
}

function openScoreModal(gameId, quickWinner = null) {
  const g = (opData.active_games || []).find(x => x.id == gameId);
  if (!g) return;
  const t1 = g.team1_p2_name ? `${g.team1_p1_name} / ${g.team1_p2_name}` : (g.team1_p1_name || 'Team 1');
  const t2 = g.team2_p2_name ? `${g.team2_p1_name} / ${g.team2_p2_name}` : (g.team2_p1_name || 'Team 2');
  document.getElementById('scoreGameId').value = g.id;
  document.getElementById('scoreMatchTitle').textContent = `${g.court_name}: ${t1} vs ${t2}`;
  document.getElementById('scoreT1Label').textContent = t1;
  document.getElementById('scoreT2Label').textContent = t2;
  document.getElementById('scoreT1').value = quickWinner === 1 ? '11' : '';
  document.getElementById('scoreT2').value = quickWinner === 2 ? '11' : '';
  openModal('scoreModal');
  setTimeout(() => document.getElementById(quickWinner === 1 ? 'scoreT2' : 'scoreT1').focus(), 150);
}

async function submitScore() {
  const res = await api('api/open_play.php?action=finish_game', 'POST', {
    game_id: document.getElementById('scoreGameId').value,
    team1_score: document.getElementById('scoreT1').value,
    team2_score: document.getElementById('scoreT2').value
  });
  if (res.error) { toast(res.error, 'error'); return; }
  closeModal('scoreModal');
  toast(res.message || 'Game finished!');
  loadAll();
}

async function cancelGame(gameId) {
  if (!confirm('Cancel this Open Play game and return players to the queue?')) return;
  const res = await api('api/open_play.php?action=cancel_game', 'POST', { game_id: gameId });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'Cancelled', 'info');
  loadAll();
}

async function toggleRest(id)     { const r = await api('api/open_play.php?action=toggle_rest','PUT',{id}); if (r.error) toast(r.error,'error'); else { toast(r.message,'info'); loadAll(); } }
async function checkoutPlayer(id) { const r = await api('api/open_play.php?action=checkout','PUT',{id});    if (r.error) toast(r.error,'error'); else { toast(r.message,'info'); loadAll(); } }
async function rejoinPlayer(id)   { const r = await api('api/open_play.php?action=rejoin','PUT',{id});      if (r.error) toast(r.error,'error'); else { toast(r.message); loadAll(); } }
async function deletePlayer(id)   { const r = await api('api/open_play.php','DELETE',{id});                 if (r.error) toast(r.error,'error'); else { toast(r.message,'info'); loadAll(); } }
async function clearOpSession() {
  if (!confirm('Clear all Open Play players and game history for this session?')) return;
  const r = await api('api/open_play.php?action=clear_session','DELETE',{});
  if (r.error) toast(r.error,'error'); else { toast(r.message,'info'); loadAll(); }
}

function openOpRefereeModal(courtId) {
  const c = (opData.courts || []).find(x => x.id == courtId);
  if (!c || !c.referee_token) { toast('Referee link not ready yet — refresh page.', 'error'); return; }
  const base = window.location.href.replace(/[^/]*$/, '');
  const url = `${base}referee.php?court=${c.id}&token=${encodeURIComponent(c.referee_token)}`;
  document.getElementById('opRefCourtName').textContent = `Court ${c.name}`;
  document.getElementById('opRefLinkInput').value = url;
  document.getElementById('opRefOpenBtn').href = url;
  document.getElementById('opRefQrImg').src = `https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=${encodeURIComponent(url)}`;
  openModal('opRefQrModal');
}

function copyOpRefLink() {
  const inp = document.getElementById('opRefLinkInput');
  navigator.clipboard?.writeText(inp.value).then(() => toast('Referee link copied!')).catch(() => {
    inp.select(); document.execCommand('copy'); toast('Referee link copied!');
  });
}

loadAll();
setInterval(() => {
  if (!document.querySelector('.modal.show')) loadAll();
}, 4000);

if (typeof BroadcastChannel !== 'undefined') {
  const opSyncCh = new BroadcastChannel('dkp_court_sync');
  opSyncCh.onmessage = () => loadAll();
}
</script>
</body>
</html>
