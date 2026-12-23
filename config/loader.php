<?php
$dkpLoaderMsg = $dkpLoaderMsg ?? 'Preparing courts & brackets…';
?>
<!-- ═══ DKP BRANDED PRELOADER & TRANSITION OVERLAY ═══ -->
<style id="dkp-loader-style">
#dkp-preloader {
  position: fixed;
  inset: 0;
  z-index: 99999;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 24px;
  background:
    radial-gradient(ellipse 65% 55% at 18% 12%, rgba(37,99,235,0.28), transparent 62%),
    radial-gradient(ellipse 60% 55% at 85% 88%, rgba(236,0,140,0.24), transparent 60%),
    #0a0c1d;
  opacity: 1;
  visibility: visible;
  transform: scale(1);
  transition: opacity 0.42s cubic-bezier(0.22, 1, 0.36, 1),
              transform 0.42s cubic-bezier(0.22, 1, 0.36, 1),
              visibility 0.42s ease;
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
}
#dkp-preloader.dkp-hidden {
  opacity: 0;
  visibility: hidden;
  transform: scale(1.03);
  pointer-events: none;
}
.dkp-pl-grid {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(165,180,252,0.04) 1px, transparent 1px),
    linear-gradient(90deg, rgba(165,180,252,0.04) 1px, transparent 1px);
  background-size: 42px 42px;
  -webkit-mask-image: radial-gradient(circle at center, rgba(0,0,0,0.9), transparent 72%);
  mask-image: radial-gradient(circle at center, rgba(0,0,0,0.9), transparent 72%);
  pointer-events: none;
}
.dkp-pl-inner {
  position: relative;
  z-index: 2;
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
}
.dkp-pl-orb {
  position: relative;
  width: 118px;
  height: 118px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 20px;
}
.dkp-pl-glow {
  position: absolute;
  inset: -14px;
  border-radius: 50%;
  background: conic-gradient(from 0deg, #1d4ed8, #8b5cf6, #ec008c, #f472b6, #1d4ed8);
  filter: blur(20px);
  opacity: 0.44;
  animation: dkpPlPulse 2.2s ease-in-out infinite, dkpPlSpin 7s linear infinite;
}
.dkp-pl-ring-outer {
  position: absolute;
  inset: 0;
  border-radius: 50%;
  padding: 3.5px;
  background: conic-gradient(from 0deg, #ec008c 0%, #8b5cf6 30%, rgba(37,99,235,0.12) 60%, #60a5fa 82%, #ec008c 100%);
  -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
  -webkit-mask-composite: xor;
  mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
  mask-composite: exclude;
  animation: dkpPlSpin 1.15s linear infinite;
}
.dkp-pl-ring-inner {
  position: absolute;
  inset: 8px;
  border-radius: 50%;
  padding: 2px;
  background: conic-gradient(from 180deg, #38bdf8 0%, transparent 45%, #f472b6 75%, transparent 100%);
  -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
  -webkit-mask-composite: xor;
  mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
  mask-composite: exclude;
  animation: dkpPlSpinRev 1.8s linear infinite;
}
.dkp-pl-logo {
  position: relative;
  width: 84px;
  height: 84px;
  border-radius: 50%;
  background: #11152c;
  border: 1.5px solid rgba(244,114,182,0.32);
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 10px 28px rgba(0,0,0,0.55);
  animation: dkpPlFloat 2.2s ease-in-out infinite;
}
.dkp-pl-logo img {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}
.dkp-pl-fallback {
  display: none;
  font-weight: 900;
  font-size: 1.45rem;
  background: linear-gradient(135deg, #60a5fa, #a855f7, #f472b6);
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
}
.dkp-pl-rally {
  position: relative;
  width: 148px;
  height: 24px;
  margin-bottom: 12px;
}
.dkp-pl-line {
  position: absolute;
  left: 0;
  right: 0;
  bottom: 2px;
  height: 2px;
  border-radius: 99px;
  background: linear-gradient(90deg, transparent, rgba(96,165,250,0.6), rgba(244,114,182,0.6), transparent);
}
.dkp-pl-net {
  position: absolute;
  left: 50%;
  bottom: 2px;
  width: 2px;
  height: 12px;
  transform: translateX(-50%);
  background: rgba(248,250,252,0.6);
  border-radius: 2px;
}
.dkp-pl-ball {
  position: absolute;
  bottom: 5px;
  width: 11px;
  height: 11px;
  border-radius: 50%;
  background: radial-gradient(circle at 35% 32%, #fef08a, #f59e0b 85%);
  box-shadow: 0 0 12px rgba(250,204,21,0.8);
  animation: dkpPlRally 1.2s ease-in-out infinite alternate;
}
.dkp-pl-title {
  margin: 0;
  font-size: 1.35rem;
  font-weight: 900;
  letter-spacing: 1.5px;
  text-transform: uppercase;
  background: linear-gradient(90deg, #60a5fa 0%, #f472b6 45%, #fde047 68%, #60a5fa 100%);
  background-size: 220% auto;
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
  animation: dkpPlShimmer 2.6s linear infinite;
}
.dkp-pl-sub {
  margin: 3px 0 16px;
  font-size: 0.68rem;
  font-weight: 800;
  letter-spacing: 2px;
  text-transform: uppercase;
  color: #a5b4fc;
}
.dkp-pl-track {
  width: 210px;
  height: 4px;
  border-radius: 999px;
  background: rgba(255,255,255,0.08);
  overflow: hidden;
  border: 1px solid rgba(244,114,182,0.2);
  margin-bottom: 12px;
}
.dkp-pl-bar {
  width: 44%;
  height: 100%;
  border-radius: 999px;
  background: linear-gradient(90deg, #1d4ed8, #8b5cf6, #ec008c);
  box-shadow: 0 0 10px rgba(236,0,140,0.65);
  animation: dkpPlSlide 1.2s ease-in-out infinite;
}
.dkp-pl-msg {
  font-size: 0.8rem;
  font-weight: 600;
  color: #cbd5e1;
  min-height: 1.2em;
}
@keyframes dkpPlSpin { to { transform: rotate(360deg); } }
@keyframes dkpPlSpinRev { to { transform: rotate(-360deg); } }
@keyframes dkpPlPulse { 0%, 100% { opacity: 0.34; transform: scale(0.95); } 50% { opacity: 0.6; transform: scale(1.06); } }
@keyframes dkpPlFloat { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(-4px); } }
@keyframes dkpPlShimmer { to { background-position: 220% center; } }
@keyframes dkpPlSlide {
  0%   { transform: translateX(-110%); }
  50%  { transform: translateX(95%); }
  100% { transform: translateX(250%); }
}
@keyframes dkpPlRally {
  0%   { left: 10px;  transform: translateY(0) scale(1); }
  50%  { left: 68px;  transform: translateY(-16px) scale(0.92); }
  100% { left: 127px; transform: translateY(0) scale(1); }
}
@media (prefers-reduced-motion: reduce) {
  .dkp-pl-glow, .dkp-pl-ring-outer, .dkp-pl-ring-inner, .dkp-pl-logo, .dkp-pl-ball, .dkp-pl-title, .dkp-pl-bar {
    animation-duration: 3.5s !important;
  }
}
</style>
<div id="dkp-preloader" role="status" aria-live="polite" aria-label="Loading Dinking Problems">
  <div class="dkp-pl-grid"></div>
  <div class="dkp-pl-inner">
    <div class="dkp-pl-orb">
      <div class="dkp-pl-glow"></div>
      <div class="dkp-pl-ring-outer"></div>
      <div class="dkp-pl-ring-inner"></div>
      <div class="dkp-pl-logo">
        <img src="assets/logo.jpg" alt="DKP" onerror="this.style.display='none';this.nextElementSibling.style.display='block';">
        <span class="dkp-pl-fallback">DKP</span>
      </div>
    </div>
    <div class="dkp-pl-rally" aria-hidden="true">
      <div class="dkp-pl-line"></div>
      <div class="dkp-pl-net"></div>
      <div class="dkp-pl-ball"></div>
    </div>
    <h2 class="dkp-pl-title">Dinking Problems</h2>
    <div class="dkp-pl-sub">Pickleball Tournament</div>
    <div class="dkp-pl-track"><div class="dkp-pl-bar"></div></div>
    <div class="dkp-pl-msg" id="dkpPreloaderMsg"><?= htmlspecialchars($dkpLoaderMsg, ENT_QUOTES, 'UTF-8') ?></div>
  </div>
</div>
<script>
(function () {
  var el = document.getElementById('dkp-preloader');
  var msgEl = document.getElementById('dkpPreloaderMsg');
  var startTs = Date.now();
  var hidden = false;

  function hideLoader() {
    if (!el || hidden) return;
    hidden = true;
    var elapsed = Date.now() - startTs;
    var wait = Math.max(0, 420 - elapsed);
    setTimeout(function () {
      el.classList.add('dkp-hidden');
    }, wait);
  }

  function showLoader(msg) {
    if (!el) return;
    hidden = false;
    startTs = Date.now();
    if (msg && msgEl) msgEl.textContent = msg;
    el.classList.remove('dkp-hidden');
  }

  window.dkpLoader = { show: showLoader, hide: hideLoader };

  if (document.readyState === 'complete') {
    hideLoader();
  } else {
    window.addEventListener('load', hideLoader, { once: true });
    // Safety fallback so preloader never hangs if an external CDN font/script is slow
    setTimeout(hideLoader, 2200);
  }

  window.addEventListener('pageshow', function (ev) {
    if (ev.persisted) {
      el && el.classList.add('dkp-hidden');
      hidden = true;
    }
  });

  // Smooth DKP transition when navigating between internal PHP pages
  document.addEventListener('click', function (ev) {
    var a = ev.target.closest ? ev.target.closest('a[href]') : null;
    if (!a) return;
    if (ev.metaKey || ev.ctrlKey || ev.shiftKey || ev.altKey || ev.button !== 0) return;
    if (a.hasAttribute('download') || (a.getAttribute('target') || '') === '_blank') return;
    var href = a.getAttribute('href') || '';
    if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0 || href.indexOf('mailto:') === 0 || href.indexOf('tel:') === 0) return;
    if (href.indexOf('download') !== -1) return;
    try {
      var targetUrl = new URL(a.href, window.location.href);
      if (targetUrl.origin !== window.location.origin) return;
      if (targetUrl.pathname === window.location.pathname && targetUrl.search === window.location.search) return;
      showLoader('Opening ' + (targetUrl.pathname.indexOf('referee') !== -1 ? 'Referee Scorer…' : targetUrl.pathname.indexOf('open-play') !== -1 ? 'Open Play…' : targetUrl.pathname.indexOf('login') !== -1 ? 'Sign In…' : targetUrl.pathname.indexOf('landing') !== -1 ? 'Home…' : 'Dashboard…'));
    } catch (_) {}
  });

  // Register Service Worker everywhere so Render cold-start/waking screens get replaced with DKP loader
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('sw.js').catch(function () {});
  }
})();
</script>
