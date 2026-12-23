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
$isAdmin = (($_SESSION['role'] ?? '') === 'admin');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dinking Problems — Pickleball Tournament</title>
<link rel="icon" type="image/jpeg" href="assets/logo.jpg">
<link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#ec008c">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
/* ═══════════════════════════════════════════
   DESIGN TOKENS — DINKING PROBLEMS (PINK & BLUE)
═══════════════════════════════════════════ */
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
  --clr-green-light:  #d1fae5;
  --clr-amber:        #f59e0b;
  --clr-amber-light:  #fef3c7;
  --clr-red:          #ef4444;
  --clr-red-light:    #fee2e2;
  --clr-sky:          #38bdf8;

  --bg-page:          #0a0c1d;
  --bg-surface:       #11152c;
  --bg-elevated:      #181d3d;
  --bg-hover:         #222854;
  --bg-glass:         rgba(255,255,255,0.04);

  --border-subtle:    rgba(244,114,182,0.12);
  --border-medium:    rgba(96,165,250,0.24);

  --txt-primary:      #f8fafc;
  --txt-secondary:    #a5b4fc;
  --txt-muted:        #7c8bb5;

  --radius-sm:        8px;
  --radius-md:        12px;
  --radius-lg:        16px;
  --radius-xl:        24px;
  --radius-pill:      999px;

  --shadow-sm:        0 1px 3px rgba(0,0,0,0.45);
  --shadow-md:        0 4px 24px rgba(10,12,29,0.65);
  --shadow-lg:        0 10px 40px rgba(0,0,0,0.7);
  --shadow-glow:      0 0 28px rgba(236,0,140,0.28);

  --transition:       all 0.22s cubic-bezier(0.4,0,0.2,1);
}

/* ═══════════════════════════════════════════
   BASE
═══════════════════════════════════════════ */
*, *::before, *::after { box-sizing: border-box; }

html { scroll-behavior: smooth; }

body {
  font-family: 'Inter', system-ui, sans-serif;
  background: var(--bg-page);
  background-image:
    radial-gradient(circle at 12% 10%, rgba(37,99,235,0.16), transparent 42%),
    radial-gradient(circle at 88% 12%, rgba(236,0,140,0.15), transparent 42%),
    radial-gradient(circle at 50% 95%, rgba(139,92,246,0.10), transparent 45%);
  background-attachment: fixed;
  color: var(--txt-primary);
  min-height: 100vh;
  overflow-x: hidden;
}

/* Subtle pink & blue grid */
body::before {
  content: '';
  position: fixed;
  inset: 0;
  background-image:
    linear-gradient(rgba(96,165,250,0.035) 1px, transparent 1px),
    linear-gradient(90deg, rgba(244,114,182,0.035) 1px, transparent 1px);
  background-size: 40px 40px;
  pointer-events: none;
  z-index: 0;
}

.container-fluid, .container { position: relative; z-index: 1; }

/* ═══════════════════════════════════════════
   HEADER / NAVBAR
═══════════════════════════════════════════ */
.site-header {
  background: rgba(17,21,44,0.88);
  backdrop-filter: blur(20px);
  -webkit-backdrop-filter: blur(20px);
  border-bottom: 1px solid var(--border-subtle);
  position: sticky;
  top: 0;
  z-index: 1000;
  padding: 0 24px;
}

.site-header::after {
  content: '';
  position: absolute;
  left: 0; right: 0; bottom: 0;
  height: 2px;
  background: var(--grad-brand);
  opacity: 0.75;
}

.site-header-inner {
  display: flex;
  align-items: center;
  justify-content: space-between;
  height: 68px;
  max-width: 1400px;
  margin: 0 auto;
}

.brand {
  display: flex;
  align-items: center;
  gap: 12px;
  text-decoration: none;
}

.brand-logo-wrap {
  width: 46px;
  height: 46px;
  border-radius: 50%;
  padding: 2px;
  background: var(--grad-brand);
  box-shadow: 0 0 18px rgba(236,0,140,0.38), 0 0 12px rgba(37,99,235,0.35);
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
}

.brand-logo-img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
  background: #ffffff;
  display: block;
}

.brand-text {
  display: flex;
  flex-direction: column;
  line-height: 1.1;
}

.brand-title {
  font-weight: 900;
  font-size: 1.08rem;
  letter-spacing: 0.3px;
  background: linear-gradient(90deg, #60a5fa 0%, #c084fc 50%, #f472b6 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}

.brand-sub {
  font-size: 0.68rem;
  color: var(--txt-muted);
  font-weight: 600;
  letter-spacing: 1px;
  text-transform: uppercase;
}

.header-time {
  font-size: 0.8rem;
  color: var(--txt-muted);
  font-weight: 500;
  display: flex;
  align-items: center;
  gap: 6px;
}

/* ═══════════════════════════════════════════
   MAIN LAYOUT
═══════════════════════════════════════════ */
.app-wrapper {
  display: flex;
  min-height: calc(100vh - 64px);
}

/* Sidebar Nav */
.sidebar {
  width: 220px;
  flex-shrink: 0;
  background: var(--bg-surface);
  border-right: 1px solid var(--border-subtle);
  padding: 20px 12px;
  position: sticky;
  top: 64px;
  height: calc(100vh - 64px);
  overflow-y: auto;
  overflow-x: hidden;
  transition: width 0.25s cubic-bezier(0.4,0,0.2,1), padding 0.25s cubic-bezier(0.4,0,0.2,1), opacity 0.2s ease;
}

.sidebar.collapsed {
  width: 0;
  padding-left: 0;
  padding-right: 0;
  border-right-color: transparent;
  opacity: 0;
  pointer-events: none;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.sidebar-toggle-btn {
  width: 38px;
  height: 38px;
  border-radius: var(--radius-sm);
  border: 1px solid var(--border-subtle);
  background: var(--bg-elevated);
  color: var(--txt-secondary);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: var(--transition);
  font-size: 0.95rem;
}

.sidebar-toggle-btn:hover {
  background: var(--bg-hover);
  color: var(--txt-primary);
  border-color: var(--border-medium);
}

@media (max-width: 768px) {
  .sidebar-toggle-btn { display: none; }
}

.sidebar-label {
  font-size: 0.65rem;
  font-weight: 700;
  letter-spacing: 1.2px;
  text-transform: uppercase;
  color: var(--txt-muted);
  padding: 0 8px;
  margin-bottom: 8px;
  margin-top: 16px;
}

.sidebar-label:first-child { margin-top: 0; }

.sidebar-item {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 10px 12px;
  border-radius: var(--radius-sm);
  cursor: pointer;
  transition: var(--transition);
  color: var(--txt-secondary);
  font-weight: 500;
  font-size: 0.875rem;
  border: none;
  background: none;
  width: 100%;
  text-align: left;
  position: relative;
}

.sidebar-item:hover {
  background: var(--bg-hover);
  color: var(--txt-primary);
}

.sidebar-item.active {
  background: var(--grad-brand-soft);
  color: #f472b6;
}

.sidebar-item.active::before {
  content: '';
  position: absolute;
  left: 0;
  top: 20%;
  height: 60%;
  width: 3px;
  background: var(--grad-brand);
  border-radius: 0 3px 3px 0;
}

.sidebar-item i {
  width: 18px;
  text-align: center;
  font-size: 0.95rem;
}

/* Main Content */
.main-content {
  flex: 1;
  padding: 28px 32px;
  min-width: 0;
}

/* ═══════════════════════════════════════════
   CARDS
═══════════════════════════════════════════ */
.card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: var(--radius-lg);
  box-shadow: var(--shadow-md);
  overflow: hidden;
}

.card-header {
  background: var(--bg-elevated);
  border-bottom: 1px solid var(--border-subtle);
  padding: 18px 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.card-header-title {
  display: flex;
  align-items: center;
  gap: 10px;
  font-weight: 700;
  font-size: 1rem;
  color: var(--txt-primary);
}

.card-header-title .icon-box {
  width: 32px;
  height: 32px;
  border-radius: var(--radius-sm);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 0.9rem;
}

.card-body { padding: 24px; }

/* Stat Mini Cards */
.stats-row {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
  gap: 16px;
  margin-bottom: 24px;
}

.stat-mini {
  background: var(--bg-elevated);
  border: 1px solid var(--border-subtle);
  border-radius: var(--radius-md);
  padding: 16px 20px;
  display: flex;
  flex-direction: column;
  gap: 4px;
  transition: var(--transition);
}

.stat-mini:hover {
  border-color: var(--border-medium);
  transform: translateY(-2px);
}

.stat-mini-val {
  font-size: 1.8rem;
  font-weight: 800;
  line-height: 1;
  letter-spacing: -1px;
}

.stat-mini-lbl {
  font-size: 0.72rem;
  font-weight: 600;
  letter-spacing: 0.5px;
  text-transform: uppercase;
  color: var(--txt-muted);
}

/* ═══════════════════════════════════════════
   TABS PANEL SWITCHING
═══════════════════════════════════════════ */
.tab-panel { display: none; }
.tab-panel.active { display: block; }

/* ═══════════════════════════════════════════
   BUTTONS
═══════════════════════════════════════════ */
.btn {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-family: inherit;
  font-weight: 600;
  font-size: 0.85rem;
  border-radius: var(--radius-sm);
  border: none;
  cursor: pointer;
  transition: var(--transition);
  padding: 9px 18px;
  line-height: 1;
  white-space: nowrap;
  text-decoration: none;
}

.btn:disabled { opacity: 0.5; cursor: not-allowed; }

.btn-brand {
  background: var(--grad-brand);
  color: white;
  box-shadow: 0 4px 16px rgba(236,0,140,0.32), 0 2px 10px rgba(37,99,235,0.28);
}
.btn-brand:hover { transform: translateY(-1px); box-shadow: 0 6px 22px rgba(236,0,140,0.48), 0 4px 14px rgba(37,99,235,0.35); color: white; }

.btn-green {
  background: linear-gradient(135deg, var(--clr-green), #059669);
  color: white;
  box-shadow: 0 4px 14px rgba(16,185,129,0.3);
}
.btn-green:hover { transform: translateY(-1px); box-shadow: 0 6px 20px rgba(16,185,129,0.45); }

.btn-ghost {
  background: var(--bg-glass);
  border: 1px solid var(--border-subtle);
  color: var(--txt-secondary);
}
.btn-ghost:hover { background: var(--bg-hover); color: var(--txt-primary); border-color: var(--border-medium); }

.btn-danger {
  background: rgba(239,68,68,0.15);
  border: 1px solid rgba(239,68,68,0.3);
  color: var(--clr-red);
}
.btn-danger:hover { background: rgba(239,68,68,0.25); }

.btn-sm { padding: 6px 12px; font-size: 0.78rem; }
.btn-xs { padding: 4px 10px; font-size: 0.72rem; border-radius: 6px; }

.btn-icon {
  width: 32px;
  height: 32px;
  padding: 0;
  border-radius: var(--radius-sm);
  justify-content: center;
}

/* ═══════════════════════════════════════════
   TABLE
═══════════════════════════════════════════ */
.data-table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0;
  font-size: 0.875rem;
}

.data-table thead th {
  background: var(--bg-elevated);
  color: var(--txt-muted);
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.8px;
  text-transform: uppercase;
  padding: 10px 16px;
  border-bottom: 1px solid var(--border-subtle);
  white-space: nowrap;
}

.data-table thead th:first-child { border-radius: var(--radius-sm) 0 0 0; }
.data-table thead th:last-child  { border-radius: 0 var(--radius-sm) 0 0; }

.data-table tbody tr {
  transition: var(--transition);
  border-bottom: 1px solid var(--border-subtle);
}

.data-table tbody tr:last-child { border-bottom: none; }

.data-table tbody tr:hover { background: var(--bg-hover); }

.data-table tbody td {
  padding: 14px 16px;
  color: var(--txt-primary);
  vertical-align: middle;
}

/* Row highlight for winner */
.row-winner { background: rgba(16,185,129,0.06) !important; }
.standing-row-clickable {
  cursor: pointer;
  transition: var(--transition);
}
.standing-row-clickable:hover {
  background: rgba(99,102,241,0.1) !important;
}

/* ═══════════════════════════════════════════
   BADGES & CHIPS
═══════════════════════════════════════════ */
.badge {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 3px 10px;
  border-radius: var(--radius-pill);
  font-size: 0.72rem;
  font-weight: 700;
  letter-spacing: 0.3px;
  line-height: 1.4;
}

.badge-available  { background: var(--clr-green-light); color: #065f46; }
.badge-in_use     { background: var(--clr-red-light); color: #991b1b; }
.badge-maintenance{ background: var(--clr-amber-light); color: #92400e; }
.badge-pending    { background: rgba(255,255,255,0.08); color: var(--txt-muted); }
.badge-completed  { background: rgba(16,185,129,0.15); color: var(--clr-green); }
.badge-in_progress{ background: rgba(99,102,241,0.15); color: var(--clr-brand-light); }
.badge-limit      { background: var(--clr-red-light); color: #991b1b; }

/* Bracket Avatar */
.b-avatar {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border-radius: var(--radius-sm);
  font-weight: 800;
  font-size: 0.85rem;
  flex-shrink: 0;
  background: rgba(99,102,241,0.2);
  color: var(--clr-brand-light);
  border: 1px solid rgba(99,102,241,0.3);
}
.ba-A { background: rgba(99,102,241,0.2);  color: var(--clr-brand-light); border: 1px solid rgba(99,102,241,0.3); }
.ba-B { background: rgba(16,185,129,0.2);  color: #34d399;                border: 1px solid rgba(16,185,129,0.3); }
.ba-C { background: rgba(245,158,11,0.2);  color: #fbbf24;                border: 1px solid rgba(245,158,11,0.3); }
.ba-D { background: rgba(239,68,68,0.2);   color: #f87171;                border: 1px solid rgba(239,68,68,0.3); }

/* ═══════════════════════════════════════════
   BRACKET FILTER PILLS
═══════════════════════════════════════════ */
.filter-pills {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  margin-bottom: 20px;
}

.filter-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  padding: 6px 14px;
  border-radius: var(--radius-pill);
  font-size: 0.8rem;
  font-weight: 600;
  cursor: pointer;
  border: 1px solid var(--border-subtle);
  background: var(--bg-elevated);
  color: var(--txt-secondary);
  transition: var(--transition);
  user-select: none;
}
.filter-pill:hover { border-color: var(--border-medium); color: var(--txt-primary); }
.filter-pill.pill-active-all  { background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.2); color: var(--txt-primary); }
.filter-pill.pill-active-A    { background: rgba(99,102,241,0.2);  border-color: rgba(99,102,241,0.4); color: var(--clr-brand-light); }
.filter-pill.pill-active-B    { background: rgba(16,185,129,0.2);  border-color: rgba(16,185,129,0.4); color: #34d399; }
.filter-pill.pill-active-C    { background: rgba(245,158,11,0.2);  border-color: rgba(245,158,11,0.4); color: #fbbf24; }
.filter-pill.pill-active-D    { background: rgba(239,68,68,0.2);   border-color: rgba(239,68,68,0.4);  color: #f87171; }
.filter-pill.pill-active-custom { background: rgba(236,0,140,0.2); border-color: rgba(236,0,140,0.4); color: var(--clr-pink-light); }

/* ═══════════════════════════════════════════
   COURT CARDS (grid layout)
═══════════════════════════════════════════ */
.courts-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
  gap: 22px;
}

.court-card {
  background: var(--bg-elevated);
  border: 1px solid var(--border-subtle);
  border-radius: var(--radius-lg);
  padding: 0;
  transition: var(--transition);
  position: relative;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

.court-card::before {
  content: '';
  position: absolute;
  top: 0; left: 0; right: 0;
  height: 4px;
  transition: var(--transition);
}
.court-card.c-available::before  { background: linear-gradient(90deg, var(--clr-green), #34d399); }
.court-card.c-in_use::before     { background: linear-gradient(90deg, var(--clr-red), #f87171); }
.court-card.c-maintenance::before{ background: linear-gradient(90deg, var(--clr-amber), #fbbf24); }

.court-card:hover {
  border-color: var(--border-medium);
  transform: translateY(-4px);
  box-shadow: 0 12px 40px rgba(0,0,0,0.5);
}

/* Court top bar */
.court-top {
  padding: 18px 22px 14px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}
.court-name {
  font-weight: 800;
  font-size: 1.05rem;
  display: flex;
  align-items: center;
  gap: 8px;
  letter-spacing: -0.3px;
}
.court-name-dot {
  width: 10px; height: 10px;
  border-radius: 50%;
  flex-shrink: 0;
}

/* Court bracket selector row */
.court-bracket-row {
  padding: 10px 18px;
  border-top: 1px solid var(--border-subtle);
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 0.78rem;
}
.court-bracket-label { color: var(--txt-muted); font-weight: 600; white-space: nowrap; }
.court-bracket-sel {
  flex: 1;
  background: var(--bg-surface) !important;
  border: 1px solid var(--border-subtle) !important;
  border-radius: 6px !important;
  color: var(--txt-primary) !important;
  font-size: 0.78rem !important;
  font-weight: 600 !important;
  padding: 5px 8px !important;
  cursor: pointer;
  transition: var(--transition);
}
.court-bracket-sel:focus { border-color: var(--clr-brand) !important; outline: none; box-shadow: 0 0 0 2px rgba(99,102,241,0.2) !important; }

/* Court match assign row */
.court-match-row {
  padding: 10px 18px;
  border-top: 1px solid var(--border-subtle);
  display: flex;
  align-items: center;
  gap: 8px;
}
.court-match-sel {
  flex: 1;
  background: var(--bg-surface) !important;
  border: 1px solid var(--border-subtle) !important;
  border-radius: 6px !important;
  color: var(--txt-primary) !important;
  font-size: 0.78rem !important;
  padding: 5px 8px !important;
  cursor: pointer;
  transition: var(--transition);
}

/* Court live players display */
.court-live {
  padding: 18px 22px;
  border-top: 1px solid rgba(239,68,68,0.2);
  background: rgba(239,68,68,0.05);
}
.court-live-header {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 0.7rem;
  font-weight: 700;
  letter-spacing: 0.8px;
  text-transform: uppercase;
  color: var(--clr-red);
  margin-bottom: 10px;
}
.court-live-header .live-dot {
  width: 7px; height: 7px;
  border-radius: 50%;
  background: var(--clr-red);
  animation: livePulse 1.2s ease-in-out infinite;
}
@keyframes livePulse {
  0%,100% { opacity: 1; transform: scale(1); }
  50%      { opacity: 0.4; transform: scale(0.7); }
}
.court-vs-display {
  display: flex;
  align-items: center;
  gap: 8px;
}
.court-vs-team {
  flex: 1;
  font-weight: 700;
  font-size: 0.95rem;
  line-height: 1.35;
}
.court-vs-sep {
  font-size: 0.7rem;
  font-weight: 800;
  color: var(--txt-muted);
  letter-spacing: 1px;
  flex-shrink: 0;
}
.court-team-pick-row {
  display: flex;
  gap: 8px;
  margin-top: 10px;
}
.court-team-pick-btn {
  flex: 1;
  padding: 8px 12px;
  border-radius: var(--radius-sm);
  font-size: 0.82rem;
  font-weight: 700;
  cursor: pointer;
  border: 1px solid var(--border-subtle);
  background: var(--bg-elevated);
  color: var(--txt-primary);
  transition: var(--transition);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 5px;
}
.court-team-pick-btn.team1 {
  border-color: rgba(99,102,241,0.35);
  background: rgba(99,102,241,0.12);
  color: var(--clr-brand-light);
}
.court-team-pick-btn.team1:hover {
  background: rgba(99,102,241,0.25);
  border-color: var(--clr-brand-light);
  transform: translateY(-1px);
}
.court-team-pick-btn.team2 {
  border-color: rgba(245,158,11,0.35);
  background: rgba(245,158,11,0.12);
  color: var(--clr-amber);
}
.court-team-pick-btn.team2:hover {
  background: rgba(245,158,11,0.25);
  border-color: var(--clr-amber);
  transform: translateY(-1px);
}

/* Court action bar */
.court-actions {
  padding: 12px 18px;
  border-top: 1px solid var(--border-subtle);
  display: flex;
  gap: 6px;
  margin-top: auto;
}

/* ═══════════════════════════════════════════
   MATCH CARD (vs display)
═══════════════════════════════════════════ */
.match-vs-row {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
}
.team-name-cell {
  flex: 1;
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.score-pill {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: var(--bg-elevated);
  border: 1px solid var(--border-subtle);
  border-radius: var(--radius-pill);
  padding: 4px 14px;
  font-weight: 800;
  font-size: 1.05rem;
  letter-spacing: 1px;
  color: var(--txt-primary);
  white-space: nowrap;
  font-variant-numeric: tabular-nums;
}
.score-pill .score-sep { color: var(--txt-muted); font-weight: 400; }
.score-pending { color: var(--txt-muted); font-size: 0.85rem; font-weight: 500; }

/* ═══════════════════════════════════════════
   STANDINGS LEADERBOARD
═══════════════════════════════════════════ */
.leaderboard-section { margin-bottom: 32px; }

.leaderboard-header {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 12px;
  padding: 12px 16px;
  background: var(--bg-elevated);
  border-radius: var(--radius-md);
  border: 1px solid var(--border-subtle);
}

.rank-cell {
  display: flex;
  align-items: center;
  justify-content: center;
  width: 28px;
  height: 28px;
  border-radius: 50%;
  font-weight: 800;
  font-size: 0.8rem;
  flex-shrink: 0;
}
.rank-1 { background: linear-gradient(135deg, #f59e0b, #d97706); color: white; }
.rank-2 { background: rgba(148,163,184,0.2); color: #94a3b8; border: 1px solid rgba(148,163,184,0.3); }
.rank-3 { background: rgba(180,120,70,0.2); color: #cd7f32; border: 1px solid rgba(180,120,70,0.3); }
.rank-n { background: var(--bg-glass); color: var(--txt-muted); border: 1px solid var(--border-subtle); }

.progress-track {
  height: 6px;
  background: var(--bg-elevated);
  border-radius: var(--radius-pill);
  overflow: hidden;
  flex: 1;
}
.progress-fill {
  height: 100%;
  border-radius: var(--radius-pill);
  background: linear-gradient(90deg, var(--clr-brand), var(--clr-brand-light));
  transition: width 0.6s cubic-bezier(0.4,0,0.2,1);
}

/* ═══════════════════════════════════════════
   MODALS
═══════════════════════════════════════════ */
.modal-backdrop { background: rgba(0,0,0,0.7); backdrop-filter: blur(4px); }

.modal-content {
  background: var(--bg-surface) !important;
  border: 1px solid var(--border-medium) !important;
  border-radius: var(--radius-xl) !important;
  box-shadow: var(--shadow-lg), 0 0 0 1px rgba(99,102,241,0.1) !important;
  overflow: hidden;
}

.modal-header {
  background: var(--bg-elevated) !important;
  border-bottom: 1px solid var(--border-subtle) !important;
  padding: 20px 24px !important;
}

.modal-title {
  font-weight: 700;
  color: var(--txt-primary) !important;
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 1rem;
}

.modal-title .modal-icon {
  width: 32px; height: 32px;
  border-radius: var(--radius-sm);
  display: flex; align-items: center; justify-content: center;
  font-size: 0.9rem;
}

.modal-body { padding: 24px !important; background: var(--bg-surface); }
.modal-footer { background: var(--bg-elevated) !important; border-top: 1px solid var(--border-subtle) !important; padding: 16px 24px !important; }

.btn-close { filter: invert(1) opacity(0.5); }
.btn-close:hover { filter: invert(1) opacity(0.8); }

/* Form controls */
.form-label { color: var(--txt-secondary); font-size: 0.8rem; font-weight: 600; letter-spacing: 0.3px; margin-bottom: 6px; text-transform: uppercase; }
.form-control, .form-select {
  background: var(--bg-elevated) !important;
  border: 1px solid var(--border-medium) !important;
  border-radius: var(--radius-sm) !important;
  color: var(--txt-primary) !important;
  font-family: inherit;
  font-size: 0.9rem !important;
  padding: 10px 14px !important;
  transition: var(--transition);
}
.form-control:focus, .form-select:focus {
  border-color: var(--clr-brand) !important;
  box-shadow: 0 0 0 3px rgba(99,102,241,0.2) !important;
  outline: none !important;
}
.form-control::placeholder { color: var(--txt-muted) !important; }
.form-select option { background: var(--bg-elevated); color: var(--txt-primary); }

/* Clean flex search bar (no icon overlap) */
.dkp-search-bar {
  display: flex;
  align-items: center;
  gap: 9px;
  min-width: 225px;
  flex: 0 1 280px;
  height: 36px;
  padding: 0 11px;
  background: var(--bg-elevated);
  border: 1px solid var(--border-medium);
  border-radius: var(--radius-sm);
  transition: var(--transition);
}
.dkp-search-bar:focus-within {
  border-color: var(--clr-brand);
  box-shadow: 0 0 0 3px rgba(236,0,140,0.18);
}
.dkp-search-bar .dkp-search-icon {
  color: var(--txt-muted);
  font-size: 0.78rem;
  flex-shrink: 0;
}
.dkp-search-bar input {
  flex: 1;
  min-width: 0;
  border: none !important;
  background: transparent !important;
  color: var(--txt-primary) !important;
  font-family: inherit;
  font-size: 0.82rem !important;
  padding: 0 !important;
  outline: none !important;
  box-shadow: none !important;
}
.dkp-search-bar input::placeholder { color: var(--txt-muted); }
.dkp-search-clear {
  display: none;
  align-items: center;
  justify-content: center;
  width: 20px;
  height: 20px;
  border-radius: 50%;
  background: rgba(255,255,255,0.08);
  border: none;
  color: var(--txt-muted);
  cursor: pointer;
  font-size: 0.68rem;
  flex-shrink: 0;
  padding: 0;
}
.dkp-search-clear:hover { background: rgba(236,0,140,0.25); color: #fff; }
.dkp-search-bar input:not(:placeholder-shown) + .dkp-search-clear { display: inline-flex; }

/* Generate Round Robin bracket picker buttons */
.bracket-pick-btn {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 14px;
  border-radius: var(--radius-md);
  border: 1.5px solid var(--border-subtle);
  background: var(--bg-elevated);
  cursor: pointer;
  transition: var(--transition);
  font-weight: 700;
  color: var(--txt-secondary);
}
.bracket-pick-btn:hover {
  border-color: var(--border-medium);
  color: var(--txt-primary);
}
.bracket-pick-btn.selected {
  background: linear-gradient(135deg, rgba(37,99,235,0.22), rgba(236,0,140,0.22));
  border-color: var(--clr-brand-light);
  color: var(--txt-primary);
  box-shadow: 0 0 18px rgba(236,0,140,0.18);
}

/* Score input special style */
.score-input-wrap {
  display: flex;
  align-items: center;
  gap: 12px;
}
.score-team-side {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 8px;
  align-items: center;
}
.score-team-label {
  font-size: 0.75rem;
  font-weight: 700;
  letter-spacing: 0.5px;
  text-transform: uppercase;
  text-align: center;
  max-width: 120px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.score-num-input {
  width: 100% !important;
  font-size: 2.5rem !important;
  font-weight: 800 !important;
  text-align: center !important;
  letter-spacing: -1px !important;
  padding: 16px 8px !important;
  border-radius: var(--radius-md) !important;
}
/* Record result picker UI */
.rr-stack { display: flex; flex-direction: column; gap: 10px; }
.rr-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 12px 14px;
  border-radius: var(--radius-md);
  background: var(--bg-elevated);
  border: 1px solid var(--border-subtle);
}
.rr-row.is-win {
  border-color: rgba(16,185,129,0.4);
  background: rgba(16,185,129,0.08);
}
.rr-row-left {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
}
.rr-badge {
  font-size: 0.68rem;
  font-weight: 800;
  letter-spacing: 0.5px;
  padding: 3px 8px;
  border-radius: 6px;
  text-transform: uppercase;
  flex-shrink: 0;
}
.rr-badge-win { background: rgba(16,185,129,0.22); color: var(--clr-green); }
.rr-badge-lose { background: rgba(148,163,184,0.18); color: var(--txt-muted); }
.rr-team-name {
  font-weight: 700;
  font-size: 0.95rem;
  color: var(--txt-primary);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.rr-score-val {
  font-size: 1.35rem;
  font-weight: 800;
  color: var(--txt-primary);
  flex-shrink: 0;
  min-width: 28px;
  text-align: right;
}
.rr-change-btn {
  width: 100%;
  padding: 10px 14px;
  border-radius: var(--radius-md);
  background: transparent;
  border: 1px solid var(--border-subtle);
  color: var(--txt-primary);
  font-weight: 700;
  font-size: 0.85rem;
  cursor: pointer;
  transition: var(--transition);
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}
.rr-change-btn:hover {
  background: var(--bg-elevated);
  border-color: var(--clr-brand-light);
}
.rr-section-label {
  font-size: 0.75rem;
  font-weight: 700;
  color: var(--txt-muted);
  margin-top: 14px;
  margin-bottom: 8px;
  text-transform: uppercase;
  letter-spacing: 0.6px;
}
.rr-game-to-row {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px;
}
.rr-game-to-btn {
  padding: 9px 12px;
  border-radius: var(--radius-md);
  border: 1px solid var(--border-subtle);
  background: var(--bg-elevated);
  color: var(--txt-primary);
  font-weight: 700;
  font-size: 0.9rem;
  cursor: pointer;
  transition: var(--transition);
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
}
.rr-game-to-btn.active {
  background: var(--clr-green);
  border-color: var(--clr-green);
  color: #fff;
}
.rr-lose-grid {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 8px;
}
.rr-lose-btn {
  padding: 11px 6px;
  border-radius: var(--radius-md);
  border: 1px solid var(--border-subtle);
  background: var(--bg-elevated);
  color: var(--txt-primary);
  font-weight: 800;
  font-size: 1rem;
  cursor: pointer;
  transition: var(--transition);
}
.rr-lose-btn:hover {
  border-color: var(--clr-brand-light);
  background: rgba(99,102,241,0.15);
}
.rr-lose-btn.active {
  background: var(--grad-brand);
  border-color: transparent;
  color: #fff;
  box-shadow: 0 4px 12px rgba(99,102,241,0.35);
}
.vs-divider {
  font-size: 1.1rem;
  font-weight: 800;
  color: var(--txt-muted);
  letter-spacing: 1px;
}

/* ═══════════════════════════════════════════
   EMPTY STATE
═══════════════════════════════════════════ */
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 60px 20px;
  gap: 12px;
  color: var(--txt-muted);
}
.empty-state .empty-icon {
  width: 64px; height: 64px;
  border-radius: var(--radius-lg);
  background: var(--bg-elevated);
  border: 1px solid var(--border-subtle);
  display: flex; align-items: center; justify-content: center;
  font-size: 1.6rem;
  color: var(--txt-muted);
  margin-bottom: 4px;
}
.empty-state p { font-size: 0.9rem; margin: 0; }

/* ═══════════════════════════════════════════
   TOAST NOTIFICATION
═══════════════════════════════════════════ */
#toast-container {
  position: fixed;
  bottom: 24px;
  right: 24px;
  z-index: 9999;
  display: flex;
  flex-direction: column;
  gap: 10px;
  align-items: flex-end;
}
.toast-msg {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 14px 20px;
  border-radius: var(--radius-md);
  font-size: 0.875rem;
  font-weight: 500;
  color: white;
  box-shadow: var(--shadow-lg);
  animation: slideInRight 0.3s cubic-bezier(0.4,0,0.2,1);
  max-width: 320px;
}
.toast-msg.t-success { background: linear-gradient(135deg, #059669, #10b981); }
.toast-msg.t-error   { background: linear-gradient(135deg, #dc2626, #ef4444); }
.toast-msg.t-info    { background: linear-gradient(135deg, var(--clr-brand-dark), var(--clr-brand)); }
.toast-msg.hiding    { animation: slideOutRight 0.3s forwards; }

@keyframes slideInRight {
  from { transform: translateX(100%); opacity: 0; }
  to   { transform: translateX(0);    opacity: 1; }
}
@keyframes slideOutRight {
  from { transform: translateX(0);    opacity: 1; }
  to   { transform: translateX(100%); opacity: 0; }
}

/* ═══════════════════════════════════════════
   CONFIRM DIALOG
═══════════════════════════════════════════ */
#confirm-overlay {
  position: fixed; inset: 0;
  background: rgba(0,0,0,0.65);
  backdrop-filter: blur(4px);
  z-index: 9000;
  display: none;
  align-items: center;
  justify-content: center;
}
#confirm-overlay.open { display: flex; }
#confirm-box {
  background: var(--bg-surface);
  border: 1px solid var(--border-medium);
  border-radius: var(--radius-xl);
  padding: 28px 32px;
  max-width: 380px;
  width: 90%;
  box-shadow: var(--shadow-lg);
  animation: fadeScaleIn 0.2s cubic-bezier(0.4,0,0.2,1);
}
@keyframes fadeScaleIn {
  from { transform: scale(0.9); opacity: 0; }
  to   { transform: scale(1);   opacity: 1; }
}
#confirm-title { font-weight: 700; font-size: 1rem; margin-bottom: 8px; }
#confirm-body  { color: var(--txt-secondary); font-size: 0.875rem; margin-bottom: 20px; line-height: 1.6; }

/* ═══════════════════════════════════════════
   LOADING SPINNER (DKP NEON)
═══════════════════════════════════════════ */
.spinner {
  width: 34px; height: 34px;
  border-radius: 50%;
  border: 3px solid rgba(244,114,182,0.16);
  border-top-color: #ec008c;
  border-right-color: #60a5fa;
  box-shadow: 0 0 18px rgba(236,0,140,0.28);
  animation: spin 0.72s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

.loading-state {
  display: flex; flex-direction: column; align-items: center;
  justify-content: center; padding: 48px 20px; gap: 14px;
  color: var(--txt-secondary);
  font-size: 0.84rem;
  font-weight: 700;
  letter-spacing: 0.4px;
}

/* ═══════════════════════════════════════════
   PAGE HEADER
═══════════════════════════════════════════ */
.page-header {
  margin-bottom: 24px;
}
.page-title {
  font-size: 1.5rem;
  font-weight: 800;
  letter-spacing: -0.5px;
  margin: 0 0 4px;
}
.page-desc { color: var(--txt-muted); font-size: 0.875rem; }

/* ═══════════════════════════════════════════
   HISTORY TIMELINE
═══════════════════════════════════════════ */
.history-match {
  background: var(--bg-elevated);
  border: 1px solid var(--border-subtle);
  border-radius: var(--radius-md);
  padding: 16px 20px;
  margin-bottom: 10px;
  display: flex;
  align-items: center;
  gap: 16px;
  transition: var(--transition);
}
.history-match:hover { border-color: var(--border-medium); transform: translateX(4px); }
.history-score-block {
  display: flex;
  align-items: center;
  gap: 10px;
  flex: 1;
}
.h-team { flex: 1; min-width: 0; }
.h-team-name { font-weight: 600; font-size: 0.9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.h-team-name.winner { color: var(--clr-green); }
.h-score-box {
  display: flex;
  flex-direction: column;
  align-items: center;
  min-width: 70px;
}
.h-score {
  font-size: 1.5rem;
  font-weight: 900;
  letter-spacing: -1px;
  line-height: 1;
  font-variant-numeric: tabular-nums;
}
.h-score-sep { color: var(--txt-muted); font-size: 0.7rem; }
.h-meta { display: flex; flex-direction: column; align-items: flex-end; gap: 4px; flex-shrink: 0; }

/* ═══════════════════════════════════════════
   SCROLLBAR
═══════════════════════════════════════════ */
::-webkit-scrollbar { width: 6px; height: 6px; }
::-webkit-scrollbar-track { background: transparent; }
::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 3px; }
::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.2); }

/* ═══════════════════════════════════════════
   RESPONSIVE
═══════════════════════════════════════════ */
@media (max-width: 768px) {
  .site-header { padding: 0 12px; }
  .site-header-inner {
    height: auto;
    min-height: 58px;
    flex-wrap: wrap;
    padding: 8px 0;
    gap: 8px;
  }
  .brand-logo-wrap { width: 36px; height: 36px; }
  .brand-title { font-size: 0.9rem; }
  .brand-sub { font-size: 0.6rem; }
  .header-time {
    width: 100%;
    justify-content: flex-start;
    flex-wrap: wrap;
    gap: 6px !important;
  }
  .header-time .btn-sm {
    padding: 5px 10px;
    font-size: 0.72rem;
  }
  #headerCategorySelect { display: none; }
  .sidebar { display: none; }
  .main-content { padding: 12px; }
  .mobile-nav {
    display: flex !important;
    overflow-x: auto;
    gap: 8px;
    padding: 10px 12px;
    background: var(--bg-surface);
    border-bottom: 1px solid var(--border-subtle);
    scrollbar-width: none;
    position: sticky;
    top: 0;
    z-index: 900;
  }
  .mobile-nav::-webkit-scrollbar { display: none; }
  .mobile-nav-btn {
    display: flex; align-items: center; gap: 6px;
    white-space: nowrap; flex-shrink: 0;
    padding: 7px 13px;
    border-radius: var(--radius-pill);
    font-size: 0.76rem; font-weight: 600;
    cursor: pointer; border: 1px solid var(--border-subtle);
    background: var(--bg-elevated); color: var(--txt-secondary);
    transition: var(--transition);
  }
  .mobile-nav-btn.active {
    background: var(--grad-brand);
    border-color: transparent;
    color: #fff;
    box-shadow: 0 2px 10px rgba(236,0,140,0.3);
  }
  .courts-grid { grid-template-columns: 1fr; }
  .stats-row { gap: 10px; }
  .stat-mini { padding: 12px; }
  .stat-mini-val { font-size: 1.4rem; }
  .card-body { padding: 14px; overflow-x: auto; }
  .history-match { flex-direction: column; align-items: stretch; gap: 10px; padding: 14px; }
  .h-meta { flex-direction: row; justify-content: space-between; }
  .page-title { font-size: 1.25rem; }
  .playoff-bracket { grid-template-columns: 1fr !important; }
}
.mobile-nav { display: none; }

/* Utility */
.fw-800 { font-weight: 800; }
.text-green  { color: var(--clr-green) !important; }
.text-red    { color: var(--clr-red) !important; }
.text-amber  { color: var(--clr-amber) !important; }
.text-muted  { color: var(--txt-muted) !important; }
.text-brand  { color: var(--clr-brand-light) !important; }
.text-right  { text-align: right; }
.gap-8 { gap: 8px; }
.flex-center { display: flex; align-items: center; gap: 8px; }

/* Select override for filter */
.filter-select {
  background: var(--bg-elevated) !important;
  border: 1px solid var(--border-subtle) !important;
  border-radius: var(--radius-sm) !important;
  color: var(--txt-primary) !important;
  font-family: inherit;
  font-size: 0.82rem;
  font-weight: 600;
  padding: 7px 12px !important;
  cursor: pointer;
}
.filter-select:focus {
  border-color: var(--clr-brand) !important;
  box-shadow: 0 0 0 3px rgba(99,102,241,0.2) !important;
  outline: none !important;
}

/* ═══════════════════════════════════════════
   PLAYOFFS (QUARTERFINALS, SEMIFINALS, FINALS)
═══════════════════════════════════════════ */
.qualifiers-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 14px;
  margin-bottom: 24px;
}

.qualifier-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: var(--radius-md);
  padding: 14px 16px;
}

.qualifier-card-head {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 700;
  font-size: 0.85rem;
  margin-bottom: 10px;
  padding-bottom: 8px;
  border-bottom: 1px solid var(--border-subtle);
}

.qualifier-slot {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 6px 8px;
  border-radius: 6px;
  background: var(--bg-elevated);
  margin-bottom: 6px;
  font-size: 0.8rem;
}
.qualifier-slot:last-child { margin-bottom: 0; }

.seed-tag {
  font-size: 0.68rem;
  font-weight: 800;
  padding: 2px 7px;
  border-radius: 5px;
  background: var(--grad-brand-soft);
  color: var(--clr-pink-light);
  border: 1px solid rgba(244,114,182,0.3);
  flex-shrink: 0;
}

.playoff-bracket {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 20px;
  align-items: start;
}

@media (max-width: 1024px) {
  .playoff-bracket { grid-template-columns: 1fr; }
}

.playoff-col-title {
  font-size: 0.78rem;
  font-weight: 800;
  letter-spacing: 1px;
  text-transform: uppercase;
  color: var(--clr-pink-light);
  padding: 10px 14px;
  background: var(--bg-elevated);
  border: 1px solid var(--border-subtle);
  border-radius: var(--radius-sm);
  margin-bottom: 14px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.playoff-match-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: var(--radius-md);
  margin-bottom: 14px;
  overflow: hidden;
  transition: var(--transition);
}

.playoff-match-card:hover {
  border-color: var(--border-medium);
  transform: translateY(-2px);
  box-shadow: var(--shadow-md);
}

.playoff-match-card.finals-card {
  border: 1px solid rgba(236,0,140,0.45);
  box-shadow: 0 0 24px rgba(236,0,140,0.16), 0 0 14px rgba(37,99,235,0.14);
}

.pm-head {
  padding: 8px 14px;
  background: var(--bg-elevated);
  border-bottom: 1px solid var(--border-subtle);
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 0.72rem;
  font-weight: 700;
  color: var(--txt-muted);
  text-transform: uppercase;
}

.pm-team {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  padding: 10px 14px;
  border-bottom: 1px solid var(--border-subtle);
  font-size: 0.85rem;
}

.pm-team.is-winner {
  background: rgba(16,185,129,0.08);
  color: var(--clr-green);
  font-weight: 700;
}

.pm-team-left {
  display: flex;
  align-items: center;
  gap: 8px;
  min-width: 0;
  overflow: hidden;
}

.pm-team-name {
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.pm-score {
  font-weight: 800;
  font-size: 1rem;
  min-width: 24px;
  text-align: right;
  font-variant-numeric: tabular-nums;
}

.pm-foot {
  padding: 8px 14px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  background: rgba(0,0,0,0.12);
}

.champion-banner {
  background: var(--grad-brand);
  border-radius: var(--radius-lg);
  padding: 20px 24px;
  margin-bottom: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 16px;
  text-align: center;
  box-shadow: 0 8px 32px rgba(236,0,140,0.35), 0 4px 20px rgba(37,99,235,0.3);
}

.podium-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 16px;
  margin-bottom: 24px;
}

@media (max-width: 768px) {
  .podium-grid { grid-template-columns: 1fr; }
}

.podium-card {
  background: var(--bg-surface);
  border-radius: var(--radius-lg);
  padding: 20px 18px;
  text-align: center;
  border: 1px solid var(--border-subtle);
  position: relative;
  overflow: hidden;
  transition: var(--transition);
}

.podium-card:hover {
  transform: translateY(-3px);
  box-shadow: var(--shadow-lg);
}

.podium-card.podium-gold {
  background: linear-gradient(160deg, rgba(250,204,21,0.16), rgba(236,0,140,0.14), var(--bg-surface));
  border: 1px solid rgba(250,204,21,0.5);
  box-shadow: 0 0 28px rgba(250,204,21,0.18);
}

.podium-card.podium-silver {
  background: linear-gradient(160deg, rgba(203,213,225,0.14), rgba(37,99,235,0.12), var(--bg-surface));
  border: 1px solid rgba(203,213,225,0.4);
}

.podium-card.podium-bronze {
  background: linear-gradient(160deg, rgba(217,119,6,0.16), rgba(180,83,9,0.1), var(--bg-surface));
  border: 1px solid rgba(217,119,6,0.45);
}

.podium-medal {
  font-size: 2rem;
  margin-bottom: 8px;
  line-height: 1;
}

.podium-place {
  font-size: 0.72rem;
  font-weight: 800;
  letter-spacing: 1.4px;
  text-transform: uppercase;
  margin-bottom: 6px;
}

.podium-gold .podium-place   { color: #fde047; }
.podium-silver .podium-place { color: #cbd5e1; }
.podium-bronze .podium-place { color: #f59e0b; }

.podium-team {
  font-size: 1.15rem;
  font-weight: 800;
  color: var(--txt-primary);
  word-break: break-word;
}
</style>
</head>
<body>
<?php $dkpLoaderMsg = 'Loading Tournament Dashboard…'; include __DIR__ . '/config/loader.php'; ?>

<!-- ═══ HEADER ═══ -->
<header class="site-header">
  <div class="site-header-inner">
    <div class="header-left">
      <button class="sidebar-toggle-btn" id="sidebarToggleBtn" onclick="toggleSidebar()" title="Hide Sidebar" aria-label="Toggle Sidebar">
        <i class="fas fa-bars"></i>
      </button>
      <a class="brand" href="#">
        <div class="brand-logo-wrap">
          <img src="assets/logo.jpg" alt="Dinking Problems Logo" class="brand-logo-img">
        </div>
        <div class="brand-text">
          <span class="brand-title">DINKING PROBLEMS</span>
          <span class="brand-sub">Pickleball Tournament</span>
        </div>
      </a>
    </div>
    <div class="header-time" style="gap:10px;">
      <select id="headerCategorySelect" class="filter-select" onchange="switchCategory(this.value)" title="Select Tournament Category"
        style="background:var(--bg-elevated) !important;border:1px solid rgba(244,114,182,0.4) !important;border-radius:999px !important;padding:6px 14px !important;font-size:0.78rem;font-weight:700;color:var(--txt-primary) !important;">
        <option value="mens_doubles">Men's Doubles</option>
        <option value="womens_doubles">Women's Doubles</option>
        <option value="mixed_doubles">Mixed Doubles</option>
      </select>
      <button id="endTournamentBtn" class="btn btn-danger btn-sm" onclick="endCategoryTournament()" title="End tournament for this category and display final winners & records">
        <i class="fas fa-flag-checkered"></i> End Tournament
      </button>
      <button id="viewSummaryBtn" class="btn btn-brand btn-sm" style="display:none;" onclick="openFinalSummaryModal()" title="View Official Final Summary & Records">
        <i class="fas fa-trophy"></i> Final Results
      </button>
      <button id="clearCategoryBtn" class="btn btn-ghost btn-sm" onclick="clearCategoryTournament()" title="Clear all teams, matches, and playoffs for this category">
        <i class="fas fa-broom"></i> Clear Category
      </button>
      <span style="display:inline-flex;align-items:center;gap:6px;">
        <i class="far fa-clock"></i>
        <span id="live-clock"></span>
      </span>
      <button class="btn btn-ghost btn-sm" onclick="logoutUser()" title="Signed in as <?= $loggedInName ?> — Click to Sign Out">
        <i class="fas fa-right-from-bracket"></i> <?= $loggedInName ?>
      </button>
    </div>
  </div>
</header>

<!-- Mobile Nav -->
<div class="mobile-nav" id="mobileNav">
  <select id="mobileCategorySelect" class="filter-select" style="flex-shrink:0;font-size:0.75rem;padding:5px 10px !important;" onchange="switchCategory(this.value)">
    <option value="mens_doubles">Men's Doubles</option>
    <option value="womens_doubles">Women's Doubles</option>
    <option value="mixed_doubles">Mixed Doubles</option>
  </select>
  <button class="mobile-nav-btn active" onclick="switchTab('courts',this)"><i class="fas fa-th-large"></i> Courts</button>
  <button class="mobile-nav-btn" onclick="switchTab('teams',this)"><i class="fas fa-users"></i> Teams</button>
  <button class="mobile-nav-btn" onclick="switchTab('matches',this)"><i class="fas fa-gamepad"></i> Matches</button>
  <!-- Open Play hidden for now (open-play.php kept intact):
  <a class="mobile-nav-btn" href="open-play.php" style="text-decoration:none;"><i class="fas fa-table-tennis-paddle-ball"></i> Open Play</a>
  -->
  <button class="mobile-nav-btn" onclick="switchTab('history',this)"><i class="fas fa-history"></i> History</button>
  <button class="mobile-nav-btn" onclick="switchTab('standings',this)"><i class="fas fa-trophy"></i> Standings</button>
  <button class="mobile-nav-btn" onclick="switchTab('playoffs',this)"><i class="fas fa-sitemap"></i> Playoffs</button>
  <button class="mobile-nav-btn" onclick="switchTab('recent',this)"><i class="fas fa-box-archive"></i> Recent Games</button>
  <?php if ($isAdmin): ?>
  <button class="mobile-nav-btn" onclick="switchTab('admin',this)"><i class="fas fa-shield-halved"></i> Admin</button>
  <?php endif; ?>
</div>

<!-- ═══ APP WRAPPER ═══ -->
<div class="app-wrapper">

  <!-- Sidebar -->
  <aside class="sidebar">
    <div class="sidebar-label">Navigation</div>
    <button class="sidebar-item active" id="nav-courts" onclick="switchTab('courts',this)">
      <i class="fas fa-th-large"></i> Courts
    </button>
    <button class="sidebar-item" id="nav-teams" onclick="switchTab('teams',this)">
      <i class="fas fa-users"></i> Teams &amp; Brackets
    </button>
    <button class="sidebar-item" id="nav-matches" onclick="switchTab('matches',this)">
      <i class="fas fa-gamepad"></i> Matches
    </button>
    <!-- Open Play hidden for now (open-play.php kept intact):
    <a class="sidebar-item" id="nav-openplay" href="open-play.php" style="text-decoration:none;">
      <i class="fas fa-table-tennis-paddle-ball"></i> Open Play
    </a>
    -->
    <div class="sidebar-label">Records</div>
    <button class="sidebar-item" id="nav-history" onclick="switchTab('history',this)">
      <i class="fas fa-clock-rotate-left"></i> Match History
    </button>
    <button class="sidebar-item" id="nav-standings" onclick="switchTab('standings',this)">
      <i class="fas fa-trophy"></i> Standings
    </button>
    <button class="sidebar-item" id="nav-recent" onclick="switchTab('recent',this)">
      <i class="fas fa-box-archive"></i> Recent Games
    </button>
    <div class="sidebar-label">Knockout</div>
    <button class="sidebar-item" id="nav-playoffs" onclick="switchTab('playoffs',this)">
      <i class="fas fa-sitemap"></i> Quarters &amp; Finals
    </button>
    <?php if ($isAdmin): ?>
    <div class="sidebar-label">Administration</div>
    <button class="sidebar-item" id="nav-admin" onclick="switchTab('admin',this)">
      <i class="fas fa-shield-halved"></i> Admin Panel
    </button>
    <?php endif; ?>
  </aside>

  <!-- Main Content -->
  <main class="main-content">

    <!-- ═══ COURTS TAB ═══ -->
    <div class="tab-panel active" id="tab-courts">
      <div class="page-header d-flex align-items-start justify-content-between flex-wrap gap-3">
        <div>
          <h1 class="page-title">Courts</h1>
          <p class="page-desc">Manage pickleball courts and their availability</p>
        </div>
        <button class="btn btn-brand" onclick="openModal('addCourtModal')">
          <i class="fas fa-plus"></i> Add Court
        </button>
      </div>
      <div id="courtsStatsRow" class="stats-row" style="grid-template-columns:repeat(3,1fr);"></div>
      <div id="courtsGrid" class="courts-grid"></div>

      <!-- Teams & Players Roster (with live Playing indicator & Proceed to Court) -->
      <div class="mt-4" id="courtsTeamsSection">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
          <div style="font-size:0.82rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--clr-pink-light);display:flex;align-items:center;gap:8px;">
            <i class="fas fa-users"></i>
            <span>Teams &amp; Players</span>
            <span id="courtsTeamsCount" class="badge badge-in_progress">0</span>
            <span id="courtsPlayingBadge" class="badge badge-available" style="display:none;"><i class="fas fa-circle" style="font-size:0.5rem;margin-right:4px;"></i><span id="courtsPlayingCount">0</span> Playing</span>
          </div>
          <span style="font-size:0.74rem;color:var(--txt-muted);">Click <strong>▶ Court</strong> to send any pair directly to an available court</span>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
          <div class="filter-pills" id="courtTeamsFilterPills" style="margin-bottom:0;"></div>
          <div class="dkp-search-bar">
            <i class="fas fa-search dkp-search-icon"></i>
            <input type="text" id="courtTeamsSearchInput" placeholder="Search player or bracket..." oninput="renderCourtsTeamsRoster(allTeams || [], window.playingTeamCourtMap || {})" autocomplete="off">
            <button type="button" class="dkp-search-clear" onclick="document.getElementById('courtTeamsSearchInput').value=''; renderCourtsTeamsRoster(allTeams || [], window.playingTeamCourtMap || {});" title="Clear search"><i class="fas fa-times"></i></button>
          </div>
        </div>
        <div class="card">
          <div class="card-body" style="padding:0;overflow-x:auto;" id="courtsTeamsTableContainer"></div>
        </div>
      </div>
    </div>

    <!-- ═══ TEAMS TAB ═══ -->
    <div class="tab-panel" id="tab-teams">
      <div class="page-header d-flex align-items-start justify-content-between flex-wrap gap-3">
        <div>
          <h1 class="page-title">Teams &amp; Brackets</h1>
          <p class="page-desc">Manage fixed pairs per category and bracket</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
          <button class="btn btn-ghost btn-sm" onclick="openGameLimitModal()" title="Configure maximum games per team before starting">
            <i class="fas fa-sliders"></i> Game Limit
          </button>
          <button class="btn btn-ghost btn-sm" onclick="openAddBracketModal()" title="Add a new bracket">
            <i class="fas fa-folder-plus"></i> Add Bracket
          </button>
          <button class="btn btn-brand" onclick="openModal('addTeamModal')">
            <i class="fas fa-user-plus"></i> Add Team
          </button>
        </div>
      </div>
      <!-- Clean Category Switcher for Teams & Brackets -->
      <div class="filter-pills" id="teamsCategoryPills" style="margin-bottom:14px;">
        <div class="filter-pill cat-pill pill-active-all" id="catpill-mens_doubles" onclick="switchCategory('mens_doubles')"><i class="fas fa-mars"></i> Men's Doubles</div>
        <div class="filter-pill cat-pill" id="catpill-womens_doubles" onclick="switchCategory('womens_doubles')"><i class="fas fa-venus"></i> Women's Doubles</div>
        <div class="filter-pill cat-pill" id="catpill-mixed_doubles" onclick="switchCategory('mixed_doubles')"><i class="fas fa-venus-mars"></i> Mixed Doubles</div>
      </div>

      <!-- Player Check-In Table (Pending Check-In) -->
      <div class="mb-4" id="checkInSection">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
          <div style="font-size:0.8rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--txt-muted);display:flex;align-items:center;gap:8px;">
            <i class="fas fa-clipboard-check" style="color:var(--clr-green);"></i>
            <span>Player Check-In</span>
            <span id="checkInCountBadge" class="badge badge-pending">0</span>
          </div>
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <div class="dkp-search-bar">
              <i class="fas fa-search dkp-search-icon"></i>
              <input type="text" id="checkInSearchInput" placeholder="Search check-in player..." oninput="renderCheckInTeams(pendingCheckInTeams)" autocomplete="off">
              <button type="button" class="dkp-search-clear" onclick="document.getElementById('checkInSearchInput').value=''; renderCheckInTeams(pendingCheckInTeams);" title="Clear search"><i class="fas fa-times"></i></button>
            </div>
            <button class="btn btn-green btn-xs" id="checkInAllBtn" onclick="checkInAllTeams()" style="display:none;">
              <i class="fas fa-check-double"></i> Check In All
            </button>
          </div>
        </div>
        <div class="card"><div class="card-body" style="padding:0;" id="checkInTableContainer"></div></div>
      </div>

      <!-- Active / Checked-In Teams Section -->
      <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
        <div style="font-size:0.8rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--txt-muted);display:flex;align-items:center;gap:8px;">
          <i class="fas fa-users" style="color:var(--clr-brand-light);"></i>
          <span>Active Teams (Checked-In)</span>
          <span id="activeTeamsCountBadge" class="badge badge-in_progress">0</span>
        </div>
        <span style="font-size:0.75rem;color:var(--txt-muted);">Checked-in pairs ready for round-robin matches</span>
      </div>
      <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;margin-bottom:10px;">
        <div class="filter-pills" id="teamFilterPills" style="margin-bottom:0;">
          <div class="filter-pill pill-active-all" onclick="filterTeamsByBracket('all',this)">All Teams</div>
          <div class="filter-pill" data-pkey="A" onclick="filterTeamsByBracket(1,this)"><span class="b-avatar ba-A" style="width:18px;height:18px;font-size:0.65rem;">A</span>Bracket A</div>
          <div class="filter-pill" data-pkey="B" onclick="filterTeamsByBracket(2,this)"><span class="b-avatar ba-B" style="width:18px;height:18px;font-size:0.65rem;">B</span>Bracket B</div>
          <div class="filter-pill" data-pkey="C" onclick="filterTeamsByBracket(3,this)"><span class="b-avatar ba-C" style="width:18px;height:18px;font-size:0.65rem;">C</span>Bracket C</div>
          <div class="filter-pill" data-pkey="D" onclick="filterTeamsByBracket(4,this)"><span class="b-avatar ba-D" style="width:18px;height:18px;font-size:0.65rem;">D</span>Bracket D</div>
        </div>
        <div class="dkp-search-bar">
          <i class="fas fa-search dkp-search-icon"></i>
          <input type="text" id="activeTeamsSearchInput" placeholder="Search active player..." oninput="applyActiveTeamsFilter()" autocomplete="off">
          <button type="button" class="dkp-search-clear" onclick="document.getElementById('activeTeamsSearchInput').value=''; applyActiveTeamsFilter();" title="Clear search"><i class="fas fa-times"></i></button>
        </div>
      </div>
      <div class="card"><div class="card-body" style="padding:0;" id="teamsTableContainer"></div></div>

      <!-- Checked-Out Players Section -->
      <div class="mt-4" id="checkedOutSection">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
          <div style="font-size:0.8rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--txt-muted);display:flex;align-items:center;gap:8px;">
            <i class="fas fa-user-clock text-amber"></i>
            <span>Checked-Out Players</span>
            <span id="checkedOutCountBadge" class="badge badge-pending">0</span>
          </div>
          <span style="font-size:0.75rem;color:var(--txt-muted);">Restore any checked-out pair back to their bracket anytime</span>
        </div>
        <div class="card"><div class="card-body" style="padding:0;" id="checkedOutTableContainer"></div></div>
      </div>
    </div>

    <!-- ═══ MATCHES TAB ═══ -->
    <div class="tab-panel" id="tab-matches">
      <div class="page-header d-flex align-items-start justify-content-between flex-wrap gap-3">
        <div>
          <h1 class="page-title">Matches</h1>
          <p class="page-desc">Round-robin schedule &amp; score recording</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
          <select id="matchBracketFilter" class="filter-select" onchange="loadMatches()">
            <option value="">All Brackets</option>
            <option value="1">Bracket A</option>
            <option value="2">Bracket B</option>
            <option value="3">Bracket C</option>
            <option value="4">Bracket D</option>
          </select>
          <button class="btn btn-ghost btn-sm" onclick="openGameLimitModal()" title="Set maximum games per team">
            <i class="fas fa-sliders"></i> Game Limit
          </button>
          <button class="btn btn-green" onclick="openModal('generateModal')">
            <i class="fas fa-wand-magic-sparkles"></i> Generate Round Robin
          </button>
        </div>
      </div>
      <div class="filter-pills" id="matchBracketPills"></div>
      <div class="card"><div class="card-body" style="padding:0;" id="matchesTableContainer"></div></div>
    </div>

    <!-- ═══ OPEN PLAY TAB ═══ -->
    <div class="tab-panel" id="tab-openplay">
      <div class="page-header d-flex align-items-start justify-content-between flex-wrap gap-3">
        <div>
          <h1 class="page-title">Open Play</h1>
          <p class="page-desc">Drop-in paddle stacking &amp; fair court rotation</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
          <button class="btn btn-ghost btn-sm" onclick="clearOpenPlaySession()" title="Clear all Open Play players and games">
            <i class="fas fa-broom"></i> Clear Session
          </button>
          <button class="btn btn-green" onclick="openStartOpenPlayModal()">
            <i class="fas fa-play"></i> Start / Auto-Match Game
          </button>
          <button class="btn btn-brand" onclick="openModal('addOpenPlayPlayerModal'); setTimeout(()=>document.getElementById('openPlayPlayerNames').focus(),150);">
            <i class="fas fa-user-plus"></i> Add Player
          </button>
        </div>
      </div>

      <div id="openPlayStatsRow" class="stats-row" style="grid-template-columns:repeat(4,1fr);"></div>

      <!-- Active Open Play Courts -->
      <div class="mb-4">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
          <div style="font-size:0.8rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--clr-green);display:flex;align-items:center;gap:8px;">
            <i class="fas fa-table-tennis-paddle-ball"></i>
            <span>Active Open Play Courts</span>
            <span id="openPlayActiveCount" class="badge badge-in_progress">0</span>
          </div>
          <span style="font-size:0.75rem;color:var(--txt-muted);">Finish a game to automatically rotate players back to the queue</span>
        </div>
        <div id="openPlayActiveGames" class="courts-grid"></div>
      </div>

      <!-- Paddle Stack / Waiting Queue -->
      <div class="mb-4">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
          <div style="font-size:0.8rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--clr-pink-light);display:flex;align-items:center;gap:8px;">
            <i class="fas fa-layer-group"></i>
            <span>Paddle Queue (Waiting Players)</span>
            <span id="openPlayQueueCount" class="badge badge-pending">0</span>
          </div>
          <span style="font-size:0.75rem;color:var(--txt-muted);">Ordered by longest wait time &amp; fewest games played</span>
        </div>
        <div class="card"><div class="card-body" style="padding:0;overflow-x:auto;" id="openPlayQueueContainer"></div></div>
      </div>

      <!-- Resting / Checked-Out Players -->
      <div class="mb-4" id="openPlayBenchSection" style="display:none;">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
          <div style="font-size:0.8rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--txt-muted);display:flex;align-items:center;gap:8px;">
            <i class="fas fa-mug-hot text-amber"></i>
            <span>Resting / Checked-Out</span>
            <span id="openPlayBenchCount" class="badge badge-pending">0</span>
          </div>
        </div>
        <div class="card"><div class="card-body" style="padding:0;overflow-x:auto;" id="openPlayBenchContainer"></div></div>
      </div>

      <!-- Recent Open Play Games -->
      <div>
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
          <div style="font-size:0.8rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--txt-muted);display:flex;align-items:center;gap:8px;">
            <i class="fas fa-clock-rotate-left"></i>
            <span>Recent Open Play Games</span>
            <span id="openPlayRecentCount" class="badge badge-pending">0</span>
          </div>
        </div>
        <div class="card"><div class="card-body" style="padding:0;overflow-x:auto;" id="openPlayRecentContainer"></div></div>
      </div>
    </div>

    <!-- ═══ HISTORY TAB ═══ -->
    <div class="tab-panel" id="tab-history">
      <div class="page-header d-flex align-items-start justify-content-between flex-wrap gap-3">
        <div>
          <h1 class="page-title">Match History</h1>
          <p class="page-desc">Completed matches and results</p>
        </div>
        <select id="historyTeamFilter" class="filter-select" onchange="loadHistory()">
          <option value="">All Teams</option>
        </select>
      </div>
      <div id="historyContainer"></div>
    </div>

    <!-- ═══ STANDINGS TAB ═══ -->
    <div class="tab-panel" id="tab-standings">
      <div class="page-header">
        <h1 class="page-title">Standings</h1>
        <p class="page-desc">Win/loss leaderboard per bracket</p>
      </div>
      <div class="filter-pills" id="standingFilterPills">
        <div class="filter-pill pill-active-all" onclick="filterStandings('all',this)">All Brackets</div>
        <div class="filter-pill" data-pkey="A" onclick="filterStandings(1,this)"><span class="b-avatar ba-A" style="width:18px;height:18px;font-size:0.65rem;">A</span>Bracket A</div>
        <div class="filter-pill" data-pkey="B" onclick="filterStandings(2,this)"><span class="b-avatar ba-B" style="width:18px;height:18px;font-size:0.65rem;">B</span>Bracket B</div>
        <div class="filter-pill" data-pkey="C" onclick="filterStandings(3,this)"><span class="b-avatar ba-C" style="width:18px;height:18px;font-size:0.65rem;">C</span>Bracket C</div>
        <div class="filter-pill" data-pkey="D" onclick="filterStandings(4,this)"><span class="b-avatar ba-D" style="width:18px;height:18px;font-size:0.65rem;">D</span>Bracket D</div>
      </div>
      <div id="standingsPodiumContainer"></div>
      <div id="standingsContainer"></div>
    </div>

    <!-- ═══ PLAYOFFS TAB (QUARTERFINALS & FINALS) ═══ -->
    <div class="tab-panel" id="tab-playoffs">
      <div class="page-header d-flex align-items-start justify-content-between flex-wrap gap-3">
        <div>
          <h1 class="page-title">Quarterfinals &amp; Finals</h1>
          <p class="page-desc">Choose how many top teams advance per bracket into the knockout stage</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
          <button class="btn btn-brand" id="generatePlayoffsBtn" onclick="generatePlayoffs()">
            <i class="fas fa-wand-magic-sparkles"></i> Generate Playoffs
          </button>
          <button class="btn btn-danger btn-sm" onclick="resetPlayoffs()">
            <i class="fas fa-rotate-left"></i> Reset
          </button>
        </div>
      </div>

      <div id="championBannerContainer"></div>

      <div class="mb-2" style="font-size:0.75rem;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:var(--txt-muted);">
        <i class="fas fa-award text-brand me-1"></i> Bracket Qualifiers (Top 1 &amp; Top 2)
      </div>
      <div id="playoffQualifiersGrid" class="qualifiers-grid"></div>

      <div id="playoffBracketContainer"></div>
    </div>

    <!-- ═══ RECENT GAMES TAB (PAST TOURNAMENTS ARCHIVE) ═══ -->
    <div class="tab-panel" id="tab-recent">
      <div class="page-header d-flex align-items-start justify-content-between flex-wrap gap-3">
        <div>
          <h1 class="page-title">Recent Games</h1>
          <p class="page-desc">Archive of past completed tournaments, winners, and full match records</p>
        </div>
        <select id="recentCategoryFilter" class="filter-select" onchange="loadRecentTournaments()">
          <option value="">All Categories</option>
          <option value="mens_doubles">Men's Doubles</option>
          <option value="womens_doubles">Women's Doubles</option>
          <option value="mixed_doubles">Mixed Doubles</option>
        </select>
      </div>
      <div id="recentTournamentsContainer"></div>
    </div>

    <?php if ($isAdmin): ?>
    <!-- ═══ ADMIN PANEL TAB ═══ -->
    <div class="tab-panel" id="tab-admin">
      <div class="page-header d-flex align-items-start justify-content-between flex-wrap gap-3">
        <div>
          <h1 class="page-title">Admin Panel</h1>
          <p class="page-desc">System overview and registered account management</p>
        </div>
        <button class="btn btn-ghost btn-sm" onclick="loadAdminPanel()">
          <i class="fas fa-rotate"></i> Refresh
        </button>
      </div>
      <div id="adminStatsRow" class="stats-row"></div>
      <div class="card">
        <div class="card-header">
          <div class="card-header-title">
            <span class="icon-box" style="background:var(--grad-brand-soft);color:var(--clr-pink-light);"><i class="fas fa-users-gear"></i></span>
            <span>Registered Accounts</span>
          </div>
        </div>
        <div class="card-body" style="padding:0;overflow-x:auto;" id="adminUsersTableContainer"></div>
      </div>
    </div>
    <?php endif; ?>

  </main>
</div>

<!-- ═══════════════════════════════════════════
     MODALS
═══════════════════════════════════════════ -->

<!-- Add Court -->
<div class="modal fade" id="addCourtModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:rgba(99,102,241,0.2);color:var(--clr-brand-light);"><i class="fas fa-plus"></i></span>
          Add Court
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Court Name</label>
          <input type="text" class="form-control" id="courtName" placeholder="e.g., Court 1" autocomplete="off">
        </div>
        <div class="mb-3">
          <label class="form-label">Exclusive Bracket Assignment</label>
          <select class="form-select" id="courtBracket">
            <option value="">None (Any bracket can play)</option>
            <option value="1">🔵 Bracket A</option>
            <option value="2">🟢 Bracket B</option>
            <option value="3">🟡 Bracket C</option>
            <option value="4">🔴 Bracket D</option>
          </select>
          <small class="text-muted d-block mt-1">When a bracket is selected, only players from that bracket can play on this court.</small>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-brand" onclick="addCourt()"><i class="fas fa-save"></i> Save Court</button>
      </div>
    </div>
  </div>
</div>

<!-- Edit Court -->
<div class="modal fade" id="editCourtModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:rgba(99,102,241,0.2);color:var(--clr-brand-light);"><i class="fas fa-pen"></i></span>
          Edit Court
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="editCourtId">
        <div class="mb-2">
          <label class="form-label">Court Name / Number</label>
          <input type="text" class="form-control" id="editCourtName" placeholder="e.g., Court 1" autocomplete="off">
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-brand" onclick="saveCourtEdit()"><i class="fas fa-save"></i> Save Changes</button>
      </div>
    </div>
  </div>
</div>

<!-- Court Match History Modal -->
<div class="modal fade" id="courtHistoryModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:rgba(99,102,241,0.2);color:var(--clr-brand-light);"><i class="fas fa-clock-rotate-left"></i></span>
          <span id="courtHistoryModalTitle">Court History</span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div id="courtHistoryContent"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- Add Bracket -->
<div class="modal fade" id="addBracketModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:rgba(99,102,241,0.2);color:var(--clr-brand-light);"><i class="fas fa-folder-plus"></i></span>
          Add Bracket
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Bracket Name / Letter</label>
          <input type="text" class="form-control" id="newBracketName" maxlength="10" placeholder="e.g., E, F, G" autocomplete="off">
          <small class="text-muted d-block mt-1">Enter a letter or short name (max 10 characters).</small>
        </div>
        <div class="mt-3 pt-3" style="border-top:1px solid var(--border-subtle);">
          <label class="form-label" style="margin-bottom:8px;">Existing Brackets</label>
          <div id="manageBracketsList" style="display:flex;flex-direction:column;gap:8px;max-height:220px;overflow-y:auto;"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-brand" onclick="addBracket()"><i class="fas fa-save"></i> Save Bracket</button>
      </div>
    </div>
  </div>
</div>

<!-- Add Team -->
<div class="modal fade" id="addTeamModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:rgba(99,102,241,0.2);color:var(--clr-brand-light);"><i class="fas fa-user-plus"></i></span>
          Add Team / Pair
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Bracket</label>
          <select class="form-select" id="teamBracket">
            <option value="1">🔵 Bracket A</option>
            <option value="2">🟢 Bracket B</option>
            <option value="3">🟡 Bracket C</option>
            <option value="4">🔴 Bracket D</option>
          </select>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <div>
            <label class="form-label">Player 1</label>
            <input type="text" class="form-control" id="player1" placeholder="Enter Player 1 name" autocomplete="off">
          </div>
          <div>
            <label class="form-label">Player 2</label>
            <input type="text" class="form-control" id="player2" placeholder="Enter Player 2 name" autocomplete="off">
          </div>
        </div>
        <div style="margin-top:16px;padding:12px;background:var(--bg-elevated);border-radius:var(--radius-sm);border:1px solid var(--border-subtle);">
          <div style="font-size:0.75rem;color:var(--txt-muted);margin-bottom:4px;">Preview</div>
          <div style="font-weight:700;font-size:0.95rem;" id="teamPreview">— / —</div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-brand" onclick="addTeam()"><i class="fas fa-save"></i> Add Team</button>
      </div>
    </div>
  </div>
</div>

<!-- Edit Team -->
<div class="modal fade" id="editTeamModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:rgba(99,102,241,0.2);color:var(--clr-brand-light);"><i class="fas fa-pen"></i></span>
          Edit Player Names
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="editTeamId">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
          <div>
            <label class="form-label">Player 1</label>
            <input type="text" class="form-control" id="editPlayer1" placeholder="Enter Player 1 name" autocomplete="off">
          </div>
          <div>
            <label class="form-label">Player 2</label>
            <input type="text" class="form-control" id="editPlayer2" placeholder="Enter Player 2 name" autocomplete="off">
          </div>
        </div>
        <div style="margin-top:16px;padding:12px;background:var(--bg-elevated);border-radius:var(--radius-sm);border:1px solid var(--border-subtle);">
          <div style="font-size:0.75rem;color:var(--txt-muted);margin-bottom:4px;">Preview</div>
          <div style="font-weight:700;font-size:0.95rem;" id="editTeamPreview">— / —</div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-brand" onclick="saveTeamEdit()"><i class="fas fa-save"></i> Save Changes</button>
      </div>
    </div>
  </div>
</div>

<!-- Record Score -->
<div class="modal fade" id="scoreModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:rgba(16,185,129,0.2);color:var(--clr-green);"><i class="fas fa-volleyball"></i></span>
          Record result
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="scoreMatchId">
        <input type="hidden" id="team1Score">
        <input type="hidden" id="team2Score">
        <div id="scorePickerContainer"></div>
        <div class="mt-3">
          <label class="form-label">Court Assignment</label>
          <select class="form-select" id="scoreCourt">
            <option value="">No Court Assigned</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-green" onclick="recordScore()"><i class="fas fa-check-circle"></i> Save Score</button>
      </div>
    </div>
  </div>
</div>

<!-- Generate Matches -->
<div class="modal fade" id="generateModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:rgba(16,185,129,0.2);color:var(--clr-green);"><i class="fas fa-wand-magic-sparkles"></i></span>
          Generate Round Robin
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div style="padding:16px;background:var(--bg-elevated);border-radius:var(--radius-md);border:1px solid var(--border-subtle);margin-bottom:20px;font-size:0.875rem;color:var(--txt-secondary);line-height:1.6;">
          <i class="fas fa-circle-info text-brand me-2"></i>
          All teams in the selected bracket will play against every other team. Existing completed matches are preserved.
        </div>
        <div>
          <label class="form-label">Select Bracket</label>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;" id="bracketPickerGrid">
            <div class="bracket-pick-btn ba-pick selected" data-val="all" onclick="selectBracketPick(this)" style="grid-column:1 / -1;">
              <span class="b-avatar" style="background:var(--grad-brand);color:#fff;"><i class="fas fa-layer-group" style="font-size:0.75rem;"></i></span> All Brackets
            </div>
            <div class="bracket-pick-btn ba-pick" data-val="1" onclick="selectBracketPick(this)">
              <span class="b-avatar ba-A">A</span> Bracket A
            </div>
            <div class="bracket-pick-btn ba-pick" data-val="2" onclick="selectBracketPick(this)">
              <span class="b-avatar ba-B">B</span> Bracket B
            </div>
            <div class="bracket-pick-btn ba-pick" data-val="3" onclick="selectBracketPick(this)">
              <span class="b-avatar ba-C">C</span> Bracket C
            </div>
            <div class="bracket-pick-btn ba-pick" data-val="4" onclick="selectBracketPick(this)">
              <span class="b-avatar ba-D">D</span> Bracket D
            </div>
          </div>
          <input type="hidden" id="generateBracket" value="all">
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-green" onclick="generateMatches()"><i class="fas fa-play"></i> Generate</button>
      </div>
    </div>
  </div>
</div>

<!-- Team Score Breakdown & Tiebreak Modal -->
<div class="modal fade" id="teamBreakdownModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:rgba(99,102,241,0.2);color:var(--clr-brand-light);"><i class="fas fa-chart-simple"></i></span>
          <span id="breakdownTeamName">Score Tally & Tiebreak Breakdown</span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" style="padding:24px;">
        <div id="teamBreakdownContent"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

<!-- Playoff Score Modal -->
<div class="modal fade" id="playoffScoreModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:rgba(236,0,140,0.2);color:var(--clr-pink-light);"><i class="fas fa-trophy"></i></span>
          <span id="playoffScoreModalTitle">Record Playoff Score</span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="playoffMatchId">
        <input type="hidden" id="playoffScore1">
        <input type="hidden" id="playoffScore2">
        <div id="playoffScorePickerContainer"></div>
        <div class="mt-3">
          <label class="form-label">Court Assignment</label>
          <select class="form-select" id="playoffScoreCourt">
            <option value="">No Court Assigned</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-brand" onclick="recordPlayoffScore()"><i class="fas fa-check-circle"></i> Save &amp; Advance Winner</button>
      </div>
    </div>
  </div>
</div>

<!-- Official Final Tournament Summary Modal -->
<div class="modal fade" id="finalSummaryModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:var(--grad-brand);color:white;"><i class="fas fa-flag-checkered"></i></span>
          <span id="finalSummaryTitle">Official Tournament Results</span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="finalSummaryBody" style="padding:24px;"></div>
      <div class="modal-footer" style="justify-content:space-between;">
        <button class="btn btn-ghost btn-sm" id="reopenTournamentBtn" onclick="reopenCategoryTournament()">
          <i class="fas fa-rotate-left"></i> Reopen Category
        </button>
        <div class="d-flex gap-2">
          <button class="btn btn-ghost btn-sm" onclick="window.print()">
            <i class="fas fa-print"></i> Print / Save PDF
          </button>
          <button class="btn btn-brand btn-sm" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Game Limit Settings Modal -->
<div class="modal fade" id="gameLimitModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:var(--grad-brand-soft);color:var(--clr-pink-light);"><i class="fas fa-sliders"></i></span>
          Player / Team Game Limit
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <p style="font-size:0.84rem;color:var(--txt-secondary);margin-bottom:16px;">
          Set the maximum number of games each pair can play per bracket before starting the tournament.
        </p>

        <!-- Quick Apply to All -->
        <div style="padding:14px;background:var(--bg-elevated);border:1px solid var(--border-subtle);border-radius:var(--radius-md);margin-bottom:18px;">
          <label class="form-label">Quick Set All Brackets</label>
          <div class="d-flex gap-2 flex-wrap">
            <input type="number" class="form-control" style="flex:1;min-width:90px;" id="allBracketsLimit" min="1" max="50" value="10" placeholder="e.g., 10">
            <button class="btn btn-brand" onclick="applyLimitToAll()">Apply to All</button>
            <button class="btn btn-ghost" onclick="applyLimitToAll(0)" title="Set all brackets to Unlimited games">
              <i class="fas fa-infinity"></i> Unlimited
            </button>
          </div>
        </div>

        <!-- Per-Bracket Limits -->
        <label class="form-label">Per-Bracket Game Limit</label>
        <div id="bracketLimitsList" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;"></div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-green" onclick="saveBracketLimits()"><i class="fas fa-save"></i> Save Limits</button>
      </div>
    </div>
  </div>
</div>

<!-- Custom Confirm -->
<div id="confirm-overlay">
  <div id="confirm-box">
    <div id="confirm-title"></div>
    <div id="confirm-body"></div>
    <div style="display:flex;gap:10px;justify-content:flex-end;">
      <button class="btn btn-ghost btn-sm" id="confirm-cancel">Cancel</button>
      <button class="btn btn-danger btn-sm" id="confirm-ok"><i class="fas fa-trash"></i> Delete</button>
    </div>
  </div>
</div>

<!-- Add Open Play Player Modal -->
<div class="modal fade" id="addOpenPlayPlayerModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:rgba(236,0,140,0.2);color:var(--clr-pink-light);"><i class="fas fa-user-plus"></i></span>
          Add Open Play Player(s)
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Player Name(s)</label>
          <textarea class="form-control" id="openPlayPlayerNames" rows="3" placeholder="Enter a name, or paste multiple names (one per line or separated by commas)"></textarea>
          <div style="font-size:0.74rem;color:var(--txt-muted);margin-top:6px;">Tip: You can add several drop-in players at once by separating names with commas or new lines.</div>
        </div>
        <div>
          <label class="form-label">Skill Level</label>
          <select class="form-select" id="openPlaySkillLevel">
            <option value="open">Open / All Levels</option>
            <option value="beginner">Beginner</option>
            <option value="intermediate">Intermediate</option>
            <option value="advanced">Advanced</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-brand" onclick="addOpenPlayPlayers()"><i class="fas fa-plus"></i> Add to Queue</button>
      </div>
    </div>
  </div>
</div>

<!-- Start / Auto-Match Open Play Game Modal -->
<div class="modal fade" id="startOpenPlayGameModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:rgba(16,185,129,0.2);color:var(--clr-green);"><i class="fas fa-table-tennis-paddle-ball"></i></span>
          Start Open Play Game
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3">
          <label class="form-label">Court Name</label>
          <input type="text" class="form-control" id="openPlayCourtInput" list="openPlayCourtOptions" placeholder="e.g., Court 1">
          <datalist id="openPlayCourtOptions"></datalist>
        </div>
        <div style="padding:12px;background:var(--bg-elevated);border:1px solid var(--border-subtle);border-radius:var(--radius-sm);margin-bottom:14px;">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;">
            <div>
              <div style="font-weight:700;font-size:0.86rem;">Quick Auto-Match</div>
              <div style="font-size:0.74rem;color:var(--txt-muted);">Automatically pulls the next 4 waiting players</div>
            </div>
            <button type="button" class="btn btn-green btn-sm" onclick="autoMatchOpenPlay()">
              <i class="fas fa-bolt"></i> Auto-Match Next 4
            </button>
          </div>
        </div>
        <div style="font-size:0.75rem;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;color:var(--txt-muted);margin-bottom:8px;">Or Manually Pick Players</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          <div>
            <label class="form-label">Team 1 — Player 1</label>
            <select class="form-select" id="opT1P1"></select>
          </div>
          <div>
            <label class="form-label">Team 1 — Player 2</label>
            <select class="form-select" id="opT1P2"></select>
          </div>
          <div>
            <label class="form-label">Team 2 — Player 1</label>
            <select class="form-select" id="opT2P1"></select>
          </div>
          <div>
            <label class="form-label">Team 2 — Player 2</label>
            <select class="form-select" id="opT2P2"></select>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-brand" onclick="startCustomOpenPlayGame()"><i class="fas fa-play"></i> Start Selected Game</button>
      </div>
    </div>
  </div>
</div>

<!-- Finish Open Play Game Modal -->
<div class="modal fade" id="finishOpenPlayGameModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:rgba(16,185,129,0.2);color:var(--clr-green);"><i class="fas fa-flag-checkered"></i></span>
          Finish Open Play Game
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="finishOpenPlayGameId">
        <div id="finishOpenPlayLabel" style="font-weight:700;font-size:0.9rem;text-align:center;margin-bottom:14px;"></div>
        <div style="display:grid;grid-template-columns:1fr auto 1fr;align-items:center;gap:12px;">
          <div>
            <label class="form-label" id="finishOpT1Label" style="text-align:center;display:block;">Team 1 Score</label>
            <input type="number" class="form-control" id="finishOpScore1" min="0" placeholder="Optional" style="text-align:center;font-weight:800;font-size:1.1rem;">
          </div>
          <div style="font-weight:900;color:var(--txt-muted);padding-top:18px;">VS</div>
          <div>
            <label class="form-label" id="finishOpT2Label" style="text-align:center;display:block;">Team 2 Score</label>
            <input type="number" class="form-control" id="finishOpScore2" min="0" placeholder="Optional" style="text-align:center;font-weight:800;font-size:1.1rem;">
          </div>
        </div>
        <div style="font-size:0.75rem;color:var(--txt-muted);text-align:center;margin-top:12px;">Scores are optional. Finishing rotates all players back to the bottom of the queue.</div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-green" onclick="submitFinishOpenPlayGame()"><i class="fas fa-check"></i> Finish &amp; Rotate Queue</button>
      </div>
    </div>
  </div>
</div>

<!-- Transfer Pair to Another Bracket Modal -->
<div class="modal fade" id="transferBracketModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:rgba(99,102,241,0.2);color:var(--clr-brand-light);"><i class="fas fa-right-left"></i></span>
          Transfer Pair to Bracket
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="transferTeamId">
        <input type="hidden" id="transferTargetBracketId">
        <div class="mb-3" style="padding:12px 14px;background:var(--bg-elevated);border:1px solid var(--border-subtle);border-radius:var(--radius-sm);">
          <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;color:var(--txt-muted);margin-bottom:4px;">Selected Pair</div>
          <div id="transferTeamLabel" style="font-weight:800;font-size:0.95rem;color:var(--txt-primary);">—</div>
        </div>
        <label class="form-label">Select Destination Bracket</label>
        <div id="transferBracketGrid" style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:12px;"></div>
        <div style="font-size:0.75rem;color:var(--txt-muted);">
          <i class="fas fa-circle-info me-1"></i> Unplayed pending matches from their previous bracket will be removed automatically.
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-brand" id="transferSubmitBtn" onclick="submitTransferBracket()">
          <i class="fas fa-right-left"></i> Transfer Bracket
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Proceed Team to Court Modal -->
<div class="modal fade" id="sendTeamToCourtModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:rgba(16,185,129,0.2);color:var(--clr-green);"><i class="fas fa-play"></i></span>
          Proceed to Court
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="stcTeam1Id">
        <div class="mb-3" style="padding:12px 14px;background:var(--bg-elevated);border:1px solid var(--border-subtle);border-radius:var(--radius-sm);">
          <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.8px;color:var(--txt-muted);margin-bottom:4px;">Selected Pair (Team 1)</div>
          <div id="stcTeam1Label" style="font-weight:800;font-size:0.95rem;color:var(--txt-primary);">—</div>
        </div>
        <div class="mb-3" id="stcMatchupTrackerWrap" style="background:var(--bg-elevated);border:1px solid var(--border-subtle);border-radius:var(--radius-sm);padding:10px 12px;">
          <div id="stcMatchupCounts" style="display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:0.72rem;font-weight:800;text-transform:uppercase;letter-spacing:0.7px;color:var(--txt-muted);margin-bottom:8px;"></div>
          <div id="stcMatchupList" style="max-height:155px;overflow-y:auto;display:flex;flex-direction:column;gap:5px;"></div>
        </div>
        <div class="mb-3">
          <label class="form-label">Select Opponent (Team 2)</label>
          <select class="form-select" id="stcOpponentSelect" onchange="syncSendToCourtButtons()"></select>
        </div>
        <div>
          <label class="form-label">Select Court</label>
          <select class="form-select" id="stcCourtSelect" onchange="syncSendToCourtButtons()"></select>
          <div id="stcActionHint" style="font-size:0.74rem;color:var(--txt-muted);margin-top:7px;"></div>
        </div>
      </div>
      <div class="modal-footer" style="flex-wrap:wrap;gap:8px;">
        <button class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-brand" id="stcPrepareBtn" onclick="submitPrepareTeamOnCourt()" title="Queue this matchup On-Deck so you can click Play as soon as the court finishes">
          <i class="fas fa-clipboard-list"></i> Prepare
        </button>
        <button class="btn btn-green" id="stcSubmitBtn" onclick="submitSendTeamToCourt()">
          <i class="fas fa-play"></i> Proceed to Court
        </button>
      </div>
    </div>
  </div>
</div>

<!-- Referee Mobile Scorer QR Modal -->
<div class="modal fade" id="refereeQrModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <span class="modal-icon" style="background:rgba(16,185,129,0.2);color:var(--clr-green);"><i class="fas fa-mobile-screen-button"></i></span>
          Mobile Referee Scorer — <span id="refQrCourtName">Court</span>
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body text-center">
        <p style="font-size:0.84rem;color:var(--txt-secondary);margin-bottom:14px;">
          Scan this QR code on the referee's phone. Scoring unlocks automatically once a match is <strong>Playing</strong> on this court, and submitting the final score records it immediately.
        </p>
        <div style="display:inline-block;padding:12px;background:#fff;border-radius:14px;margin-bottom:14px;">
          <img id="refQrImg" src="" alt="Referee QR Code" style="width:210px;height:210px;display:block;">
        </div>
        <div class="input-group mb-2">
          <input type="text" class="form-control" id="refQrLinkInput" readonly style="font-size:0.78rem;">
          <button class="btn btn-brand btn-sm" type="button" onclick="copyRefereeLink()">
            <i class="fas fa-copy"></i> Copy
          </button>
        </div>
        <a id="refQrOpenBtn" href="#" target="_blank" class="btn btn-green btn-sm w-100 mt-1" style="text-decoration:none;">
          <i class="fas fa-arrow-up-right-from-square"></i> Open Mobile Scoreboard
        </a>
      </div>
    </div>
  </div>
</div>

<!-- Toast Container -->
<div id="toast-container"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
/* ═══════════════════════════════════════════
   UTILITIES
═══════════════════════════════════════════ */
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
  const icons = { success: 'fa-circle-check', error: 'fa-circle-xmark', info: 'fa-circle-info' };
  el.innerHTML = `<i class="fas ${icons[type]||icons.info}"></i> ${msg}`;
  wrap.appendChild(el);
  setTimeout(() => {
    el.classList.add('hiding');
    setTimeout(() => el.remove(), 350);
  }, 3200);
}

function confirm2(title, body, okLabel = 'Delete', okClass = 'btn-danger', okIcon = 'fa-trash') {
  return new Promise(resolve => {
    const ov = document.getElementById('confirm-overlay');
    document.getElementById('confirm-title').textContent = title;
    document.getElementById('confirm-body').textContent = body;
    const okBtn = document.getElementById('confirm-ok');
    okBtn.className = `btn ${okClass} btn-sm`;
    okBtn.innerHTML = `<i class="fas ${okIcon}"></i> ${okLabel}`;
    ov.classList.add('open');
    const ok = document.getElementById('confirm-ok');
    const cancel = document.getElementById('confirm-cancel');
    function cleanup(val) {
      ov.classList.remove('open');
      ok.replaceWith(ok.cloneNode(true));
      cancel.replaceWith(cancel.cloneNode(true));
      resolve(val);
    }
    document.getElementById('confirm-ok').addEventListener('click', () => cleanup(true), { once: true });
    document.getElementById('confirm-cancel').addEventListener('click', () => cleanup(false), { once: true });
  });
}

function openModal(id) {
  const el = document.getElementById(id);
  if (!el) return;
  const modal = bootstrap.Modal.getOrCreateInstance(el);
  modal.show();
}

function closeModal(id) {
  const el = document.getElementById(id);
  if (!el) return;
  const modal = bootstrap.Modal.getInstance(el);
  if (modal) modal.hide();
}

function loading(containerId) {
  document.getElementById(containerId).innerHTML =
    `<div class="loading-state"><div class="spinner"></div><span>Loading…</span></div>`;
}

function emptyState(containerId, icon, msg) {
  document.getElementById(containerId).innerHTML =
    `<div class="empty-state"><div class="empty-icon"><i class="fas ${icon}"></i></div><p>${msg}</p></div>`;
}

/* Live clock */
function tickClock() {
  document.getElementById('live-clock').textContent =
    new Date().toLocaleTimeString('en-PH', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
}
tickClock();
setInterval(tickClock, 1000);

/* ═══════════════════════════════════════════
   SIDEBAR TOGGLE
═══════════════════════════════════════════ */
function toggleSidebar() {
  const sidebar = document.querySelector('.sidebar');
  const btn = document.getElementById('sidebarToggleBtn');
  if (!sidebar) return;
  const isCollapsed = sidebar.classList.toggle('collapsed');
  localStorage.setItem('sidebarCollapsed', isCollapsed ? '1' : '0');
  if (btn) btn.title = isCollapsed ? 'Show Sidebar' : 'Hide Sidebar';
}

// Restore sidebar state on load
if (localStorage.getItem('sidebarCollapsed') === '1') {
  const sb = document.querySelector('.sidebar');
  const btn = document.getElementById('sidebarToggleBtn');
  if (sb) sb.classList.add('collapsed');
  if (btn) btn.title = 'Show Sidebar';
}

/* ═══════════════════════════════════════════
   CATEGORY SWITCHING
═══════════════════════════════════════════ */
let currentCategory = localStorage.getItem('activeCategory') || 'mens_doubles';
let currentTab = 'courts';

const CATEGORY_META = {
  mens_doubles:   { label: "Men's Doubles",   icon: 'fa-mars' },
  womens_doubles: { label: "Women's Doubles", icon: 'fa-venus' },
  mixed_doubles:  { label: "Mixed Doubles",   icon: 'fa-venus-mars' },
};

function syncCategoryUI() {
  const headerSel = document.getElementById('headerCategorySelect');
  if (headerSel) headerSel.value = currentCategory;

  const mobileSel = document.getElementById('mobileCategorySelect');
  if (mobileSel) mobileSel.value = currentCategory;

  document.querySelectorAll('.cat-pill').forEach(el => {
    el.className = 'filter-pill cat-pill';
  });
  const activePill = document.getElementById('catpill-' + currentCategory);
  if (activePill) activePill.classList.add('pill-active-A');
}

function switchCategory(cat) {
  currentCategory = cat;
  localStorage.setItem('activeCategory', cat);
  syncCategoryUI();
  syncCategoryStatus();
  toast(`Switched to ${CATEGORY_META[cat]?.label || cat}`, 'info');
  if (TAB_LOADERS[currentTab]) TAB_LOADERS[currentTab]();
}

async function syncCategoryStatus() {
  const st = await api(`api/tournament_end.php?category=${currentCategory}`);
  const endBtn = document.getElementById('endTournamentBtn');
  const sumBtn = document.getElementById('viewSummaryBtn');
  if (!endBtn || !sumBtn) return;
  if (st && st.status === 'ended') {
    endBtn.style.display = 'none';
    sumBtn.style.display = 'inline-flex';
  } else {
    endBtn.style.display = 'inline-flex';
    sumBtn.style.display = 'none';
  }
}

async function endCategoryTournament() {
  const catLabel = CATEGORY_META[currentCategory]?.label || currentCategory;
  const yes = await confirm2(
    `End ${catLabel} Tournament?`,
    `This will finalize ${catLabel} and display the official Gold/Silver/Bronze winners, complete standings leaderboard, and all match records.`,
    'End Tournament',
    'btn-brand',
    'fa-flag-checkered'
  );
  if (!yes) return;

  const res = await api('api/tournament_end.php?action=end', 'POST', { category: currentCategory });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'Tournament ended!', 'success');
  await syncCategoryStatus();
  switchTab('standings');
  openFinalSummaryModal();
}

async function reopenCategoryTournament() {
  const catLabel = CATEGORY_META[currentCategory]?.label || currentCategory;
  const yes = await confirm2(
    `Reopen ${catLabel}?`,
    `Reopen ${catLabel} tournament to continue editing or recording matches?`,
    'Reopen',
    'btn-brand',
    'fa-rotate-left'
  );
  if (!yes) return;

  const res = await api('api/tournament_end.php?action=reopen', 'POST', { category: currentCategory });
  if (res.error) { toast(res.error, 'error'); return; }
  closeModal('finalSummaryModal');
  toast(res.message || 'Tournament reopened!', 'info');
  syncCategoryStatus();
}

async function clearCategoryTournament() {
  const catLabel = CATEGORY_META[currentCategory]?.label || currentCategory;
  const yes = await confirm2(
    `Clear All ${catLabel} Data?`,
    `This will permanently delete ALL teams, round-robin matches, history, standings, and playoffs for ${catLabel} so you can start a new tournament. Courts and other categories will not be affected.`,
    'Clear All Data',
    'btn-danger',
    'fa-broom'
  );
  if (!yes) return;

  const res = await api('api/tournament_end.php?action=clear_category', 'POST', { category: currentCategory });
  if (res.error) { toast(res.error, 'error'); return; }

  closeModal('finalSummaryModal');
  toast(res.message || `${catLabel} cleared!`, 'success');
  await syncCategoryStatus();
  loadCourts();
  loadTeams();
  loadMatches();
  loadHistory();
  loadStandings();
  loadPlayoffs();
}

async function openFinalSummaryModal() {
  const catLabel = CATEGORY_META[currentCategory]?.label || currentCategory;
  document.getElementById('finalSummaryTitle').textContent = `${catLabel} — Official Final Results & Records`;
  const body = document.getElementById('finalSummaryBody');
  body.innerHTML = `<div class="loading-state"><div class="spinner"></div><span>Compiling official leaderboard &amp; match records...</span></div>`;
  openModal('finalSummaryModal');

  const [statusData, playoffsData, standingsData, historyData] = await Promise.all([
    api(`api/tournament_end.php?category=${currentCategory}`),
    api(`api/playoffs.php?category=${currentCategory}`),
    api(`api/matches.php?action=standings&category=${currentCategory}`),
    api(`api/matches.php?action=history&category=${currentCategory}`)
  ]);

  const endedAt = statusData?.ended_at
    ? new Date(statusData.ended_at).toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' })
    : 'Just now';

  // 1. Podium
  const podiumHtml = renderPodiumHtml(playoffsData?.podium) || `
    <div class="card mb-4"><div class="card-body text-center text-muted">No Finals / 3rd Place podium recorded yet.</div></div>
  `;

  // 2. Bracket Standings Leaderboard
  let standingsHtml = '';
  if (standingsData && standingsData.length > 0) {
    const grouped = {};
    standingsData.forEach(s => {
      if (!grouped[s.bracket_name]) grouped[s.bracket_name] = [];
      grouped[s.bracket_name].push(s);
    });
    standingsHtml = Object.entries(grouped).map(([b, teams]) => `
      <div class="mb-3">
        <div style="font-weight:700;font-size:0.85rem;margin-bottom:8px;display:flex;align-items:center;gap:8px;">
          <span class="b-avatar ba-${b}" style="width:24px;height:24px;font-size:0.75rem;">${b}</span>
          <span>Bracket ${b} Final Standings</span>
        </div>
        <div class="card"><div style="padding:0;overflow-x:auto;">
          <table class="data-table">
            <thead><tr>
              <th style="width:40px;">#</th>
              <th>Team</th>
              <th style="text-align:center;">W</th>
              <th style="text-align:center;">L</th>
              <th style="text-align:center;">PF</th>
              <th style="text-align:center;">PA</th>
              <th style="text-align:center;">Diff</th>
              <th style="text-align:center;">Played</th>
            </tr></thead>
            <tbody>
              ${teams.map((t, i) => `
                <tr class="${i === 0 && +t.wins > 0 ? 'row-winner' : ''}">
                  <td><strong>${i + 1}</strong></td>
                  <td style="font-weight:600;">${t.team_name}</td>
                  <td style="text-align:center;color:var(--clr-green);font-weight:800;">${t.wins}</td>
                  <td style="text-align:center;color:var(--clr-red);font-weight:800;">${t.losses}</td>
                  <td style="text-align:center;">${t.points_for ?? 0}</td>
                  <td style="text-align:center;">${t.points_against ?? 0}</td>
                  <td style="text-align:center;font-weight:700;" class="${+t.point_diff >= 0 ? 'text-green' : 'text-red'}">${+t.point_diff > 0 ? '+' : ''}${t.point_diff}</td>
                  <td style="text-align:center;">${t.games_played}</td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div></div>
      </div>
    `).join('');
  } else {
    standingsHtml = `<div class="text-muted mb-3">No bracket standings recorded.</div>`;
  }

  // 3. Playoff Match Records
  const completedPlayoffs = (playoffsData?.matches || []).filter(m => m.status === 'completed');
  const playoffRecordsHtml = completedPlayoffs.length > 0 ? `
    <div class="mb-4">
      <h6 style="font-weight:800;font-size:0.8rem;text-transform:uppercase;letter-spacing:1px;color:var(--clr-pink-light);margin-bottom:10px;">
        <i class="fas fa-sitemap me-1"></i> Knockout / Playoff Records (${completedPlayoffs.length})
      </h6>
      <div class="card"><div style="padding:0;overflow-x:auto;">
        <table class="data-table">
          <thead><tr><th>Round</th><th>Team 1</th><th style="text-align:center;">Score</th><th>Team 2</th><th>Court</th></tr></thead>
          <tbody>
            ${completedPlayoffs.map(m => {
              const w1 = +m.team1_score > +m.team2_score;
              const w2 = +m.team2_score > +m.team1_score;
              return `<tr>
                <td><span class="badge" style="background:var(--grad-brand-soft);color:var(--clr-pink-light);">${m.round.replace(/_/g,' ').toUpperCase()} #${m.match_number}</span></td>
                <td style="font-weight:${w1?'700':'500'};color:${w1?'var(--clr-green)':'inherit'};">${w1?'<i class="fas fa-crown text-amber me-1"></i>':''}${m.team1_name}</td>
                <td style="text-align:center;font-weight:800;">${m.team1_score} - ${m.team2_score}</td>
                <td style="font-weight:${w2?'700':'500'};color:${w2?'var(--clr-green)':'inherit'};">${w2?'<i class="fas fa-crown text-amber me-1"></i>':''}${m.team2_name}</td>
                <td class="text-muted">${m.court_name || '—'}</td>
              </tr>`;
            }).join('')}
          </tbody>
        </table>
      </div></div>
    </div>
  ` : '';

  // 4. Round-Robin Match Records
  const rrRecordsHtml = (historyData && historyData.length > 0) ? `
    <div>
      <h6 style="font-weight:800;font-size:0.8rem;text-transform:uppercase;letter-spacing:1px;color:var(--clr-blue-light);margin-bottom:10px;">
        <i class="fas fa-clock-rotate-left me-1"></i> Round-Robin Match Records (${historyData.length})
      </h6>
      <div class="card"><div style="padding:0;overflow-x:auto;">
        <table class="data-table">
          <thead><tr><th>Bracket</th><th>Team 1</th><th style="text-align:center;">Score</th><th>Team 2</th><th>Court</th></tr></thead>
          <tbody>
            ${historyData.map(m => {
              const w1 = +m.team1_score > +m.team2_score;
              const w2 = +m.team2_score > +m.team1_score;
              return `<tr>
                <td><span class="b-avatar ba-${m.bracket_name}" style="width:24px;height:24px;font-size:0.75rem;">${m.bracket_name}</span></td>
                <td style="font-weight:${w1?'700':'500'};color:${w1?'var(--clr-green)':'inherit'};">${w1?'<i class="fas fa-crown text-amber me-1"></i>':''}${m.team1_name}</td>
                <td style="text-align:center;font-weight:800;">${m.team1_score} - ${m.team2_score}</td>
                <td style="font-weight:${w2?'700':'500'};color:${w2?'var(--clr-green)':'inherit'};">${w2?'<i class="fas fa-crown text-amber me-1"></i>':''}${m.team2_name}</td>
                <td class="text-muted">${m.court_name || '—'}</td>
              </tr>`;
            }).join('')}
          </tbody>
        </table>
      </div></div>
    </div>
  ` : '';

  body.innerHTML = `
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:18px;padding:12px 16px;background:var(--bg-elevated);border-radius:var(--radius-md);border:1px solid var(--border-subtle);">
      <div style="display:flex;align-items:center;gap:10px;">
        <img src="assets/logo.jpg" alt="Logo" style="width:36px;height:36px;border-radius:50%;object-fit:cover;">
        <div>
          <div style="font-weight:800;font-size:0.95rem;">DINKING PROBLEMS — ${catLabel}</div>
          <div style="font-size:0.74rem;color:var(--txt-muted);">Official Tournament Summary • Ended: ${endedAt}</div>
        </div>
      </div>
      <span class="badge" style="background:rgba(16,185,129,0.2);color:var(--clr-green);padding:6px 12px;"><i class="fas fa-check-circle me-1"></i>OFFICIAL FINAL</span>
    </div>
    ${podiumHtml}
    <h6 style="font-weight:800;font-size:0.8rem;text-transform:uppercase;letter-spacing:1px;color:var(--txt-secondary);margin-bottom:10px;">
      <i class="fas fa-list-ol me-1"></i> Bracket Leaderboard
    </h6>
    ${standingsHtml}
    ${playoffRecordsHtml}
    ${rrRecordsHtml}
  `;
}

/* ═══════════════════════════════════════════
   TAB SWITCHING
═══════════════════════════════════════════ */
const TAB_LOADERS = {
  courts:    loadCourts,
  teams:     loadTeams,
  matches:   () => { loadTeams(); loadMatches(); },
  openplay:  loadOpenPlay,
  history:   () => { loadTeams(); loadHistory(); },
  standings: () => { loadTeams(); loadStandings(); },
  playoffs:  loadPlayoffs,
  recent:    loadRecentTournaments,
  admin:     loadAdminPanel,
};

function switchTab(name, triggerEl) {
  currentTab = name;
  document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
  document.getElementById('tab-' + name).classList.add('active');

  document.querySelectorAll('.sidebar-item:not(.cat-item)').forEach(i => i.classList.remove('active'));
  const sideEl = document.getElementById('nav-' + name);
  if (sideEl) sideEl.classList.add('active');

  document.querySelectorAll('.mobile-nav-btn').forEach(b => b.classList.remove('active'));
  if (triggerEl && triggerEl.classList.contains('mobile-nav-btn')) triggerEl.classList.add('active');
  else {
    const mobileBtn = document.querySelector(`.mobile-nav-btn[onclick*="'${name}'"]`);
    if (mobileBtn) mobileBtn.classList.add('active');
  }

  if (TAB_LOADERS[name]) TAB_LOADERS[name]();
}

/* ═══════════════════════════════════════════
   BRACKET PICKER (generate modal)
═══════════════════════════════════════════ */
function selectBracketPick(el) {
  if (!el) return;
  document.querySelectorAll('#bracketPickerGrid .bracket-pick-btn').forEach(b => b.classList.remove('selected'));
  el.classList.add('selected');
  document.getElementById('generateBracket').value = el.dataset.val;
}

/* ═══════════════════════════════════════════
   COURTS
═══════════════════════════════════════════ */
window.matchesDataMap = window.matchesDataMap || {};
window.cachedCourtsList = [];

async function loadCourts(silent = false) {
  if (!silent) loading('courtsGrid');
  const [courts, allMatches, playoffsData, activeTeams] = await Promise.all([
    api('api/courts.php'),
    api(`api/matches.php?category=${currentCategory}`),
    api(`api/playoffs.php?category=${currentCategory}`),
    api(`api/teams.php?category=${currentCategory}&checked_in=1&checked_out=0`)
  ]);

  window.cachedCourtsList = courts;
  allTeams = activeTeams || [];
  allMatches.forEach(m => { window.matchesDataMap[m.id] = m; });

  const playoffMatches = playoffsData?.matches || [];
  window.playoffMatchesMap = window.playoffMatchesMap || {};
  playoffMatches.forEach(pm => { window.playoffMatchesMap[pm.id] = pm; });

  // Build map of teamId -> court name for all teams currently PLAYING on a court
  const courtNameById = {};
  (courts || []).forEach(ct => { courtNameById[String(ct.id)] = ct.name; });
  const playingMap = {};
  (allMatches || []).forEach(m => {
    if (m.status === 'in_progress') {
      const cName = m.court_name || courtNameById[String(m.court_id)] || 'Court';
      playingMap[String(m.team1_id)] = cName;
      playingMap[String(m.team2_id)] = cName;
    }
  });
  (playoffMatches || []).forEach(pm => {
    if (pm.status === 'in_progress') {
      const cName = pm.court_name || courtNameById[String(pm.court_id)] || 'Court';
      if (pm.team1_id) playingMap[String(pm.team1_id)] = cName;
      if (pm.team2_id) playingMap[String(pm.team2_id)] = cName;
    }
  });
  const preparedMap = {};
  (courts || []).forEach(ct => {
    if (ct.active_prepared_match_id) {
      if (ct.prepared_team1_id) preparedMap[String(ct.prepared_team1_id)] = ct.name;
      if (ct.prepared_team2_id) preparedMap[String(ct.prepared_team2_id)] = ct.name;
    }
  });
  window.playingTeamCourtMap = playingMap;
  window.preparedTeamCourtMap = preparedMap;
  renderCourtsTeamsRoster(allTeams, playingMap);

  // Pending matches from round robin & ready pending playoff matches (QF / SF / Finals / 3rd Place)
  const pendingMatches = allMatches.filter(m => m.status === 'pending');
  const pendingPlayoffs = playoffMatches.filter(pm => pm.status === 'pending' && pm.team1_id && pm.team2_id);

  // Stats
  const avail = courts.filter(c => c.status === 'available').length;
  const inUse = courts.filter(c => c.status === 'in_use').length;
  const maint = courts.filter(c => c.status === 'maintenance').length;
  document.getElementById('courtsStatsRow').innerHTML = `
    <div class="stat-mini">
      <div class="stat-mini-val text-green">${avail}</div>
      <div class="stat-mini-lbl">Available</div>
    </div>
    <div class="stat-mini">
      <div class="stat-mini-val text-red">${inUse}</div>
      <div class="stat-mini-lbl">In Use / Playing</div>
    </div>
    <div class="stat-mini">
      <div class="stat-mini-val text-amber">${maint}</div>
      <div class="stat-mini-lbl">Maintenance</div>
    </div>
  `;

  if (courts.length === 0) {
    document.getElementById('courtsGrid').innerHTML =
      `<div class="empty-state" style="grid-column:1/-1"><div class="empty-icon"><i class="fas fa-th-large"></i></div><p>No courts added yet. Click "Add Court" to get started.</p></div>`;
    return;
  }

  document.getElementById('courtsGrid').innerHTML = courts.map(c => {
    // Only pending matches that match this court's assigned bracket
    const bracketMatches = c.bracket_id 
      ? pendingMatches.filter(m => m.bracket_id == c.bracket_id) 
      : pendingMatches;

    const statusDotColor = c.status === 'available' ? 'var(--clr-green)' : c.status === 'in_use' ? 'var(--clr-red)' : 'var(--clr-amber)';

    return `
    <div class="court-card c-${c.status}">
      <!-- Top bar -->
      <div class="court-top">
        <div class="court-name">
          <span class="court-name-dot" style="background:${statusDotColor};"></span>
          <span>${c.name}</span>
          ${Number(c.is_open_play) === 1
            ? `<span class="badge" style="background:rgba(16,185,129,0.2);color:var(--clr-green);border:1px solid rgba(16,185,129,0.4);font-size:0.68rem;padding:2px 7px;" title="Open Play Court">OP</span>`
            : (c.bracket_name ? `<span class="b-avatar ba-${c.bracket_name}" style="width:24px;height:24px;font-size:0.75rem;" title="Bracket ${c.bracket_name} Court">${c.bracket_name}</span>` : '')}
        </div>
        <div style="display:flex;align-items:center;gap:6px;">
          <span class="badge badge-${c.status}">${c.status.replace('_',' ')}</span>
          <button class="btn btn-xs btn-ghost btn-icon" onclick="openRefereeQrModal(${c.id})" title="Connect Referee Mobile Scorer (QR / Link)">
            <i class="fas fa-mobile-screen-button" style="color:var(--clr-green);"></i>
          </button>
          <button class="btn btn-xs btn-ghost btn-icon" onclick="openEditCourtModal(${c.id})" title="Edit Court Name / Number">
            <i class="fas fa-pen"></i>
          </button>
          <button class="btn btn-xs btn-danger btn-icon" onclick="deleteCourt(${c.id})" title="Delete Court">
            <i class="fas fa-trash"></i>
          </button>
        </div>
      </div>

      <!-- Exclusive Bracket Assignment Selector -->
      <div class="court-bracket-row">
        <span class="court-bracket-label"><i class="fas fa-filter text-brand me-1"></i>Bracket:</span>
        <select class="court-bracket-sel" onchange="changeCourtBracket(${c.id}, this.value)" title="Select a bracket or Open Play for this court">
          <option value="" ${!c.bracket_id && Number(c.is_open_play) !== 1 ? 'selected' : ''}>Select Bracket (Unrestricted)</option>
          <option value="open_play" ${Number(c.is_open_play) === 1 ? 'selected' : ''}>🏓 Open Play Exclusive</option>
          ${(window.cachedBracketsList && window.cachedBracketsList.length > 0 ? window.cachedBracketsList : [
            { id: 1, name: 'A' }, { id: 2, name: 'B' }, { id: 3, name: 'C' }, { id: 4, name: 'D' }
          ]).map(b => {
            const dot = { A: '🔵', B: '🟢', C: '🟡', D: '🔴' }[b.name] || '🟣';
            return `<option value="${b.id}" ${c.bracket_id == b.id && Number(c.is_open_play) !== 1 ? 'selected' : ''}>${dot} Bracket ${b.name} Exclusive</option>`;
          }).join('')}
        </select>
      </div>

      <!-- LIVE / ACTIVE MATCH DISPLAY (OPEN PLAY, ROUND ROBIN, OR PLAYOFF) -->
      ${c.active_open_play_id && c.active_op_team1 ? `
        <div class="court-live">
          <div class="court-live-header">
            <span class="live-dot"></span>
            <span>Playing Now</span>
            <span class="badge" style="margin-left:auto;font-size:0.7rem;background:rgba(16,185,129,0.22);color:var(--clr-green);">OPEN PLAY</span>
          </div>
          <div class="court-vs-display">
            <div class="court-vs-team text-brand" style="text-align:right;">
              <i class="fas fa-user-group me-1"></i>${c.active_op_team1}
            </div>
            <div class="court-vs-sep">VS</div>
            <div class="court-vs-team" style="color:var(--clr-amber);text-align:left;">
              <i class="fas fa-user-group me-1"></i>${c.active_op_team2}
            </div>
          </div>
          <div style="margin-top:10px;">
            <a href="open-play.php" class="btn btn-green btn-sm w-100" style="text-decoration:none;">
              <i class="fas fa-table-tennis-paddle-ball"></i> Manage in Open Play
            </a>
          </div>
        </div>
      ` : c.active_playoff_id && c.active_playoff_team1 ? `
        <div class="court-live">
          <div class="court-live-header">
            <span class="live-dot"></span>
            <span>Playing Now</span>
            <span class="badge" style="margin-left:auto;font-size:0.7rem;background:var(--grad-brand);color:white;">${(c.active_playoff_round || '').replace(/_/g,' ').toUpperCase()} #${c.active_playoff_num}</span>
          </div>
          <div class="court-vs-display">
            <div class="court-vs-team text-brand" style="text-align:right;">
              <i class="fas fa-user-group me-1"></i>${c.active_playoff_team1}
            </div>
            <div class="court-vs-sep">VS</div>
            <div class="court-vs-team" style="color:var(--clr-amber);text-align:left;">
              <i class="fas fa-user-group me-1"></i>${c.active_playoff_team2}
            </div>
          </div>
          <div class="court-team-pick-row">
            <button type="button" class="court-team-pick-btn team1" onclick="openPlayoffScoreModal(${c.active_playoff_id}, ${c.id}, 1)" title="Click if Team 1 won (11)">
              <i class="fas fa-trophy"></i> Team 1
            </button>
            <button type="button" class="court-team-pick-btn team2" onclick="openPlayoffScoreModal(${c.active_playoff_id}, ${c.id}, 2)" title="Click if Team 2 won (11)">
              <i class="fas fa-trophy"></i> Team 2
            </button>
          </div>
          <div style="display:flex;gap:8px;margin-top:10px;">
            <button class="btn btn-green btn-sm" style="flex:1;" onclick="openPlayoffScoreModal(${c.active_playoff_id}, ${c.id})">
              <i class="fas fa-volleyball"></i> Record Score
            </button>
            <button class="btn btn-ghost btn-sm" onclick="cancelCourtMatch(${c.id})" title="Cancel Match and free court">
              <i class="fas fa-times"></i>
            </button>
          </div>
        </div>
      ` : c.current_match_id && c.active_team1 ? `
        <div class="court-live">
          <div class="court-live-header">
            <span class="live-dot"></span>
            <span>Playing Now</span>
            ${c.bracket_name ? `<span class="badge ba-${c.bracket_name}" style="margin-left:auto;font-size:0.7rem;">Bracket ${c.bracket_name}</span>` : ''}
          </div>
          <div class="court-vs-display">
            <div class="court-vs-team text-brand" style="text-align:right;">
              <i class="fas fa-user-group me-1"></i>${c.active_team1}
            </div>
            <div class="court-vs-sep">${(c.active_score1 !== null && c.active_score1 !== undefined) || (c.active_score2 !== null && c.active_score2 !== undefined) ? `${c.active_score1 ?? 0} : ${c.active_score2 ?? 0}` : 'VS'}</div>
            <div class="court-vs-team" style="color:var(--clr-amber);text-align:left;">
              <i class="fas fa-user-group me-1"></i>${c.active_team2}
            </div>
          </div>
          <div class="court-team-pick-row">
            <button type="button" class="court-team-pick-btn team1" onclick="openScoreModalForMatch(${c.current_match_id}, ${c.id}, 1)" title="Click if Team 1 won (11)">
              <i class="fas fa-trophy"></i> Team 1
            </button>
            <button type="button" class="court-team-pick-btn team2" onclick="openScoreModalForMatch(${c.current_match_id}, ${c.id}, 2)" title="Click if Team 2 won (11)">
              <i class="fas fa-trophy"></i> Team 2
            </button>
          </div>
          <div style="display:flex;gap:8px;margin-top:10px;">
            <button class="btn btn-green btn-sm" style="flex:1;" onclick="openScoreModalForMatch(${c.current_match_id}, ${c.id})">
              <i class="fas fa-volleyball"></i> Record Score
            </button>
            <button class="btn btn-ghost btn-sm" onclick="cancelCourtMatch(${c.id})" title="Cancel Match and free court">
              <i class="fas fa-times"></i>
            </button>
          </div>
          ${c.active_prepared_match_id && c.prepared_team1 ? `
            <div style="margin-top:12px;padding:9px 11px;border-radius:var(--radius-sm);background:rgba(245,158,11,0.12);border:1px solid rgba(245,158,11,0.35);display:flex;align-items:center;justify-content:space-between;gap:8px;">
              <div style="min-width:0;">
                <div style="font-size:0.65rem;font-weight:800;letter-spacing:0.8px;text-transform:uppercase;color:var(--clr-amber);"><i class="fas fa-clipboard-list me-1"></i>Prepared Next (On-Deck)</div>
                <div style="font-size:0.78rem;font-weight:700;color:var(--txt-primary);overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${c.prepared_team1} <span style="color:var(--txt-muted);">vs</span> ${c.prepared_team2}</div>
              </div>
              <button type="button" class="btn btn-xs btn-ghost btn-icon" onclick="cancelPreparedMatch(${c.id})" title="Clear prepared match"><i class="fas fa-times"></i></button>
            </div>
          ` : ''}
        </div>
      ` : `
        <!-- ASSIGN & PLAY MATCH SECTION -->
        <div style="padding:14px 18px;background:var(--bg-surface);border-top:1px solid var(--border-subtle);flex:1;">
          ${c.active_prepared_match_id && c.prepared_team1 && Number(c.is_open_play) !== 1 ? `
            <div style="margin-bottom:12px;padding:12px;border-radius:var(--radius-md);background:linear-gradient(135deg, rgba(16,185,129,0.14), rgba(37,99,235,0.14));border:1.5px solid rgba(16,185,129,0.45);box-shadow:0 0 18px rgba(16,185,129,0.12);">
              <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
                <span style="font-size:0.7rem;font-weight:800;letter-spacing:0.9px;text-transform:uppercase;color:var(--clr-green);"><i class="fas fa-clipboard-check me-1"></i>Prepared Match Ready</span>
                ${c.prepared_bracket_name ? `<span class="badge ba-${c.prepared_bracket_name}" style="font-size:0.66rem;">Bracket ${c.prepared_bracket_name}</span>` : ''}
              </div>
              <div style="font-size:0.86rem;font-weight:800;color:var(--txt-primary);text-align:center;padding:6px 4px;margin-bottom:10px;">
                ${c.prepared_team1} <span style="color:var(--clr-pink-light);margin:0 6px;">VS</span> ${c.prepared_team2}
              </div>
              <div style="display:flex;gap:6px;">
                <button type="button" class="btn btn-green btn-sm" style="flex:1;justify-content:center;" onclick="playPreparedMatch(${c.id})">
                  <i class="fas fa-play"></i> Play Prepared Match
                </button>
                <button type="button" class="btn btn-ghost btn-sm" onclick="cancelPreparedMatch(${c.id})" title="Remove prepared match">
                  <i class="fas fa-times"></i>
                </button>
              </div>
            </div>
          ` : ''}
          ${Number(c.is_open_play) === 1 ? `
            <div style="text-align:center;padding:12px 6px;">
              <div style="font-size:0.8rem;color:var(--clr-green);font-weight:700;margin-bottom:8px;">
                <i class="fas fa-table-tennis-paddle-ball me-1"></i> Reserved for Open Play
              </div>
              <a href="open-play.php" class="btn btn-green btn-sm w-100" style="text-decoration:none;">
                <i class="fas fa-arrow-up-right-from-square"></i> Go to Open Play Courts
              </a>
            </div>
          ` : c.bracket_id ? `
            <div style="font-size:0.75rem;font-weight:700;color:var(--txt-muted);text-transform:uppercase;margin-bottom:8px;display:flex;justify-content:space-between;align-items:center;">
              <span><i class="fas fa-lock text-brand me-1"></i>Bracket ${c.bracket_name} Matches</span>
              <span class="badge ${bracketMatches.length > 0 ? 'badge-in_progress' : 'badge-completed'}">${bracketMatches.length} pending</span>
            </div>
            ${bracketMatches.length > 0 ? `
              <div style="display:flex;gap:8px;flex-direction:column;">
                <select id="courtMatchSelect-${c.id}" class="form-select form-select-sm" style="font-size:0.8rem;">
                  ${bracketMatches.map(pm => `
                    <option value="${pm.id}">${pm.team1_name} vs ${pm.team2_name}</option>
                  `).join('')}
                </select>
                <div style="display:flex;gap:6px;">
                  <button class="btn btn-brand btn-sm" style="flex:1;justify-content:center;" onclick="startCourtMatch(${c.id})" title="Start match on this court">
                    <i class="fas fa-play"></i> Play
                  </button>
                  <button class="btn btn-green btn-sm" style="flex:1;justify-content:center;" onclick="recordScoreFromCourtSelect(${c.id})" title="Record score directly for this match">
                    <i class="fas fa-volleyball"></i> Record Score
                  </button>
                </div>
              </div>
            ` : `
              <div style="font-size:0.8rem;color:var(--txt-muted);padding:8px 0;text-align:center;">
                <i class="fas fa-circle-check text-green me-1"></i> All matches in Bracket ${c.bracket_name} are completed!
              </div>
            `}
          ` : `
            <div style="font-size:0.78rem;color:var(--txt-muted);padding:6px 0;text-align:center;line-height:1.5;">
              <i class="fas fa-hand-pointer text-brand me-1"></i> Select a bracket above (A, B, C, or D), or assign a Quarterfinals / Finals match below.
            </div>
          `}

          ${pendingPlayoffs.length > 0 ? `
            <div style="margin-top:12px;padding-top:12px;border-top:1px dashed var(--border-medium);">
              <div style="font-size:0.72rem;font-weight:800;color:var(--clr-pink-light);text-transform:uppercase;margin-bottom:8px;display:flex;justify-content:space-between;align-items:center;">
                <span><i class="fas fa-sitemap me-1"></i>Quarters &amp; Finals</span>
                <span class="badge badge-in_progress">${pendingPlayoffs.length} ready</span>
              </div>
              <div style="display:flex;gap:8px;flex-direction:column;">
                <select id="courtPlayoffSelect-${c.id}" class="form-select form-select-sm" style="font-size:0.8rem;">
                  ${pendingPlayoffs.map(pm => `
                    <option value="${pm.id}">[${pm.round.replace(/_/g,' ').toUpperCase()} #${pm.match_number}] ${pm.team1_name} vs ${pm.team2_name}</option>
                  `).join('')}
                </select>
                <div style="display:flex;gap:6px;">
                  <button class="btn btn-brand btn-sm" style="flex:1;justify-content:center;" onclick="startCourtPlayoff(${c.id})" title="Start playoff match on this court">
                    <i class="fas fa-play"></i> Play
                  </button>
                  <button class="btn btn-green btn-sm" style="flex:1;justify-content:center;" onclick="recordPlayoffFromCourtSelect(${c.id})" title="Record playoff score directly">
                    <i class="fas fa-volleyball"></i> Score
                  </button>
                </div>
              </div>
            </div>
          ` : ''}
        </div>
      `}

      <!-- LAST PLAYED ON THIS COURT -->
      <div style="padding:10px 18px;border-top:1px solid var(--border-subtle);background:var(--bg-elevated);font-size:0.75rem;display:flex;align-items:center;justify-content:space-between;">
        <div style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:180px;color:var(--txt-muted);" title="${c.last_team1 ? c.last_team1 + ' (' + c.last_score1 + ') vs ' + c.last_team2 + ' (' + c.last_score2 + ')' : 'No completed matches on this court yet'}">
          ${c.last_team1 ? `
            <i class="fas fa-history text-green me-1"></i>
            <span>Last: <strong>${c.last_team1}</strong> vs <strong>${c.last_team2}</strong> (${c.last_score1}-${c.last_score2})</span>
          ` : `
            <i class="fas fa-minus text-muted me-1"></i> <span>No matches yet</span>
          `}
        </div>
        <button class="btn btn-ghost btn-xs" onclick="openCourtHistory(${c.id}, '${esc(c.name)}')" title="View complete match history for this court">
          <i class="fas fa-clock-rotate-left"></i> History
        </button>
      </div>

      <!-- QUICK STATUS TOGGLES -->
      <div class="court-actions">
        <button class="btn btn-xs" style="flex:1;background:rgba(16,185,129,0.1);border:1px solid rgba(16,185,129,0.25);color:var(--clr-green);"
          onclick="updateCourtStatus(${c.id},'available')">
          <i class="fas fa-check"></i> Free
        </button>
        <button class="btn btn-xs" style="flex:1;background:rgba(239,68,68,0.1);border:1px solid rgba(239,68,68,0.25);color:var(--clr-red);"
          onclick="updateCourtStatus(${c.id},'in_use')">
          <i class="fas fa-play"></i> In Use
        </button>
        <button class="btn btn-xs" style="flex:1;background:rgba(245,158,11,0.1);border:1px solid rgba(245,158,11,0.25);color:var(--clr-amber);"
          onclick="updateCourtStatus(${c.id},'maintenance')">
          <i class="fas fa-wrench"></i> Maint.
        </button>
      </div>
    </div>
  `;
  }).join('');
}

async function assignQueueMatchToCourt(courtId, matchId, courtName) {
  const res = await api('api/courts.php?action=assign_match', 'POST', { court_id: courtId, match_id: matchId });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(`Match sent to ${courtName}!`, 'success');
  loadCourts();
  loadMatches();
}

let currentCourtTeamsBracket = 'all';

function filterCourtTeamsByBracket(bracketId) {
  currentCourtTeamsBracket = String(bracketId);
  renderCourtsTeamsRoster(allTeams || [], window.playingTeamCourtMap || {});
}

function renderCourtsTeamsRoster(teams, playingMap) {
  const container = document.getElementById('courtsTeamsTableContainer');
  const countBadge = document.getElementById('courtsTeamsCount');
  const playingBadge = document.getElementById('courtsPlayingBadge');
  const playingCountEl = document.getElementById('courtsPlayingCount');
  const pillsEl = document.getElementById('courtTeamsFilterPills');
  if (!container) return;

  const list = teams || [];
  const pMap = playingMap || {};
  const playingCount = list.filter(t => Boolean(pMap[String(t.id)])).length;

  if (countBadge) countBadge.textContent = list.length;
  if (playingBadge && playingCountEl) {
    playingBadge.style.display = playingCount > 0 ? 'inline-flex' : 'none';
    playingCountEl.textContent = playingCount;
  }

  // Render bracket filter pills with pair counts
  if (pillsEl) {
    const brackets = window.cachedBracketsList || [];
    const counts = {};
    list.forEach(t => { counts[String(t.bracket_id)] = (counts[String(t.bracket_id)] || 0) + 1; });
    const fmt = (n) => `${n} ${n === 1 ? 'pair' : 'pairs'}`;
    const isAll = currentCourtTeamsBracket === 'all';
    pillsEl.innerHTML =
      `<div class="filter-pill ${isAll ? 'pill-active-all' : ''}" onclick="filterCourtTeamsByBracket('all')">All Teams <span class="badge ${list.length > 0 ? 'badge-in_progress' : 'badge-pending'}" style="margin-left:4px;font-size:0.7rem;">${fmt(list.length)}</span></div>` +
      brackets.map(b => {
        const cnt = counts[String(b.id)] || 0;
        const isAct = String(currentCourtTeamsBracket) === String(b.id);
        const activeKey = ['A', 'B', 'C', 'D'].includes(b.name) ? b.name : 'custom';
        return `<div class="filter-pill ${isAct ? 'pill-active-' + activeKey : ''}" onclick="filterCourtTeamsByBracket('${b.id}')"><span class="b-avatar ba-${b.name}" style="width:18px;height:18px;font-size:0.65rem;">${b.name}</span>Bracket ${b.name} <span class="badge ${cnt > 0 ? 'badge-in_progress' : 'badge-pending'}" style="margin-left:4px;font-size:0.7rem;">${fmt(cnt)}</span></div>`;
      }).join('');
  }

  const q = (document.getElementById('courtTeamsSearchInput')?.value || '').trim().toLowerCase();
  const filtered = (currentCourtTeamsBracket === 'all'
    ? list
    : list.filter(t => String(t.bracket_id) === String(currentCourtTeamsBracket))
  ).filter(t => {
    if (!q) return true;
    const hay = `${t.player1 || ''} ${t.player2 || ''} bracket ${t.bracket_name || ''}`.toLowerCase();
    return hay.includes(q);
  });

  if (filtered.length === 0) {
    container.innerHTML = `<div class="empty-state" style="padding:28px 20px;"><p style="font-size:0.85rem;">${q ? 'No players matched your search.' : 'No checked-in teams in this bracket yet.'}</p></div>`;
    return;
  }

  container.innerHTML = `<table class="data-table">
    <thead><tr>
      <th>Bracket</th>
      <th>Pair</th>
      <th>Player 1</th>
      <th>Player 2</th>
      <th style="text-align:center;">Games</th>
      <th style="text-align:center;">Status</th>
      <th class="text-right">Actions</th>
    </tr></thead>
    <tbody>
    ${filtered.map(t => {
      const played = parseInt(t.games_played || 0);
      const limit  = parseInt(t.game_limit ?? 10);
      const isUnlimited = limit === 0;
      const atLimit = !isUnlimited && played >= limit;
      const activeCourt = pMap[String(t.id)] || null;
      const prepCourt   = !activeCourt ? ((window.preparedTeamCourtMap || {})[String(t.id)] || null) : null;
      return `<tr style="${activeCourt ? 'background:rgba(16,185,129,0.07);' : (prepCourt ? 'background:rgba(245,158,11,0.06);' : '')}">
        <td><span class="b-avatar ba-${t.bracket_name}">${t.bracket_name}</span></td>
        <td style="font-weight:600;">
          ${t.player1} <span style="color:var(--txt-muted);">/</span> ${t.player2}
        </td>
        <td>${t.player1}</td>
        <td>${t.player2}</td>
        <td style="text-align:center;">
          <span class="badge ${atLimit ? 'badge-limit' : 'badge-in_progress'}">
            ${played} / ${isUnlimited ? '∞' : limit}${atLimit ? ' (MAX)' : ''}
          </span>
        </td>
        <td style="text-align:center;white-space:nowrap;">
          ${activeCourt
            ? `<span class="badge badge-available" style="display:inline-flex;align-items:center;gap:5px;"><span class="live-dot" style="width:6px;height:6px;"></span> Playing • Court ${activeCourt}</span>`
            : prepCourt
              ? `<span class="badge" style="background:rgba(245,158,11,0.2);color:var(--clr-amber);border:1px solid rgba(245,158,11,0.38);"><i class="fas fa-clipboard-list me-1"></i>Prepared • Court ${prepCourt}</span>`
              : `<span class="badge badge-pending">Waiting</span>`}
        </td>
        <td class="text-right" style="white-space:nowrap;">
          <div style="display:inline-flex;align-items:center;gap:6px;">
            ${activeCourt
              ? `<span class="badge badge-available" style="font-size:0.72rem;padding:5px 10px;"><i class="fas fa-table-tennis-paddle-ball me-1"></i> Playing</span>`
              : `<button class="btn btn-green btn-xs" onclick="openSendToCourtModal(${t.id})" title="Proceed this pair to a court"><i class="fas fa-play"></i> Court</button>`}
            <button class="btn btn-ghost btn-sm btn-icon" onclick="openTransferBracketModal(${t.id})" title="Transfer to another bracket"><i class="fas fa-right-left"></i></button>
            <button class="btn btn-ghost btn-sm btn-icon" onclick="openEditTeamModal(${t.id})" title="Edit player names"><i class="fas fa-pen"></i></button>
            <button class="btn btn-danger btn-sm btn-icon" onclick="deleteTeam(${t.id})" title="Check out team"><i class="fas fa-trash"></i></button>
          </div>
        </td>
      </tr>`;
    }).join('')}
    </tbody>
  </table>`;
}

// Live auto-sync Courts & Waiting Queue so mobile referee score submissions update immediately
function isUiBusyForAutoRefresh() {
  if (document.querySelector('.modal.show')) return true;
  const tag = (document.activeElement?.tagName || '').toUpperCase();
  return tag === 'SELECT' || tag === 'INPUT' || tag === 'TEXTAREA';
}

async function silentSyncCourts() {
  if (isUiBusyForAutoRefresh()) return;
  if (currentTab === 'courts') {
    await loadCourts(true);
  } else if (currentTab === 'matches') {
    await loadMatches(true);
  } else if (currentTab === 'standings') {
    await loadStandings();
  }
}

setInterval(silentSyncCourts, 4000);

if (typeof BroadcastChannel !== 'undefined') {
  const courtSyncCh = new BroadcastChannel('dkp_court_sync');
  courtSyncCh.onmessage = (ev) => {
    const t = ev?.data?.type;
    if (t === 'score_submitted' || t === 'match_started') {
      loadCourts();
      loadMatches();
      loadStandings();
      loadPlayoffs();
    } else if (t === 'live_score' && currentTab === 'courts' && !isUiBusyForAutoRefresh()) {
      loadCourts();
    }
  };
}

async function addCourt() {
  const name = document.getElementById('courtName').value.trim();
  const bracket_id = document.getElementById('courtBracket').value || null;
  if (!name) { toast('Please enter a court name', 'error'); return; }
  await api('api/courts.php', 'POST', { name, bracket_id });
  document.getElementById('courtName').value = '';
  document.getElementById('courtBracket').value = '';
  closeModal('addCourtModal');
  toast(`Court "${name}" added!`);
  loadCourts();
}

function openEditCourtModal(id) {
  const court = (window.cachedCourtsList || []).find(c => c.id == id);
  if (!court) return;
  document.getElementById('editCourtId').value = court.id;
  document.getElementById('editCourtName').value = court.name || '';
  openModal('editCourtModal');
  setTimeout(() => document.getElementById('editCourtName').focus(), 150);
}

function openRefereeQrModal(courtId) {
  const court = (window.cachedCourtsList || []).find(c => c.id == courtId);
  if (!court || !court.referee_token) {
    toast('Referee link not ready yet — please refresh.', 'error');
    return;
  }
  const base = window.location.href.replace(/[^/]*$/, '');
  const url = `${base}referee.php?court=${court.id}&token=${encodeURIComponent(court.referee_token)}`;
  document.getElementById('refQrCourtName').textContent = `Court ${court.name}`;
  document.getElementById('refQrLinkInput').value = url;
  document.getElementById('refQrOpenBtn').href = url;
  document.getElementById('refQrImg').src = `https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=${encodeURIComponent(url)}`;
  openModal('refereeQrModal');
}

function copyRefereeLink() {
  const inp = document.getElementById('refQrLinkInput');
  if (!inp) return;
  navigator.clipboard?.writeText(inp.value).then(() => toast('Referee link copied!')).catch(() => {
    inp.select(); document.execCommand('copy'); toast('Referee link copied!');
  });
}

async function saveCourtEdit() {
  const id = document.getElementById('editCourtId').value;
  const name = document.getElementById('editCourtName').value.trim();
  if (!name) { toast('Please enter a court name or number', 'error'); return; }
  const res = await api('api/courts.php', 'PUT', { id, name });
  if (res.error) { toast(res.error, 'error'); return; }
  closeModal('editCourtModal');
  toast(`Court updated to "${name}"!`);
  loadCourts();
}

async function changeCourtBracket(courtId, bracketId) {
  const val = bracketId === 'open_play' ? 'open_play' : (bracketId ? parseInt(bracketId) : null);
  const res = await api('api/courts.php', 'PUT', { id: courtId, bracket_id: val });
  if (res.error) {
    toast(res.error, 'error');
    return;
  }
  if (val === 'open_play') {
    toast('Court is now exclusively set to Open Play!', 'info');
  } else if (val) {
    const foundBracket = (window.cachedBracketsList || []).find(b => b.id == val);
    const bLabel = foundBracket ? `Bracket ${foundBracket.name}` : `Bracket #${val}`;
    toast(`Court is now exclusively set to ${bLabel}!`, 'info');
  } else {
    toast('Court bracket restriction removed', 'info');
  }
  loadCourts();
  loadMatches();
}

async function startCourtMatch(courtId) {
  const selectEl = document.getElementById(`courtMatchSelect-${courtId}`);
  if (!selectEl || !selectEl.value) {
    toast('Please select a match to play on this court', 'error');
    return;
  }
  const matchId = parseInt(selectEl.value);
  const res = await api('api/courts.php?action=assign_match', 'POST', { court_id: courtId, match_id: matchId });
  if (res.error) {
    toast(res.error, 'error');
    return;
  }
  toast('Match started on court!', 'success');
  loadCourts();
  loadMatches();
}

function recordScoreFromCourtSelect(courtId) {
  const selectEl = document.getElementById(`courtMatchSelect-${courtId}`);
  if (!selectEl || !selectEl.value) {
    toast('Please select a match from the list', 'error');
    return;
  }
  const matchId = parseInt(selectEl.value);
  openScoreModalForMatch(matchId, courtId);
}

async function startCourtPlayoff(courtId) {
  const selectEl = document.getElementById(`courtPlayoffSelect-${courtId}`);
  if (!selectEl || !selectEl.value) {
    toast('Please select a playoff match to play', 'error');
    return;
  }
  const playoffId = parseInt(selectEl.value);
  const res = await api('api/courts.php?action=assign_playoff', 'POST', { court_id: courtId, playoff_id: playoffId });
  if (res.error) { toast(res.error, 'error'); return; }
  toast('Playoff match started on court!', 'success');
  loadCourts();
  loadPlayoffs();
}

function recordPlayoffFromCourtSelect(courtId) {
  const selectEl = document.getElementById(`courtPlayoffSelect-${courtId}`);
  if (!selectEl || !selectEl.value) {
    toast('Please select a playoff match from the list', 'error');
    return;
  }
  openPlayoffScoreModal(parseInt(selectEl.value), courtId);
}

function openCourtScoreModal(courtId, matchId, t1, t2) {
  openScoreModalForMatch(matchId, courtId);
}

async function cancelCourtMatch(courtId) {
  const yes = await confirm2(
    'Cancel Match',
    'Stop this match and return it to pending status?',
    'Cancel Match',
    'btn-danger',
    'fa-times'
  );
  if (!yes) return;
  const res = await api('api/courts.php?action=cancel_match', 'POST', { court_id: courtId });
  if (res.error) {
    toast(res.error, 'error');
    return;
  }
  toast('Match cancelled and court is now available', 'info');
  loadCourts();
  loadMatches();
  loadPlayoffs();
}

async function openCourtHistory(courtId, courtName) {
  document.getElementById('courtHistoryModalTitle').textContent = `${courtName} - Match History`;
  const content = document.getElementById('courtHistoryContent');
  content.innerHTML = `<div class="loading-state"><div class="spinner"></div><span>Loading history...</span></div>`;
  openModal('courtHistoryModal');

  const history = await api(`api/courts.php?action=court_history&court_id=${courtId}`);
  if (!history || history.length === 0) {
    content.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="fas fa-clock-rotate-left"></i></div><p>No completed matches on this court yet.</p></div>`;
    return;
  }

  content.innerHTML = `
    <table class="data-table">
      <thead>
        <tr>
          <th>Bracket</th>
          <th>Team 1</th>
          <th style="text-align:center;">Score</th>
          <th>Team 2</th>
          <th>Date / Time</th>
        </tr>
      </thead>
      <tbody>
        ${history.map(m => {
          const w1 = +m.team1_score > +m.team2_score;
          const w2 = +m.team2_score > +m.team1_score;
          const date = m.played_at ? new Date(m.played_at).toLocaleString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—';
          return `
            <tr>
              <td><span class="b-avatar ba-${m.bracket_name}">${m.bracket_name}</span></td>
              <td style="font-weight:${w1 ? '700' : '500'};color:${w1 ? 'var(--clr-green)' : 'inherit'};">
                ${w1 ? '<i class="fas fa-crown text-amber me-1"></i>' : ''}${m.team1_name}
              </td>
              <td style="text-align:center;">
                <span class="score-pill">
                  <span style="color:${w1 ? 'var(--clr-green)' : 'inherit'}">${m.team1_score}</span>
                  <span class="score-sep">:</span>
                  <span style="color:${w2 ? 'var(--clr-green)' : 'inherit'}">${m.team2_score}</span>
                </span>
              </td>
              <td style="font-weight:${w2 ? '700' : '500'};color:${w2 ? 'var(--clr-green)' : 'inherit'};">
                ${w2 ? '<i class="fas fa-crown text-amber me-1"></i>' : ''}${m.team2_name}
              </td>
              <td style="color:var(--txt-muted);font-size:0.8rem;">${date}</td>
            </tr>
          `;
        }).join('')}
      </tbody>
    </table>
  `;
}

async function updateCourtStatus(id, status) {
  await api('api/courts.php', 'PUT', { id, status });
  loadCourts();
  const labels = { available: 'Available', in_use: 'In Use', maintenance: 'Maintenance' };
  toast(`Court status updated to ${labels[status]}`, 'info');
}

async function deleteCourt(id) {
  const yes = await confirm2(
    'Delete Court',
    'Are you sure you want to permanently delete this court?',
    'Delete Court',
    'btn-danger',
    'fa-trash'
  );
  if (!yes) return;
  const res = await api('api/courts.php', 'DELETE', { id });
  if (res.error) { toast(res.error, 'error'); return; }
  toast('Court deleted', 'info');
  loadCourts();
  loadMatches();
}

/* ═══════════════════════════════════════════
   TEAMS
═══════════════════════════════════════════ */
let allTeams = [];
let pendingCheckInTeams = [];
let checkedOutTeams = [];
async function loadTeams() {
  const [pendingCheckIn, active, checkedOut] = await Promise.all([
    api(`api/teams.php?category=${currentCategory}&checked_in=0&checked_out=0`),
    api(`api/teams.php?category=${currentCategory}&checked_in=1&checked_out=0`),
    api(`api/teams.php?category=${currentCategory}&checked_out=1`)
  ]);
  pendingCheckInTeams = pendingCheckIn || [];
  allTeams = active || [];
  checkedOutTeams = checkedOut || [];
  renderCheckInTeams(pendingCheckInTeams);
  applyActiveTeamsFilter();
  renderCheckedOutTeams(checkedOutTeams);
  updateBracketPairCounts();
  const sel = document.getElementById('historyTeamFilter');
  sel.innerHTML = '<option value="">All Teams</option>';
  allTeams.forEach(t => {
    sel.innerHTML += `<option value="${t.id}">${t.player1} / ${t.player2} (${t.bracket_name})</option>`;
  });
}

function renderCheckInTeams(teams) {
  const badge = document.getElementById('checkInCountBadge');
  if (badge) badge.textContent = teams.length;
  const allBtn = document.getElementById('checkInAllBtn');
  if (allBtn) allBtn.style.display = teams.length > 0 ? 'inline-flex' : 'none';
  const c = document.getElementById('checkInTableContainer');
  if (!c) return;
  if (teams.length === 0) {
    c.innerHTML = `<div class="empty-state" style="padding:24px 20px;"><p style="font-size:0.84rem;">No players waiting for check-in. Click <strong>Add Team</strong> to register a pair.</p></div>`;
    return;
  }
  const q = (document.getElementById('checkInSearchInput')?.value || '').trim().toLowerCase();
  const filtered = q
    ? teams.filter(t => `${t.player1 || ''} ${t.player2 || ''} bracket ${t.bracket_name || ''}`.toLowerCase().includes(q))
    : teams;
  if (filtered.length === 0) {
    c.innerHTML = `<div class="empty-state" style="padding:24px 20px;"><p style="font-size:0.84rem;">No check-in players matched "<strong>${q.replace(/</g,'&lt;')}</strong>".</p></div>`;
    return;
  }
  c.innerHTML = `<table class="data-table">
    <thead><tr>
      <th>Bracket</th>
      <th>Pair</th>
      <th>Player 1</th>
      <th>Player 2</th>
      <th>Registered At</th>
      <th class="text-right">Actions</th>
    </tr></thead>
    <tbody>
    ${filtered.map(t => {
      const dt = t.created_at ? new Date(t.created_at).toLocaleString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—';
      return `<tr>
        <td><span class="b-avatar ba-${t.bracket_name}">${t.bracket_name}</span></td>
        <td style="font-weight:600;">${t.player1} <span style="color:var(--txt-muted);">/</span> ${t.player2}</td>
        <td>${t.player1}</td>
        <td>${t.player2}</td>
        <td style="font-size:0.8rem;color:var(--txt-muted);">${dt}</td>
        <td class="text-right" style="white-space:nowrap;">
          <div style="display:inline-flex;align-items:center;gap:6px;">
            <button class="btn btn-green btn-xs" onclick="checkInTeam(${t.id})" title="Check in team to Bracket ${t.bracket_name}">
              <i class="fas fa-check"></i> Check In
            </button>
            <button class="btn btn-ghost btn-sm btn-icon" onclick="openTransferBracketModal(${t.id})" title="Transfer to another bracket"><i class="fas fa-right-left"></i></button>
            <button class="btn btn-ghost btn-sm btn-icon" onclick="openEditTeamModal(${t.id})" title="Edit player names"><i class="fas fa-pen"></i></button>
            <button class="btn btn-danger btn-sm btn-icon" onclick="permanentDeleteTeam(${t.id})" title="Remove from check-in"><i class="fas fa-trash"></i></button>
          </div>
        </td>
      </tr>`;
    }).join('')}
    </tbody>
  </table>`;
}

async function checkInTeam(id) {
  const res = await api('api/teams.php?action=checkin', 'PUT', { id });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'Team checked in!', 'success');
  loadTeams();
  loadMatches();
  loadStandings();
  loadPlayoffs();
}

async function checkInAllTeams() {
  if (pendingCheckInTeams.length === 0) return;
  const res = await api('api/teams.php?action=checkin_all', 'PUT', { category: currentCategory });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'All teams checked in!', 'success');
  loadTeams();
  loadMatches();
  loadStandings();
  loadPlayoffs();
}

function renderCheckedOutTeams(teams) {
  const badge = document.getElementById('checkedOutCountBadge');
  if (badge) badge.textContent = teams.length;
  const c = document.getElementById('checkedOutTableContainer');
  if (!c) return;
  if (teams.length === 0) {
    c.innerHTML = `<div class="empty-state" style="padding:28px 20px;"><p style="font-size:0.84rem;">No checked-out players in this category.</p></div>`;
    return;
  }
  c.innerHTML = `<table class="data-table">
    <thead><tr>
      <th>Bracket</th>
      <th>Pair</th>
      <th>Checked Out At</th>
      <th class="text-right">Actions</th>
    </tr></thead>
    <tbody>
    ${teams.map(t => {
      const dt = t.checked_out_at ? new Date(t.checked_out_at).toLocaleString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—';
      return `<tr>
        <td><span class="b-avatar ba-${t.bracket_name}">${t.bracket_name}</span></td>
        <td style="font-weight:600;color:var(--txt-secondary);">${t.player1} <span style="color:var(--txt-muted);">/</span> ${t.player2}</td>
        <td style="font-size:0.8rem;color:var(--txt-muted);">${dt}</td>
        <td class="text-right" style="white-space:nowrap;">
          <button class="btn btn-green btn-xs" onclick="restoreTeam(${t.id})" title="Restore team back to Bracket ${t.bracket_name}">
            <i class="fas fa-rotate-left"></i> Restore
          </button>
          <button class="btn btn-danger btn-xs btn-icon ms-1" onclick="permanentDeleteTeam(${t.id})" title="Permanently delete team">
            <i class="fas fa-trash"></i>
          </button>
        </td>
      </tr>`;
    }).join('')}
    </tbody>
  </table>`;
}

function renderTeams(teams) {
  const badge = document.getElementById('activeTeamsCountBadge');
  if (badge) badge.textContent = allTeams.length;
  const c = document.getElementById('teamsTableContainer');
  if (teams.length === 0) {
    c.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="fas fa-users"></i></div><p>No checked-in teams in this bracket yet.</p></div>`;
    return;
  }
  c.innerHTML = `<table class="data-table">
    <thead><tr>
      <th>Bracket</th>
      <th>Pair</th>
      <th>Player 1</th>
      <th>Player 2</th>
      <th style="text-align:center;">Games</th>
      <th class="text-right">Actions</th>
    </tr></thead>
    <tbody>
    ${teams.map(t => {
      const played = parseInt(t.games_played || 0);
      const limit  = parseInt(t.game_limit ?? 10);
      const isUnlimited = limit === 0;
      const atLimit = !isUnlimited && played >= limit;
      const activeCourt = (window.playingTeamCourtMap || {})[String(t.id)] || null;
      const prepCourt   = !activeCourt ? ((window.preparedTeamCourtMap || {})[String(t.id)] || null) : null;
      return `
      <tr style="${activeCourt ? 'background:rgba(16,185,129,0.07);' : (prepCourt ? 'background:rgba(245,158,11,0.06);' : '')}">
        <td><span class="b-avatar ba-${t.bracket_name}">${t.bracket_name}</span></td>
        <td style="font-weight:600;">
          ${t.player1} <span style="color:var(--txt-muted);">/</span> ${t.player2}
          ${activeCourt
            ? `<span class="badge badge-available ms-2" style="font-size:0.68rem;"><i class="fas fa-circle" style="font-size:0.45rem;margin-right:4px;"></i>Playing • Court ${activeCourt}</span>`
            : prepCourt
              ? `<span class="badge ms-2" style="font-size:0.68rem;background:rgba(245,158,11,0.2);color:var(--clr-amber);border:1px solid rgba(245,158,11,0.38);"><i class="fas fa-clipboard-list me-1"></i>Prepared • Court ${prepCourt}</span>`
              : ''}
        </td>
        <td>${t.player1}</td>
        <td>${t.player2}</td>
        <td style="text-align:center;">
          <span class="badge ${atLimit ? 'badge-limit' : 'badge-in_progress'}" title="${isUnlimited ? `${played} games played (Unlimited)` : `${played} of ${limit} games played`}">
            ${played} / ${isUnlimited ? '∞' : limit}${atLimit ? ' (MAX)' : ''}
          </span>
        </td>
        <td class="text-right" style="white-space:nowrap;">
          <div style="display:inline-flex;align-items:center;gap:6px;">
            ${activeCourt
              ? `<span class="badge badge-available" style="font-size:0.72rem;padding:5px 10px;"><i class="fas fa-table-tennis-paddle-ball me-1"></i> Playing</span>`
              : `<button class="btn btn-green btn-xs" onclick="openSendToCourtModal(${t.id})" title="Proceed this pair to a court"><i class="fas fa-play"></i> Court</button>`}
            <button class="btn btn-ghost btn-sm btn-icon" onclick="openTransferBracketModal(${t.id})" title="Transfer to another bracket"><i class="fas fa-right-left"></i></button>
            <button class="btn btn-ghost btn-sm btn-icon" onclick="openEditTeamModal(${t.id})" title="Edit player names"><i class="fas fa-pen"></i></button>
            <button class="btn btn-danger btn-sm btn-icon" onclick="deleteTeam(${t.id})" title="Check out team"><i class="fas fa-trash"></i></button>
          </div>
        </td>
      </tr>`;
    }).join('')}
    </tbody>
  </table>`;
}

let currentActiveTeamsBracket = 'all';

function applyActiveTeamsFilter() {
  const q = (document.getElementById('activeTeamsSearchInput')?.value || '').trim().toLowerCase();
  const base = currentActiveTeamsBracket === 'all'
    ? allTeams
    : allTeams.filter(t => String(t.bracket_id) === String(currentActiveTeamsBracket));
  const filtered = q
    ? base.filter(t => `${t.player1 || ''} ${t.player2 || ''} bracket ${t.bracket_name || ''}`.toLowerCase().includes(q))
    : base;
  renderTeams(filtered);
}

function filterTeamsByBracket(bracketId, el) {
  currentActiveTeamsBracket = String(bracketId);
  document.querySelectorAll('#teamFilterPills .filter-pill').forEach(p => {
    p.className = 'filter-pill';
  });
  const pkey = el.dataset.pkey || '';
  const activeKey = bracketId === 'all' ? 'all' : (['A', 'B', 'C', 'D'].includes(pkey) ? pkey : 'custom');
  el.className = `filter-pill pill-active-${activeKey}`;
  applyActiveTeamsFilter();
}

async function addTeam() {
  const bracket_id = document.getElementById('teamBracket').value;
  const player1 = document.getElementById('player1').value.trim();
  const player2 = document.getElementById('player2').value.trim();
  if (!player1 || !player2) { toast('Please enter both player names', 'error'); return; }
  await api('api/teams.php', 'POST', { bracket_id, player1, player2, category: currentCategory });
  document.getElementById('player1').value = '';
  document.getElementById('player2').value = '';
  document.getElementById('teamPreview').textContent = '— / —';
  document.getElementById('player1').focus();
  toast(`${player1} / ${player2} added to Check-In table!`);
  loadTeams();
}

async function deleteTeam(id) {
  const yes = await confirm2(
    'Check Out Team',
    'Move this pair to Checked-Out Players? You can restore them back to their bracket anytime.',
    'Check Out',
    'btn-danger',
    'fa-user-minus'
  );
  if (!yes) return;
  const res = await api('api/teams.php', 'DELETE', { id });
  if (res.error) { toast(res.error, 'error'); return; }
  toast('Team moved to Checked-Out Players', 'info');
  loadTeams();
  loadMatches();
  loadStandings();
  loadPlayoffs();
}

async function restoreTeam(id) {
  const res = await api('api/teams.php?action=restore', 'PUT', { id });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'Team restored!', 'success');
  loadTeams();
  loadMatches();
  loadStandings();
  loadPlayoffs();
}

async function permanentDeleteTeam(id) {
  const yes = await confirm2(
    'Permanently Delete Team',
    'This will permanently remove this team and all their match records. This cannot be undone.',
    'Delete Forever',
    'btn-danger',
    'fa-trash'
  );
  if (!yes) return;
  const res = await api('api/teams.php?permanent=1', 'DELETE', { id });
  if (res.error) { toast(res.error, 'error'); return; }
  toast('Team permanently deleted', 'info');
  loadTeams();
  loadMatches();
  loadStandings();
  loadPlayoffs();
}

// Live preview in Add Team modal
['player1','player2'].forEach(id => {
  document.getElementById(id).addEventListener('input', () => {
    const p1 = document.getElementById('player1').value || '—';
    const p2 = document.getElementById('player2').value || '—';
    document.getElementById('teamPreview').textContent = `${p1} / ${p2}`;
  });
});

// Live preview in Edit Team modal
['editPlayer1','editPlayer2'].forEach(id => {
  document.getElementById(id).addEventListener('input', () => {
    const p1 = document.getElementById('editPlayer1').value || '—';
    const p2 = document.getElementById('editPlayer2').value || '—';
    document.getElementById('editTeamPreview').textContent = `${p1} / ${p2}`;
  });
});

function openEditTeamModal(id) {
  const team = allTeams.find(t => t.id == id) || pendingCheckInTeams.find(t => t.id == id);
  if (!team) return;
  document.getElementById('editTeamId').value = team.id;
  document.getElementById('editPlayer1').value = team.player1 || '';
  document.getElementById('editPlayer2').value = team.player2 || '';
  document.getElementById('editTeamPreview').textContent = `${team.player1 || '—'} / ${team.player2 || '—'}`;
  openModal('editTeamModal');
  setTimeout(() => document.getElementById('editPlayer1').focus(), 150);
}

function openTransferBracketModal(id) {
  const team = allTeams.find(t => t.id == id) || pendingCheckInTeams.find(t => t.id == id);
  if (!team) return;
  if ((window.playingTeamCourtMap || {})[String(team.id)]) {
    toast('Finish or cancel this pair\'s active court match before transferring brackets.', 'error');
    return;
  }

  document.getElementById('transferTeamId').value = team.id;
  document.getElementById('transferTeamLabel').innerHTML =
    `<span class="b-avatar ba-${team.bracket_name}" style="width:22px;height:22px;font-size:0.7rem;display:inline-flex;margin-right:8px;">${team.bracket_name}</span>${team.player1} / ${team.player2} <span style="font-size:0.75rem;color:var(--txt-muted);font-weight:600;margin-left:6px;">(Currently Bracket ${team.bracket_name})</span>`;

  const brackets = window.cachedBracketsList || [];
  const counts = getBracketPairCounts();
  const otherBrackets = brackets.filter(b => String(b.id) !== String(team.bracket_id));
  const defaultTarget = otherBrackets[0] ? String(otherBrackets[0].id) : String(team.bracket_id);
  document.getElementById('transferTargetBracketId').value = defaultTarget;

  const grid = document.getElementById('transferBracketGrid');
  grid.innerHTML = brackets.map(b => {
    const isCurrent = String(b.id) === String(team.bracket_id);
    const isSelected = String(b.id) === defaultTarget;
    const cnt = counts[String(b.id)] || 0;
    return `
      <div class="bracket-pick-btn ${isSelected ? 'selected' : ''}" data-bval="${b.id}"
        style="${isCurrent ? 'opacity:0.48;cursor:not-allowed;' : ''}"
        onclick="${isCurrent ? '' : `selectTransferBracketPick('${b.id}')`}">
        <span class="b-avatar ba-${b.name}">${b.name}</span>
        <span>Bracket ${b.name}${isCurrent ? ' (Current)' : ''}</span>
        <span style="margin-left:auto;font-size:0.72rem;color:var(--txt-muted);font-weight:600;">${formatPairLabel(cnt)}</span>
      </div>
    `;
  }).join('');

  document.getElementById('transferSubmitBtn').disabled = otherBrackets.length === 0;
  openModal('transferBracketModal');
}

function selectTransferBracketPick(bracketId) {
  document.getElementById('transferTargetBracketId').value = bracketId;
  document.querySelectorAll('#transferBracketGrid .bracket-pick-btn').forEach(btn => {
    btn.classList.toggle('selected', String(btn.dataset.bval) === String(bracketId));
  });
}

async function submitTransferBracket() {
  const id = document.getElementById('transferTeamId').value;
  const bracket_id = document.getElementById('transferTargetBracketId').value;
  if (!id || !bracket_id) return;
  const res = await api('api/teams.php?action=transfer_bracket', 'PUT', { id, bracket_id });
  if (res.error) { toast(res.error, 'error'); return; }
  closeModal('transferBracketModal');
  toast(res.message || 'Pair transferred!', 'success');
  loadTeams();
  loadCourts();
  loadMatches();
  loadStandings();
  loadPlayoffs();
}

async function openSendToCourtModal(teamId) {
  const team = allTeams.find(t => t.id == teamId);
  if (!team) return;

  const [courts, allCatMatches, playoffsData] = await Promise.all([
    api('api/courts.php'),
    api(`api/matches.php?category=${currentCategory}`),
    api(`api/playoffs.php?category=${currentCategory}`)
  ]);

  document.getElementById('stcTeam1Id').value = team.id;
  document.getElementById('stcTeam1Label').innerHTML = `<span class="b-avatar ba-${team.bracket_name}" style="width:22px;height:22px;font-size:0.7rem;display:inline-flex;margin-right:8px;">${team.bracket_name}</span>${team.player1} / ${team.player2}`;

  const courtNameById = {};
  (courts || []).forEach(ct => { courtNameById[String(ct.id)] = ct.name; });

  // Track ALL teams currently in-game (with their court name), completed H2H scores, and pending matches vs Team 1
  const busyCourtByTeam = {};
  const pendingOppIds = new Set();
  const playedScoresByOpp = {}; // oppId -> ["11-7", ...]

  (allCatMatches || []).forEach(m => {
    const t1 = String(m.team1_id);
    const t2 = String(m.team2_id);
    const me = String(team.id);
    if (m.status === 'in_progress') {
      const cName = m.court_name || courtNameById[String(m.court_id)] || 'Court';
      busyCourtByTeam[t1] = cName;
      busyCourtByTeam[t2] = cName;
    } else if (m.status === 'pending') {
      if (t1 === me) pendingOppIds.add(t2);
      if (t2 === me) pendingOppIds.add(t1);
    } else if (m.status === 'completed') {
      if (t1 === me) {
        (playedScoresByOpp[t2] = playedScoresByOpp[t2] || []).push(`${m.team1_score}-${m.team2_score}`);
      } else if (t2 === me) {
        (playedScoresByOpp[t1] = playedScoresByOpp[t1] || []).push(`${m.team2_score}-${m.team1_score}`);
      }
    }
  });
  (playoffsData?.matches || []).forEach(pm => {
    if (pm.status === 'in_progress') {
      const cName = pm.court_name || courtNameById[String(pm.court_id)] || 'Court';
      if (pm.team1_id) busyCourtByTeam[String(pm.team1_id)] = cName;
      if (pm.team2_id) busyCourtByTeam[String(pm.team2_id)] = cName;
    }
  });

  if (busyCourtByTeam[String(team.id)]) {
    toast(`This pair is currently playing on Court ${busyCourtByTeam[String(team.id)]}!`, 'error');
    return;
  }

  // Include ALL checked-in pairs in the same bracket (even in-game or already played)
  const bracketPeers = allTeams
    .filter(t => String(t.bracket_id) === String(team.bracket_id) && String(t.id) !== String(team.id))
    .map(o => {
      const oid = String(o.id);
      const scores = playedScoresByOpp[oid] || [];
      return {
        ...o,
        hasPlayed: scores.length > 0,
        scoreText: scores.join(', '),
        hasPending: pendingOppIds.has(oid),
        inGameCourt: busyCourtByTeam[oid] || null
      };
    })
    .sort((a, b) =>
      (a.hasPlayed === b.hasPlayed ? 0 : (a.hasPlayed ? 1 : -1)) ||
      ((a.inGameCourt ? 1 : 0) - (b.inGameCourt ? 1 : 0)) ||
      ((b.hasPending ? 1 : 0) - (a.hasPending ? 1 : 0)) ||
      (parseInt(a.games_played || 0) - parseInt(b.games_played || 0))
    );

  const unplayedAvail  = bracketPeers.filter(o => !o.hasPlayed && !o.inGameCourt);
  const unplayedInGame = bracketPeers.filter(o => !o.hasPlayed && o.inGameCourt);
  const alreadyPlayed  = bracketPeers.filter(o => o.hasPlayed);
  const selectableCount = bracketPeers.filter(o => !o.inGameCourt).length;

  // Render visual Matchup Tracker checklist
  const countsEl = document.getElementById('stcMatchupCounts');
  const listEl   = document.getElementById('stcMatchupList');
  const unplayedTotal = unplayedAvail.length + unplayedInGame.length;
  if (countsEl) {
    countsEl.innerHTML = `
      <span>Bracket ${team.bracket_name} Matchups</span>
      <span style="display:inline-flex;gap:6px;">
        <span class="badge badge-available" style="font-size:0.68rem;">Not Played: ${unplayedTotal}</span>
        <span class="badge badge-pending" style="font-size:0.68rem;">Played: ${alreadyPlayed.length}</span>
      </span>
    `;
  }
  if (listEl) {
    if (bracketPeers.length === 0) {
      listEl.innerHTML = `<div style="font-size:0.8rem;color:var(--txt-muted);text-align:center;padding:6px;">No other pairs in Bracket ${team.bracket_name}.</div>`;
    } else {
      listEl.innerHTML = bracketPeers.map(o => {
        const statusBadges = [
          o.hasPlayed
            ? `<span class="badge badge-in_progress" style="font-size:0.66rem;">✓ Played (${o.scoreText})</span>`
            : `<span class="badge badge-available" style="font-size:0.66rem;">★ Not Played Yet</span>`,
          o.inGameCourt
            ? `<span class="badge" style="font-size:0.66rem;background:rgba(245,158,11,0.2);color:var(--clr-amber);border:1px solid rgba(245,158,11,0.4);">🎮 In-Game • Court ${o.inGameCourt}</span>`
            : ''
        ].filter(Boolean).join(' ');
        return `
          <div onclick="document.getElementById('stcOpponentSelect').value='${o.id}'; syncSendToCourtButtons();"
            style="display:flex;align-items:center;justify-content:space-between;gap:8px;padding:6px 8px;border-radius:6px;background:rgba(255,255,255,0.03);border:1px solid var(--border-subtle);cursor:pointer;">
            <div style="font-size:0.8rem;font-weight:700;color:var(--txt-primary);min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
              ${o.player1} / ${o.player2} <span style="color:var(--txt-muted);font-weight:500;">(${o.games_played || 0}g)</span>
            </div>
            <div style="display:inline-flex;gap:4px;flex-shrink:0;flex-wrap:wrap;justify-content:flex-end;">${statusBadges}</div>
          </div>
        `;
      }).join('');
    }
  }

  // Save modal lookup maps so syncSendToCourtButtons() knows which opponent or court is busy
  window._stcModalMeta = { busyCourtByTeam, courtFreeMap: {} };

  // Render grouped dropdown options (all selectable — busy opponents can still be Prepared!)
  const oppSel = document.getElementById('stcOpponentSelect');
  if (bracketPeers.length === 0) {
    oppSel.innerHTML = `<option value="">No opponents in Bracket ${team.bracket_name}</option>`;
  } else {
    let groupsHtml = '';
    if (unplayedAvail.length > 0) {
      groupsHtml += `<optgroup label="★ Not Played Yet — Available (${unplayedAvail.length})">` +
        unplayedAvail.map(o => `<option value="${o.id}">★ ${o.player1} / ${o.player2} (${o.games_played || 0}g) — Not Played Yet</option>`).join('') +
        `</optgroup>`;
    }
    if (unplayedInGame.length > 0) {
      groupsHtml += `<optgroup label="🎮 Not Played Yet — Currently In-Game (${unplayedInGame.length})">` +
        unplayedInGame.map(o => `<option value="${o.id}">🎮 ${o.player1} / ${o.player2} (${o.games_played || 0}g) — Not Played Yet [IN-GAME • Court ${o.inGameCourt}]</option>`).join('') +
        `</optgroup>`;
    }
    if (alreadyPlayed.length > 0) {
      groupsHtml += `<optgroup label="✓ Already Played (${alreadyPlayed.length})">` +
        alreadyPlayed.map(o => {
          const ig = o.inGameCourt ? ` [IN-GAME • Court ${o.inGameCourt}]` : '';
          return `<option value="${o.id}">✓ ${o.player1} / ${o.player2} (${o.games_played || 0}g) — Played (${o.scoreText})${ig}</option>`;
        }).join('') +
        `</optgroup>`;
    }
    oppSel.innerHTML = groupsHtml;
  }

  // Show ALL eligible courts for this bracket (Available courts first, then In-Use courts for Prepare!)
  const allBracketCourts = (courts || [])
    .filter(c =>
      c.status !== 'maintenance' &&
      Number(c.is_open_play) !== 1 &&
      (!c.bracket_id || String(c.bracket_id) === String(team.bracket_id))
    )
    .map(c => {
      const isFree = c.status === 'available' && !c.current_match_id && !c.active_playoff_id && !c.active_open_play_id;
      window._stcModalMeta.courtFreeMap[String(c.id)] = isFree;
      return { ...c, isFree };
    })
    .sort((a, b) => (a.isFree === b.isFree ? 0 : (a.isFree ? -1 : 1)));

  const courtSel = document.getElementById('stcCourtSelect');
  if (allBracketCourts.length === 0) {
    courtSel.innerHTML = `<option value="">No court configured for Bracket ${team.bracket_name}</option>`;
  } else {
    courtSel.innerHTML = allBracketCourts.map(c => {
      const tag = c.bracket_name ? `Bracket ${c.bracket_name}` : 'Unrestricted';
      const stateTxt = c.isFree
        ? '🟢 Available Now'
        : (c.active_prepared_match_id ? '⏳ In-Game • Has Prepared Match' : '⏳ In-Game (Can Prepare Next)');
      return `<option value="${c.id}">Court ${c.name} (${tag}) — ${stateTxt}</option>`;
    }).join('');
  }

  syncSendToCourtButtons();
  openModal('sendTeamToCourtModal');
}

function syncSendToCourtButtons() {
  const oppId   = document.getElementById('stcOpponentSelect')?.value || '';
  const courtId = document.getElementById('stcCourtSelect')?.value || '';
  const meta    = window._stcModalMeta || { busyCourtByTeam: {}, courtFreeMap: {} };

  const hasValidSelection = Boolean(oppId && courtId);
  const oppBusyCourt      = oppId ? (meta.busyCourtByTeam[String(oppId)] || null) : null;
  const isCourtFree       = courtId ? Boolean(meta.courtFreeMap[String(courtId)]) : false;

  const prepBtn = document.getElementById('stcPrepareBtn');
  const playBtn = document.getElementById('stcSubmitBtn');
  const hintEl  = document.getElementById('stcActionHint');

  if (prepBtn) prepBtn.disabled = !hasValidSelection;
  if (playBtn) playBtn.disabled = !(hasValidSelection && isCourtFree && !oppBusyCourt);

  if (hintEl) {
    if (!hasValidSelection) {
      hintEl.textContent = 'Select an opponent and a court above.';
    } else if (!isCourtFree && oppBusyCourt) {
      hintEl.innerHTML = `<span style="color:var(--clr-amber);"><i class="fas fa-clock me-1"></i>Both the court and opponent are currently in-game — click <strong>Prepare</strong> to stage them On-Deck!</span>`;
    } else if (!isCourtFree) {
      hintEl.innerHTML = `<span style="color:var(--clr-amber);"><i class="fas fa-clipboard-list me-1"></i>This court is currently in-game — click <strong>Prepare</strong> now, then click <strong>Play</strong> once the court finishes!</span>`;
    } else if (oppBusyCourt) {
      hintEl.innerHTML = `<span style="color:var(--clr-amber);"><i class="fas fa-clock me-1"></i>Opponent is currently in-game on Court ${oppBusyCourt} — click <strong>Prepare</strong> to queue them next!</span>`;
    } else {
      hintEl.innerHTML = `<span style="color:var(--clr-green);"><i class="fas fa-circle-check me-1"></i>Court is open! Click <strong>Proceed to Court</strong> to play now, or <strong>Prepare</strong> to stage On-Deck.</span>`;
    }
  }
}

async function submitPrepareTeamOnCourt() {
  const team1_id = document.getElementById('stcTeam1Id').value;
  const team2_id = document.getElementById('stcOpponentSelect').value;
  const court_id = document.getElementById('stcCourtSelect').value;
  if (!team1_id || !team2_id || !court_id) {
    toast('Please select an opponent and a court.', 'error');
    return;
  }
  const res = await api('api/courts.php?action=prepare_match', 'POST', {
    court_id, team1_id, team2_id, category: currentCategory
  });
  if (res.error) { toast(res.error, 'error'); return; }
  closeModal('sendTeamToCourtModal');
  toast(res.message || 'Match prepared on court!', 'success');
  switchTab('courts', document.getElementById('nav-courts'));
  loadTeams();
  loadMatches();
}

async function playPreparedMatch(courtId) {
  const res = await api('api/courts.php?action=play_prepared', 'POST', { court_id: courtId });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'Prepared match started!', 'success');
  loadCourts();
  loadTeams();
  loadMatches();
}

async function cancelPreparedMatch(courtId) {
  const res = await api('api/courts.php?action=cancel_prepared', 'POST', { court_id: courtId });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'Prepared match cleared.', 'info');
  loadCourts();
  loadTeams();
}

async function submitSendTeamToCourt() {
  const team1_id = document.getElementById('stcTeam1Id').value;
  const team2_id = document.getElementById('stcOpponentSelect').value;
  const court_id = document.getElementById('stcCourtSelect').value;
  if (!team1_id || !team2_id || !court_id) {
    toast('Please select an opponent and an available court.', 'error');
    return;
  }
  const res = await api('api/courts.php?action=quick_start_match', 'POST', {
    court_id, team1_id, team2_id, category: currentCategory
  });
  if (res.error) { toast(res.error, 'error'); return; }
  closeModal('sendTeamToCourtModal');
  toast(res.message || 'Match started on court!', 'success');
  switchTab('courts', document.getElementById('nav-courts'));
  loadTeams();
  loadMatches();
}

async function saveTeamEdit() {
  const id = document.getElementById('editTeamId').value;
  const player1 = document.getElementById('editPlayer1').value.trim();
  const player2 = document.getElementById('editPlayer2').value.trim();
  if (!player1 || !player2) { toast('Please enter both player names', 'error'); return; }
  const res = await api('api/teams.php', 'PUT', { id, player1, player2 });
  if (res.error) { toast(res.error, 'error'); return; }
  closeModal('editTeamModal');
  toast(`Updated to ${player1} / ${player2}!`);
  loadTeams();
  loadMatches();
  loadStandings();
  loadPlayoffs();
  loadCourts();
}

/* ═══════════════════════════════════════════
   MATCHES
═══════════════════════════════════════════ */
async function loadMatches(silent = false) {
  const bracketId = document.getElementById('matchBracketFilter').value;
  syncMatchBracketPills(bracketId);
  const url = bracketId
    ? `api/matches.php?bracket_id=${bracketId}&category=${currentCategory}`
    : `api/matches.php?category=${currentCategory}`;
  if (!silent) loading('matchesTableContainer');
  const matches = await api(url);
  const c = document.getElementById('matchesTableContainer');

  window.matchesDataMap = window.matchesDataMap || {};
  matches.forEach(m => { window.matchesDataMap[m.id] = m; });

  if (matches.length === 0) {
    c.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="fas fa-gamepad"></i></div><p>No matches yet. Add teams then click "Generate Round Robin".</p></div>`;
    return;
  }

  c.innerHTML = `<table class="data-table">
    <thead><tr>
      <th>Bracket</th>
      <th>Team 1</th>
      <th style="text-align:center;">Score</th>
      <th>Team 2</th>
      <th>Court</th>
      <th>Status</th>
      <th class="text-right">Action</th>
    </tr></thead>
    <tbody>
    ${matches.map(m => {
      const w1 = m.status === 'completed' && +m.team1_score > +m.team2_score;
      const w2 = m.status === 'completed' && +m.team2_score > +m.team1_score;
      return `<tr class="${w1||w2 ? 'row-winner' : ''}">
        <td><span class="b-avatar ba-${m.bracket_name}">${m.bracket_name}</span></td>
        <td>
          <div class="flex-center">
            ${w1 ? '<i class="fas fa-crown text-amber" style="font-size:0.8rem;"></i>' : ''}
            <span style="font-weight:${w1?'700':'500'};color:${w1?'var(--clr-green)':'inherit'};">${m.team1_name}</span>
          </div>
        </td>
        <td style="text-align:center;">
          ${m.status === 'completed'
            ? `<span class="score-pill"><span style="color:${w1?'var(--clr-green)':'inherit'}">${m.team1_score}</span><span class="score-sep">:</span><span style="color:${w2?'var(--clr-green)':'inherit'}">${m.team2_score}</span></span>`
            : `<span class="score-pending">— : —</span>`}
        </td>
        <td>
          <div class="flex-center">
            ${w2 ? '<i class="fas fa-crown text-amber" style="font-size:0.8rem;"></i>' : ''}
            <span style="font-weight:${w2?'700':'500'};color:${w2?'var(--clr-green)':'inherit'};">${m.team2_name}</span>
          </div>
        </td>
        <td><span style="color:var(--txt-muted);font-size:0.8rem;">${m.court_name || '—'}</span></td>
        <td><span class="badge badge-${m.status}">${m.status.replace('_',' ')}</span></td>
        <td class="text-right">
          <button class="btn btn-brand btn-sm" onclick="openScoreModalForMatch(${m.id})">
            <i class="fas fa-${m.status==='completed'?'pen':'plus'}"></i>
            ${m.status === 'completed' ? 'Edit' : 'Score'}
          </button>
        </td>
      </tr>`;
    }).join('')}
    </tbody>
  </table>`;
}

function esc(s) { return String(s || '').replace(/'/g, "\\'"); }

const scorePickerStates = {};

function initScorePicker(key, { containerId, input1Id, input2Id, team1Name, team2Name, s1, s2, defaultWinner = 1 }) {
  const n1 = (s1 !== null && s1 !== undefined && s1 !== '') ? parseInt(s1) : null;
  const n2 = (s2 !== null && s2 !== undefined && s2 !== '') ? parseInt(s2) : null;

  let winner = defaultWinner === 2 ? 2 : 1;
  let gameTo = 11;
  let loseScore = null;

  if (n1 !== null && n2 !== null && !isNaN(n1) && !isNaN(n2)) {
    winner = n1 >= n2 ? 1 : 2;
    const winVal = Math.max(n1, n2);
    gameTo = [11, 15, 21].includes(winVal) ? winVal : 11;
    loseScore = Math.min(n1, n2);
  }

  scorePickerStates[key] = {
    containerId,
    input1Id,
    input2Id,
    team1Name: team1Name || 'Team 1',
    team2Name: team2Name || 'Team 2',
    winner,
    gameTo,
    loseScore
  };
  renderScorePicker(key);
}

function renderScorePicker(key) {
  const st = scorePickerStates[key];
  if (!st) return;
  const container = document.getElementById(st.containerId);
  if (!container) return;

  const winName = st.winner === 1 ? st.team1Name : st.team2Name;
  const loseName = st.winner === 1 ? st.team2Name : st.team1Name;
  const winScore = st.gameTo;
  const loseDisplay = st.loseScore !== null ? st.loseScore : '—';

  const inp1 = document.getElementById(st.input1Id);
  const inp2 = document.getElementById(st.input2Id);
  if (st.loseScore !== null) {
    if (inp1) inp1.value = st.winner === 1 ? winScore : st.loseScore;
    if (inp2) inp2.value = st.winner === 2 ? winScore : st.loseScore;
  } else {
    if (inp1) inp1.value = '';
    if (inp2) inp2.value = '';
  }

  const loseButtons = Array.from({ length: st.gameTo }, (_, i) => `
    <button type="button" class="rr-lose-btn ${st.loseScore === i ? 'active' : ''}" onclick="setScorePickerLoseScore('${key}', ${i})">${i}</button>
  `).join('');

  container.innerHTML = `
    <div class="rr-stack">
      <div class="rr-row is-win">
        <div class="rr-row-left">
          <span class="rr-badge rr-badge-win">WIN</span>
          <span class="rr-team-name">${winName}</span>
        </div>
        <div class="rr-score-val">${winScore}</div>
      </div>
      <div class="rr-row">
        <div class="rr-row-left">
          <span class="rr-badge rr-badge-lose">LOSE</span>
          <span class="rr-team-name">${loseName}</span>
        </div>
        <div class="rr-score-val">${loseDisplay}</div>
      </div>
      <button type="button" class="rr-change-btn" onclick="toggleScorePickerWinner('${key}')">
        <i class="fas fa-right-left"></i> Change winner
      </button>
    </div>

    <div class="rr-section-label">Game to</div>
    <div class="rr-game-to-row">
      ${[11, 15, 21].map(g => `
        <button type="button" class="rr-game-to-btn ${st.gameTo === g ? 'active' : ''}" onclick="setScorePickerGameTo('${key}', ${g})">
          ${st.gameTo === g ? '<i class="fas fa-check"></i> ' : ''}${g}
        </button>
      `).join('')}
    </div>

    <div class="rr-section-label">LOSE SCORE</div>
    <div class="rr-lose-grid">${loseButtons}</div>
  `;
}

function toggleScorePickerWinner(key) {
  const st = scorePickerStates[key];
  if (!st) return;
  st.winner = st.winner === 1 ? 2 : 1;
  renderScorePicker(key);
}

function setScorePickerGameTo(key, gameTo) {
  const st = scorePickerStates[key];
  if (!st) return;
  st.gameTo = gameTo;
  if (st.loseScore !== null && st.loseScore >= gameTo) {
    st.loseScore = null;
  }
  renderScorePicker(key);
}

function setScorePickerLoseScore(key, score) {
  const st = scorePickerStates[key];
  if (!st) return;
  st.loseScore = score;
  renderScorePicker(key);
}

function openScoreModalForMatch(matchId, courtId = null, preselectedWinner = 1) {
  if (!matchId) return;
  const m = window.matchesDataMap ? window.matchesDataMap[matchId] : null;
  if (!m) {
    api('api/matches.php').then(matches => {
      matches.forEach(item => { window.matchesDataMap[item.id] = item; });
      const found = window.matchesDataMap[matchId];
      if (found) {
        openScoreModal(found.id, found.team1_name, found.team2_name, found.team1_score, found.team2_score, courtId || found.court_id, preselectedWinner);
      } else {
        toast('Match not found', 'error');
      }
    });
    return;
  }
  openScoreModal(m.id, m.team1_name, m.team2_name, m.team1_score, m.team2_score, courtId || m.court_id, preselectedWinner);
}

function openScoreModal(matchId, t1, t2, s1, s2, courtId = null, preselectedWinner = 1) {
  document.getElementById('scoreMatchId').value = matchId;

  initScorePicker('roundRobin', {
    containerId: 'scorePickerContainer',
    input1Id: 'team1Score',
    input2Id: 'team2Score',
    team1Name: t1,
    team2Name: t2,
    s1,
    s2,
    defaultWinner: preselectedWinner
  });

  // Synchronously populate courts from cache
  const sel = document.getElementById('scoreCourt');
  sel.innerHTML = '<option value="">No Court Assigned</option>';
  if (window.cachedCourtsList && window.cachedCourtsList.length > 0) {
    window.cachedCourtsList.forEach(c => {
      const isSel = (courtId && courtId == c.id) ? 'selected' : '';
      sel.innerHTML += `<option value="${c.id}" ${isSel}>${c.name}</option>`;
    });
  } else {
    api('api/courts.php').then(courts => {
      window.cachedCourtsList = courts;
      sel.innerHTML = '<option value="">No Court Assigned</option>';
      courts.forEach(c => {
        const isSel = (courtId && courtId == c.id) ? 'selected' : '';
        sel.innerHTML += `<option value="${c.id}" ${isSel}>${c.name}</option>`;
      });
      if (courtId) sel.value = courtId;
    });
  }
  if (courtId) sel.value = courtId;

  openModal('scoreModal');
}

async function recordScore() {
  const match_id = document.getElementById('scoreMatchId').value;
  const team1_score = document.getElementById('team1Score').value.trim();
  const team2_score = document.getElementById('team2Score').value.trim();
  const court_id = document.getElementById('scoreCourt').value || null;

  if (team1_score === '' || team2_score === '') { 
    toast('Please select the losing team score', 'error'); 
    return; 
  }

  const result = await api('api/matches.php', 'POST', {
    match_id: parseInt(match_id), 
    team1_score: parseInt(team1_score), 
    team2_score: parseInt(team2_score), 
    court_id: court_id ? parseInt(court_id) : null
  });

  if (result.error) { 
    toast(result.error, 'error'); 
    return; 
  }

  closeModal('scoreModal');
  toast('Score recorded and saved!', 'success');
  
  // Refresh all views
  loadCourts();
  loadMatches();
  loadHistory();
  loadStandings();
}

async function generateMatches() {
  const bracket_id = document.getElementById('generateBracket').value;
  const result = await api('api/matches.php?action=generate', 'POST', { bracket_id, category: currentCategory });
  if (result.error) { toast(result.error, 'error'); return; }
  bootstrap.Modal.getInstance(document.getElementById('generateModal')).hide();
  toast(`${result.message}`, 'success');
  loadMatches();
}

/* ═══════════════════════════════════════════
   HISTORY
═══════════════════════════════════════════ */
async function loadHistory() {
  const teamId = document.getElementById('historyTeamFilter').value;
  const url = teamId
    ? `api/matches.php?action=history&team_id=${teamId}&category=${currentCategory}`
    : `api/matches.php?action=history&category=${currentCategory}`;
  loading('historyContainer');
  const history = await api(url);
  const c = document.getElementById('historyContainer');

  if (history.length === 0) {
    c.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="fas fa-clock-rotate-left"></i></div><p>No completed matches yet.</p></div>`;
    return;
  }

  c.innerHTML = history.map(m => {
    const w1 = +m.team1_score > +m.team2_score;
    const w2 = +m.team2_score > +m.team1_score;
    const date = m.played_at ? new Date(m.played_at).toLocaleString('en-PH',{month:'short',day:'numeric',hour:'2-digit',minute:'2-digit'}) : '—';
    return `<div class="history-match">
      <span class="b-avatar ba-${m.bracket_name}">${m.bracket_name}</span>
      <div class="history-score-block">
        <div class="h-team" style="text-align:right;">
          <div class="h-team-name ${w1?'winner':''}">${w1?'<i class="fas fa-trophy" style="margin-right:4px;"></i>':''}${m.team1_name}</div>
        </div>
        <div class="h-score-box">
          <div class="h-score"><span style="color:${w1?'var(--clr-green)':w2?'var(--txt-muted)':'inherit'}">${m.team1_score}</span><span class="h-score-sep" style="margin:0 6px;color:var(--txt-muted);">:</span><span style="color:${w2?'var(--clr-green)':w1?'var(--txt-muted)':'inherit'}">${m.team2_score}</span></div>
        </div>
        <div class="h-team">
          <div class="h-team-name ${w2?'winner':''}">${w2?'<i class="fas fa-trophy" style="margin-right:4px;"></i>':''}${m.team2_name}</div>
        </div>
      </div>
      <div class="h-meta">
        <span style="font-size:0.72rem;color:var(--txt-muted);">${date}</span>
        <span style="font-size:0.72rem;color:var(--txt-muted);">${m.court_name||''}</span>
      </div>
    </div>`;
  }).join('');
}

/* ═══════════════════════════════════════════
   STANDINGS
═══════════════════════════════════════════ */
function renderPodiumHtml(podium) {
  if (!podium || (!podium.gold && !podium.silver && !podium.bronze)) return '';
  return `
    <div class="mb-2" style="font-size:0.75rem;font-weight:800;letter-spacing:1.2px;text-transform:uppercase;color:var(--clr-pink-light);">
      <i class="fas fa-trophy text-amber me-1"></i> Tournament Podium
    </div>
    <div class="podium-grid">
      <div class="podium-card podium-gold">
        <div class="podium-medal"><i class="fas fa-trophy" style="color:#fde047;"></i></div>
        <div class="podium-place">🥇 Champion (Gold)</div>
        <div class="podium-team">${podium.gold ? podium.gold.team_name : '<span class="text-muted">TBD</span>'}</div>
      </div>
      <div class="podium-card podium-silver">
        <div class="podium-medal"><i class="fas fa-medal" style="color:#cbd5e1;"></i></div>
        <div class="podium-place">🥈 2nd Place (Silver)</div>
        <div class="podium-team">${podium.silver ? podium.silver.team_name : '<span class="text-muted">TBD</span>'}</div>
      </div>
      <div class="podium-card podium-bronze">
        <div class="podium-medal"><i class="fas fa-medal" style="color:#f59e0b;"></i></div>
        <div class="podium-place">🥉 3rd Place (Bronze)</div>
        <div class="podium-team">${podium.bronze ? podium.bronze.team_name : '<span class="text-muted">TBD</span>'}</div>
      </div>
    </div>
  `;
}

let allStandings = [];
async function loadStandings() {
  const [standingsData, playoffsData] = await Promise.all([
    api(`api/matches.php?action=standings&category=${currentCategory}`),
    api(`api/playoffs.php?category=${currentCategory}`)
  ]);
  allStandings = standingsData;
  const podiumEl = document.getElementById('standingsPodiumContainer');
  if (podiumEl) podiumEl.innerHTML = renderPodiumHtml(playoffsData?.podium);
  renderStandings(allStandings);
}

function renderStandings(standings) {
  const c = document.getElementById('standingsContainer');
  if (standings.length === 0) {
    c.innerHTML = `<div class="empty-state"><div class="empty-icon"><i class="fas fa-trophy"></i></div><p>No teams registered yet.</p></div>`;
    return;
  }

  const grouped = {};
  standings.forEach(s => { if (!grouped[s.bracket_name]) grouped[s.bracket_name] = []; grouped[s.bracket_name].push(s); });

  const bColors = { A:'var(--clr-brand-light)', B:'#34d399', C:'#fbbf24', D:'#f87171' };
  const bClass  = { A:'ba-A', B:'ba-B', C:'ba-C', D:'ba-D' };

  c.innerHTML = Object.entries(grouped).map(([bracket, teams]) => {
    // Detect ties within this bracket
    const wlCounts = {};
    teams.forEach(t => {
      const key = `${t.wins}-${t.losses}`;
      wlCounts[key] = (wlCounts[key] || 0) + 1;
    });

    return `<div class="leaderboard-section">
      <div class="leaderboard-header" style="flex-wrap:wrap;gap:10px;">
        <span class="b-avatar ${bClass[bracket]}">${bracket}</span>
        <span style="font-weight:700;">Bracket ${bracket} Standings</span>
        <span style="font-size:0.75rem;color:var(--txt-muted);">
          <i class="fas fa-hand-pointer text-brand me-1"></i>Click any team to view Score Tally, Winner-Over-the-Other Tiebreaker, and Loss Breakdown
        </span>
        <span style="margin-left:auto;font-size:0.78rem;color:var(--txt-muted);">Game Limit: ${+teams[0]?.game_limit === 0 ? 'Unlimited (∞)' : teams[0]?.game_limit}</span>
      </div>
      <div class="card"><div style="padding:0;overflow-x:auto;">
      <table class="data-table">
        <thead><tr>
          <th style="width:40px;">#</th>
          <th>Team</th>
          <th style="text-align:center;width:55px;">W</th>
          <th style="text-align:center;width:55px;">L</th>
          <th style="text-align:center;width:65px;" title="Points For / Scored">PF</th>
          <th style="text-align:center;width:65px;" title="Points Against / Conceded">PA</th>
          <th style="text-align:center;width:65px;" title="Point Differential">Diff</th>
          <th style="text-align:center;width:70px;">Played</th>
          <th>Progress</th>
          <th style="text-align:center;width:80px;">Remaining</th>
          <th style="text-align:center;width:60px;">Tally</th>
        </tr></thead>
        <tbody>
        ${teams.map((t, i) => {
          const isUnlimited = +t.game_limit === 0;
          const remaining = isUnlimited ? null : (t.game_limit - t.games_played);
          const pct = isUnlimited ? 100 : Math.min((t.games_played / t.game_limit) * 100, 100);
          const rankClass = i===0?'rank-1':i===1?'rank-2':i===2?'rank-3':'rank-n';
          const isTied = t.is_tied || ((wlCounts[`${t.wins}-${t.losses}`] > 1) && (+t.wins > 0 || +t.losses > 0));
          const diff = +t.point_diff;
          const diffDisplay = diff > 0 ? `+${diff}` : diff;
          const diffClass = diff > 0 ? 'text-green' : (diff < 0 ? 'text-red' : 'text-muted');

          let tieBadge = '';
          if (isTied) {
            if (t.tiebreak_status === 'H2H Winner') {
              tieBadge = `<span class="badge" style="background:rgba(16,185,129,0.2);color:var(--clr-green);font-size:0.68rem;margin-left:6px;" title="${t.tiebreak_note || 'Head-to-Head Winner'}"><i class="fas fa-trophy me-1"></i>H2H Winner</span>`;
            } else if (t.tiebreak_status === 'H2H Loss') {
              tieBadge = `<span class="badge" style="background:rgba(245,158,11,0.2);color:#fbbf24;font-size:0.68rem;margin-left:6px;" title="${t.tiebreak_note || 'Tied record - Lost H2H'}">⚖️ TIE (H2H)</span>`;
            } else {
              tieBadge = `<span class="badge" style="background:rgba(245,158,11,0.2);color:#fbbf24;font-size:0.68rem;margin-left:6px;" title="${t.tiebreak_note || 'Tied Win-Loss record! Click to view tiebreaker'}">⚖️ TIE</span>`;
            }
          }

          return `<tr class="${i===0&&+t.wins>0?'row-winner':''} standing-row-clickable" onclick="openTeamBreakdownModal(${t.team_id})" title="Click to view Score Tally, Tiebreaker, and Loss Breakdown">
            <td><span class="rank-cell ${rankClass}">${i+1}</span></td>
            <td style="font-weight:600;">
              <span>${t.team_name}</span>
              ${i===0&&+t.wins>0?'<i class="fas fa-crown text-amber" style="margin-left:6px;font-size:0.75rem;"></i>':''}
              ${tieBadge}
            </td>
            <td style="text-align:center;"><span style="font-weight:800;color:var(--clr-green);font-size:1.05rem;">${t.wins}</span></td>
            <td style="text-align:center;"><span style="font-weight:800;color:var(--clr-red);font-size:1.05rem;">${t.losses}</span></td>
            <td style="text-align:center;"><span style="color:var(--txt-secondary);font-size:0.85rem;font-weight:600;">${t.points_for ?? 0}</span></td>
            <td style="text-align:center;"><span style="color:var(--txt-muted);font-size:0.85rem;">${t.points_against ?? 0}</span></td>
            <td style="text-align:center;"><span class="${diffClass}" style="font-weight:700;font-size:0.88rem;">${diffDisplay}</span></td>
            <td style="text-align:center;"><span class="badge badge-completed">${t.games_played}</span></td>
            <td>
              <div class="progress-track">
                <div class="progress-fill" style="width:${pct}%;background:linear-gradient(90deg,${bColors[bracket]},${bColors[bracket]}88);"></div>
              </div>
            </td>
            <td style="text-align:center;">
              ${isUnlimited
                ? '<span class="badge badge-in_progress" title="Unlimited games">∞</span>'
                : (remaining <= 0
                  ? '<span class="badge badge-limit">LIMIT</span>'
                  : `<span style="font-weight:700;color:${remaining<=2?'var(--clr-amber)':'var(--txt-secondary)'};">${remaining}</span>`)}
            </td>
            <td style="text-align:center;">
              <button class="btn btn-xs btn-ghost" onclick="event.stopPropagation(); openTeamBreakdownModal(${t.team_id})" title="View Score Tally & Losses">
                <i class="fas fa-chart-line text-brand"></i>
              </button>
            </td>
          </tr>`;
        }).join('')}
        </tbody>
      </table>
      </div></div>
    </div>`;
  }).join('');
}

async function openTeamBreakdownModal(teamId) {
  openModal('teamBreakdownModal');
  const content = document.getElementById('teamBreakdownContent');
  content.innerHTML = `<div class="loading-state"><div class="spinner"></div><span>Loading score tally and tiebreaker data...</span></div>`;

  const data = await api(`api/matches.php?action=team_breakdown&team_id=${teamId}`);
  if (!data || data.error) {
    content.innerHTML = `<div class="empty-state"><p>${data?.error || 'Failed to load team breakdown data'}</p></div>`;
    return;
  }

  document.getElementById('breakdownTeamName').innerHTML = `
    <span class="b-avatar ba-${data.team.bracket_name}" style="width:24px;height:24px;font-size:0.75rem;">${data.team.bracket_name}</span>
    <span>${data.team.team_name}</span>
  `;

  // Tiebreak analysis if tied with other teams in the same bracket
  let tiebreakHtml = '';
  if (data.tied_teams && data.tied_teams.length > 0) {
    tiebreakHtml = `
      <div style="background:rgba(245,158,11,0.08);border:1px solid rgba(245,158,11,0.3);border-radius:var(--radius-md);padding:16px;margin-bottom:20px;">
        <div style="font-weight:700;color:#fbbf24;font-size:0.9rem;display:flex;align-items:center;gap:8px;margin-bottom:12px;">
          <i class="fas fa-scale-balanced"></i>
          <span>Tiebreaker Analysis — Winner Over the Other (Tied at ${data.wins}W - ${data.losses}L)</span>
        </div>
        <div style="display:flex;flex-direction:column;gap:12px;">
          ${data.tied_teams.map(tt => {
            const h2h = tt.h2h;
            let h2hText = '';
            let h2hBadge = '';
            if (h2h && h2h.played) {
              if (h2h.i_won) {
                h2hBadge = '<span class="badge" style="background:rgba(16,185,129,0.2);color:var(--clr-green);"><i class="fas fa-trophy me-1"></i>Won Head-to-Head</span>';
                h2hText = `<strong>${data.team.team_name}</strong> defeated <strong>${tt.team_name}</strong> (${h2h.my_score} - ${h2h.opp_score})`;
              } else {
                h2hBadge = '<span class="badge" style="background:rgba(239,68,68,0.2);color:var(--clr-red);"><i class="fas fa-triangle-exclamation me-1"></i>Lost Head-to-Head</span>';
                h2hText = `<strong>${data.team.team_name}</strong> lost to <strong>${tt.team_name}</strong> (${h2h.my_score} - ${h2h.opp_score})`;
              }
            } else {
              h2hBadge = '<span class="badge badge-pending">Not Yet Played</span>';
              h2hText = 'No direct head-to-head match played between these two teams yet.';
            }

            const myDiff = data.point_diff;
            const theirDiff = tt.point_diff;
            const diffAdvantage = myDiff > theirDiff 
              ? `<span class="text-green fw-bold">Higher Point Diff (+${myDiff} vs ${theirDiff >= 0 ? '+' : ''}${theirDiff})</span>`
              : (myDiff < theirDiff 
                ? `<span class="text-red fw-bold">Lower Point Diff (${myDiff >= 0 ? '+' : ''}${myDiff} vs +${theirDiff})</span>` 
                : `<span class="text-amber fw-bold">Equal Point Diff (${myDiff})</span>`);

            return `
              <div style="background:var(--bg-elevated);border-radius:var(--radius-sm);padding:12px 14px;border:1px solid var(--border-subtle);">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:8px;">
                  <span style="font-weight:700;font-size:0.88rem;">Tied Opponent: <span class="text-brand">${tt.team_name}</span></span>
                  ${h2hBadge}
                </div>
                <div style="font-size:0.8rem;color:var(--txt-secondary);margin-bottom:6px;">
                  <i class="fas fa-handshake-angle me-1"></i>${h2hText}
                </div>
                <div style="font-size:0.8rem;color:var(--txt-secondary);">
                  <i class="fas fa-chart-pie me-1"></i>Overall Score Tally: ${diffAdvantage}
                </div>
              </div>
            `;
          }).join('')}
        </div>
      </div>
    `;
  }

  // Tally Summary Cards
  const tallySummaryHtml = `
    <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(130px, 1fr));gap:12px;margin-bottom:20px;">
      <div class="stat-mini" style="text-align:center;">
        <div class="stat-mini-val text-green">${data.points_for}</div>
        <div class="stat-mini-lbl">Points Scored (PF)</div>
      </div>
      <div class="stat-mini" style="text-align:center;">
        <div class="stat-mini-val text-red">${data.points_against}</div>
        <div class="stat-mini-lbl">Points Conceded (PA)</div>
      </div>
      <div class="stat-mini" style="text-align:center;">
        <div class="stat-mini-val ${data.point_diff >= 0 ? 'text-green' : 'text-red'}">
          ${data.point_diff >= 0 ? '+' : ''}${data.point_diff}
        </div>
        <div class="stat-mini-lbl">Point Differential</div>
      </div>
      <div class="stat-mini" style="text-align:center;">
        <div class="stat-mini-val text-brand">${data.games_played > 0 ? Math.round((data.wins / data.games_played) * 100) : 0}%</div>
        <div class="stat-mini-lbl">Win Rate (${data.wins}W - ${data.losses}L)</div>
      </div>
    </div>
  `;

  // Matches Breakdown (Losses & Wins)
  let matchesBreakdownHtml = '';
  if (!data.matches || data.matches.length === 0) {
    matchesBreakdownHtml = `<div class="empty-state"><p>No completed matches for this team yet.</p></div>`;
  } else {
    const lossesList = data.matches.filter(m => m.result === 'LOSS');
    const winsList = data.matches.filter(m => m.result === 'WIN');

    matchesBreakdownHtml = `
      <div style="margin-bottom:18px;">
        <h6 style="font-weight:700;font-size:0.85rem;text-transform:uppercase;letter-spacing:0.8px;color:var(--clr-red);margin-bottom:10px;display:flex;align-items:center;gap:6px;">
          <i class="fas fa-circle-xmark"></i>
          <span>Match Losses &amp; Points Lost (${lossesList.length} ${lossesList.length === 1 ? 'Match' : 'Matches'})</span>
        </h6>
        ${lossesList.length === 0 ? `
          <div style="font-size:0.82rem;color:var(--clr-green);padding:10px 14px;background:rgba(16,185,129,0.08);border-radius:var(--radius-sm);border:1px solid rgba(16,185,129,0.2);">
            <i class="fas fa-check-circle me-1"></i> Undefeated! No losses recorded for this team.
          </div>
        ` : `
          <div style="display:flex;flex-direction:column;gap:8px;">
            ${lossesList.map(m => {
              const date = m.played_at ? new Date(m.played_at).toLocaleString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—';
              const ptsLost = Math.abs(m.score_diff);
              return `
                <div style="background:rgba(239,68,68,0.08);border:1px solid rgba(239,68,68,0.25);border-radius:var(--radius-sm);padding:12px 16px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                  <div>
                    <div style="font-weight:700;font-size:0.9rem;color:var(--txt-primary);">
                      Lost to <span class="text-amber">${m.opp_name}</span>
                    </div>
                    <div style="font-size:0.75rem;color:var(--txt-muted);margin-top:2px;">
                      Court: ${m.court_name || 'N/A'} • ${date}
                    </div>
                  </div>
                  <div style="display:flex;align-items:center;gap:12px;">
                    <div style="text-align:right;">
                      <div class="score-pill" style="font-size:0.95rem;">
                        <span class="text-red">${m.my_score}</span>
                        <span class="score-sep">-</span>
                        <span class="text-green">${m.opp_score}</span>
                      </div>
                      <div style="font-size:0.72rem;color:var(--clr-red);font-weight:700;margin-top:2px;">
                        Lost by: -${ptsLost} ${ptsLost === 1 ? 'pt' : 'pts'}
                      </div>
                    </div>
                  </div>
                </div>
              `;
            }).join('')}
          </div>
        `}
      </div>

      <div>
        <h6 style="font-weight:700;font-size:0.85rem;text-transform:uppercase;letter-spacing:0.8px;color:var(--clr-green);margin-bottom:10px;display:flex;align-items:center;gap:6px;">
          <i class="fas fa-circle-check"></i>
          <span>Matches Won (${winsList.length} ${winsList.length === 1 ? 'Match' : 'Matches'})</span>
        </h6>
        ${winsList.length === 0 ? `
          <div style="font-size:0.82rem;color:var(--txt-muted);padding:10px 14px;background:var(--bg-elevated);border-radius:var(--radius-sm);">
            No wins recorded yet.
          </div>
        ` : `
          <div style="display:flex;flex-direction:column;gap:8px;">
            ${winsList.map(m => {
              const date = m.played_at ? new Date(m.played_at).toLocaleString('en-US', { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—';
              return `
                <div style="background:rgba(16,185,129,0.06);border:1px solid rgba(16,185,129,0.2);border-radius:var(--radius-sm);padding:12px 16px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                  <div>
                    <div style="font-weight:700;font-size:0.9rem;color:var(--txt-primary);">
                      Defeated <span class="text-brand">${m.opp_name}</span>
                    </div>
                    <div style="font-size:0.75rem;color:var(--txt-muted);margin-top:2px;">
                      Court: ${m.court_name || 'N/A'} • ${date}
                    </div>
                  </div>
                  <div style="display:flex;align-items:center;gap:12px;">
                    <div style="text-align:right;">
                      <div class="score-pill" style="font-size:0.95rem;">
                        <span class="text-green">${m.my_score}</span>
                        <span class="score-sep">-</span>
                        <span style="color:var(--txt-muted);">${m.opp_score}</span>
                      </div>
                      <div style="font-size:0.72rem;color:var(--clr-green);font-weight:700;margin-top:2px;">
                        Diff: +${m.score_diff} pts
                      </div>
                    </div>
                  </div>
                </div>
              `;
            }).join('')}
          </div>
        `}
      </div>
    `;
  }

  content.innerHTML = tiebreakHtml + tallySummaryHtml + matchesBreakdownHtml;
}

function filterStandings(bracketId, el) {
  document.querySelectorAll('#standingFilterPills .filter-pill').forEach(p => p.className = 'filter-pill');
  const pkey = el.dataset.pkey || '';
  const activeKey = bracketId === 'all' ? 'all' : (['A', 'B', 'C', 'D'].includes(pkey) ? pkey : 'custom');
  el.className = `filter-pill pill-active-${activeKey}`;
  const bObj = (window.cachedBracketsList || []).find(b => b.id == bracketId);
  const bName = bObj ? bObj.name : pkey;
  renderStandings(bracketId === 'all' ? allStandings : allStandings.filter(s => s.bracket_name === bName));
}

/* ═══════════════════════════════════════════
   PLAYOFFS (QUARTERFINALS, SEMIFINALS, FINALS)
═══════════════════════════════════════════ */
window.playoffMatchesMap = {};

async function loadPlayoffs() {
  loading('playoffBracketContainer');
  const [data, courtsList] = await Promise.all([
    api(`api/playoffs.php?category=${currentCategory}`),
    api('api/courts.php')
  ]);
  window.cachedCourtsList = courtsList || [];
  const q = data.qualifiers || {};
  const matches = data.matches || [];

  window.playoffMatchesMap = {};
  matches.forEach(m => { window.playoffMatchesMap[m.id] = m; });

  // Tournament Podium (Gold Champion, Silver 2nd Place, Bronze 3rd Place)
  const champEl = document.getElementById('championBannerContainer');
  champEl.innerHTML = renderPodiumHtml(data.podium);

  // Top Qualifiers per bracket (configurable per bracket)
  window.playoffQualifiersData = q;
  window.playoffBracketCounts = window.playoffBracketCounts || {};
  renderPlayoffQualifiersGrid();

  // Bracket view
  const container = document.getElementById('playoffBracketContainer');
  if (matches.length === 0) {
    container.innerHTML = `
      <div class="card">
        <div class="empty-state">
          <div class="empty-icon"><i class="fas fa-sitemap"></i></div>
          <p>No playoff bracket generated yet. Click <strong>"Generate Quarterfinals (Top 1 &amp; 2)"</strong> to seed the top 2 teams from each bracket.</p>
        </div>
      </div>
    `;
    return;
  }

  const r16 = matches.filter(m => m.round === 'round_of_16');
  const qf  = matches.filter(m => m.round === 'quarterfinals');
  const sf  = matches.filter(m => m.round === 'semifinals');
  const fn  = matches.filter(m => m.round === 'finals');
  const tp  = matches.filter(m => m.round === 'third_place');
  const allQuals = data.all_qualifiers || [];

  const renderTeamOptions = (selectedId, selectedName = '') => {
    let opts = `<option value="">-- Select Team --</option>`;
    let foundSelected = false;
    allQuals.forEach(qt => {
      const isSel = selectedId && String(selectedId) === String(qt.team_id);
      if (isSel) foundSelected = true;
      opts += `<option value="${qt.team_id}" ${isSel ? 'selected' : ''}>[${qt.seed}] ${qt.team_name}</option>`;
    });
    if (selectedId && !foundSelected && selectedName) {
      opts += `<option value="${selectedId}" selected>${selectedName}</option>`;
    }
    return opts;
  };

  const renderCard = (m, label, isFinals = false) => {
    const w1 = m.status === 'completed' && m.winner_team_id == m.team1_id;
    const w2 = m.status === 'completed' && m.winner_team_id == m.team2_id;
    const ready = m.team1_id && m.team2_id;
    const editable = m.status !== 'completed';
    return `
      <div class="playoff-match-card ${isFinals ? 'finals-card' : ''}">
        <div class="pm-head">
          <span>${isFinals ? '<i class="fas fa-crown text-amber me-1"></i>' : ''}${label}</span>
          <span class="badge badge-${m.status}">${m.status.replace('_',' ')}</span>
        </div>
        <div class="pm-team ${w1 ? 'is-winner' : ''}">
          <div class="pm-team-left" style="flex:1;">
            <span class="seed-tag">${m.team1_seed || 'T1'}</span>
            ${editable ? `
              <select class="court-bracket-sel" id="pm-t1-${m.id}" onchange="updatePlayoffTeams(${m.id})" style="max-width:100%;">
                ${renderTeamOptions(m.team1_id, m.team1_name)}
              </select>
            ` : `
              <span class="pm-team-name">${w1 ? '<i class="fas fa-crown text-amber me-1"></i>' : ''}${m.team1_name || '<span class="text-muted">TBD</span>'}</span>
            `}
          </div>
          <span class="pm-score">${m.team1_score !== null ? m.team1_score : '—'}</span>
        </div>
        <div class="pm-team ${w2 ? 'is-winner' : ''}">
          <div class="pm-team-left" style="flex:1;">
            <span class="seed-tag">${m.team2_seed || 'T2'}</span>
            ${editable ? `
              <select class="court-bracket-sel" id="pm-t2-${m.id}" onchange="updatePlayoffTeams(${m.id})" style="max-width:100%;">
                ${renderTeamOptions(m.team2_id, m.team2_name)}
              </select>
            ` : `
              <span class="pm-team-name">${w2 ? '<i class="fas fa-crown text-amber me-1"></i>' : ''}${m.team2_name || '<span class="text-muted">TBD</span>'}</span>
            `}
          </div>
          <span class="pm-score">${m.team2_score !== null ? m.team2_score : '—'}</span>
        </div>
        <div class="pm-foot" style="flex-wrap:wrap;gap:8px;">
          <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
            ${m.status !== 'completed' && ready && window.cachedCourtsList.length > 0 ? `
              <span style="font-size:0.7rem;color:var(--txt-muted);font-weight:700;text-transform:uppercase;">Send to:</span>
              ${window.cachedCourtsList.map(ct => {
                const isAssigned = (m.court_id == ct.id && m.status === 'in_progress');
                return `
                  <button class="btn btn-xs ${isAssigned ? 'btn-brand' : 'btn-ghost'}"
                    onclick="sendPlayoffToCourt(${m.id}, ${ct.id}, '${esc(ct.name)}')"
                    title="Send this match to ${ct.name}">
                    <i class="fas fa-location-dot"></i> ${ct.name}
                  </button>
                `;
              }).join('')}
            ` : `
              <span style="font-size:0.72rem;color:var(--txt-muted);">${m.court_name ? `<i class="fas fa-location-dot me-1"></i>${m.court_name}` : 'No court'}</span>
            `}
          </div>
          <button class="btn btn-brand btn-xs" ${ready ? '' : 'disabled'} onclick="openPlayoffScoreModal(${m.id})">
            <i class="fas fa-${m.status === 'completed' ? 'pen' : 'volleyball'}"></i>
            ${m.status === 'completed' ? 'Edit Score' : 'Record Score'}
          </button>
        </div>
      </div>
    `;
  };

  if (r16.length > 0) {
    // 16-Team Elimination Bracket (Round of 16 -> Quarterfinals -> Semifinals -> Finals & 3rd Place)
    container.innerHTML = `
      <div class="mb-3">
        <span class="badge" style="background:var(--grad-brand-soft);color:var(--clr-pink-light);border:1px solid rgba(244,114,182,0.35);padding:6px 12px;font-size:0.78rem;">
          <i class="fas fa-sitemap me-1"></i> Round of 16 Elimination (Crossover Seeding)
        </span>
      </div>
      <div style="overflow-x:auto;padding-bottom:8px;">
        <div class="playoff-bracket" style="grid-template-columns: repeat(4, minmax(245px, 1fr)); min-width: 1020px;">
          <div>
            <div class="playoff-col-title"><i class="fas fa-bolt"></i> Round of 16</div>
            ${r16.map(m => renderCard(m, `Round of 16 #${m.match_number}`)).join('')}
          </div>
          <div>
            <div class="playoff-col-title"><i class="fas fa-layer-group"></i> Quarterfinals</div>
            ${qf.map(m => renderCard(m, `Quarterfinal ${m.match_number}`)).join('')}
          </div>
          <div>
            <div class="playoff-col-title"><i class="fas fa-fire"></i> Semifinals</div>
            ${sf.map(m => renderCard(m, `Semifinal ${m.match_number}`)).join('')}
          </div>
          <div>
            <div class="playoff-col-title"><i class="fas fa-trophy"></i> Finals &amp; 3rd Place</div>
            ${fn.map(m => renderCard(m, 'Championship Finals', true)).join('')}
            ${tp.map(m => renderCard(m, '3rd Place Match')).join('')}
          </div>
        </div>
      </div>
    `;
  } else if (qf.length === 0 && sf.length === 0) {
    // Direct to Finals (2 qualifiers)
    container.innerHTML = `
      <div class="playoff-bracket" style="grid-template-columns: minmax(280px, 520px);">
        <div>
          <div class="playoff-col-title"><i class="fas fa-trophy"></i> Finals</div>
          ${fn.map(m => renderCard(m, 'Championship Finals', true)).join('')}
        </div>
      </div>
    `;
  } else if (qf.length === 0) {
    // Direct to Semifinals layout (4 qualifiers)
    container.innerHTML = `
      <div class="mb-3">
        <span class="badge" style="background:var(--grad-brand-soft);color:var(--clr-pink-light);border:1px solid rgba(244,114,182,0.35);padding:6px 12px;font-size:0.78rem;">
          <i class="fas fa-bolt me-1"></i> Direct to Semifinals — You can adjust matchups manually below
        </span>
      </div>
      <div class="playoff-bracket" style="grid-template-columns: repeat(2, 1fr);">
        <div>
          <div class="playoff-col-title"><i class="fas fa-fire"></i> Semifinals</div>
          ${sf.map(m => renderCard(m, `Semifinal ${m.match_number}`)).join('')}
        </div>
        <div>
          <div class="playoff-col-title"><i class="fas fa-trophy"></i> Finals &amp; 3rd Place</div>
          ${fn.map(m => renderCard(m, 'Championship Finals', true)).join('')}
          ${tp.map(m => renderCard(m, '3rd Place Match')).join('')}
        </div>
      </div>
    `;
  } else {
    container.innerHTML = `
      <div class="playoff-bracket">
        <div>
          <div class="playoff-col-title"><i class="fas fa-layer-group"></i> Quarterfinals</div>
          ${qf.map(m => renderCard(m, `Quarterfinal ${m.match_number}`)).join('')}
        </div>
        <div>
          <div class="playoff-col-title"><i class="fas fa-fire"></i> Semifinals</div>
          ${sf.map(m => renderCard(m, `Semifinal ${m.match_number}`)).join('')}
        </div>
        <div>
          <div class="playoff-col-title"><i class="fas fa-trophy"></i> Finals &amp; 3rd Place</div>
          ${fn.map(m => renderCard(m, 'Championship Finals', true)).join('')}
          ${tp.map(m => renderCard(m, '3rd Place Match')).join('')}
        </div>
      </div>
    `;
  }
}

async function sendPlayoffToCourt(playoffId, courtId, courtName) {
  const res = await api('api/courts.php?action=assign_playoff', 'POST', {
    court_id: courtId,
    playoff_id: playoffId
  });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(`Sent to ${courtName}! Players are now live on ${courtName}.`, 'success');
  loadPlayoffs();
  loadCourts();
}

async function updatePlayoffTeams(playoffId) {
  const t1 = document.getElementById(`pm-t1-${playoffId}`)?.value || null;
  const t2 = document.getElementById(`pm-t2-${playoffId}`)?.value || null;
  if (t1 && t2 && t1 === t2) {
    toast('A team cannot play against itself. Please choose two different teams.', 'error');
    loadPlayoffs();
    return;
  }
  const res = await api('api/playoffs.php?action=set_teams', 'POST', {
    playoff_id: playoffId,
    team1_id: t1 ? parseInt(t1) : null,
    team2_id: t2 ? parseInt(t2) : null
  });
  if (res.error) { toast(res.error, 'error'); loadPlayoffs(); return; }
  toast('Matchup updated!', 'info');
  loadPlayoffs();
}

function getPlayoffQualifierBrackets() {
  return (window.cachedBracketsList && window.cachedBracketsList.length > 0)
    ? window.cachedBracketsList.map(b => b.name)
    : Object.keys(window.playoffQualifiersData || {});
}

function setBracketQualifierCount(bracketName, countVal) {
  window.playoffBracketCounts = window.playoffBracketCounts || {};
  window.playoffBracketCounts[bracketName] = Math.max(0, parseInt(countVal) || 0);
  renderPlayoffQualifiersGrid();
}

function renderPlayoffQualifiersGrid() {
  const q = window.playoffQualifiersData || {};
  const brackets = getPlayoffQualifierBrackets();
  const grid = document.getElementById('playoffQualifiersGrid');
  if (!grid) return;

  if (brackets.length === 0) {
    grid.innerHTML = `<div class="text-muted" style="grid-column:1/-1;font-size:0.85rem;">No brackets available.</div>`;
    return;
  }

  let totalSelected = 0;
  grid.innerHTML = brackets.map(b => {
    const list = q[b] || [];
    const count = window.playoffBracketCounts[b] !== undefined ? window.playoffBracketCounts[b] : 2;
    totalSelected += count;
    const slots = count === 0
      ? `<div class="qualifier-slot" style="justify-content:center;color:var(--txt-muted);font-size:0.8rem;">Skipped (0 teams)</div>`
      : Array.from({ length: count }, (_, idx) => {
          const team = list[idx];
          const recColor = idx === 0 ? 'var(--clr-green)' : 'var(--clr-blue-light)';
          return `
            <div class="qualifier-slot">
              <span class="seed-tag">${b}${idx + 1}</span>
              <span style="flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-weight:600;">${team ? team.team_name : '<span class="text-muted">TBD</span>'}</span>
              ${team ? `<span style="font-size:0.72rem;color:${recColor};font-weight:700;">${team.wins}W-${team.losses}L</span>` : ''}
            </div>
          `;
        }).join('');

    return `
      <div class="qualifier-card">
        <div class="qualifier-card-head" style="justify-content:space-between;">
          <div style="display:flex;align-items:center;gap:8px;">
            <span class="b-avatar ba-${b}" style="width:24px;height:24px;font-size:0.75rem;">${b}</span>
            <span>Bracket ${b}</span>
          </div>
          <select class="court-bracket-sel" style="width:auto;min-width:92px;font-size:0.76rem;padding:4px 8px;" onchange="setBracketQualifierCount('${esc(b)}', this.value)" title="Number of top teams to advance from Bracket ${b}">
            ${[0, 1, 2, 3, 4, 5, 6, 8].map(n => `<option value="${n}" ${count === n ? 'selected' : ''}>${n === 0 ? 'Skip (0)' : `Top ${n}`}</option>`).join('')}
          </select>
        </div>
        ${slots}
      </div>
    `;
  }).join('');

  const genBtn = document.getElementById('generatePlayoffsBtn');
  if (genBtn) {
    const stageLabel = totalSelected <= 2 ? 'Finals' : (totalSelected <= 4 ? 'Semifinals' : (totalSelected <= 8 ? 'Quarterfinals' : 'Round of 16'));
    genBtn.innerHTML = `<i class="fas fa-wand-magic-sparkles"></i> Generate ${stageLabel} (${totalSelected} Teams)`;
  }
}

async function generatePlayoffs() {
  const brackets = getPlayoffQualifierBrackets();
  const bracket_counts = {};
  let totalSelected = 0;
  brackets.forEach(b => {
    const c = window.playoffBracketCounts && window.playoffBracketCounts[b] !== undefined ? window.playoffBracketCounts[b] : 2;
    bracket_counts[b] = c;
    totalSelected += c;
  });
  const stageLabel = totalSelected <= 2 ? 'Finals' : (totalSelected <= 4 ? 'Semifinals' : (totalSelected <= 8 ? 'Quarterfinals' : 'Round of 16'));
  const yes = await confirm2(
    `Generate ${stageLabel}`,
    `This will seed ${totalSelected} selected team(s) into ${stageLabel} (replacing any existing playoff bracket). Continue?`,
    'Generate',
    'btn-brand',
    'fa-wand-magic-sparkles'
  );
  if (!yes) return;
  const res = await api('api/playoffs.php?action=generate', 'POST', { category: currentCategory, bracket_counts });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message, 'success');
  loadPlayoffs();
}

async function resetPlayoffs() {
  const yes = await confirm2(
    'Reset Playoffs',
    'Clear all Quarterfinal, Semifinal, and Finals matches for this category?',
    'Reset Playoffs',
    'btn-danger',
    'fa-rotate-left'
  );
  if (!yes) return;
  const res = await api(`api/playoffs.php?category=${currentCategory}`, 'DELETE', {});
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'Playoffs cleared', 'info');
  loadPlayoffs();
  loadCourts();
}

function openPlayoffScoreModal(playoffId, preselectCourtId = null, preselectedWinner = 1) {
  const m = window.playoffMatchesMap[playoffId];
  if (!m) return;
  document.getElementById('playoffMatchId').value = m.id;
  const roundLabel = m.round.replace(/_/g, ' ').toUpperCase();
  document.getElementById('playoffScoreModalTitle').textContent = `${roundLabel} #${m.match_number}`;

  initScorePicker('playoff', {
    containerId: 'playoffScorePickerContainer',
    input1Id: 'playoffScore1',
    input2Id: 'playoffScore2',
    team1Name: m.team1_name || 'Team 1',
    team2Name: m.team2_name || 'Team 2',
    s1: m.team1_score,
    s2: m.team2_score,
    defaultWinner: preselectedWinner
  });

  const targetCourtId = preselectCourtId || m.court_id;
  const sel = document.getElementById('playoffScoreCourt');
  sel.innerHTML = '<option value="">No Court Assigned</option>';
  if (window.cachedCourtsList && window.cachedCourtsList.length > 0) {
    window.cachedCourtsList.forEach(c => {
      sel.innerHTML += `<option value="${c.id}" ${targetCourtId == c.id ? 'selected' : ''}>${c.name}</option>`;
    });
  }
  openModal('playoffScoreModal');
}

async function recordPlayoffScore() {
  const playoff_id = parseInt(document.getElementById('playoffMatchId').value);
  const s1 = document.getElementById('playoffScore1').value.trim();
  const s2 = document.getElementById('playoffScore2').value.trim();
  const court_id = document.getElementById('playoffScoreCourt').value || null;

  if (s1 === '' || s2 === '') { toast('Please enter both scores', 'error'); return; }
  if (parseInt(s1) === parseInt(s2)) { toast('Playoff matches cannot end in a draw', 'error'); return; }

  const res = await api('api/playoffs.php?action=score', 'POST', {
    playoff_id,
    team1_score: parseInt(s1),
    team2_score: parseInt(s2),
    court_id: court_id ? parseInt(court_id) : null
  });
  if (res.error) { toast(res.error, 'error'); return; }

  closeModal('playoffScoreModal');
  toast(res.message, 'success');
  loadPlayoffs();
  loadCourts();
  loadStandings();
}

async function openGameLimitModal() {
  const list = document.getElementById('bracketLimitsList');
  list.innerHTML = `<div class="text-muted" style="grid-column:1/-1;text-align:center;padding:12px;">Loading brackets...</div>`;
  openModal('gameLimitModal');

  const brackets = await api('api/brackets.php');
  if (!brackets || brackets.length === 0) return;

  const firstNonZero = brackets.find(b => +b.game_limit > 0);
  document.getElementById('allBracketsLimit').value = firstNonZero ? firstNonZero.game_limit : 10;
  list.innerHTML = brackets.map(b => {
    const isUnl = +b.game_limit === 0;
    return `
    <div style="background:var(--bg-elevated);border:1px solid var(--border-subtle);border-radius:var(--radius-sm);padding:12px;display:flex;flex-direction:column;gap:8px;">
      <div style="display:flex;align-items:center;justify-content:space-between;">
        <div style="display:flex;align-items:center;gap:8px;">
          <span class="b-avatar ba-${b.name}" style="width:26px;height:26px;font-size:0.78rem;">${b.name}</span>
          <span style="font-size:0.8rem;font-weight:700;">Bracket ${b.name}</span>
        </div>
        <label style="font-size:0.72rem;color:var(--clr-pink-light);display:flex;align-items:center;gap:4px;cursor:pointer;margin:0;">
          <input type="checkbox" class="bracket-unl-check" data-id="${b.id}" ${isUnl ? 'checked' : ''} onchange="toggleBracketUnlimited(${b.id}, this.checked)">
          Unlimited
        </label>
      </div>
      <input type="number" class="form-control form-control-sm bracket-limit-input" id="blimit-${b.id}" data-id="${b.id}" min="1" max="50" value="${isUnl ? 10 : b.game_limit}" ${isUnl ? 'disabled' : ''}>
    </div>
  `;
  }).join('');
}

function toggleBracketUnlimited(bracketId, isChecked) {
  const inp = document.getElementById(`blimit-${bracketId}`);
  if (inp) inp.disabled = isChecked;
}

async function applyLimitToAll(overrideVal = null) {
  const val = overrideVal !== null ? overrideVal : parseInt(document.getElementById('allBracketsLimit').value);
  if (isNaN(val) || val < 0) { toast('Please enter a valid game limit', 'error'); return; }
  const res = await api('api/brackets.php', 'PUT', { apply_all: true, game_limit: val });
  if (res.error) { toast(res.error, 'error'); return; }
  document.querySelectorAll('.bracket-unl-check').forEach(chk => {
    chk.checked = (val === 0);
    toggleBracketUnlimited(chk.dataset.id, val === 0);
  });
  if (val > 0) {
    document.querySelectorAll('.bracket-limit-input').forEach(inp => inp.value = val);
  }
  toast(res.message || (val === 0 ? 'All brackets set to Unlimited!' : `All brackets set to ${val} games!`), 'success');
  loadTeams();
  loadStandings();
}

async function saveBracketLimits() {
  const limits = [];
  let valid = true;
  document.querySelectorAll('.bracket-limit-input').forEach(inp => {
    const id = parseInt(inp.dataset.id);
    const chk = document.querySelector(`.bracket-unl-check[data-id="${id}"]`);
    if (chk && chk.checked) {
      limits.push({ id, game_limit: 0 });
    } else {
      const val = parseInt(inp.value);
      if (isNaN(val) || val < 1) valid = false;
      limits.push({ id, game_limit: val });
    }
  });
  if (!valid) { toast('Game limits must be at least 1 (or check Unlimited)', 'error'); return; }

  const res = await api('api/brackets.php', 'PUT', { limits });
  if (res.error) { toast(res.error, 'error'); return; }
  closeModal('gameLimitModal');
  toast(res.message || 'Game limits saved!', 'success');
  loadTeams();
  loadStandings();
  loadMatches();
}

/* ═══════════════════════════════════════════
   RECENT GAMES (PAST TOURNAMENTS ARCHIVE)
═══════════════════════════════════════════ */
async function loadRecentTournaments() {
  loading('recentTournamentsContainer');
  const catFilter = document.getElementById('recentCategoryFilter')?.value || '';
  const url = catFilter
    ? `api/tournament_end.php?action=recent&category=${catFilter}`
    : 'api/tournament_end.php?action=recent';
  const list = await api(url);
  const c = document.getElementById('recentTournamentsContainer');

  if (!list || list.length === 0) {
    c.innerHTML = `
      <div class="card">
        <div class="empty-state">
          <div class="empty-icon"><i class="fas fa-box-archive"></i></div>
          <p>No past tournaments archived yet. Click <strong>"End Tournament"</strong> in the header when a category finishes to save it here.</p>
        </div>
      </div>
    `;
    return;
  }

  c.innerHTML = `<div style="display:grid;grid-template-columns:repeat(auto-fill, minmax(320px, 1fr));gap:18px;">
    ${list.map(t => {
      const dt = t.ended_at ? new Date(t.ended_at).toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—';
      return `
        <div class="card" style="display:flex;flex-direction:column;">
          <div class="card-header" style="padding:14px 18px;">
            <div style="display:flex;align-items:center;gap:8px;">
              <span class="badge" style="background:var(--grad-brand);color:white;padding:5px 10px;">${t.category_label}</span>
              <span style="font-size:0.74rem;color:var(--txt-muted);">${t.total_matches} matches</span>
            </div>
            <button class="btn btn-danger btn-xs btn-icon" onclick="deleteArchivedTournament(${t.id})" title="Delete archived tournament">
              <i class="fas fa-trash"></i>
            </button>
          </div>
          <div class="card-body" style="padding:16px 18px;flex:1;">
            <div style="font-size:0.74rem;color:var(--txt-muted);margin-bottom:12px;">
              <i class="far fa-calendar-check me-1"></i> Ended: ${dt}
            </div>
            <div style="display:flex;flex-direction:column;gap:8px;">
              <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 12px;border-radius:var(--radius-sm);background:rgba(250,204,21,0.1);border:1px solid rgba(250,204,21,0.28);">
                <span style="font-size:0.75rem;font-weight:800;color:#fde047;">🥇 CHAMPION</span>
                <span style="font-weight:700;font-size:0.86rem;">${t.champion || '<span class="text-muted">—</span>'}</span>
              </div>
              <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 12px;border-radius:var(--radius-sm);background:rgba(203,213,225,0.08);border:1px solid rgba(203,213,225,0.2);">
                <span style="font-size:0.75rem;font-weight:800;color:#cbd5e1;">🥈 SILVER</span>
                <span style="font-weight:600;font-size:0.84rem;">${t.silver || '<span class="text-muted">—</span>'}</span>
              </div>
              <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 12px;border-radius:var(--radius-sm);background:rgba(217,119,6,0.1);border:1px solid rgba(217,119,6,0.25);">
                <span style="font-size:0.75rem;font-weight:800;color:#f59e0b;">🥉 BRONZE</span>
                <span style="font-weight:600;font-size:0.84rem;">${t.bronze || '<span class="text-muted">—</span>'}</span>
              </div>
            </div>
          </div>
          <div style="padding:12px 18px;border-top:1px solid var(--border-subtle);background:var(--bg-elevated);">
            <button class="btn btn-brand btn-sm" style="width:100%;justify-content:center;" onclick="viewArchivedTournament(${t.id})">
              <i class="fas fa-file-lines"></i> View Full Results &amp; Records
            </button>
          </div>
        </div>
      `;
    }).join('')}
  </div>`;
}

async function viewArchivedTournament(id) {
  const reopenBtn = document.getElementById('reopenTournamentBtn');
  if (reopenBtn) reopenBtn.style.display = 'none';
  document.getElementById('finalSummaryTitle').textContent = 'Past Tournament Archive';
  const body = document.getElementById('finalSummaryBody');
  body.innerHTML = `<div class="loading-state"><div class="spinner"></div><span>Loading archived tournament...</span></div>`;
  openModal('finalSummaryModal');

  const row = await api(`api/tournament_end.php?action=recent_detail&id=${id}`);
  if (!row || row.error || !row.summary) {
    body.innerHTML = `<div class="empty-state"><p>${row?.error || 'Could not load archive.'}</p></div>`;
    return;
  }

  const s = row.summary;
  const catLabel = row.category_label || row.category;
  const endedAt = row.ended_at ? new Date(row.ended_at).toLocaleString('en-US', { month: 'short', day: 'numeric', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '—';
  document.getElementById('finalSummaryTitle').textContent = `${catLabel} — Past Tournament Results`;

  const podiumHtml = renderPodiumHtml(s.podium) || `<div class="card mb-4"><div class="card-body text-center text-muted">No podium recorded.</div></div>`;

  let standingsHtml = '';
  if (s.standings && s.standings.length > 0) {
    const grouped = {};
    s.standings.forEach(item => {
      if (!grouped[item.bracket_name]) grouped[item.bracket_name] = [];
      grouped[item.bracket_name].push(item);
    });
    standingsHtml = Object.entries(grouped).map(([b, teams]) => `
      <div class="mb-3">
        <div style="font-weight:700;font-size:0.85rem;margin-bottom:8px;display:flex;align-items:center;gap:8px;">
          <span class="b-avatar ba-${b}" style="width:24px;height:24px;font-size:0.75rem;">${b}</span>
          <span>Bracket ${b} Final Standings</span>
        </div>
        <div class="card"><div style="padding:0;overflow-x:auto;">
          <table class="data-table">
            <thead><tr><th style="width:40px;">#</th><th>Team</th><th style="text-align:center;">W</th><th style="text-align:center;">L</th><th style="text-align:center;">PF</th><th style="text-align:center;">PA</th><th style="text-align:center;">Diff</th><th style="text-align:center;">Played</th></tr></thead>
            <tbody>
              ${teams.map((t, i) => `
                <tr class="${i === 0 && +t.wins > 0 ? 'row-winner' : ''}">
                  <td><strong>${i + 1}</strong></td>
                  <td style="font-weight:600;">${t.team_name}</td>
                  <td style="text-align:center;color:var(--clr-green);font-weight:800;">${t.wins}</td>
                  <td style="text-align:center;color:var(--clr-red);font-weight:800;">${t.losses}</td>
                  <td style="text-align:center;">${t.points_for ?? 0}</td>
                  <td style="text-align:center;">${t.points_against ?? 0}</td>
                  <td style="text-align:center;font-weight:700;" class="${+t.point_diff >= 0 ? 'text-green' : 'text-red'}">${+t.point_diff > 0 ? '+' : ''}${t.point_diff}</td>
                  <td style="text-align:center;">${t.games_played}</td>
                </tr>
              `).join('')}
            </tbody>
          </table>
        </div></div>
      </div>
    `).join('');
  }

  const completedPlayoffs = (s.playoffs || []).filter(m => m.status === 'completed');
  const playoffRecordsHtml = completedPlayoffs.length > 0 ? `
    <div class="mb-4">
      <h6 style="font-weight:800;font-size:0.8rem;text-transform:uppercase;letter-spacing:1px;color:var(--clr-pink-light);margin-bottom:10px;">
        <i class="fas fa-sitemap me-1"></i> Knockout / Playoff Records (${completedPlayoffs.length})
      </h6>
      <div class="card"><div style="padding:0;overflow-x:auto;">
        <table class="data-table">
          <thead><tr><th>Round</th><th>Team 1</th><th style="text-align:center;">Score</th><th>Team 2</th><th>Court</th></tr></thead>
          <tbody>
            ${completedPlayoffs.map(m => {
              const w1 = +m.team1_score > +m.team2_score;
              const w2 = +m.team2_score > +m.team1_score;
              return `<tr>
                <td><span class="badge" style="background:var(--grad-brand-soft);color:var(--clr-pink-light);">${m.round.replace(/_/g,' ').toUpperCase()} #${m.match_number}</span></td>
                <td style="font-weight:${w1?'700':'500'};color:${w1?'var(--clr-green)':'inherit'};">${w1?'<i class="fas fa-crown text-amber me-1"></i>':''}${m.team1_name}</td>
                <td style="text-align:center;font-weight:800;">${m.team1_score} - ${m.team2_score}</td>
                <td style="font-weight:${w2?'700':'500'};color:${w2?'var(--clr-green)':'inherit'};">${w2?'<i class="fas fa-crown text-amber me-1"></i>':''}${m.team2_name}</td>
                <td class="text-muted">${m.court_name || '—'}</td>
              </tr>`;
            }).join('')}
          </tbody>
        </table>
      </div></div>
    </div>
  ` : '';

  const rrRecordsHtml = (s.history && s.history.length > 0) ? `
    <div>
      <h6 style="font-weight:800;font-size:0.8rem;text-transform:uppercase;letter-spacing:1px;color:var(--clr-blue-light);margin-bottom:10px;">
        <i class="fas fa-clock-rotate-left me-1"></i> Round-Robin Match Records (${s.history.length})
      </h6>
      <div class="card"><div style="padding:0;overflow-x:auto;">
        <table class="data-table">
          <thead><tr><th>Bracket</th><th>Team 1</th><th style="text-align:center;">Score</th><th>Team 2</th><th>Court</th></tr></thead>
          <tbody>
            ${s.history.map(m => {
              const w1 = +m.team1_score > +m.team2_score;
              const w2 = +m.team2_score > +m.team1_score;
              return `<tr>
                <td><span class="b-avatar ba-${m.bracket_name}" style="width:24px;height:24px;font-size:0.75rem;">${m.bracket_name}</span></td>
                <td style="font-weight:${w1?'700':'500'};color:${w1?'var(--clr-green)':'inherit'};">${w1?'<i class="fas fa-crown text-amber me-1"></i>':''}${m.team1_name}</td>
                <td style="text-align:center;font-weight:800;">${m.team1_score} - ${m.team2_score}</td>
                <td style="font-weight:${w2?'700':'500'};color:${w2?'var(--clr-green)':'inherit'};">${w2?'<i class="fas fa-crown text-amber me-1"></i>':''}${m.team2_name}</td>
                <td class="text-muted">${m.court_name || '—'}</td>
              </tr>`;
            }).join('')}
          </tbody>
        </table>
      </div></div>
    </div>
  ` : '';

  body.innerHTML = `
    <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-bottom:18px;padding:12px 16px;background:var(--bg-elevated);border-radius:var(--radius-md);border:1px solid var(--border-subtle);">
      <div style="display:flex;align-items:center;gap:10px;">
        <img src="assets/logo.jpg" alt="Logo" style="width:36px;height:36px;border-radius:50%;object-fit:cover;">
        <div>
          <div style="font-weight:800;font-size:0.95rem;">DINKING PROBLEMS — ${catLabel}</div>
          <div style="font-size:0.74rem;color:var(--txt-muted);">Archived Tournament • Ended: ${endedAt}</div>
        </div>
      </div>
      <span class="badge" style="background:rgba(96,165,250,0.2);color:var(--clr-blue-light);padding:6px 12px;"><i class="fas fa-box-archive me-1"></i>ARCHIVED</span>
    </div>
    ${podiumHtml}
    ${standingsHtml}
    ${playoffRecordsHtml}
    ${rrRecordsHtml}
  `;
}

async function deleteArchivedTournament(id) {
  const yes = await confirm2(
    'Delete Archived Tournament',
    'Permanently remove this past tournament record from Recent Games?',
    'Delete Archive',
    'btn-danger',
    'fa-trash'
  );
  if (!yes) return;
  const res = await api('api/tournament_end.php?action=delete_recent', 'DELETE', { id });
  if (res.error) { toast(res.error, 'error'); return; }
  toast('Archived tournament deleted', 'info');
  loadRecentTournaments();
}

/* ═══════════════════════════════════════════
   ADMIN PANEL
═══════════════════════════════════════════ */
async function loadAdminPanel() {
  const statsRow = document.getElementById('adminStatsRow');
  const tableWrap = document.getElementById('adminUsersTableContainer');
  if (!tableWrap) return;

  loading('adminUsersTableContainer');
  const data = await api('api/admin.php');
  if (!data || data.error) {
    tableWrap.innerHTML = `<div class="empty-state"><p>${data?.error || 'Unable to load admin data.'}</p></div>`;
    return;
  }

  const s = data.stats || {};
  statsRow.innerHTML = `
    <div class="stat-mini"><div class="stat-mini-val text-brand">${s.total_users ?? 0}</div><div class="stat-mini-lbl">Accounts</div></div>
    <div class="stat-mini"><div class="stat-mini-val text-green">${s.total_courts ?? 0}</div><div class="stat-mini-lbl">Courts</div></div>
    <div class="stat-mini"><div class="stat-mini-val" style="color:var(--clr-blue-light);">${s.total_teams ?? 0}</div><div class="stat-mini-lbl">Active Teams</div></div>
    <div class="stat-mini"><div class="stat-mini-val text-amber">${s.completed_matches ?? 0}</div><div class="stat-mini-lbl">Matches Played</div></div>
    <div class="stat-mini"><div class="stat-mini-val" style="color:var(--clr-pink-light);">${s.past_tournaments ?? 0}</div><div class="stat-mini-lbl">Past Tournaments</div></div>
  `;

  const users = data.users || [];
  const currentId = data.current_admin_id;
  tableWrap.innerHTML = `
    <table class="data-table">
      <thead>
        <tr>
          <th>Full Name</th>
          <th>Username</th>
          <th>Role</th>
          <th style="text-align:center;">Courts</th>
          <th style="text-align:center;">Teams</th>
          <th style="text-align:center;">Matches</th>
          <th style="text-align:center;">Archives</th>
          <th>Joined</th>
          <th class="text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
        ${users.map(u => {
          const isMe = u.id == currentId;
          const isAdm = u.role === 'admin';
          const dt = u.created_at ? new Date(u.created_at).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' }) : '—';
          return `
            <tr>
              <td style="font-weight:700;">${u.full_name} ${isMe ? '<span class="badge badge-completed ms-1">YOU</span>' : ''}</td>
              <td style="color:var(--txt-secondary);">@${u.username}</td>
              <td>
                <span class="badge" style="${isAdm ? 'background:var(--grad-brand);color:white;' : 'background:rgba(255,255,255,0.08);color:var(--txt-secondary);'}">
                  ${isAdm ? 'ADMIN' : 'ORGANIZER'}
                </span>
              </td>
              <td style="text-align:center;">${u.courts_count}</td>
              <td style="text-align:center;">${u.teams_count}</td>
              <td style="text-align:center;">${u.matches_count}</td>
              <td style="text-align:center;">${u.archives_count}</td>
              <td style="font-size:0.8rem;color:var(--txt-muted);">${dt}</td>
              <td class="text-right" style="white-space:nowrap;">
                ${isMe ? '<span style="font-size:0.75rem;color:var(--txt-muted);">Current session</span>' : `
                  <button class="btn btn-ghost btn-xs" onclick="toggleUserRole(${u.id}, '${isAdm ? 'organizer' : 'admin'}')" title="${isAdm ? 'Demote to Organizer' : 'Promote to Admin'}">
                    <i class="fas fa-shield-halved"></i> ${isAdm ? 'Make Organizer' : 'Make Admin'}
                  </button>
                  <button class="btn btn-danger btn-xs btn-icon ms-1" onclick="adminDeleteUser(${u.id}, '${esc(u.username)}')" title="Delete User">
                    <i class="fas fa-trash"></i>
                  </button>
                `}
              </td>
            </tr>
          `;
        }).join('')}
      </tbody>
    </table>
  `;
}

async function toggleUserRole(id, newRole) {
  const res = await api('api/admin.php', 'PUT', { id, role: newRole });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'Role updated!', 'success');
  loadAdminPanel();
}

async function adminDeleteUser(id, username) {
  const yes = await confirm2(
    `Delete Account @${username}?`,
    `This will permanently delete @${username} and all of their courts, teams, matches, playoffs, and past tournaments.`,
    'Delete Account',
    'btn-danger',
    'fa-trash'
  );
  if (!yes) return;
  const res = await api('api/admin.php', 'DELETE', { id });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'Account deleted', 'info');
  loadAdminPanel();
}

async function logoutUser() {
  const yes = await confirm2('Sign Out', 'Are you sure you want to sign out?', 'Sign Out', 'btn-brand', 'fa-right-from-bracket');
  if (!yes) return;
  await api('api/auth.php?action=logout', 'POST', {});
  window.location.href = 'login.php';
}

/* ═══════════════════════════════════════════
   DYNAMIC BRACKETS & ADD BRACKET
═══════════════════════════════════════════ */
window.cachedBracketsList = [];

function bracketDot(name) {
  return { A: '🔵', B: '🟢', C: '🟡', D: '🔴' }[name] || '🟣';
}

async function loadBrackets() {
  const brackets = await api('api/brackets.php');
  if (!Array.isArray(brackets)) return;
  window.cachedBracketsList = brackets;
  renderBracketUI(brackets);
}

function getBracketPairCounts() {
  const counts = {};
  (allTeams || []).forEach(t => {
    const bid = String(t.bracket_id);
    counts[bid] = (counts[bid] || 0) + 1;
  });
  return counts;
}

function formatPairLabel(n) {
  return `${n} ${n === 1 ? 'pair' : 'pairs'}`;
}

function syncMatchBracketPills(selectedId) {
  const val = String(selectedId || '');
  document.querySelectorAll('#matchBracketPills .filter-pill').forEach(p => {
    const bid = p.dataset.bid || '';
    if (bid === val) {
      const pkey = p.dataset.pkey || '';
      const activeKey = val === '' ? 'all' : (['A', 'B', 'C', 'D'].includes(pkey) ? pkey : 'custom');
      p.className = `filter-pill pill-active-${activeKey}`;
    } else {
      p.className = 'filter-pill';
    }
  });
}

function selectMatchBracketPill(bracketId) {
  const sel = document.getElementById('matchBracketFilter');
  if (sel) sel.value = bracketId;
  syncMatchBracketPills(bracketId);
  loadMatches();
}

function updateBracketPairCounts() {
  const brackets = window.cachedBracketsList || [];
  if (!brackets.length) return;
  const counts = getBracketPairCounts();
  const totalPairs = (allTeams || []).length;

  // 1. Matches tab bracket pills
  const matchPills = document.getElementById('matchBracketPills');
  const matchSel = document.getElementById('matchBracketFilter');
  const currentMatchBracket = matchSel ? String(matchSel.value || '') : '';
  if (matchPills) {
    matchPills.innerHTML = `<div class="filter-pill" data-bid="" onclick="selectMatchBracketPill('')">All Brackets <span class="badge badge-pending" style="margin-left:4px;font-size:0.7rem;">${formatPairLabel(totalPairs)}</span></div>` +
      brackets.map(b => {
        const cnt = counts[String(b.id)] || 0;
        return `<div class="filter-pill" data-bid="${b.id}" data-pkey="${b.name}" onclick="selectMatchBracketPill('${b.id}')"><span class="b-avatar ba-${b.name}" style="width:18px;height:18px;font-size:0.65rem;">${b.name}</span>Bracket ${b.name} <span class="badge ${cnt > 0 ? 'badge-in_progress' : 'badge-pending'}" style="margin-left:4px;font-size:0.7rem;">${formatPairLabel(cnt)}</span></div>`;
      }).join('');
    syncMatchBracketPills(currentMatchBracket);
  }

  // 2. Matches dropdown labels
  if (matchSel) {
    const prev = matchSel.value;
    matchSel.innerHTML = `<option value="">All Brackets (${formatPairLabel(totalPairs)})</option>` +
      brackets.map(b => {
        const cnt = counts[String(b.id)] || 0;
        return `<option value="${b.id}">Bracket ${b.name} (${formatPairLabel(cnt)})</option>`;
      }).join('');
    if (prev) matchSel.value = prev;
  }

  // 3. Teams & Standings filter pill badges
  document.querySelectorAll('#teamFilterPills .filter-pill, #standingFilterPills .filter-pill').forEach(pill => {
    const bid = pill.dataset.bid;
    let badge = pill.querySelector('.pair-cnt-badge');
    if (!badge) {
      badge = document.createElement('span');
      badge.className = 'pair-cnt-badge badge badge-pending';
      badge.style.cssText = 'margin-left:4px;font-size:0.7rem;';
      pill.appendChild(badge);
    }
    const cnt = bid === 'all' ? totalPairs : (counts[String(bid)] || 0);
    badge.textContent = formatPairLabel(cnt);
    badge.className = `pair-cnt-badge badge ${cnt > 0 ? 'badge-in_progress' : 'badge-pending'}`;
  });

  // 4. Generate Round Robin modal bracket picker
  document.querySelectorAll('#bracketPickerGrid .bracket-pick-btn').forEach(btn => {
    const bid = String(btn.dataset.val || '');
    const cnt = bid === 'all' ? totalPairs : (counts[bid] || 0);
    let badge = btn.querySelector('.pair-cnt-badge');
    if (!badge) {
      badge = document.createElement('span');
      badge.className = 'pair-cnt-badge';
      badge.style.cssText = 'margin-left:auto;font-size:0.72rem;color:var(--txt-muted);font-weight:600;';
      btn.appendChild(badge);
    }
    badge.textContent = formatPairLabel(cnt);
  });
}

function renderBracketUI(brackets) {
  const teamPills = document.getElementById('teamFilterPills');
  if (teamPills) {
    teamPills.innerHTML = `<div class="filter-pill pill-active-all" data-bid="all" onclick="filterTeamsByBracket('all',this)">All Teams</div>` +
      brackets.map(b => `<div class="filter-pill" data-bid="${b.id}" data-pkey="${b.name}" onclick="filterTeamsByBracket(${b.id},this)"><span class="b-avatar ba-${b.name}" style="width:18px;height:18px;font-size:0.65rem;">${b.name}</span>Bracket ${b.name}</div>`).join('');
  }

  const standingPills = document.getElementById('standingFilterPills');
  if (standingPills) {
    standingPills.innerHTML = `<div class="filter-pill pill-active-all" data-bid="all" onclick="filterStandings('all',this)">All Brackets</div>` +
      brackets.map(b => `<div class="filter-pill" data-bid="${b.id}" data-pkey="${b.name}" onclick="filterStandings(${b.id},this)"><span class="b-avatar ba-${b.name}" style="width:18px;height:18px;font-size:0.65rem;">${b.name}</span>Bracket ${b.name}</div>`).join('');
  }

  const matchSel = document.getElementById('matchBracketFilter');
  if (matchSel) {
    const prev = matchSel.value;
    matchSel.innerHTML = `<option value="">All Brackets</option>` +
      brackets.map(b => `<option value="${b.id}">Bracket ${b.name}</option>`).join('');
    if (prev) matchSel.value = prev;
  }

  const courtSel = document.getElementById('courtBracket');
  if (courtSel) {
    const prev = courtSel.value;
    courtSel.innerHTML = `<option value="">None (Any bracket can play)</option><option value="open_play">🏓 Open Play Exclusive</option>` +
      brackets.map(b => `<option value="${b.id}">${bracketDot(b.name)} Bracket ${b.name}</option>`).join('');
    if (prev) courtSel.value = prev;
  }

  const teamSel = document.getElementById('teamBracket');
  if (teamSel) {
    const prev = teamSel.value;
    teamSel.innerHTML = brackets.map(b => `<option value="${b.id}">${bracketDot(b.name)} Bracket ${b.name}</option>`).join('');
    if (prev) teamSel.value = prev;
  }

  const pickerGrid = document.getElementById('bracketPickerGrid');
  if (pickerGrid && brackets.length > 0) {
    const genInput = document.getElementById('generateBracket');
    const selectedId = (genInput && (genInput.value === 'all' || brackets.some(b => b.id == genInput.value))) ? genInput.value : 'all';
    if (genInput) genInput.value = selectedId;
    pickerGrid.innerHTML = `
      <div class="bracket-pick-btn ba-pick ${selectedId === 'all' ? 'selected' : ''}" data-val="all" onclick="selectBracketPick(this)" style="grid-column:1 / -1;">
        <span class="b-avatar" style="background:var(--grad-brand);color:#fff;"><i class="fas fa-layer-group" style="font-size:0.75rem;"></i></span> All Brackets
      </div>
    ` + brackets.map(b => `
      <div class="bracket-pick-btn ba-pick ${String(b.id) === String(selectedId) ? 'selected' : ''}" data-val="${b.id}" onclick="selectBracketPick(this)">
        <span class="b-avatar ba-${b.name}">${b.name}</span> Bracket ${b.name}
      </div>
    `).join('');
  }

  updateBracketPairCounts();
}

function renderManageBracketsList(brackets) {
  const listEl = document.getElementById('manageBracketsList');
  if (!listEl) return;
  if (!brackets || brackets.length === 0) {
    listEl.innerHTML = `<div class="text-muted" style="font-size:0.8rem;">No brackets found.</div>`;
    return;
  }
  listEl.innerHTML = brackets.map(b => `
    <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 12px;background:var(--bg-elevated);border:1px solid var(--border-subtle);border-radius:var(--radius-sm);">
      <div style="display:flex;align-items:center;gap:10px;font-weight:700;font-size:0.88rem;">
        <span class="b-avatar ba-${b.name}" style="width:26px;height:26px;font-size:0.75rem;">${b.name}</span>
        <span>Bracket ${b.name}</span>
      </div>
      <button type="button" class="btn btn-danger btn-xs btn-icon" onclick="deleteBracket(${b.id}, '${esc(b.name)}')" title="Delete Bracket ${b.name}">
        <i class="fas fa-trash"></i>
      </button>
    </div>
  `).join('');
}

function openAddBracketModal() {
  document.getElementById('newBracketName').value = '';
  renderManageBracketsList(window.cachedBracketsList || []);
  openModal('addBracketModal');
  setTimeout(() => document.getElementById('newBracketName').focus(), 150);
}

async function addBracket() {
  const name = document.getElementById('newBracketName').value.trim();

  if (!name) { toast('Please enter a bracket name or letter', 'error'); return; }
  const res = await api('api/brackets.php', 'POST', { name });
  if (res.error) { toast(res.error, 'error'); return; }

  document.getElementById('newBracketName').value = '';
  toast(res.message || `Bracket ${res.name} added!`);
  await loadBrackets();
  renderManageBracketsList(window.cachedBracketsList || []);
  loadCourts();
}

async function deleteBracket(id, name) {
  const res = await api('api/brackets.php', 'DELETE', { id });
  if (res.error) { toast(res.error, 'error'); return; }

  window.cachedBracketsList = (window.cachedBracketsList || []).filter(b => b.id != id);
  renderBracketUI(window.cachedBracketsList);
  renderManageBracketsList(window.cachedBracketsList);
  toast(res.message || `Bracket ${name} deleted`, 'info');
  await loadBrackets();
  renderManageBracketsList(window.cachedBracketsList || []);
  loadTeams();
  loadMatches();
  loadCourts();
  loadStandings();
  loadPlayoffs();
}

/* ═══════════════════════════════════════════
   OPEN PLAY
═══════════════════════════════════════════ */
let openPlayState = { players: [], active_games: [], recent_games: [], courts: [] };

function escHtml(s) {
  return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

const OP_SKILL_BADGE = {
  open:         { label: 'Open',         cls: 'badge-in_progress' },
  beginner:     { label: 'Beginner',     cls: 'badge-pending' },
  intermediate: { label: 'Intermediate', cls: 'badge-completed' },
  advanced:     { label: 'Advanced',     cls: 'badge-limit' }
};

async function loadOpenPlay() {
  const data = await api('api/open_play.php');
  if (!data || data.error) return;
  openPlayState = data;
  renderOpenPlay();
}

function renderOpenPlay() {
  const players     = openPlayState.players || [];
  const activeGames = openPlayState.active_games || [];
  const recentGames = openPlayState.recent_games || [];

  const waiting = players.filter(p => p.status === 'waiting');
  const playing = players.filter(p => p.status === 'playing');
  const bench   = players.filter(p => p.status === 'resting' || p.status === 'checked_out');

  // Stats row
  const statsEl = document.getElementById('openPlayStatsRow');
  if (statsEl) {
    statsEl.innerHTML = `
      <div class="stat-card">
        <div class="stat-icon si-blue"><i class="fas fa-layer-group"></i></div>
        <div><div class="stat-num">${waiting.length}</div><div class="stat-label">Waiting in Queue</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon si-green"><i class="fas fa-person-running"></i></div>
        <div><div class="stat-num">${playing.length}</div><div class="stat-label">On Court Now</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon si-amber"><i class="fas fa-table-tennis-paddle-ball"></i></div>
        <div><div class="stat-num">${activeGames.length}</div><div class="stat-label">Active Games</div></div>
      </div>
      <div class="stat-card">
        <div class="stat-icon si-purple"><i class="fas fa-check-double"></i></div>
        <div><div class="stat-num">${recentGames.length}</div><div class="stat-label">Completed Games</div></div>
      </div>
    `;
  }

  // Active games
  const actBadge = document.getElementById('openPlayActiveCount');
  if (actBadge) actBadge.textContent = activeGames.length;
  const actEl = document.getElementById('openPlayActiveGames');
  if (actEl) {
    if (activeGames.length === 0) {
      actEl.innerHTML = `<div class="card" style="grid-column:1/-1;"><div class="card-body"><div class="empty-state" style="padding:26px 16px;"><div class="empty-icon"><i class="fas fa-table-tennis-paddle-ball"></i></div><p>No active Open Play games. Add at least 4 players and click <strong>Start / Auto-Match Game</strong>.</p></div></div></div>`;
    } else {
      actEl.innerHTML = activeGames.map(g => {
        const t1 = g.team1_p2_name ? `${escHtml(g.team1_p1_name)} / ${escHtml(g.team1_p2_name)}` : escHtml(g.team1_p1_name || 'TBD');
        const t2 = g.team2_p2_name ? `${escHtml(g.team2_p1_name)} / ${escHtml(g.team2_p2_name)}` : escHtml(g.team2_p1_name || 'TBD');
        const mins = Math.max(0, parseInt(g.elapsed_minutes || 0));
        return `
          <div class="court-card st-in_use">
            <div class="court-card-head">
              <div>
                <div class="court-name">${escHtml(g.court_name)}</div>
                <span class="badge badge-in_progress" style="margin-top:4px;"><i class="fas fa-circle" style="font-size:0.5rem;"></i> Playing • ${mins}m</span>
              </div>
              <button class="btn btn-danger btn-xs btn-icon" onclick="cancelOpenPlayGame(${g.id})" title="Cancel game and return players to queue">
                <i class="fas fa-xmark"></i>
              </button>
            </div>
            <div style="padding:12px;background:var(--bg-elevated);border:1px solid var(--border-subtle);border-radius:var(--radius-sm);margin:12px 0;text-align:center;">
              <div style="font-weight:700;font-size:0.92rem;color:var(--txt-primary);">${t1}</div>
              <div style="font-size:0.7rem;font-weight:800;color:var(--clr-pink-light);margin:4px 0;letter-spacing:1px;">VS</div>
              <div style="font-weight:700;font-size:0.92rem;color:var(--txt-primary);">${t2}</div>
            </div>
            <button class="btn btn-green btn-sm w-100" onclick="openFinishOpenPlayModal(${g.id})">
              <i class="fas fa-flag-checkered"></i> Finish &amp; Rotate Queue
            </button>
          </div>
        `;
      }).join('');
    }
  }

  // Waiting queue
  const qBadge = document.getElementById('openPlayQueueCount');
  if (qBadge) qBadge.textContent = waiting.length;
  const qEl = document.getElementById('openPlayQueueContainer');
  if (qEl) {
    if (waiting.length === 0) {
      qEl.innerHTML = `<div class="empty-state" style="padding:28px 20px;"><p style="font-size:0.86rem;">No waiting players in the paddle queue. Click <strong>Add Player</strong> to check players in.</p></div>`;
    } else {
      qEl.innerHTML = `<table class="data-table">
        <thead><tr>
          <th style="width:60px;">Queue #</th>
          <th>Player</th>
          <th>Skill Level</th>
          <th style="text-align:center;">Games</th>
          <th style="text-align:center;">Wins</th>
          <th style="text-align:center;">Waiting</th>
          <th class="text-right">Actions</th>
        </tr></thead>
        <tbody>
        ${waiting.map((p, idx) => {
          const sk = OP_SKILL_BADGE[p.skill_level] || OP_SKILL_BADGE.open;
          const wait = Math.max(0, parseInt(p.wait_minutes || 0));
          const isNextUp = idx < 4;
          return `<tr>
            <td><span class="badge ${isNextUp ? 'badge-completed' : 'badge-pending'}">#${idx + 1}</span></td>
            <td style="font-weight:700;">${escHtml(p.name)}${isNextUp ? ' <span style="font-size:0.68rem;color:var(--clr-green);font-weight:700;margin-left:4px;">NEXT UP</span>' : ''}</td>
            <td><span class="badge ${sk.cls}">${sk.label}</span></td>
            <td style="text-align:center;">${p.games_played}</td>
            <td style="text-align:center;">${p.wins}</td>
            <td style="text-align:center;color:var(--txt-muted);font-size:0.82rem;">${wait}m</td>
            <td class="text-right" style="white-space:nowrap;">
              <div style="display:inline-flex;align-items:center;gap:6px;">
                <button class="btn btn-ghost btn-xs" onclick="toggleOpenPlayRest(${p.id})" title="Sit out / Rest">
                  <i class="fas fa-mug-hot"></i> Rest
                </button>
                <button class="btn btn-ghost btn-xs" onclick="checkoutOpenPlayPlayer(${p.id})" title="Check out player">
                  <i class="fas fa-right-from-bracket"></i>
                </button>
                <button class="btn btn-danger btn-xs btn-icon" onclick="deleteOpenPlayPlayer(${p.id})" title="Remove player">
                  <i class="fas fa-trash"></i>
                </button>
              </div>
            </td>
          </tr>`;
        }).join('')}
        </tbody>
      </table>`;
    }
  }

  // Resting / Checked-Out
  const benchSec = document.getElementById('openPlayBenchSection');
  const benchBadge = document.getElementById('openPlayBenchCount');
  const benchEl = document.getElementById('openPlayBenchContainer');
  if (benchSec && benchEl) {
    benchSec.style.display = bench.length > 0 ? 'block' : 'none';
    if (benchBadge) benchBadge.textContent = bench.length;
    if (bench.length > 0) {
      benchEl.innerHTML = `<table class="data-table">
        <thead><tr>
          <th>Player</th>
          <th>Status</th>
          <th style="text-align:center;">Games</th>
          <th class="text-right">Actions</th>
        </tr></thead>
        <tbody>
        ${bench.map(p => `<tr>
          <td style="font-weight:600;color:var(--txt-secondary);">${escHtml(p.name)}</td>
          <td><span class="badge badge-pending">${p.status === 'resting' ? 'Resting' : 'Checked Out'}</span></td>
          <td style="text-align:center;">${p.games_played}</td>
          <td class="text-right" style="white-space:nowrap;">
            <button class="btn btn-green btn-xs" onclick="rejoinOpenPlayPlayer(${p.id})">
              <i class="fas fa-rotate-left"></i> Rejoin Queue
            </button>
            <button class="btn btn-danger btn-xs btn-icon ms-1" onclick="deleteOpenPlayPlayer(${p.id})" title="Remove player">
              <i class="fas fa-trash"></i>
            </button>
          </td>
        </tr>`).join('')}
        </tbody>
      </table>`;
    }
  }

  // Recent completed games
  const recBadge = document.getElementById('openPlayRecentCount');
  if (recBadge) recBadge.textContent = recentGames.length;
  const recEl = document.getElementById('openPlayRecentContainer');
  if (recEl) {
    if (recentGames.length === 0) {
      recEl.innerHTML = `<div class="empty-state" style="padding:24px 20px;"><p style="font-size:0.84rem;">No completed Open Play games yet.</p></div>`;
    } else {
      recEl.innerHTML = `<table class="data-table">
        <thead><tr>
          <th>Court</th>
          <th>Team 1</th>
          <th style="text-align:center;">Score</th>
          <th>Team 2</th>
          <th class="text-right">Ended</th>
        </tr></thead>
        <tbody>
        ${recentGames.map(g => {
          const t1 = g.team1_p2_name ? `${escHtml(g.team1_p1_name)} / ${escHtml(g.team1_p2_name)}` : escHtml(g.team1_p1_name || '—');
          const t2 = g.team2_p2_name ? `${escHtml(g.team2_p1_name)} / ${escHtml(g.team2_p2_name)}` : escHtml(g.team2_p1_name || '—');
          const hasScore = g.team1_score !== null && g.team2_score !== null;
          const w1 = hasScore && +g.team1_score > +g.team2_score;
          const w2 = hasScore && +g.team2_score > +g.team1_score;
          const dt = g.ended_at ? new Date(g.ended_at).toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit' }) : '—';
          return `<tr>
            <td><span class="badge badge-pending">${escHtml(g.court_name)}</span></td>
            <td style="font-weight:${w1?'700':'500'};color:${w1?'var(--clr-green)':'inherit'};">${w1?'<i class="fas fa-crown text-amber me-1"></i>':''}${t1}</td>
            <td style="text-align:center;font-weight:800;">${hasScore ? `${g.team1_score} : ${g.team2_score}` : '—'}</td>
            <td style="font-weight:${w2?'700':'500'};color:${w2?'var(--clr-green)':'inherit'};">${w2?'<i class="fas fa-crown text-amber me-1"></i>':''}${t2}</td>
            <td class="text-right" style="font-size:0.8rem;color:var(--txt-muted);">${dt}</td>
          </tr>`;
        }).join('')}
        </tbody>
      </table>`;
    }
  }
}

async function addOpenPlayPlayers() {
  const name = document.getElementById('openPlayPlayerNames').value.trim();
  const skill_level = document.getElementById('openPlaySkillLevel').value;
  if (!name) { toast('Please enter at least one player name', 'error'); return; }
  const res = await api('api/open_play.php?action=add_player', 'POST', { name, skill_level });
  if (res.error) { toast(res.error, 'error'); return; }
  document.getElementById('openPlayPlayerNames').value = '';
  closeModal('addOpenPlayPlayerModal');
  toast(res.message || 'Player added!');
  loadOpenPlay();
}

function openStartOpenPlayModal() {
  const waiting = (openPlayState.players || []).filter(p => p.status === 'waiting');
  const activeNames = new Set((openPlayState.active_games || []).map(g => g.court_name));
  const courts = openPlayState.courts || [];

  // Populate datalist & pick first free court
  const dl = document.getElementById('openPlayCourtOptions');
  if (dl) {
    const opts = courts.length > 0 ? courts.map(c => `Court ${c.name}`) : ['Court 1', 'Court 2', 'Court 3', 'Court 4'];
    dl.innerHTML = opts.map(o => `<option value="${escHtml(o)}"></option>`).join('');
    const free = opts.find(o => !activeNames.has(o)) || `Court ${activeNames.size + 1}`;
    document.getElementById('openPlayCourtInput').value = free;
  }

  const optionsHtml = `<option value="">-- Select Player --</option>` +
    waiting.map((p, i) => `<option value="${p.id}">#${i + 1} ${escHtml(p.name)} (${p.games_played}g)</option>`).join('');
  ['opT1P1', 'opT1P2', 'opT2P1', 'opT2P2'].forEach((id, idx) => {
    const sel = document.getElementById(id);
    if (!sel) return;
    sel.innerHTML = optionsHtml;
    if (waiting[idx]) sel.value = String(waiting[idx].id);
  });

  openModal('startOpenPlayGameModal');
}

async function autoMatchOpenPlay() {
  const court_name = document.getElementById('openPlayCourtInput').value.trim() || 'Court 1';
  const res = await api('api/open_play.php?action=auto_match', 'POST', { court_name });
  if (res.error) { toast(res.error, 'error'); return; }
  closeModal('startOpenPlayGameModal');
  toast(res.message || 'Open Play game started!');
  loadOpenPlay();
}

async function startCustomOpenPlayGame() {
  const court_name = document.getElementById('openPlayCourtInput').value.trim() || 'Court 1';
  const team1_p1_id = document.getElementById('opT1P1').value;
  const team1_p2_id = document.getElementById('opT1P2').value;
  const team2_p1_id = document.getElementById('opT2P1').value;
  const team2_p2_id = document.getElementById('opT2P2').value;
  const res = await api('api/open_play.php?action=start_game', 'POST', {
    court_name, team1_p1_id, team1_p2_id, team2_p1_id, team2_p2_id
  });
  if (res.error) { toast(res.error, 'error'); return; }
  closeModal('startOpenPlayGameModal');
  toast(res.message || 'Game started!');
  loadOpenPlay();
}

function openFinishOpenPlayModal(gameId) {
  const g = (openPlayState.active_games || []).find(x => x.id == gameId);
  if (!g) return;
  const t1 = g.team1_p2_name ? `${g.team1_p1_name} / ${g.team1_p2_name}` : (g.team1_p1_name || 'Team 1');
  const t2 = g.team2_p2_name ? `${g.team2_p1_name} / ${g.team2_p2_name}` : (g.team2_p1_name || 'Team 2');
  document.getElementById('finishOpenPlayGameId').value = g.id;
  document.getElementById('finishOpenPlayLabel').textContent = `${g.court_name}: ${t1} vs ${t2}`;
  document.getElementById('finishOpT1Label').textContent = t1;
  document.getElementById('finishOpT2Label').textContent = t2;
  document.getElementById('finishOpScore1').value = '';
  document.getElementById('finishOpScore2').value = '';
  openModal('finishOpenPlayGameModal');
}

async function submitFinishOpenPlayGame() {
  const game_id = document.getElementById('finishOpenPlayGameId').value;
  const team1_score = document.getElementById('finishOpScore1').value;
  const team2_score = document.getElementById('finishOpScore2').value;
  const res = await api('api/open_play.php?action=finish_game', 'POST', { game_id, team1_score, team2_score });
  if (res.error) { toast(res.error, 'error'); return; }
  closeModal('finishOpenPlayGameModal');
  toast(res.message || 'Game finished!');
  loadOpenPlay();
}

async function cancelOpenPlayGame(gameId) {
  const yes = await confirm2('Cancel Open Play Game', 'Return all players in this game back to the waiting queue?', 'Cancel Game', 'btn-danger', 'fa-xmark');
  if (!yes) return;
  const res = await api('api/open_play.php?action=cancel_game', 'POST', { game_id: gameId });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'Game cancelled', 'info');
  loadOpenPlay();
}

async function toggleOpenPlayRest(id) {
  const res = await api('api/open_play.php?action=toggle_rest', 'PUT', { id });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'Updated', 'info');
  loadOpenPlay();
}

async function checkoutOpenPlayPlayer(id) {
  const res = await api('api/open_play.php?action=checkout', 'PUT', { id });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'Checked out', 'info');
  loadOpenPlay();
}

async function rejoinOpenPlayPlayer(id) {
  const res = await api('api/open_play.php?action=rejoin', 'PUT', { id });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'Rejoined queue!');
  loadOpenPlay();
}

async function deleteOpenPlayPlayer(id) {
  const res = await api('api/open_play.php', 'DELETE', { id });
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'Player removed', 'info');
  loadOpenPlay();
}

async function clearOpenPlaySession() {
  const yes = await confirm2('Clear Open Play Session', 'Remove all Open Play players and game history for this session?', 'Clear Session', 'btn-danger', 'fa-broom');
  if (!yes) return;
  const res = await api('api/open_play.php?action=clear_session', 'DELETE', {});
  if (res.error) { toast(res.error, 'error'); return; }
  toast(res.message || 'Session cleared', 'info');
  loadOpenPlay();
}

/* ═══════════════════════════════════════════
   BOOT
═══════════════════════════════════════════ */
syncCategoryUI();
syncCategoryStatus();
loadBrackets().then(() => {
  if (window.location.hash === '#openplay') {
    switchTab('openplay', document.getElementById('nav-openplay'));
  } else {
    loadCourts();
  }
});
</script>
</body>
</html>
