<?php
// /quiz/play.php — Player screen (Kahoot-like + final summary + style switch)
$pageTitle = 'Play';
$compactHeader = true;

// Load appearance settings
require_once __DIR__ . '/includes/db.php';
$_pqs = [
  'bg_type'         => 'image',
  'bg_solid_color'  => '#1e1b4b',
  'bg_image'        => '/assets/images/bg_quiz4.jpg',
  'bg_overlay'      => 'rgba(10,15,31,0.12)',
  'play_card_bg'    => 'rgba(255,255,255,0.22)',
  'answer_a_color'  => '#ef4444',
  'answer_b_color'  => '#3b82f6',
  'answer_c_color'  => '#f59e0b',
  'answer_d_color'  => '#10b981',
  'play_btn_correct'=> '#22c55e',
  'play_btn_wrong'  => '#ef4444',
];
$_pqs_res = $conn->query("SELECT `key`,`value` FROM quiz_settings WHERE 1") ;
if ($_pqs_res) while ($_pqs_r = $_pqs_res->fetch_assoc()) $_pqs[$_pqs_r['key']] = $_pqs_r['value'];
function pqs(string $k): string { global $_pqs; return htmlspecialchars($_pqs[$k] ?? ''); }

include __DIR__ . '/includes/header.php';

$pin  = htmlspecialchars($_GET['pin'] ?? '');
$name = htmlspecialchars($_GET['name'] ?? '');

if (!$pin || !$name) {
  echo '<div class="alert alert-danger">Missing PIN or name.</div>';
  include __DIR__ . '/includes/footer.php';
  exit;
}
?>

<!-- ✅ add body class without editing header.php -->
<script>
  document.addEventListener('DOMContentLoaded', () => {
    document.body.classList.add('play-fullscreen');
  });
</script>

<div class="card card-soft p-4">
  <!-- ✅ LOGO INSIDE CARD -->
  <div class="play-logo">
    <img src="/assets/images/htblack.png" alt="HEAT Academy">
  </div>

  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 play-toprow">
    <h4 class="m-0">Player: <span class="brand"><?= $name ?></span></h4>
    <div>PIN: <span class="pin-badge badge text-bg-dark"><?= $pin ?></span></div>
  </div>

  <hr>

  <div id="game">
    <div class="alert alert-info">Connecting…</div>
  </div>
</div>

<style>
:root {
  --play-bg: <?= pqs('bg_image') ?>;
  --play-solid: <?= pqs('bg_solid_color') ?>;
  --play-bg-overlay: <?= pqs('bg_overlay') ?>;
  --play-card-bg: <?= pqs('play_card_bg') ?>;
  --ans-a: <?= pqs('answer_a_color') ?>;
  --ans-b: <?= pqs('answer_b_color') ?>;
  --ans-c: <?= pqs('answer_c_color') ?>;
  --ans-d: <?= pqs('answer_d_color') ?>;
  --btn-correct: <?= pqs('play_btn_correct') ?>;
  --btn-wrong:   <?= pqs('play_btn_wrong') ?>;
}

/* =========================================
   PLAY.PHP — Fullscreen Kahoot-like layout
========================================= */

body.play-fullscreen header,
body.play-fullscreen .site-header,
body.play-fullscreen .navbar,
body.play-fullscreen footer,
body.play-fullscreen .site-footer{
  display:none !important;
}
body.play-fullscreen main,
body.play-fullscreen .content,
body.play-fullscreen .container,
body.play-fullscreen .container-fluid{
  max-width:none !important;
  padding:0 !important;
  margin:0 !important;
}
body.play-fullscreen{
  margin:0 !important;
  min-height:100svh;
  display:flex;
  align-items:center;
  justify-content:center;
  padding:14px;
  overflow:auto;

  background:
  <?php if (($_pqs['bg_type']??'image')==='solid'): ?>
  background: linear-gradient(var(--play-bg-overlay), var(--play-bg-overlay)) !important;
  background-color: <?= pqs('bg_solid_color') ?> !important;
  <?php else: ?>
  background:
    linear-gradient(var(--play-bg-overlay), var(--play-bg-overlay)),
    url('<?= pqs('bg_image') ?>') center / cover no-repeat !important;
  <?php endif; ?>
}
/* =========================================================
   ✅ SCROLL FIX: make answers area scrollable (body stays locked)
========================================================= */

/* ✅ MERGED card-soft: flex column + sizing + glass style all in one block */
body.play-fullscreen .card-soft{
  /* layout */
  display: flex !important;
  flex-direction: column !important;
  max-height: calc(100svh - 28px);

  /* sizing */
  width: min(720px, 94vw) !important;
  margin: 0 !important;
  border-radius: 26px !important;
  padding: 18px 16px !important;

  /* glass style */
  background: var(--play-card-bg) !important;
  border: 1px solid rgba(255,255,255,.32) !important;
  backdrop-filter: blur(14px);
  -webkit-backdrop-filter: blur(14px);
  box-shadow:
    0 26px 70px rgba(2,6,23,.25),
    inset 0 1px 0 rgba(255,255,255,.35) !important;
}

/* ✅ #game is the scroll container — takes all remaining card height */
#game{
  flex: 1 1 auto;
  min-height: 0;                  /* CRITICAL: enables scroll inside flex */
  overflow-y: auto;
  -webkit-overflow-scrolling: touch;
  padding-right: 4px;
  overscroll-behavior: contain;   /* prevent page scroll bleed on iOS */
}

/* ✅ Question box stays visible while scrolling answers */
.q-box{
  position: sticky;
  top: 0;
  z-index: 5;
  background: rgba(255,255,255,.85); /* keep opaque so answers scroll behind */
}

/* ✅ tilesWrap must also allow shrink */
#tilesWrap{
  min-height: 0;
  flex-shrink: 1;
}

/* ✅ Tiles: auto height, reasonable minimum */
.tile{
  min-height: 100px;
  height: auto !important;
}

/* ✅ Mobile */
@media (max-width: 576px){
  body.play-fullscreen .card-soft{
    max-height: calc(100svh - 20px);
    width: 94vw !important;
    padding: 14px 12px !important;
  }
  .tile{ min-height: 88px; }
}
.play-logo{
  display:flex;
  justify-content:center;
  margin-bottom: 10px;
}
.play-logo img{
  height: 38px;
  width: auto;
  opacity: .96;
  filter: drop-shadow(0 10px 22px rgba(2,6,23,.20));
}
.play-toprow{
  padding: 10px 12px;
  border-radius: 18px;
  background: rgba(255,255,255,.16);
  border: 1px solid rgba(255,255,255,.22);
}
.brand{ font-weight: 1000; letter-spacing: -.02em; }
.pin-badge{
  border-radius: 999px !important;
  padding: 8px 12px !important;
  letter-spacing: .12em;
}
body.play-fullscreen .card-soft hr{
  opacity: .22 !important;
  border-color: rgba(255,255,255,.25) !important;
}
body.play-fullscreen #game .alert{
  border-radius: 18px !important;
  border: 1px solid rgba(255,255,255,.25) !important;
  background: rgba(255,255,255,.18) !important;
  color: #0f172a !important;
  font-weight: 800;
  box-shadow: 0 14px 30px rgba(2,6,23,.18);
}
body.play-fullscreen #game .alert-info{ background: rgba(56,189,248,.18) !important; }
body.play-fullscreen #game .alert-danger{ background: rgba(239,68,68,.14) !important; }

@media (max-width: 576px){
  body.play-fullscreen{ padding: 10px; }
  .play-logo img{ height: 34px; }
  .card-soft h4{ font-size: 16px; }
}

/* ======================
   Your existing game UI
====================== */
.q-head{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:8px}
.q-badge{font-weight:800;letter-spacing:.06em}
.q-title{font-weight:900;font-size:clamp(18px,2.6vw,26px);margin:0 0 8px;color:#0f172a}
.timer-wrap{height:8px;background:#eef2f7;border-radius:999px;overflow:hidden}
.timer-fill{height:100%;width:0%;background:#06b6d4;transition:width .35s linear}
.mini-msg{margin-top:10px;font-size:.95rem;color:#000000}
.mini-msg b{color:#111827}
.hint{text-align:center;color:#000000;margin-top:6px}
#msg{
  color: #000 !important;
  font-weight: 900;
}

/* ======================
   Question Highlight Box
====================== */

.q-box{
  background: rgba(255,255,255,.85);
  border: 1px solid rgba(15,23,42,.12);
  border-radius: 18px;
  padding: 18px 20px;
  box-shadow: 0 14px 32px rgba(2,6,23,.18);
  margin-bottom: 12px;
}

.q-label{
  font-size: 11px;
  font-weight: 1000;
  letter-spacing: .12em;
  text-transform: uppercase;
  opacity: .65;
  margin-bottom: 6px;
}

.q-title{
  font-weight: 1000;
  font-size: clamp(20px, 2.8vw, 30px);
  line-height: 1.2;
  color: #0f172a;
  margin: 0;
}

/* ===== Default (color tiles) ===== */
.tiles{display:grid;grid-template-columns:repeat(2,1fr);gap:14px;margin-top:14px;
  opacity:0;transform:translateY(8px);transition:opacity .18s ease,transform .18s ease}
.tiles.show{opacity:1;transform:none}
@media (max-width:576px){ .tiles{gap:12px} }
.tile{
  position:relative;border:none;border-radius:18px;color:#fff;cursor:pointer;user-select:none;
  min-height:140px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;
  padding:14px;box-shadow:0 10px 22px rgba(0,0,0,.22);transition:transform .05s ease,box-shadow .12s ease,filter .12s ease;
  text-align:center;
}
.tile:active{transform:scale(.98)}
.tile.locked{pointer-events:none;filter:saturate(.75) brightness(.92)}
.tile.correct{box-shadow:0 0 0 5px var(--btn-correct), 0 12px 26px rgba(0,0,0,.24)!important}
.tile.wrong{opacity:.45}
.t-red{ background:var(--ans-a); }
.t-blue{background:var(--ans-b); }
.t-gold{background:var(--ans-c); }
.t-green{background:var(--ans-d); }
.shape{width:min(64px,20vw);height:min(64px,20vw);background:#fff}
.triangle{clip-path:polygon(50% 14%, 4% 86%, 96% 86%);}
.diamond{transform:rotate(45deg);}
.circle{border-radius:50%;}
.caption{
  color:#fff;font-weight:800;line-height:1.15;text-align:center;
  text-shadow:0 2px 10px rgba(0,0,0,.35);
  font-size:clamp(14px,3.4vw,18px);
  display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;
  max-width:92%;
}
.tile::after{content:'';position:absolute;inset:auto auto -10px 50%;transform:translateX(-50%);
  width:36px;height:36px;border-radius:50%;display:none;place-items:center;
  background:#fff;color:#16a34a;font-weight:900;font-size:18px;box-shadow:0 6px 16px rgba(0,0,0,.2)}
.tile.me.ok::after{display:grid;content:"✓";color:#16a34a}
.tile.me.bad::after{display:grid;content:"✗";color:#dc2626}

/* ===== Simple (stacked) ===== */
.simple-list{display:flex;flex-direction:column;gap:8px;margin-top:14px}
.choice{
  display:flex;align-items:center;gap:12px;width:100%;
  border:none;border-radius:14px;padding:16px;
  background:#4b5563;color:#fff;text-align:left;cursor:pointer;
  box-shadow:0 10px 22px rgba(0,0,0,.18); transition:transform .05s ease, filter .12s ease;
}
.choice:active{transform:scale(.99)}
.choice.locked{pointer-events:none;filter:saturate(.75) brightness(.92)}
.choice.correct{outline:5px solid var(--btn-correct)}
.choice.wrong{opacity:.5}
.letter{
  min-width:46px;height:46px;border-radius:10px;
  display:grid;place-items:center;background:#64748b;color:#e5e7eb;
  font-weight:900;font-size:18px;
}
.choice.me.ok::after,
.choice.me.bad::after{
  content:attr(data-mark);margin-left:auto;
  background:#fff;border-radius:999px;color:#16a34a;font-weight:900;
  width:34px;height:34px;display:grid;place-items:center;
  box-shadow:0 6px 16px rgba(0,0,0,.2)
}
.choice.me.bad::after{color:#dc2626}

.summary{text-align:center;margin-top:20px}
.summary h3{font-weight:800;margin-bottom:10px}
.summary .stat{font-size:1.2rem;margin-bottom:6px;font-weight:600;color:#0f172a}
/* ✅ Rank always visible on any background */
.summary .rank{
  display:inline-block;
  margin-top:10px;
  padding:10px 16px;
  border-radius:999px;
  background: rgba(255,255,255,.55);
  border: 1px solid rgba(255,255,255,.65);
  color:#22272a;
  font-weight:1000;
  text-shadow: 0 2px 10px rgba(2,6,23,.18);
}

/* ✅ SIMPLE MODE (stacked) answer colors like Kahoot */
.simple-list .choice:nth-child(1){ background:var(--ans-a); }
.simple-list .choice:nth-child(2){ background:var(--ans-b); }
.simple-list .choice:nth-child(3){ background:var(--ans-c); }
.simple-list .choice:nth-child(4){ background:var(--ans-d); }

.simple-list .choice{
  color:#fff;
  font-weight:700;
  font-size: clamp(16px, 3.8vw, 20px);
}
.simple-list .choice .letter{
  background: rgba(255,255,255,.22);
  color:#fff;
  font-size: clamp(16px, 3.8vw, 20px);
  border:1px solid rgba(255,255,255,.22);
}

/* =========================
   ✅ PRE-START COUNTDOWN (ONLY ONCE)
========================= */
.countdown-overlay{
  position:fixed;
  inset:0;
  display:flex;
  align-items:center;
  justify-content:center;
  z-index:9999;
  background:rgba(2,6,23,.55);
  backdrop-filter: blur(10px);
}
.countdown-card{
  width:min(560px, 92vw);
  border-radius:22px;
  padding:26px 22px;
  background:rgba(255,255,255,.16);
  border:1px solid rgba(255,255,255,.25);
  box-shadow:0 30px 90px rgba(2,6,23,.45);
  text-align:center;
  color:#fff;
}
.countdown-title{
  font-weight:1000;
  letter-spacing:.10em;
  text-transform:uppercase;
  opacity:.95;
  font-size:13px;
}
.countdown-num{
  margin-top:12px;
  font-weight:1100;
  font-size:clamp(64px, 14vw, 120px);
  line-height:1;
  text-shadow:0 18px 40px rgba(0,0,0,.35);
}
.countdown-sub{
  margin-top:8px;
  font-weight:900;
  font-size:14px;
  opacity:.95;
}

/* =======================================================
   ✅ FIX: Answer text cut off on mobile (iOS Safari)
======================================================= */

.caption{
  display:block !important;
  overflow:visible !important;
  text-overflow:clip !important;
  white-space:normal !important;
  word-break:break-word !important;
  overflow-wrap:anywhere !important;
  -webkit-line-clamp: unset !important;
  -webkit-box-orient: unset !important;
}

.choice{
  align-items:flex-start !important;
}

.choice .caption{
  flex: 1 1 auto !important;
  min-width: 0 !important;
  line-height: 1.2 !important;
}

/* tile height/min-height controlled in merged card-soft block above */

.tile .caption{
  max-width: 95% !important;
  line-height: 1.15 !important;
}

.q-title{
  font-weight: 800 !important;
  font-size: clamp(16px, 2.2vw, 22px) !important;
  line-height: 1.25 !important;
}
.q-label{
  font-weight: 800 !important;
  font-size: 10px !important;
}
.q-box{
  padding: 14px 16px !important;
}

html{
  font-size:16px;
  -webkit-text-size-adjust:100%;
  text-size-adjust:100%;
}

body.play-fullscreen #game .alert{
  font-size: clamp(16px, 4.4vw, 20px) !important;
  padding: clamp(14px, 4vw, 18px) !important;
  line-height: 1.25 !important;
}

.lobby-box{
  border-radius: 20px !important;
  background: rgba(56,189,248,.18) !important;
  border: 1px solid rgba(255,255,255,.28) !important;
  text-align: center;
}

.lobby-title{
  font-weight: 1000;
  font-size: clamp(18px, 5vw, 24px);
  margin-bottom: 8px;
}

.lobby-sub{
  font-weight: 800;
  opacity: .95;
  font-size: clamp(14px, 4vw, 18px);
}

.lobby-players{
  margin-top: 12px;
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 10px 14px;
  border-radius: 999px;
  background: rgba(255,255,255,.55);
  border: 1px solid rgba(255,255,255,.55);
  font-weight: 1000;
  font-size: clamp(16px, 4.6vw, 20px);
}

@media (max-width: 420px){
  body.play-fullscreen .card-soft h4{ font-size: 15px; }
  body.play-fullscreen .play-toprow{ padding: 8px 10px; }
}
</style>

<script>
(function(){
'use strict';

const pin   = <?= json_encode($pin) ?>;
const pname = <?= json_encode($name) ?>;
const INTRO_DELAY_MS = 900;

let myPlayerId = null;
let lastQuestionId = null;
let selectedOptionId = null;
let pendingQuestionPayload = null;
let alreadySubmitted = false;
let timer = null;
let renderVersion = 0;
let rafId = null;

function clearRaf(){
  if (rafId) cancelAnimationFrame(rafId);
  rafId = null;
}

let lastRev = null;
let uiStyle = 'default';
let qStyle  = 'default';
let styleKnown = false;
let qStartMs = null;

let timerEndAt = null;
let timerTotalMs = 0;
let timerPoints = 1000;

const game = document.getElementById('game');

function escapeHtml(s){
  return (s == null ? '' : String(s))
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
}
function clearTimer(){ if(timer){ clearInterval(timer); timer=null; } }
function normalizeStyle(s){
  const v = String(s || '').trim().toLowerCase();
  if (v === 'simple' || v === 'stacked' || v === 'list') return 'simple';
  return 'default';
}

let preCountdownActive = false;
let preCountdownUntil  = 0;
let preCountdownTimer  = null;
let preCountdownKey    = null;
let lastShownNum       = null;

function removeCountdownOverlay(){
  document.getElementById('preCountdownOverlay')?.remove();
}

function stopPreCountdown(){
  preCountdownActive = false;
  preCountdownUntil = 0;
  lastShownNum = null;

  if (preCountdownTimer){
    clearInterval(preCountdownTimer);
    preCountdownTimer = null;
  }
  removeCountdownOverlay();
}

function renderPreCountdown(displayText){
  let overlay = document.getElementById('preCountdownOverlay');
  if (!overlay) {
    overlay = document.createElement('div');
    overlay.id = 'preCountdownOverlay';
    overlay.className = 'countdown-overlay';
    overlay.innerHTML = `
      <div class="countdown-card">
        <div class="countdown-title">Get Ready</div>
        <div class="countdown-num" id="preCountdownNum"></div>
        <div class="countdown-sub">Question starting...</div>
      </div>
    `;
    document.body.appendChild(overlay);
  }
  const numEl = document.getElementById('preCountdownNum');
  if (numEl) numEl.textContent = displayText;
}

function startPreCountdown(untilMs, onDone){
  if (preCountdownTimer) { clearInterval(preCountdownTimer); preCountdownTimer = null; }

  preCountdownUntil = (untilMs && untilMs > Date.now()) ? untilMs : (Date.now() + 1000);
  preCountdownActive = true;
  lastShownNum = -1;

  function tick() {
    const msLeft = preCountdownUntil - Date.now();
    if (msLeft <= 0) {
      clearInterval(preCountdownTimer);
      preCountdownTimer = null;
      renderPreCountdown('GO!');
      setTimeout(() => {
        stopPreCountdown();
        if (pendingQuestionPayload && pendingQuestionPayload.question) {
          const p = pendingQuestionPayload;
          pendingQuestionPayload = null;
          p.state = 'question';
          if (!p.seconds_left && p.question && p.question.time_limit_sec) {
            p.seconds_left = p.question.time_limit_sec;
          }
          renderState(p);
          return;
        }
        if (typeof onDone === 'function') onDone();
      }, 600);
      return;
    }
    const sec = Math.ceil(msLeft / 1000);
    if (sec !== lastShownNum) {
      lastShownNum = sec;
      renderPreCountdown(String(sec));
    }
  }

  tick();
  preCountdownTimer = setInterval(tick, 100);
}

function parseUntilMs(v){
  if (v == null) return 0;
  if (typeof v === 'number') return (v > 2000000000 ? v : v * 1000);
  const str = String(v).replace(' ', 'T') + '+07:00';
  const t = Date.parse(str);
  return Number.isNaN(t) ? 0 : t;
}

async function ensureJoin(){
  try{
    const r = await fetch('/api/session_state.php?pin='+encodeURIComponent(pin)+'&join='+encodeURIComponent(pname),{
      cache:'no-store', headers:{'Cache-Control':'no-cache'}
    });
    const j = await r.json();
    if(j && j.ok && j.player_id) myPlayerId = j.player_id;
  }catch(e){}
}

async function primeStateOnce(){
  try{
    const url = '/api/session_state.php?pin=' + encodeURIComponent(pin) +
                '&who=' + encodeURIComponent(pname);
    const r = await fetch(url, { cache:'no-store', headers:{'Cache-Control':'no-cache'} });
    const j = await r.json();
    if (j && j.ok){
      if (!styleKnown && typeof j.player_style === 'string' && j.player_style.length) {
        uiStyle = normalizeStyle(j.player_style);
        styleKnown = true;
      }
      lastRev = j.rev || null;
      renderState(j);
    }
  }catch(e){}
}

async function poll(){
  try{
    const url = '/api/session_state.php?pin=' + encodeURIComponent(pin) +
                '&who=' + encodeURIComponent(pname) +
                (lastRev ? '&rev=' + encodeURIComponent(lastRev) : '');

    const r = await fetch(url, { cache:'no-store', headers:{'Cache-Control':'no-cache'} });
    const txt = await r.text();

    let j;
    try { j = JSON.parse(txt); }
    catch(e){
      game.innerHTML = `
        <div class="alert alert-danger">
          Bad API response (not JSON) — HTTP ${r.status}
          <pre style="white-space:pre-wrap;max-height:220px;overflow:auto">${escapeHtml(txt.slice(0,700))}</pre>
        </div>`;
      return;
    }

    if (!j || !j.ok){
      game.innerHTML = '<div class="alert alert-danger">Session not found.</div>';
      clearTimer();
      stopPreCountdown();
      return;
    }
    if (j.unchanged) return;

    lastRev = j.rev || null;
    renderState(j);

  }catch(e){
    game.innerHTML = `<div class="alert alert-danger">Fetch failed: ${escapeHtml(String(e))}</div>`;
  }
}

let prevState = null;

function renderState(j){
  if(!j || !j.ok){
    const msg = (j && j.error) ? j.error : 'Session not found';
    const detail = (j && j.debug_pin) ? ` [PIN:${j.debug_pin} DB:${j.debug_db_error||'none'}]` : '';
    game.innerHTML='<div class="alert alert-danger">' + msg + detail + '</div>';
    clearTimer();
    stopPreCountdown();
    return;
  }

  if (!styleKnown && typeof j.player_style === 'string' && j.player_style.length) {
    uiStyle = normalizeStyle(j.player_style);
    styleKnown = true;
  }

  const state = String(j.state || '').toLowerCase();
  const q = j.question || null;
  const left = (typeof j.seconds_left === 'number') ? Math.max(0, parseInt(j.seconds_left,10)) : null;

  if(state === 'lobby'){
    clearTimer();
    lastQuestionId = null;
    stopPreCountdown();

    const n = Array.isArray(j.players) ? j.players.length : 0;
    game.innerHTML = `
      <div class="alert alert-info lobby-box">
        <div class="lobby-title">🎉 Lobby Open</div>
        <div class="lobby-sub">Waiting for host to start…</div>
        <div class="lobby-players">Players <span class="badge text-bg-dark" style="font-size:1em;border-radius:999px;padding:.35em .65em;">${n}</span></div>
      </div>
    `;
    prevState = state;
    return;
  }

  if (state === 'starting') {
    clearTimer();
    clearRaf();
    timerEndAt = null;

    const msLeft = (typeof j.countdown_ms_left === 'number' && j.countdown_ms_left > 0)
      ? j.countdown_ms_left
      : (j.pre_question_countdown > 0 ? j.pre_question_countdown * 1000 : 3000);
    const untilMs = Date.now() + msLeft;
    const qid = q ? String(q.id) : String(j.pre_question_countdown);
    const key = 'starting:' + qid;

    if (preCountdownKey !== key) {
      preCountdownKey = key;
      startPreCountdown(untilMs, () => {
        game.innerHTML = `<div class="alert alert-info">Get ready…</div>`;
      });
    } else if (q) {
      pendingQuestionPayload = j;
    }

    prevState = state;
    return;
  }

  if (state === 'question' && q) {

    if (preCountdownActive) {
      pendingQuestionPayload = j;
      prevState = state;
      return;
    }

    stopPreCountdown();

    if (!styleKnown) {
      game.innerHTML = `<div class="alert alert-info">Loading style…</div>`;
      prevState = state;
      return;
    }

    const newQ = (String(lastQuestionId) !== String(q.id));

    if (typeof q.points === 'number' && q.points > 0) timerPoints = q.points;
    else timerPoints = 1000;

    if (newQ) {
      lastQuestionId = q.id;
      qStyle = uiStyle;
      selectedOptionId = null;
      alreadySubmitted = false;
      clearTimer();
      clearRaf();
      timerEndAt = null;

      game.innerHTML =
        '<div class="q-head">'+
          '<span class="badge text-bg-info q-badge">QUESTION</span>'+
          '<div class="text-muted" style="font-weight:900;display:flex;gap:10px;align-items:center;">' +
            '<span id="countdownTxt">—</span>' +
            '<span class="badge text-bg-dark" id="pointsTxt" style="letter-spacing:.08em;">'+ timerPoints +'</span>' +
          '</div>'+
        '</div>'+
        '<div class="q-box">'+
          '<div class="q-label">QUESTION</div>'+
          '<div class="q-title">'+escapeHtml(q.question_text||'')+'</div>'+
        '</div>'+
        '<div class="timer-wrap mt-2"><div id="timerFill" class="timer-fill"></div></div>'+
        '<div id="tilesWrap"></div>'+
        '<div id="msg" class="mini-msg">Tap your answer now.</div>';

      makeQuestionUI(q, left);
    }

    syncCountdown(left, timerPoints);

    prevState = state;
    return;
  }

  if(state === 'reveal' && q){
    stopPreCountdown();
    clearTimer();
    const cid = q.correct_option_id || (q.correct && q.correct.id);
    const ctext = q.correct_text || (q.correct && q.correct.text) || '';
    if (qStyle === 'simple') markSimpleResult(cid, String(selectedOptionId)===String(cid));
    else markResult(cid, String(selectedOptionId)===String(cid), ctext);

    const waitEl = document.getElementById('revealWait');
    if (!waitEl) {
      const msg = document.getElementById('msg');
      if (msg) {
        const w = document.createElement('div');
        w.id = 'revealWait';
        w.style.cssText = 'margin-top:14px;font-size:13px;font-weight:700;opacity:.6;text-align:center;letter-spacing:.05em;';
        w.innerHTML = '⏳ Waiting for host to continue…';
        msg.after(w);
      }
    }
    prevState = state;
    return;
  }

  if(state === 'leaderboard'){
    stopPreCountdown();
    clearTimer();
    lastQuestionId=null;
    game.innerHTML='<div class="alert alert-secondary">Waiting for next question…</div>';
    prevState = state;
    return;
  }

  if(state === 'ended'){
    stopPreCountdown();
    clearTimer();
    showSummary(j);
    prevState = state;
    return;
  }

  game.innerHTML = '<div class="alert alert-info">Waiting…</div>';
  prevState = state;
}

function makeQuestionUI(q, secondsLeft){
  if (qStyle === 'simple') renderSimpleAndStart(q, secondsLeft);
  else makeTilesAndStart(q, secondsLeft);
}

function makeTilesAndStart(q,secondsLeft){
  const wrap=document.getElementById('tilesWrap');
  if(!wrap)return;

  const palette=[
    {cls:'t-red',shape:'triangle'},
    {cls:'t-blue',shape:'diamond'},
    {cls:'t-gold',shape:'circle'},
    {cls:'t-green',shape:'square'}
  ];
  const opts=Array.isArray(q.options)?q.options.slice(0,4):[];

  wrap.innerHTML=`
    <div id="tiles" class="tiles">
      ${opts.map((o,i)=>{
        const p=palette[i%4];
        return `
          <button type="button" class="tile ${p.cls}" data-opt="${o.id}">
            <div class="shape ${p.shape}"></div>
            <div class="caption">${escapeHtml(o.option_text||'')}</div>
          </button>
        `;
      }).join('')}
    </div>
    <div class="hint">One tap only — no changes.</div>
  `;

  qStartMs = performance.now();
  requestAnimationFrame(()=>document.getElementById('tiles')?.classList.add('show'));

  document.querySelectorAll('.tile').forEach(btn=>{
    btn.addEventListener('click',async()=>{
      if(alreadySubmitted||selectedOptionId)return;
      selectedOptionId=btn.getAttribute('data-opt');
      lockTiles();btn.classList.add('me');
      const msg=document.getElementById('msg');
      if(msg)msg.innerHTML='Answer sent. Waiting for result…';

      try{
        const rtMs = (qStartMs!=null) ? Math.max(0, Math.round(performance.now()-qStartMs)) : '';
        const r = await fetch('/api/submit_answer.php',{
          method:'POST',
          headers:{'Content-Type':'application/x-www-form-urlencoded'},
          body:new URLSearchParams({
            pin: pin,
            name: pname,
            player_id: myPlayerId ? String(myPlayerId) : '',
            option_id: selectedOptionId,
            rt_ms: rtMs ? String(rtMs) : ''
          })
        });
        const j=await r.json();
        if(j&&j.ok){alreadySubmitted=true;markResult(j.correct_option_id,!!j.is_correct,j.correct_text||'');}
        else if(msg)msg.textContent='Could not check answer.';
      }catch(e){ if(msg)msg.textContent='Network error.'; }
    },{once:true});
  });
}
function lockTiles(){
  document.querySelectorAll('.tile').forEach(t=>{
    t.classList.add('locked');
    t.disabled=true;
  });
}
function markResult(correctId,mineCorrect){
  if(!correctId)return;
  const msg=document.getElementById('msg');
  document.querySelectorAll('.tile').forEach(t=>{
    const oid=t.getAttribute('data-opt');
    if(String(oid)===String(correctId))t.classList.add('correct');
    else t.classList.add('wrong');
    if(String(oid)===String(selectedOptionId))t.classList.add(mineCorrect?'ok':'bad');
  });
  if(msg){
    msg.innerHTML = mineCorrect ? 'Correct! <b>✓</b>' : 'Not correct <b>✗</b> — Correct answer shown.';
  }
}

function syncCountdown(secondsLeft, maxPoints){
  const cd = document.getElementById('countdownTxt');
  const pt = document.getElementById('pointsTxt');
  const fill = document.getElementById('timerFill');
  if (typeof secondsLeft !== 'number') return;

  const totalSec = Math.max(1, parseInt(secondsLeft, 10));
  const now = Date.now();

  if (!timerEndAt) {
    timerTotalMs = totalSec * 1000;
    timerEndAt = now + timerTotalMs;
  } else {
    const serverMs = totalSec * 1000;
    const clientMs = Math.max(0, timerEndAt - now);
    if (Math.abs(serverMs - clientMs) > 1200) {
      timerTotalMs = serverMs;
      timerEndAt = now + serverMs;
    }
  }

  clearRaf();

  const tick = () => {
    const tnow = Date.now();
    const msLeft = Math.max(0, timerEndAt - tnow);

    const sec = Math.ceil(msLeft / 1000);
    if (cd) cd.textContent = sec > 0 ? (sec + 's') : '0s';

    const pts = Math.max(0, Math.round((msLeft / Math.max(1, timerTotalMs)) * maxPoints));
    if (pt) pt.textContent = String(pts);

    if (fill) {
      const pct = Math.max(0, Math.min(100, Math.round((msLeft / Math.max(1, timerTotalMs)) * 100)));
      fill.style.width = pct + '%';
    }

    if (msLeft <= 0) {
      if (qStyle === 'simple') lockSimple(); else lockTiles();
      return;
    }
    rafId = requestAnimationFrame(tick);
  };

  rafId = requestAnimationFrame(tick);
}

function renderSimpleAndStart(q, secondsLeft){
  const wrap = document.getElementById('tilesWrap');
  if (!wrap) return;

  const letters = ['A','B','C','D'];
  const opts = Array.isArray(q.options) ? q.options.slice(0,4) : [];

  wrap.innerHTML = `
    <div id="simpleList" class="simple-list">
      ${opts.map((o,i)=>`
        <button type="button" class="choice" data-opt="${o.id}">
          <span class="letter">${letters[i] ?? ''}</span>
          <span class="caption" style="text-shadow:none;max-width:100%;">${escapeHtml(o.option_text||'')}</span>
        </button>
      `).join('')}
    </div>
    <div class="hint">One tap only — no changes.</div>
  `;

  qStartMs = performance.now();

  document.querySelectorAll('.choice').forEach(btn=>{
    btn.addEventListener('click', async ()=>{
      if(alreadySubmitted||selectedOptionId)return;
      selectedOptionId = btn.getAttribute('data-opt');
      lockSimple(); btn.classList.add('me');
      const msg=document.getElementById('msg');
      if(msg)msg.innerHTML='Answer sent. Waiting for result…';

      try{
        const rtMs = (qStartMs!=null) ? Math.max(0, Math.round(performance.now()-qStartMs)) : '';
        const r = await fetch('/api/submit_answer.php',{
          method:'POST',
          headers:{'Content-Type':'application/x-www-form-urlencoded'},
          body:new URLSearchParams({
            pin: pin,
            name: pname,
            player_id: myPlayerId ? String(myPlayerId) : '',
            option_id: selectedOptionId,
            rt_ms: rtMs ? String(rtMs) : ''
          })
        });
        const j=await r.json();
        if(j&&j.ok){alreadySubmitted=true;markSimpleResult(j.correct_option_id,!!j.is_correct);}
        else if(msg)msg.textContent='Could not check answer.';
      }catch(e){ if(msg)msg.textContent='Network error.'; }
    }, { once:true });
  });
}
function lockSimple(){
  document.querySelectorAll('.choice').forEach(c=>{
    c.classList.add('locked'); c.disabled = true;
  });
}
function markSimpleResult(correctId, mineCorrect){
  if(!correctId) return;
  const msg=document.getElementById('msg');
  document.querySelectorAll('.choice').forEach(c=>{
    const oid=c.getAttribute('data-opt');
    if(String(oid)===String(correctId)) c.classList.add('correct');
    else c.classList.add('wrong');
    if(String(oid)===String(selectedOptionId)) c.classList.add(mineCorrect?'ok':'bad');
    c.setAttribute('data-mark', mineCorrect ? '✓' : '✗');
  });
  if(msg){
    msg.innerHTML = mineCorrect ? 'Correct! <b>✓</b>' : 'Not correct <b>✗</b> — Correct answer shown.';
  }
}

async function showSummary(j){
  try{
    const res = await fetch('/api/my_summary.php?pin='+encodeURIComponent(pin)+'&name='+encodeURIComponent(pname), {cache:'no-store'});
    const s = await res.json();

    const playersTotal = (s.players_total ?? s.total_players ?? j.players_total ?? null);
    const totalQuestions = (s.total_questions ?? s.total ?? j.total_questions ?? null);

    const correct  = (s.correct ?? 0) | 0;
    const answered = (s.answered ?? 0) | 0;
    const score    = (s.score ?? 0) | 0;
    const rank = (typeof s.rank === 'number' && s.rank > 0) ? s.rank : null;

    game.innerHTML = `
      <div class="summary">
        <h3 class="mb-3">🎉 Game Ended!</h3>
        <div class="stat">Correct Answers: <b>${correct}</b>${totalQuestions ? ' / '+totalQuestions : ''}</div>
        <div class="stat">Answered: <b>${answered}</b></div>
        <div class="stat">Score: <b>${score}</b></div>
        <div class="rank">Your Rank: ${rank ? ('#'+rank) : 'N/A'}${playersTotal ? ' / '+playersTotal : ''}</div>
        <div class="mini-msg mt-3">Thanks for playing!</div>
      </div>
    `;
  }catch(e){
    game.innerHTML = `
      <div class="summary">
        <h3 class="mb-3">🎉 Game Ended!</h3>
        <div class="stat text-muted">Couldn't load full stats.</div>
        <div class="mini-msg mt-3">Thanks for playing!</div>
      </div>
    `;
  }
}

/* ---------- boot ---------- */
ensureJoin();
primeStateOnce();
setInterval(poll, 1200);
poll();

})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>