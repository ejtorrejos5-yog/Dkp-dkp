<?php
require_once __DIR__ . '/config/database.php';
dkp_start_session();
$isLoggedIn = !empty($_SESSION['user_id']);
$userName = htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'Organizer', ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dinking Problems — Pickleball Tournament System</title>
<link rel="icon" type="image/jpeg" href="assets/logo.jpg">
<link rel="manifest" href="manifest.json">
<meta name="theme-color" content="#ec008c">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
<style>
:root {
  --clr-blue:       #2563eb;
  --clr-blue-light: #60a5fa;
  --clr-pink:       #ec008c;
  --clr-pink-light: #f472b6;
  --clr-green:      #10b981;
  --clr-amber:      #f59e0b;
  --grad-brand:     linear-gradient(135deg, #1d4ed8 0%, #8b5cf6 48%, #ec008c 100%);
  --bg-page:        #0a0c1d;
  --bg-surface:     #11152c;
  --bg-elevated:    #181d3d;
  --border:         rgba(244,114,182,0.18);
  --border-subtle:  rgba(255,255,255,0.08);
  --txt-main:       #f8fafc;
  --txt-secondary:  #cbd5e1;
  --txt-muted:      #8896bf;
  --radius-sm:      10px;
  --radius-md:      16px;
  --radius-lg:      22px;
}
*, *::before, *::after { box-sizing: border-box; }
html { scroll-behavior: smooth; }
body {
  margin: 0;
  font-family: 'Inter', system-ui, sans-serif;
  background: var(--bg-page);
  background-image:
    radial-gradient(circle at 12% 10%, rgba(37,99,235,0.22), transparent 42%),
    radial-gradient(circle at 88% 18%, rgba(236,0,140,0.2), transparent 42%),
    radial-gradient(circle at 50% 88%, rgba(139,92,246,0.14), transparent 45%);
  color: var(--txt-main);
  line-height: 1.6;
  overflow-x: hidden;
}
a { color: inherit; text-decoration: none; }
.container {
  max-width: 1180px;
  margin: 0 auto;
  padding: 0 24px;
}

/* Navbar */
.nav-wrap {
  position: sticky;
  top: 0;
  z-index: 50;
  backdrop-filter: blur(16px);
  background: rgba(10, 12, 29, 0.82);
  border-bottom: 1px solid var(--border-subtle);
}
.navbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 16px;
  min-height: 74px;
  flex-wrap: wrap;
  padding: 10px 0;
}
.brand {
  display: flex;
  align-items: center;
  gap: 12px;
}
.brand-logo {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  padding: 2px;
  background: var(--grad-brand);
  box-shadow: 0 0 20px rgba(236,0,140,0.35);
  flex-shrink: 0;
}
.brand-logo img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  border-radius: 50%;
  display: block;
}
.brand-name {
  font-weight: 900;
  font-size: 1.05rem;
  letter-spacing: 0.4px;
  background: linear-gradient(90deg, #60a5fa, #f472b6);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}
.brand-sub {
  font-size: 0.7rem;
  font-weight: 600;
  color: var(--txt-muted);
  letter-spacing: 0.8px;
  text-transform: uppercase;
}
.nav-links {
  display: flex;
  align-items: center;
  gap: 26px;
  font-size: 0.9rem;
  font-weight: 600;
  color: var(--txt-secondary);
}
.nav-links a:hover { color: var(--clr-pink-light); }
.nav-actions {
  display: flex;
  align-items: center;
  gap: 10px;
}
.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  padding: 11px 20px;
  border-radius: var(--radius-sm);
  font-family: inherit;
  font-size: 0.9rem;
  font-weight: 700;
  cursor: pointer;
  border: 1px solid transparent;
  transition: transform 0.16s ease, box-shadow 0.2s ease, background 0.2s ease, border-color 0.2s ease;
}
.btn:hover { transform: translateY(-1px); }
.btn-brand {
  background: var(--grad-brand);
  color: #fff;
  box-shadow: 0 8px 24px rgba(236,0,140,0.28);
}
.btn-brand:hover { box-shadow: 0 12px 30px rgba(236,0,140,0.42); }
.btn-ghost {
  background: rgba(255,255,255,0.04);
  border-color: var(--border-subtle);
  color: var(--txt-main);
}
.btn-ghost:hover {
  background: rgba(255,255,255,0.09);
  border-color: rgba(244,114,182,0.4);
}
.btn-lg { padding: 14px 26px; font-size: 0.98rem; }

/* Hero */
.hero {
  padding: 72px 0 64px;
}
.hero-grid {
  display: grid;
  grid-template-columns: 1.15fr 0.85fr;
  gap: 44px;
  align-items: center;
}
.hero-pill {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 6px 14px;
  border-radius: 999px;
  background: rgba(236,0,140,0.12);
  border: 1px solid rgba(244,114,182,0.3);
  color: var(--clr-pink-light);
  font-size: 0.78rem;
  font-weight: 700;
  letter-spacing: 0.5px;
  text-transform: uppercase;
  margin-bottom: 18px;
}
.hero-title {
  margin: 0 0 16px;
  font-size: clamp(2.1rem, 4.4vw, 3.35rem);
  font-weight: 900;
  line-height: 1.1;
  letter-spacing: -1px;
}
.hero-title .grad-text {
  background: linear-gradient(90deg, #60a5fa 0%, #c084fc 50%, #f472b6 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}
.hero-desc {
  margin: 0 0 28px;
  font-size: 1.05rem;
  color: var(--txt-secondary);
  max-width: 560px;
}
.hero-cta {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-bottom: 28px;
}
.hero-highlights {
  display: flex;
  flex-wrap: wrap;
  gap: 18px;
  font-size: 0.84rem;
  font-weight: 600;
  color: var(--txt-muted);
}
.hero-highlights span {
  display: inline-flex;
  align-items: center;
  gap: 7px;
}
.hero-highlights i { color: var(--clr-green); }

/* Preview Card */
.preview-card {
  background: var(--bg-surface);
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 22px;
  box-shadow: 0 24px 60px rgba(0,0,0,0.55);
  position: relative;
}
.preview-top {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}
.preview-court-badge {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-weight: 800;
  font-size: 0.95rem;
}
.live-pill {
  font-size: 0.72rem;
  font-weight: 800;
  padding: 4px 10px;
  border-radius: 999px;
  background: rgba(239,68,68,0.16);
  color: #f87171;
  border: 1px solid rgba(239,68,68,0.3);
  text-transform: uppercase;
}
.preview-match-box {
  background: var(--bg-elevated);
  border: 1px solid var(--border-subtle);
  border-radius: var(--radius-md);
  padding: 16px;
  margin-bottom: 14px;
}
.preview-vs {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  font-weight: 700;
  font-size: 0.9rem;
  margin-bottom: 12px;
}
.preview-t1 { color: var(--clr-blue-light); }
.preview-t2 { color: var(--clr-amber); text-align: right; }
.preview-btns {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 8px;
}
.preview-pick {
  padding: 8px;
  border-radius: 8px;
  text-align: center;
  font-size: 0.78rem;
  font-weight: 700;
}
.preview-pick.t1 {
  background: rgba(99,102,241,0.16);
  border: 1px solid rgba(99,102,241,0.35);
  color: #a5b4fc;
}
.preview-pick.t2 {
  background: rgba(245,158,11,0.16);
  border: 1px solid rgba(245,158,11,0.35);
  color: #fcd34d;
}
.preview-mini-stats {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 10px;
}
.mini-stat {
  background: var(--bg-elevated);
  border: 1px solid var(--border-subtle);
  border-radius: var(--radius-sm);
  padding: 12px 10px;
  text-align: center;
}
.mini-stat-val {
  font-size: 1.15rem;
  font-weight: 900;
  color: var(--txt-main);
}
.mini-stat-lbl {
  font-size: 0.7rem;
  font-weight: 700;
  color: var(--txt-muted);
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

/* Sections */
.section {
  padding: 64px 0;
}
.section-head {
  text-align: center;
  max-width: 660px;
  margin: 0 auto 40px;
}
.section-kicker {
  font-size: 0.76rem;
  font-weight: 800;
  letter-spacing: 1.2px;
  text-transform: uppercase;
  color: var(--clr-pink-light);
  margin-bottom: 8px;
}
.section-title {
  margin: 0 0 10px;
  font-size: clamp(1.6rem, 3vw, 2.25rem);
  font-weight: 900;
  letter-spacing: -0.5px;
}
.section-sub {
  margin: 0;
  color: var(--txt-muted);
  font-size: 0.96rem;
}

/* Features Grid */
.features-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 18px;
}
.feature-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: var(--radius-md);
  padding: 24px;
  transition: transform 0.2s ease, border-color 0.2s ease;
}
.feature-card:hover {
  transform: translateY(-4px);
  border-color: var(--border);
}
.feature-icon {
  width: 44px;
  height: 44px;
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.15rem;
  margin-bottom: 16px;
}
.fi-blue   { background: rgba(37,99,235,0.18); color: var(--clr-blue-light); }
.fi-pink   { background: rgba(236,0,140,0.18); color: var(--clr-pink-light); }
.fi-green  { background: rgba(16,185,129,0.18); color: var(--clr-green); }
.fi-amber  { background: rgba(245,158,11,0.18); color: var(--clr-amber); }
.feature-card h3 {
  margin: 0 0 8px;
  font-size: 1.05rem;
  font-weight: 800;
}
.feature-card p {
  margin: 0;
  font-size: 0.88rem;
  color: var(--txt-muted);
}

/* Steps */
.steps-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 18px;
}
.step-card {
  background: var(--bg-surface);
  border: 1px solid var(--border-subtle);
  border-radius: var(--radius-md);
  padding: 24px;
}
.step-num {
  display: inline-block;
  font-size: 0.78rem;
  font-weight: 900;
  letter-spacing: 1px;
  padding: 4px 10px;
  border-radius: 999px;
  background: var(--grad-brand);
  color: #fff;
  margin-bottom: 12px;
}
.step-card h3 {
  margin: 0 0 8px;
  font-size: 1.05rem;
  font-weight: 800;
}
.step-card p {
  margin: 0;
  font-size: 0.88rem;
  color: var(--txt-muted);
}

/* Categories Banner */
.cat-pills {
  display: flex;
  justify-content: center;
  flex-wrap: wrap;
  gap: 12px;
}
.cat-chip {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 12px 20px;
  border-radius: 999px;
  background: var(--bg-surface);
  border: 1px solid var(--border);
  font-weight: 700;
  font-size: 0.92rem;
}

/* CTA Box */
.cta-box {
  background: linear-gradient(135deg, rgba(29,78,216,0.25), rgba(236,0,140,0.22));
  border: 1px solid var(--border);
  border-radius: var(--radius-lg);
  padding: 44px 28px;
  text-align: center;
}
.cta-box h2 {
  margin: 0 0 10px;
  font-size: clamp(1.5rem, 3vw, 2.1rem);
  font-weight: 900;
}
.cta-box p {
  margin: 0 0 24px;
  color: var(--txt-secondary);
  font-size: 0.98rem;
}

/* Footer */
.footer {
  border-top: 1px solid var(--border-subtle);
  padding: 28px 0;
  text-align: center;
  font-size: 0.82rem;
  color: var(--txt-muted);
}

@media (max-width: 960px) {
  .hero-grid { grid-template-columns: 1fr; gap: 32px; }
  .features-grid, .steps-grid { grid-template-columns: 1fr 1fr; }
}
@media (max-width: 640px) {
  .nav-links { display: none; }
  .features-grid, .steps-grid { grid-template-columns: 1fr; }
  .hero { padding: 44px 0 40px; }
  .section { padding: 44px 0; }
  .btn-lg { width: 100%; }
}
</style>
</head>
<body>

<header class="nav-wrap">
  <div class="container">
    <nav class="navbar">
      <a href="landing.php" class="brand">
        <div class="brand-logo"><img src="assets/logo.jpg" alt="Dinking Problems Logo"></div>
        <div>
          <div class="brand-name">DINKING PROBLEMS</div>
          <div class="brand-sub">Pickleball Tournament System</div>
        </div>
      </a>

      <div class="nav-links">
        <a href="#features">Features</a>
        <a href="#how-it-works">How It Works</a>
        <a href="#categories">Categories</a>
        <!-- <a href="open-play.php">Open Play</a> -->
      </div>

      <div class="nav-actions">
        <a href="download-desktop.php" class="btn btn-ghost" title="Download Windows Desktop App Installer">
          <i class="fas fa-desktop"></i> Download App
        </a>
        <?php if ($isLoggedIn): ?>
          <?php $dashUrl = (($_SESSION['role'] ?? '') === 'referee') ? 'referee.php' : 'index.php'; ?>
          <a href="<?= $dashUrl ?>" class="btn btn-brand">
            <i class="fas fa-table-tennis-paddle-ball"></i> <?= (($_SESSION['role'] ?? '') === 'referee') ? 'Referee Scorer' : 'Open Dashboard' ?>
          </a>
        <?php else: ?>
          <a href="login.php" class="btn btn-ghost">Sign In</a>
          <a href="login.php?tab=register" class="btn btn-brand">Get Started</a>
        <?php endif; ?>
      </div>
    </nav>
  </div>
</header>

<main>
  <section class="hero">
    <div class="container">
      <div class="hero-grid">
        <div>
          <div class="hero-pill">
            <i class="fas fa-bolt"></i> Built for Pickleball Organizers
          </div>
          <h1 class="hero-title">
            Run Pickleball Tournaments <span class="grad-text">Without the Chaos.</span>
          </h1>
          <p class="hero-desc">
            Manage courts, brackets, round-robin schedules, 1-tap score recording, automatic standings, and knockout playoffs in one fast web dashboard—accessible on desktop and mobile.
          </p>
          <div class="hero-cta">
            <?php if ($isLoggedIn): ?>
              <a href="index.php" class="btn btn-brand btn-lg">
                <i class="fas fa-arrow-right"></i> Go to Dashboard (<?= $userName ?>)
              </a>
            <?php else: ?>
              <a href="login.php?tab=register" class="btn btn-brand btn-lg">
                <i class="fas fa-rocket"></i> Create Free Account
              </a>
              <a href="login.php" class="btn btn-ghost btn-lg">
                <i class="fas fa-right-to-bracket"></i> Sign In
              </a>
            <?php endif; ?>
            <a href="download-desktop.php" class="btn btn-ghost btn-lg">
              <i class="fas fa-desktop"></i> Download Desktop Installer
            </a>
            <?php if (file_exists(__DIR__ . '/assets/dinking-problems.apk')): ?>
              <a href="assets/dinking-problems.apk" download class="btn btn-ghost btn-lg">
                <i class="fab fa-android"></i> Download Phone App (.APK)
              </a>
            <?php else: ?>
              <button type="button" id="installAppBtn" class="btn btn-ghost btn-lg" onclick="installPhoneApp()">
                <i class="fas fa-mobile-screen-button"></i> Install on Phone
              </button>
            <?php endif; ?>
          </div>
          <div class="hero-highlights">
            <span><i class="fas fa-check-circle"></i> Live Court Queue</span>
            <span><i class="fas fa-check-circle"></i> 1-Tap Score Picker (11 / 15 / 21)</span>
            <span><i class="fas fa-check-circle"></i> Auto Tiebreaks &amp; Playoffs</span>
          </div>
        </div>

        <div class="preview-card">
          <div class="preview-top">
            <div class="preview-court-badge">
              <i class="fas fa-circle" style="color:var(--clr-pink-light);font-size:0.65rem;"></i>
              Court 1 • Bracket A
            </div>
            <span class="live-pill">Playing Now</span>
          </div>
          <div class="preview-match-box">
            <div class="preview-vs">
              <span class="preview-t1">Alex / Sam</span>
              <span style="font-size:0.72rem;color:var(--txt-muted);">VS</span>
              <span class="preview-t2">Jordan / Taylor</span>
            </div>
            <div class="preview-btns">
              <div class="preview-pick t1"><i class="fas fa-trophy"></i> Team 1</div>
              <div class="preview-pick t2"><i class="fas fa-trophy"></i> Team 2</div>
            </div>
          </div>
          <div class="preview-mini-stats">
            <div class="mini-stat">
              <div class="mini-stat-val">3</div>
              <div class="mini-stat-lbl">Categories</div>
            </div>
            <div class="mini-stat">
              <div class="mini-stat-val">11 / 15 / 21</div>
              <div class="mini-stat-lbl">Game Formats</div>
            </div>
            <div class="mini-stat">
              <div class="mini-stat-val">Auto</div>
              <div class="mini-stat-lbl">Standings</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section class="section" id="features">
    <div class="container">
      <div class="section-head">
        <div class="section-kicker">Everything You Need</div>
        <h2 class="section-title">Designed for Court-Side Speed</h2>
        <p class="section-sub">Stop juggling spreadsheets and paper brackets. Every tool works together in real time.</p>
      </div>

      <div class="features-grid">
        <div class="feature-card">
          <div class="feature-icon fi-blue"><i class="fas fa-th-large"></i></div>
          <h3>Live Court Control</h3>
          <p>Track Available, In Use, and Maintenance courts, assign bracket-exclusive courts, and view waiting queues at a glance.</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon fi-green"><i class="fas fa-bolt"></i></div>
          <h3>1-Tap Score Selection</h3>
          <p>Tap Team 1 or Team 2 right on the court card to set the winner at 11, 15, or 21 and pick the losing score in seconds.</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon fi-pink"><i class="fas fa-layer-group"></i></div>
          <h3>Custom Brackets</h3>
          <p>Start with Brackets A–D or add and remove custom brackets anytime, plus edit player names and court labels on the fly.</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon fi-amber"><i class="fas fa-wand-magic-sparkles"></i></div>
          <h3>Auto Round Robin</h3>
          <p>Generate round-robin matchups per bracket with configurable game limits and safe check-out/restore for teams.</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon fi-blue"><i class="fas fa-ranking-star"></i></div>
          <h3>Standings &amp; Tiebreaks</h3>
          <p>Automatic win/loss leaderboards with point differential and detailed head-to-head score breakdowns.</p>
        </div>
        <div class="feature-card">
          <div class="feature-icon fi-pink"><i class="fas fa-trophy"></i></div>
          <h3>Knockout Playoffs</h3>
          <p>Promote top seeds into Quarterfinals, Semifinals, Finals, and 3rd Place, then archive official tournament results.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="section" id="how-it-works">
    <div class="container">
      <div class="section-head">
        <div class="section-kicker">Simple Workflow</div>
        <h2 class="section-title">From Setup to Champion in 3 Steps</h2>
      </div>
      <div class="steps-grid">
        <div class="step-card">
          <span class="step-num">STEP 01</span>
          <h3>Add Brackets &amp; Teams</h3>
          <p>Create your brackets and register doubles pairs under Men's, Women's, or Mixed Doubles.</p>
        </div>
        <div class="step-card">
          <span class="step-num">STEP 02</span>
          <h3>Generate &amp; Assign Courts</h3>
          <p>Generate round-robin schedules and start matches on available courts with one click.</p>
        </div>
        <div class="step-card">
          <span class="step-num">STEP 03</span>
          <h3>Record Scores &amp; Playoffs</h3>
          <p>Tap the winning team, pick the score, watch standings update live, and run knockout finals.</p>
        </div>
      </div>
    </div>
  </section>

  <section class="section" id="categories">
    <div class="container">
      <div class="section-head">
        <div class="section-kicker">Supported Divisions</div>
        <h2 class="section-title">Built for Every Doubles Category</h2>
      </div>
      <div class="cat-pills">
        <div class="cat-chip"><i class="fas fa-mars" style="color:var(--clr-blue-light);"></i> Men's Doubles</div>
        <div class="cat-chip"><i class="fas fa-venus" style="color:var(--clr-pink-light);"></i> Women's Doubles</div>
        <div class="cat-chip"><i class="fas fa-venus-mars" style="color:#c084fc;"></i> Mixed Doubles</div>
      </div>
    </div>
  </section>

  <section class="section" style="padding-top:20px;">
    <div class="container">
      <div class="cta-box">
        <h2>Ready to Run Your Next Tournament?</h2>
        <p>Sign in to your organizer workspace or create a new account in seconds.</p>
        <div style="display:flex;justify-content:center;flex-wrap:wrap;gap:12px;">
          <?php if ($isLoggedIn): ?>
            <a href="index.php" class="btn btn-brand btn-lg">
              <i class="fas fa-table-tennis-paddle-ball"></i> Open Tournament Dashboard
            </a>
          <?php else: ?>
            <a href="login.php?tab=register" class="btn btn-brand btn-lg">
              <i class="fas fa-user-plus"></i> Get Started Now
            </a>
          <?php endif; ?>
          <a href="download-desktop.php" class="btn btn-ghost btn-lg">
            <i class="fas fa-download"></i> Download Desktop Installer
          </a>
          <?php if (file_exists(__DIR__ . '/assets/dinking-problems.apk')): ?>
            <a href="assets/dinking-problems.apk" download class="btn btn-ghost btn-lg">
              <i class="fab fa-android"></i> Download Phone App (.APK)
            </a>
          <?php else: ?>
            <button type="button" class="btn btn-ghost btn-lg" onclick="installPhoneApp()">
              <i class="fas fa-mobile-screen-button"></i> Install on Phone
            </button>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>
</main>

<footer class="footer">
  <div class="container">
    Dinking Problems &mdash; Pickleball Tournament System &bull;
    <a href="download.php" style="color:var(--clr-pink-light);font-weight:600;">Download Source (.ZIP)</a>
  </div>
</footer>

<!-- Phone Install Guide Modal -->
<div id="phoneInstallModal" style="display:none;position:fixed;inset:0;z-index:999;background:rgba(5,7,18,0.82);backdrop-filter:blur(8px);align-items:center;justify-content:center;padding:20px;">
  <div style="width:100%;max-width:440px;background:var(--bg-surface);border:1px solid var(--border);border-radius:var(--radius-lg);padding:24px;box-shadow:0 24px 60px rgba(0,0,0,0.65);">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px;">
      <div style="display:flex;align-items:center;gap:10px;font-weight:800;font-size:1.05rem;">
        <span style="width:34px;height:34px;border-radius:10px;background:rgba(236,0,140,0.18);color:var(--clr-pink-light);display:inline-flex;align-items:center;justify-content:center;"><i class="fas fa-mobile-screen-button"></i></span>
        Install on Phone
      </div>
      <button type="button" onclick="closePhoneInstallModal()" style="background:none;border:none;color:var(--txt-muted);font-size:1.2rem;cursor:pointer;">&times;</button>
    </div>
    <p style="margin:0 0 16px;font-size:0.88rem;color:var(--txt-secondary);">
      Install <strong>Dinking Problems</strong> directly onto your phone's Home Screen so it opens like a native app:
    </p>
    <div style="display:flex;flex-direction:column;gap:12px;margin-bottom:18px;">
      <div style="padding:14px;border-radius:var(--radius-sm);background:var(--bg-elevated);border:1px solid var(--border-subtle);">
        <div style="font-weight:800;font-size:0.86rem;color:var(--clr-green);margin-bottom:6px;">
          <i class="fab fa-android"></i> Android (Chrome / Edge)
        </div>
        <div style="font-size:0.82rem;color:var(--txt-secondary);line-height:1.5;">
          1. Open this page over HTTPS (your live Render link).<br>
          2. Tap <strong>⋮</strong> (top-right menu) &rarr; <strong>Install app</strong> or <strong>Add to Home screen</strong>.
        </div>
      </div>
      <div style="padding:14px;border-radius:var(--radius-sm);background:var(--bg-elevated);border:1px solid var(--border-subtle);">
        <div style="font-weight:800;font-size:0.86rem;color:var(--clr-blue-light);margin-bottom:6px;">
          <i class="fab fa-apple"></i> iPhone / iPad (Safari)
        </div>
        <div style="font-size:0.82rem;color:var(--txt-secondary);line-height:1.5;">
          1. Open this page in <strong>Safari</strong>.<br>
          2. Tap the <strong>Share</strong> button &rarr; <strong>Add to Home Screen</strong>.
        </div>
      </div>
    </div>
    <button type="button" class="btn btn-brand" style="width:100%;" onclick="closePhoneInstallModal()">Got It</button>
  </div>
</div>

<script>
let deferredInstallPrompt = null;
window.addEventListener('beforeinstallprompt', (e) => {
  e.preventDefault();
  deferredInstallPrompt = e;
});

async function installPhoneApp() {
  if (deferredInstallPrompt) {
    deferredInstallPrompt.prompt();
    await deferredInstallPrompt.userChoice;
    deferredInstallPrompt = null;
    return;
  }
  const modal = document.getElementById('phoneInstallModal');
  if (modal) modal.style.display = 'flex';
}

function closePhoneInstallModal() {
  const modal = document.getElementById('phoneInstallModal');
  if (modal) modal.style.display = 'none';
}

if ('serviceWorker' in navigator) {
  navigator.serviceWorker.register('sw.js').catch(() => {});
}
</script>
</body>
</html>
