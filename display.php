<?php
// /quiz/display.php — Fullscreen Audience Display (no header/footer)
$pin = htmlspecialchars($_GET['pin'] ?? '');
if (!$pin) { die('Missing PIN. Open with ?pin=XXXXXX'); }
require_once __DIR__ . '/includes/db.php';
// Load appearance settings
$_qs_defaults = [
  'bg_type'        => 'image',
  'bg_solid_color' => '#1e1b4b',
  'bg_image'       => '/assets/images/bg_quiz4.jpg',
  'bg_overlay'     => 'rgba(10,15,31,0.15)',
  'card_bg'        => 'rgba(255,255,255,0.28)',
  'card_border'    => 'rgba(15,23,42,0.12)',
  'accent_color'   => '#6366f1',
  'answer_a_color' => '#ef4444',
  'answer_b_color' => '#3b82f6',
  'answer_c_color' => '#f59e0b',
  'answer_d_color' => '#22c55e',
  'timer_color'    => '#ffffff',
  'lobby_pin_color'=> '#ffffff',
  'lobby_bg_panel' => 'linear-gradient(145deg,#1e1b4b,#312e81)',
];
$_qs = $_qs_defaults;
$_qs_res = $conn->query("SELECT `key`,`value` FROM quiz_settings") ;
if ($_qs_res) while ($_qs_r = $_qs_res->fetch_assoc()) $_qs[$_qs_r['key']] = $_qs_r['value'];
function qs(string $k): string { global $_qs; return htmlspecialchars($_qs[$k] ?? ''); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Audience Display – PIN <?= $pin ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
:root {
  --bg-image: <?= qs('bg_image') ?>;
  --bg-solid: <?= qs('bg_solid_color') ?>;
  --bg-type: <?= qs('bg_type') ?>;
  --bg-overlay: <?= qs('bg_overlay') ?>;
  --card-bg: <?= qs('card_bg') ?>;
  --card-border: <?= qs('card_border') ?>;
  --accent: <?= qs('accent_color') ?>;
  --ans-a: <?= qs('answer_a_color') ?>;
  --ans-b: <?= qs('answer_b_color') ?>;
  --ans-c: <?= qs('answer_c_color') ?>;
  --ans-d: <?= qs('answer_d_color') ?>;
  --timer-color: <?= qs('timer_color') ?>;
  --pin-color: <?= qs('lobby_pin_color') ?>;
  --lobby-panel-bg: <?= qs('lobby_bg_panel') ?>;
}
/* =========================
   Base / Layout
========================= */
/* =========================
   BASE / LAYOUT (CLEAN)
========================= */
:root{
  --screen-pad-y: 24px;
  --screen-pad-x: 18px;
  --logo-h: 81px;

  --card-max: 1600px;
  --card-pad: 24px;
  --card-radius: 26px;

  /* Lobby autosize */
  --qr-size: clamp(240px, 34vh, 420px);
  --pin-title: clamp(22px, 3.2vw, 40px);
  --pin-code: clamp(34px, 6vh, 84px);
  --pin-gap: 18px;
  --pin-row-mt: 14px;
  --pin-box-pad-y: 16px;
  --pin-box-pad-x: 18px;

  /* Ended autosize */
  --win-gap: 18px;
  --win-pad: 22px;
  --win-name: clamp(22px, 3.2vw, 64px);
  --win-name-1st: clamp(28px, 4.2vw, 82px);
  --win-pill: 14px;
  --win-minh: 220px;
}

html, body{ height:100%; }

body{
  margin:0;
  height:100vh;
  overflow:hidden; /* ✅ no page scroll */
  display:flex;
  <?php if (($_qs['bg_type']??'image')==='solid'): ?>
  background: linear-gradient(var(--bg-overlay), var(--bg-overlay));
  background-color: <?= qs('bg_solid_color') ?>;
  <?php else: ?>
  background:
    linear-gradient(var(--bg-overlay), var(--bg-overlay)),
    url('<?= qs('bg_image') ?>') center/cover no-repeat;
  <?php endif; ?>
  color:#0f172a;
}

.screen{
  position:relative;
  z-index:1;
  height:100vh;
  width:100%;
  display:flex;
  flex-direction:column;
  align-items:center;
  justify-content:flex-start;
  padding:var(--screen-pad-y) var(--screen-pad-x);
  box-sizing:border-box;
  gap:14px;
}

.logo-wrap{ display:flex; justify-content:center; margin-top:4px; }
.logo{
  height:var(--logo-h);
  width:auto;
  opacity:.96;
  filter:drop-shadow(0 3px 10px rgba(2,6,23,.15));
}

/* main glass card */
.card-soft{
  flex:1;         /* ✅ add */
  min-height:0;   /* ✅ add */
  width:min(var(--card-max), 98vw) !important;
  background:var(--card-bg) !important;
  border:1px solid var(--card-border) !important;
  border-radius:var(--card-radius);
  box-shadow:0 22px 60px rgba(2,6,23,.20);
  overflow:hidden;

  /* ✅ make internal layout predictable */
  display:flex;
  flex-direction:column;

  /* ✅ override Bootstrap p-4 */
  padding:var(--card-pad) !important;
}

/* keep header + hr consistent */
.card-soft hr{ margin:12px 0; opacity:.25; }

/* ✅ The outer holder: overflow hidden for question/reveal/ended (scale mode),
   but in lobby mode JS sets _isLobby and we use overflow:auto via class toggle */
#stateArea{
  flex: 1;
  min-height: 0;
  overflow: hidden;
  width: 100%;
  position: relative;
}
#stateArea.lobby-scroll{
  overflow-y: auto;
  overflow-x: hidden;
}

/* ✅ This is what we scale */
#fitWrap{
  width:100%;
  height:100%;        /* ✅ IMPORTANT */
  min-height:0;
  transform-origin: top center;
  will-change: transform;
  display:flex;       /* ✅ IMPORTANT */
  flex-direction:column;
}

.precount-wrap{
  position: relative;
  width: 100%;
  height: 100%;
  min-height: 60vh;  /* ✅ add this safety */
}

/* badges + timer */
.state-badge{ font-weight:900; letter-spacing:.10em; }

.big-timer{
  font-size:clamp(44px, 7.5vw, 110px);
  line-height:1;
  font-weight:950;
  font-variant-numeric:tabular-nums;
  color:var(--timer-color);
}

/* reusable glass block */
.kcard{
  background:rgba(255,255,255,.82);
  border:1px solid rgba(229,231,235,.85);
  border-radius:18px;
  padding:18px;
  backdrop-filter:blur(8px);
  box-shadow:0 12px 28px rgba(2,6,23,.10);
}

/* player chips */
.name-chip{
  border-radius:999px;
  padding:.38rem .78rem;
  background:rgba(255,255,255,.80);
  border:1px solid rgba(15,23,42,.10);
  box-shadow:0 8px 18px rgba(2,6,23,.08);
  font-weight:800;
}

/* =========================
   Fullscreen + Sound Hint
========================= */
.hq-fs{
  position:fixed; right:18px; top:18px; z-index:20;
  border:0;
  background:rgba(15,23,42,.82);
  color:#fff;
  padding:10px 12px;
  border-radius:12px;
  line-height:0;
  display:flex; align-items:center; gap:8px;
  box-shadow:0 8px 22px rgba(2,6,23,.25);
}
.hq-fs:hover{ filter:brightness(1.08); }

.sound-hint{
  position:fixed; left:18px; top:18px; z-index:25;
  background:rgba(15,23,42,.82);
  color:#fff;
  border-radius:12px;
  padding:10px 12px;
  font-weight:800;
  font-size:12px;
  letter-spacing:.06em;
  box-shadow:0 8px 22px rgba(2,6,23,.25);
  display:none;
  gap:8px;
  align-items:center;
}
.sound-hint.show{ display:inline-flex; }

/* =========================
   Answer Tiles
========================= */
/* ✅ tiles must fill answers-wrap height */
.tiles{
  flex:1 1 auto;
  min-height:0;
  height:100%;
  display:grid;
  grid-template-columns:repeat(2, 1fr);
  grid-template-rows:repeat(2, minmax(0, 1fr));  /* ✅ CHANGE */
  gap:16px;
}

.tile{
  position:relative;
  border:none;
  border-radius:22px;
  min-height:0;          /* ✅ IMPORTANT */
  height:100%;           /* ✅ fill grid cell */
  display:flex;
  align-items:center;
  justify-content:center;
  flex-direction:column;
  gap:10px;
  color:#fff;
  text-align:center;
  user-select:none;
  box-shadow:0 20px 36px rgba(2,6,23,.22);
  padding:clamp(10px, 1.2vh, 16px);   /* ✅ auto shrink */
}

.tile .shape{
  width:min(86px, 26vw);
  height:min(86px, 26vw);
  background:#fff;
  opacity:.95;
}
.tile .caption{
  font-weight:900;
  text-shadow:0 2px 10px rgba(0,0,0,.35);
  font-size:clamp(14px, 2.8vw, 18px);
  max-width:92%;
  display:-webkit-box;
  -webkit-line-clamp:2;
  -webkit-box-orient:vertical;
  overflow:hidden;
}
.tile.correct{ box-shadow:0 0 0 8px #22c55e, 0 24px 40px rgba(2,6,23,.28) !important; }
.tile.dim{ filter:saturate(.65) brightness(.92); }

/* =========================
   QUESTION STAGE — REDESIGN
========================= */
.q-root{
  height:100%;
  min-height:0;
  display:flex;
  flex-direction:column;
  gap:10px;
}

/* top bar: badge left, timer right */
.q-head{
  flex:0 0 auto;
  display:flex;
  justify-content:space-between;
  align-items:center;
  gap:12px;
}

.q-timer-wrap{
  display:flex;
  align-items:center;
  gap:8px;
}
.q-timer-label{
  font-size:12px;
  font-weight:800;
  text-transform:uppercase;
  letter-spacing:.08em;
  opacity:.6;
}
.big-timer{
  font-size:clamp(44px, 7.5vw, 110px);
  line-height:1;
  font-weight:950;
  font-variant-numeric:tabular-nums;
}

/* main 2-col grid */
.q-stage{
  flex:1 1 auto;
  min-height:0;
  display:grid;
  grid-template-columns: 1.15fr .85fr;
  gap:14px;
  height:100%;
}

/* question + timer same row */
.q-top-row{
  flex:0 0 auto;
  display:flex;
  align-items:center;
  gap:14px;
}
.q-box-top{
  flex:1 1 auto;
  min-width:0;
  border-radius:18px;
  padding:12px 16px;
  background:rgba(255,255,255,.88);
  border:1px solid rgba(229,231,235,.85);
  box-shadow:0 8px 24px rgba(2,6,23,.10);
}
.q-timer-col{
  flex:0 0 auto;
  display:flex;
  flex-direction:column;
  align-items:center;
  justify-content:center;
  min-width:90px;
  text-align:center;
}

.q-left{
  min-height:0;
  display:flex;
  flex-direction:column;
  gap:12px;
}

.q-right{
  min-height:0;
  height:100%;
  flex:1 1 auto;
  display:flex;
  flex-direction:column;
  gap:10px;
}
.q-box{
  flex:0 0 auto;
  border-radius:18px;
  padding:12px 16px;
  background:rgba(255,255,255,.88);
  border:1px solid rgba(229,231,235,.85);
  box-shadow:0 8px 24px rgba(2,6,23,.10);
}
.q-label{
  font-size:10px;
  font-weight:900;
  letter-spacing:.12em;
  text-transform:uppercase;
  opacity:.55;
  margin-bottom:4px;
}
.q-text{
  font-weight:900;
  font-size:clamp(18px, 2.4vw, 36px);
  line-height:1.2;
  color:#0f172a;
}

/* answers area */
.answers-wrap{
  flex:1 1 auto;
  min-height:0;
  display:flex;
  flex-direction:column;
}

.simple-list{
  flex:1 1 auto;
  min-height:0;
  display:flex;
  flex-direction:column;
  gap:4px;
}
.simple-list .choice{
  flex:1 1 0;
  min-height:0;
}

/* answer choice tiles */
.choice{
  display:flex;
  align-items:center;
  gap:8px;
  width:100%;
  border-radius:12px;
  padding:4px 10px;
  background:rgba(15,23,42,.88);
  color:#fff;
  box-shadow:0 4px 12px rgba(2,6,23,.15);
}
.choice .letter{
  width:30px;
  height:30px;
  border-radius:8px;
  display:grid;
  place-items:center;
  background:rgba(255,255,255,.20);
  border:1px solid rgba(255,255,255,.20);
  font-weight:1000;
  font-size:13px;
  flex:0 0 auto;
  color:#fff;
}
.choice .ctext{
  font-weight:800;
  font-size:clamp(16px, 1.8vw, 26px);
  line-height:1.2;
  overflow:hidden;
  display:-webkit-box;
  -webkit-line-clamp:2;
  -webkit-box-orient:vertical;
}

/* A/B/C/D colors */
.simple-list .choice:nth-child(1){ background:linear-gradient(135deg,var(--ans-a),color-mix(in srgb,var(--ans-a) 85%,#000)); }
.simple-list .choice:nth-child(2){ background:linear-gradient(135deg,var(--ans-b),color-mix(in srgb,var(--ans-b) 85%,#000)); }
.simple-list .choice:nth-child(3){ background:linear-gradient(135deg,var(--ans-c),color-mix(in srgb,var(--ans-c) 85%,#000)); color:#111; }
.simple-list .choice:nth-child(4){ background:linear-gradient(135deg,var(--ans-d),color-mix(in srgb,var(--ans-d) 85%,#000)); }
.simple-list .choice:nth-child(3) .letter{ color:#111; }
.simple-list .choice:nth-child(3) .ctext{ color:#111; }


/* Responsive: stack columns on smaller width */
@media (max-width: 992px){
  .q-stage{ grid-template-columns: 1fr; }
}


.t-red{  background:linear-gradient(135deg, var(--ans-a), color-mix(in srgb,var(--ans-a) 85%,#000)); }
.t-blue{ background:linear-gradient(135deg, var(--ans-b), color-mix(in srgb,var(--ans-b) 85%,#000)); }
.t-gold{ background:linear-gradient(135deg, var(--ans-c), color-mix(in srgb,var(--ans-c) 85%,#000)); color:#1f2937; }
.t-green{background:linear-gradient(135deg, var(--ans-d), color-mix(in srgb,var(--ans-d) 85%,#000)); }

.triangle{ clip-path:polygon(50% 12%, 5% 90%, 95% 90%); }
.diamond{ transform:rotate(45deg); }
.circle{ border-radius:50%; }

/* =========================
   LOBBY — REDESIGNED
========================= */
@keyframes lobby-float {
  0%,100%{ transform:translateY(0); }
  50%{ transform:translateY(-8px); }
}
@keyframes lobby-pulse-ring {
  0%{ transform:scale(.95); opacity:.7; }
  70%{ transform:scale(1.08); opacity:0; }
  100%{ transform:scale(1.08); opacity:0; }
}
@keyframes chip-pop {
  0%{ transform:scale(0) rotate(-6deg); opacity:0; }
  70%{ transform:scale(1.08) rotate(1deg); }
  100%{ transform:scale(1) rotate(0); opacity:1; }
}

.lobby-shell{
  width:100%;
  height:100%;
  display:flex;
  flex-direction:column;
  gap:16px;
  padding:8px;
  box-sizing:border-box;
}

/* ── Top hero row: QR left, info right ── */
.lobby-hero{
  flex:0 0 auto;
  display:grid;
  grid-template-columns: auto 1fr;
  gap:20px;
  align-items:stretch;
}

/* QR panel */
.lobby-qr-panel{
  position:relative;
  display:flex;
  flex-direction:column;
  align-items:center;
  justify-content:center;
  gap:12px;
  padding:20px;
  border-radius:24px;
  background:var(--lobby-panel-bg);
  border:1px solid rgba(165,180,252,.20);
  box-shadow:0 24px 56px rgba(2,6,23,.40);
}
.lobby-qr-label{
  font-size:clamp(11px,1.2vw,13px);
  font-weight:900;
  letter-spacing:.18em;
  text-transform:uppercase;
  color:rgba(199,210,254,.85);
}
.lobby-qr-frame{
  position:relative;
  width:clamp(160px,22vw,260px);
  height:clamp(160px,22vw,260px);
}
.lobby-qr-frame::before{
  content:'';
  position:absolute;
  inset:-6px;
  border-radius:20px;
  background:linear-gradient(135deg,#818cf8,#a78bfa,#f472b6);
  z-index:0;
  animation:lobby-pulse-ring 2.4s ease-out infinite;
}
.lobby-qr-frame a{
  position:relative;
  z-index:1;
  display:block;
  width:100%; height:100%;
  background:#fff;
  border-radius:16px;
  padding:10px;
  box-shadow:0 12px 32px rgba(2,6,23,.30);
}
.lobby-qr-frame img{
  width:100%; height:100%;
  object-fit:contain;
  border-radius:10px;
  display:block;
}
.lobby-qr-hint{
  font-size:clamp(10px,1vw,12px);
  font-weight:700;
  color:rgba(165,180,252,.75);
  letter-spacing:.06em;
}

/* Right info panel */
.lobby-info-panel{
  display:flex;
  flex-direction:column;
  justify-content:space-between;
  gap:14px;
  padding:20px 24px;
  border-radius:24px;
  background:linear-gradient(145deg,rgba(255,255,255,.14),rgba(255,255,255,.06));
  border:1px solid rgba(255,255,255,.16);
  backdrop-filter:blur(20px);
  box-shadow:0 24px 56px rgba(2,6,23,.28);
}

/* "Join with PIN" label */
.lobby-join-label{
  font-size:clamp(12px,1.3vw,15px);
  font-weight:900;
  letter-spacing:.20em;
  text-transform:uppercase;
  color:rgba(255,255,255,.60);
}

/* Giant PIN display */
.lobby-pin-display{
  display:flex;
  align-items:center;
  gap:16px;
}
.lobby-pin-number{
  font-size:clamp(52px,8vw,110px);
  font-weight:1000;
  letter-spacing:.10em;
  line-height:1;
  font-variant-numeric:tabular-nums;
  color:var(--pin-color);
  text-shadow:0 0 60px rgba(165,180,252,.60), 0 4px 24px rgba(2,6,23,.40);
}
.lobby-copy-btn{
  border:0;
  background:rgba(255,255,255,.15);
  color:#fff;
  width:clamp(40px,4vw,52px); height:clamp(40px,4vw,52px);
  border-radius:14px;
  display:grid;
  place-items:center;
  cursor:pointer;
  border:1px solid rgba(255,255,255,.20);
  transition:background .15s, transform .12s;
  flex:0 0 auto;
}
.lobby-copy-btn:hover{ background:rgba(255,255,255,.25); transform:scale(1.06); }
.lobby-copy-btn:active{ transform:scale(.96); }

/* Timer row */
.lobby-timer-row{
  display:flex;
  align-items:center;
  gap:12px;
  flex-wrap:wrap;
}
.lobby-timer-pill{
  display:inline-flex;
  align-items:center;
  gap:8px;
  padding:8px 16px;
  border-radius:999px;
  background:rgba(255,255,255,.12);
  border:1px solid rgba(255,255,255,.18);
  font-size:clamp(13px,1.4vw,16px);
  font-weight:900;
  color:#fff;
  letter-spacing:.04em;
}
.lobby-timer-pill .ticon{ font-size:1.1em; }
.lobby-timer-clock{
  font-variant-numeric:tabular-nums;
  color:#fde68a;
}

/* URL hint */
.lobby-url-hint{
  font-size:clamp(10px,.95vw,12px);
  font-weight:600;
  color:rgba(255,255,255,.45);
  word-break:break-all;
  line-height:1.4;
}

/* Player count big */
.lobby-player-count{
  display:flex;
  align-items:center;
  gap:14px;
  padding:14px 18px;
  border-radius:16px;
  background:linear-gradient(135deg,rgba(99,102,241,.30),rgba(168,85,247,.20));
  border:1px solid rgba(165,180,252,.22);
}
.lpc-num{
  font-size:clamp(34px,5vw,64px);
  font-weight:1000;
  line-height:1;
  color:#fff;
  text-shadow:0 2px 16px rgba(165,180,252,.50);
}
.lpc-text{ display:flex; flex-direction:column; }
.lpc-label{
  font-size:clamp(10px,.9vw,12px);
  font-weight:900;
  letter-spacing:.16em;
  text-transform:uppercase;
  color:rgba(199,210,254,.75);
}
.lpc-sub{
  font-size:clamp(10px,.85vw,11px);
  color:rgba(199,210,254,.50);
  margin-top:2px;
}

/* ── Players grid ── */
.players-area{
  flex:0 1 auto;
  min-height:80px;
  max-height:clamp(160px, 28vh, 320px);
  overflow:auto;
  padding:16px;
  border-radius:20px;
  background:rgba(255,255,255,.07);
  border:1px solid rgba(255,255,255,.10);
  box-shadow:inset 0 1px 0 rgba(255,255,255,.08);
}
.players-area::-webkit-scrollbar{ width:6px; }
.players-area::-webkit-scrollbar-thumb{
  background:rgba(255,255,255,.20); border-radius:999px;
}
.players-area::-webkit-scrollbar-track{ background:transparent; }

/* empty state */
.lobby-empty{
  display:flex;
  flex-direction:column;
  align-items:center;
  justify-content:center;
  gap:10px;
  padding:24px;
  color:rgba(255,255,255,.85);
  font-weight:800;
  font-size:clamp(13px,1.4vw,16px);
  letter-spacing:.04em;
  text-transform:uppercase;
  text-shadow:0 2px 8px rgba(0,0,0,.4);
  height:100%;
}

/* player chips */
.name-chip{
  display:inline-block;
  border-radius:999px;
  padding:.36rem .82rem;
  background:rgba(255,255,255,.12);
  border:1px solid rgba(255,255,255,.16);
  color:#fff;
  font-weight:700;
  font-size:clamp(12px,1.2vw,14px);
  box-shadow:0 4px 12px rgba(2,6,23,.18);
  animation:chip-pop .28s ease-out both;
  transition:background .15s;
}
.name-chip:hover{ background:rgba(255,255,255,.22); }

/* responsive */
@media(max-width:900px){
  .lobby-hero{ grid-template-columns:1fr; }
  .lobby-qr-panel{ flex-direction:row; padding:16px; }
}
@media(max-height:700px){
  .lobby-qr-frame{ width:clamp(120px,18vw,180px); height:clamp(120px,18vw,180px); }
  .lobby-pin-number{ font-size:clamp(38px,6vw,72px); }
}

/* =========================
   ENDED — Centered Podium Grid (NO CUT OFF)
========================= */
/* =========================
   ENDED STATE — PODIUM STYLE
========================= */
.ended-wrap{
  height:100%;
  min-height:0;
  display:flex;
  flex-direction:column;
  gap:10px;
  position:relative;
  overflow:hidden;
}
.ended-wrap::before{
  content:"";
  position:absolute;
  inset:-10%;
  background:url('/assets/images/confetti.gif') center/cover no-repeat;
  opacity:.50;
  pointer-events:none;
  z-index:0;
}

/* header bar */
.ended-header{
  position:relative;
  z-index:2;
  flex:0 0 auto;
  display:flex;
  align-items:center;
  gap:14px;
}
.ended-title{
  font-weight:900;
  font-size:clamp(15px,1.6vw,22px);
  color:#fff;
  text-shadow:0 2px 10px rgba(0,0,0,.4);
  letter-spacing:.02em;
}

/* two-column body */
.ended-body{
  position:relative;
  z-index:2;
  flex:1 1 auto;
  min-height:0;
  display:grid;
  grid-template-columns: 1fr 300px;
  gap:14px;
  align-items:stretch;
}

/* ── LEFT PODIUM ── */
.podium-wrap{
  min-height:0;
  display:flex;
  flex-direction:column;
  gap:10px;
}

/* TOP 3 — elevated bar style */
.podium-stage{
  flex:0 0 auto;
  display:grid;
  grid-template-columns: 1fr 1fr 1fr;
  gap:10px;
  align-items:start;
  padding-top:10px;
}

.podium-slot{
  display:flex;
  flex-direction:column;
  align-items:stretch;
}

/* floating name card above bar */
.podium-card{
  position:relative;
  border-radius:18px;
  border:1px solid rgba(255,255,255,.50);
  box-shadow:0 18px 48px rgba(2,6,23,.28);
  backdrop-filter:blur(8px);
  padding:12px 14px 14px;
  text-align:center;
  overflow:hidden;
}
.podium-card::before{
  content:"";
  position:absolute; inset:0;
  background:radial-gradient(ellipse at 30% 15%, rgba(255,255,255,.50), transparent 65%);
  pointer-events:none;
}
.podium-medal{ font-size:clamp(18px,2vw,28px); display:block; margin-bottom:4px; }
.podium-place{
  font-size:clamp(10px,.9vw,13px);
  font-weight:900;
  letter-spacing:.12em;
  text-transform:uppercase;
  opacity:.75;
  color:#0b1220;
}
.podium-name{
  margin-top:4px;
  font-weight:1000;
  font-size:clamp(14px,1.8vw,30px);
  line-height:1.05;
  color:#0b1220;
  white-space:nowrap;
  overflow:hidden;
  text-overflow:ellipsis;
  text-shadow:0 2px 0 rgba(255,255,255,.55);
}
.podium-slot-1 .podium-name{ font-size:clamp(18px,2.4vw,40px); }
.podium-pills{
  margin-top:8px;
  display:flex;
  justify-content:center;
  gap:6px;
  flex-wrap:wrap;
}
.podium-pill{
  display:inline-flex;
  align-items:center;
  gap:4px;
  padding:4px 9px;
  border-radius:999px;
  background:rgba(255,255,255,.80);
  border:1px solid rgba(17,24,39,.12);
  font-size:11px;
  font-weight:800;
  color:#0b1220;
}

.podium-bar{ display:none; }

/* 1st slightly higher, 2nd/3rd drop down */
.podium-slot-1{ }
.podium-slot-2{ margin-top:28px; }
.podium-slot-3{ margin-top:28px; }

.podium-card-1{ background:linear-gradient(145deg,#fef9c3,#fde68a,#fbbf24); }
.podium-card-2{ background:linear-gradient(145deg,#f3f4f6,#e5e7eb,#d1d5db); }
.podium-card-3{ background:linear-gradient(145deg,#ffedd5,#fed7aa,#fb923c); }
.podium-card-4{ background:linear-gradient(145deg,#fef3c7,#fde68a); }
.podium-card-5{ background:linear-gradient(145deg,#d1fae5,#a7f3d0); }

/* BOTTOM 2 — same card size, centered under top 3 */
.podium-bot{
  flex:0 0 auto;
  display:grid;
  grid-template-columns: 1fr 1fr;
  gap:10px;
  margin-top:10px;
  width:66.66%;
  margin-left:auto;
  margin-right:auto;
}
.podium-slot-4{ grid-column:auto; }
.podium-slot-5{ grid-column:auto; }

/* ── RIGHT LEADERBOARD ── */
.ended-lb-col{
  min-height:0;
  display:flex;
  flex-direction:column;
  gap:8px;
  background:rgba(255,255,255,.15);
  backdrop-filter:blur(12px);
  border:1px solid rgba(255,255,255,.30);
  border-radius:18px;
  padding:12px;
}
.ended-lb-title{
  font-size:11px;
  font-weight:900;
  letter-spacing:.12em;
  text-transform:uppercase;
  color:rgba(255,255,255,.80);
  flex:0 0 auto;
  padding-bottom:6px;
  border-bottom:1px solid rgba(255,255,255,.20);
}
.ended-lb-list{
  flex:1 1 auto;
  min-height:0;
  overflow-y:auto;
  display:flex;
  flex-direction:column;
  gap:5px;
  scrollbar-width:thin;
  scrollbar-color:rgba(255,255,255,.30) transparent;
}
.ended-lb-list::-webkit-scrollbar{ width:4px; }
.ended-lb-list::-webkit-scrollbar-thumb{ background:rgba(255,255,255,.30); border-radius:999px; }
.ended-lb-row{
  display:flex;
  align-items:center;
  gap:8px;
  padding:7px 10px;
  border-radius:10px;
  background:rgba(255,255,255,.72);
  border:1px solid rgba(15,23,42,.06);
  flex:0 0 auto;
}
.ended-lb-rank{
  width:26px; height:26px;
  border-radius:7px;
  display:grid; place-items:center;
  font-weight:900; font-size:11px;
  background:rgba(15,23,42,.80);
  color:#fff;
  flex:0 0 auto;
}
.ended-lb-rank.r1{ background:linear-gradient(135deg,#facc15,#f59e0b); color:#111; }
.ended-lb-rank.r2{ background:linear-gradient(135deg,#e5e7eb,#9ca3af); color:#111; }
.ended-lb-rank.r3{ background:linear-gradient(135deg,#fb923c,#ef4444); color:#fff; }
.ended-lb-name{ flex:1; font-weight:800; font-size:12px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; color:#0b1220; }
.ended-lb-score{ font-weight:900; font-size:12px; color:#4f46e5; flex:0 0 auto; }
.ended-lb-time{ font-weight:700; font-size:11px; color:#64748b; flex:0 0 auto; min-width:38px; text-align:right; }


/* =========================
   REVEAL STATE — KAHOOT STYLE
========================= */
.rv-root{
  height:100%;
  min-height:0;
  display:flex;
  flex-direction:column;
  gap:10px;
}

/* top bar */
.rv-head{
  flex:0 0 auto;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
}
.rv-head-left{
  display:flex;
  align-items:center;
  gap:10px;
  flex-wrap:wrap;
}
.rv-timesup{
  display:inline-flex;
  align-items:center;
  gap:6px;
  padding:7px 16px;
  border-radius:999px;
  background:linear-gradient(135deg,#f59e0b,#f97316);
  color:#fff;
  font-weight:900;
  font-size:clamp(11px,1.1vw,14px);
  letter-spacing:.08em;
  text-transform:uppercase;
  box-shadow:0 4px 14px rgba(245,158,11,.40);
}
.rv-stats{
  display:flex;
  gap:8px;
  flex-wrap:wrap;
}
.rv-stat-pill{
  display:inline-flex;
  align-items:center;
  gap:5px;
  padding:6px 12px;
  border-radius:999px;
  background:rgba(255,255,255,.80);
  border:1px solid rgba(15,23,42,.10);
  font-weight:800;
  font-size:clamp(11px,1.1vw,14px);
  color:#0f172a;
  backdrop-filter:blur(6px);
}
.rv-next-btn{
  display:inline-flex;
  align-items:center;
  gap:8px;
  padding:clamp(10px,1.2vh,14px) clamp(18px,2.2vw,32px);
  border-radius:14px;
  border:none;
  background:linear-gradient(135deg,var(--accent),color-mix(in srgb,var(--accent) 85%,#000));
  color:#fff;
  font-weight:900;
  font-size:clamp(13px,1.3vw,18px);
  cursor:pointer;
  box-shadow:0 6px 22px rgba(99,102,241,.50);
  letter-spacing:.04em;
  transition:transform .1s,box-shadow .1s;
  white-space:nowrap;
  flex:0 0 auto;
}
.rv-next-btn:hover{ transform:translateY(-2px); box-shadow:0 10px 28px rgba(99,102,241,.55); }
.rv-next-btn:active{ transform:translateY(0); }
.rv-next-btn:disabled{ opacity:.6; cursor:default; transform:none; }

/* question text box */
.rv-question{
  flex:0 0 auto;
  background:rgba(255,255,255,.88);
  backdrop-filter:blur(8px);
  border-radius:18px;
  border:1px solid rgba(15,23,42,.08);
  padding:clamp(12px,1.6vh,20px) clamp(16px,2vw,28px);
  font-weight:900;
  font-size:clamp(18px,2.4vw,38px);
  line-height:1.2;
  color:#0f172a;
  box-shadow:0 4px 18px rgba(15,23,42,.08);
}

/* vertical bar chart */
.rv-bars{
  flex:1 1 auto;
  min-height:0;
  display:grid;
  grid-template-columns:repeat(4, 1fr);
  gap:clamp(8px,1.2vw,18px);
  align-items:end;
}

.rv-bar-col{
  display:flex;
  flex-direction:column;
  align-items:center;
  height:100%;
  gap:8px;
  transition:opacity .3s;
}
.rv-wrong{ opacity:.55; }
.rv-correct{ opacity:1; }

.rv-bar-count{
  font-weight:900;
  font-size:clamp(20px,3vw,52px);
  color:#fff;
  text-shadow:0 2px 10px rgba(0,0,0,.35);
  line-height:1;
  flex:0 0 auto;
}

.rv-bar-track{
  flex:1 1 auto;
  width:100%;
  border-radius:14px 14px 0 0;
  background:rgba(255,255,255,.18);
  position:relative;
  overflow:hidden;
  min-height:20px;
}
.rv-bar-fill{
  position:absolute;
  bottom:0; left:0; right:0;
  border-radius:14px 14px 0 0;
  transition:height .7s cubic-bezier(.34,1.56,.64,1);
}
/* answer text pinned inside bar, bottom-aligned above fill */
.rv-bar-label{
  position:absolute;
  inset:0;
  display:flex;
  align-items:center;
  justify-content:center;
  text-align:center;
  font-weight:900;
  font-size:clamp(15px,1.8vw,24px);
  color:#fff;
  text-shadow:0 2px 8px rgba(0,0,0,.55);
  padding:8px 10px;
  word-break:break-word;
  line-height:1.25;
  z-index:2;
  overflow:hidden;          /* never spill outside track */
}

.rv-bar-foot{
  flex:0 0 auto;
  width:100%;
  display:flex;
  justify-content:center;
  padding:8px 6px;
  background:rgba(255,255,255,.75);
  backdrop-filter:blur(6px);
  border-radius:0 0 14px 14px;
  border:1px solid rgba(255,255,255,.40);
  border-top:none;
}
.rv-letter{
  width:clamp(28px,3vw,44px);
  height:clamp(28px,3vw,44px);
  border-radius:10px;
  display:grid;
  place-items:center;
  font-weight:900;
  font-size:clamp(14px,1.6vw,22px);
  color:#fff;
  box-shadow:0 4px 12px rgba(0,0,0,.25);
  flex:0 0 auto;
}
.rv-check{
  display:inline-block;
  background:#16a34a;
  color:#fff;
  border-radius:999px;
  padding:1px 6px;
  font-size:clamp(10px,1vw,13px);
  font-weight:900;
  margin-left:4px;
}
.rv-correct .rv-letter{
  box-shadow:0 0 0 3px #fff, 0 0 0 6px #22c55e, 0 4px 16px rgba(34,197,94,.55);
}

/* =========================
   PRE-QUESTION COUNTDOWN
========================= */
.countdown-overlay{
  position:absolute;      /* ✅ was fixed */
  inset:0;                /* ✅ fill #fitWrap area */
  display:flex;
  align-items:center;
  justify-content:center;
  z-index:50;
  background:rgba(2,6,23,.55);
  backdrop-filter: blur(10px);
}

.countdown-card{
  width:min(860px, 92vw);
  border-radius:28px;
  padding:34px 28px;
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
  font-size:14px;
}
.countdown-num{
  margin-top:14px;
  font-weight:1100;
  font-size:clamp(72px, 10vw, 140px);
  line-height:1;
  text-shadow:0 18px 40px rgba(0,0,0,.35);
}
.countdown-sub{
  margin-top:10px;
  font-weight:900;
  font-size:clamp(14px, 2vw, 18px);
  opacity:.95;
}

/* =========================
   Live Leaderboard (Cards)
========================= */
.lb-shell{ display:flex; flex-direction:column; gap:12px; }

.lb-top{
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap:12px;
  padding:14px 16px;
  border-radius:18px;
  background:rgba(255,255,255,.72);
  border:1px solid rgba(15,23,42,.10);
  box-shadow:0 12px 28px rgba(2,6,23,.10);
}
.lb-title{
  font-weight:1000;
  letter-spacing:.06em;
  font-size:12px;
  opacity:.85;
  text-transform:uppercase;
}
.lb-count{
  display:flex;
  align-items:baseline;
  gap:10px;
  font-weight:1000;
}
.lb-count .num{
  font-size:32px;
  line-height:1;
  font-variant-numeric:tabular-nums;
}
.lb-count .txt{
  font-size:12px;
  letter-spacing:.08em;
  opacity:.75;
  text-transform:uppercase;
}

/* ✅ leaderboard list must NOT expand page (otherwise fitToScreen shrinks everything) */
.lb-list{
  display:flex;
  flex-direction:column;
  gap:10px;
  min-height:0;
  overflow:auto;                 /* ✅ scroll inside */
  padding-right:6px;
  -webkit-overflow-scrolling: touch;
  overscroll-behavior: contain;
}

/* ✅ make the right column able to "contain" the scroll area */

.q-right .lb-shell{
  flex:1 1 auto;
  min-height:0;
  overflow:hidden;               /* ✅ prevents shell from growing */
  display:flex;
  flex-direction:column;
}

.q-right .lb-top{ flex:0 0 auto; }
.q-right .lb-list{ flex:1 1 auto; min-height:0; overflow:auto; }

/* optional nicer scrollbar */
.lb-list::-webkit-scrollbar{ width:10px; }
.lb-list::-webkit-scrollbar-thumb{
  background: rgba(15,23,42,.20);
  border-radius: 999px;
}
.lb-list::-webkit-scrollbar-track{ background: transparent; }


.lb-row{
  display:flex;
  align-items:center;
  gap:12px;
  padding:12px 14px;
  border-radius:18px;
  background:rgba(255,255,255,.72);
  border:1px solid rgba(15,23,42,.10);
  box-shadow:0 10px 22px rgba(2,6,23,.08);
}


/* ✅ Compact row sizing to fit many players */
.lb-row{
  padding:8px 10px;              /* smaller */
  border-radius:14px;
  gap:10px;
}

.lb-rank{
  width:34px; height:34px;       /* smaller */
  border-radius:10px;
  font-size:14px;
}

.lb-name{
  font-size:14px;                /* smaller */
}

.lb-sub{
  font-size:11px;
  margin-top:1px;
}

.lb-score{
  font-size:14px;
  padding:6px 10px;
}

.lb-rank{
  width:44px; height:44px;
  border-radius:14px;
  display:grid; place-items:center;
  font-weight:1100;
  background:rgba(15,23,42,.88);
  color:#fff;
}
.lb-rank.is-1{ background:linear-gradient(135deg,#facc15,#fb923c); color:#111827; }
.lb-rank.is-2{ background:linear-gradient(135deg,#e5e7eb,#c7d2fe); color:#111827; }
.lb-rank.is-3{ background:linear-gradient(135deg,#fdba74,#fda4af); color:#111827; }

.lb-main{ flex:1; min-width:0; }
.lb-name{
  font-weight:1000;
  font-size:16px;
  white-space:nowrap;
  overflow:hidden;
  text-overflow:ellipsis;
}
.lb-sub{
  font-size:12px;
  font-weight:800;
  opacity:.7;
  margin-top:2px;
}
.lb-score{
  font-weight:1100;
  font-variant-numeric:tabular-nums;
  font-size:18px;
  padding:8px 12px;
  border-radius:999px;
  background:rgba(2,6,23,.06);
  border:1px solid rgba(2,6,23,.08);
}

/* =========================
   RESPONSIVE FIXES
========================= */
@media (max-width: 992px){
  .pin-row{ flex-direction:column; }
  .pin-side{ width:100%; min-width:0; }
}

@media (max-height: 820px){
  :root{
    --screen-pad-y: 18px;
    --logo-h: 64px;
    --card-pad: 18px;

    --qr-size: clamp(160px, 24vh, 280px);
    --pin-title: clamp(18px, 2.8vw, 32px);
    --pin-code: clamp(28px, 5vh, 64px);
    --pin-gap: 14px;
    --pin-row-mt: 10px;
    --pin-box-pad-y: 12px;
    --pin-box-pad-x: 14px;

    --win-gap: 14px;
    --win-pad: 18px;
    --win-name: clamp(18px, 2.6vw, 44px);
    --win-name-1st: clamp(22px, 3.2vw, 58px);
    --win-pill: 13px;
    --win-minh: 170px;
  }

  /* ✅ lobby players list can shrink more */
  .players-area{ padding:12px; }
  .lobby-card{ padding:16px; }
}

@media (max-height: 720px){
  :root{
    --screen-pad-y: 14px;
    --logo-h: 56px;
    --card-pad: 14px;

    --qr-size: clamp(140px, 22vh, 240px);
    --pin-title: clamp(16px, 2.4vw, 26px);
    --pin-code: clamp(24px, 4.6vh, 54px);
    --pin-gap: 10px;

    --win-gap: 10px;
    --win-pad: 14px;
    --win-name: clamp(16px, 2.2vw, 34px);
    --win-name-1st: clamp(18px, 2.6vw, 42px);
    --win-pill: 12px;
    --win-minh: 140px;
  }

  .win-card.is-first{ transform: translateY(-4px); }
}

/* mobile fallback: allow scroll on tiny screens only */
@media (max-width: 576px){
  body{ overflow:auto; }
  #stateArea{ overflow:visible; }
  .screen{ height:auto; min-height:100vh; padding:16px 12px 18px; }
  .tile{ min-height:140px; }
}


  </style>
</head>

<body>
  <!-- Fullscreen toggle -->
  <button id="fsToggle" class="hq-fs" title="Fullscreen">
    <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true">
      <path d="M9 4H4v5h2V6h3V4zm11 5V4h-5v2h3v3h2zM9 20H6v-3H4v5h5v-2zm11 2v-5h-2v3h-3v2h5z" fill="currentColor"/>
    </svg>
  </button>

  <!-- sound unlock hint -->
  <div id="soundHint" class="sound-hint">🔊 CLICK / TAP to enable sound</div>

  <main class="screen">
    <div class="logo-wrap">
      <img class="logo" src="/assets/images/htblack.png" alt="HEAT Academy">
    </div>

    <div class="card card-soft p-4 w-100">
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-baseline gap-3">
          <h3 class="m-0">Audience Display</h3>
          <span class="badge text-bg-dark">PIN <?= $pin ?></span>
        </div>
      </div>
      <hr>
      <div id="stateArea">
        <div id="fitWrap"></div>
      </div>
    </div>
  </main>

  <script>
    // Fullscreen toggle
    document.getElementById('fsToggle')?.addEventListener('click', () => {
      const el = document.documentElement;
      if (!document.fullscreenElement) { el.requestFullscreen?.(); }
      else { document.exitFullscreen?.(); }
    });
  </script>

  <script>
  const pin = '<?= $pin ?>';
  const el  = document.getElementById('fitWrap');
  let lastRev = '';

  let displayStyle = 'default';
  let styleKnown = false;

  function normalizeStyle(s){
    const v = String(s || '').trim().toLowerCase();
    if (v === 'simple' || v === 'stacked' || v === 'list') return 'simple';
    return 'default';
  }


  /* ---------- helpers ---------- */

  /* ── Dynamic font sizing: shrinks text until it fits its container ── */
  function autoFontSize(el, { minPx=10, maxPx=null, stepPx=1, axis='both' } = {}) {
    if (!el) return;
    const parent = el.parentElement;
    if (!parent) return;
    const computed = parseFloat(window.getComputedStyle(el).fontSize);
    const max = maxPx !== null ? maxPx : computed;
    let size = max;
    el.style.fontSize = size + 'px';
    const fits = () => {
      if (axis === 'height') return el.scrollHeight <= parent.clientHeight + 2;
      if (axis === 'width')  return el.scrollWidth  <= parent.clientWidth  + 2;
      return el.scrollHeight <= parent.clientHeight + 2 && el.scrollWidth <= parent.clientWidth + 2;
    };
    while (size > minPx && !fits()) {
      size -= stepPx;
      el.style.fontSize = size + 'px';
    }
  }

  function fitBarLabels() {
    document.querySelectorAll('.rv-bar-label').forEach(labelEl => {
      const track = labelEl.parentElement;
      if (!track) return;

      const maxW = track.clientWidth - 20;
      const maxH = track.clientHeight - 16;
      if (maxW <= 0 || maxH <= 0) return;

      const clone = document.createElement('div');
      clone.style.cssText = [
        'position:fixed', 'top:-9999px', 'left:-9999px',
        'visibility:hidden', 'pointer-events:none',
        'white-space:normal', 'word-break:break-word', 'text-align:center',
        'font-weight:900', 'line-height:1.3',
        'width:' + maxW + 'px',
        'max-width:' + maxW + 'px',
        'padding:0', 'margin:0', 'border:none',
      ].join(';');
      clone.innerHTML = labelEl.innerHTML;
      document.body.appendChild(clone);

      // Binary-search style: start high, shrink until it fits
      let size = 40;
      clone.style.fontSize = size + 'px';
      while (size > 11) {
        clone.style.fontSize = size + 'px';
        if (clone.offsetWidth <= maxW + 2 && clone.offsetHeight <= maxH + 2) break;
        size--;
      }

      document.body.removeChild(clone);
      labelEl.style.fontSize = size + 'px';
    });
  }

  function applyAutoFonts() {
    requestAnimationFrame(() => {
      // Reveal: question text box
      const rvQ = document.querySelector('.rv-question');
      if (rvQ) autoFontSize(rvQ, { minPx:13, maxPx:38, axis:'both' });

      // Reveal: bar labels — run after layout settles
      if (document.querySelectorAll('.rv-bar-label').length) {
        fitBarLabels(); // immediate attempt
        setTimeout(fitBarLabels, 100); // re-run after CSS transitions settle
        setTimeout(fitBarLabels, 400); // re-run after bar fill animation (~0.7s)
      }

      // Question stage: question text
      const qText = document.querySelector('.q-text');
      if (qText) autoFontSize(qText, { minPx:13, maxPx:36, axis:'both' });

      // Question stage: simple list answer text
      document.querySelectorAll('.ctext').forEach(el =>
        autoFontSize(el, { minPx:13, maxPx:28, axis:'both' })
      );

      // Question stage: tile captions
      document.querySelectorAll('.tile .caption').forEach(el =>
        autoFontSize(el, { minPx:11, maxPx:18, axis:'both' })
      );

      // Ended: podium names
      document.querySelectorAll('.podium-name').forEach(el =>
        autoFontSize(el, { minPx:11, maxPx:40, axis:'width' })
      );

      // Ended: leaderboard names
      document.querySelectorAll('.ended-lb-name').forEach(el =>
        autoFontSize(el, { minPx:10, maxPx:13, axis:'width' })
      );
    });
  }

  function escapeHtml(s){
    return (s == null ? '' : String(s))
      .replace(/&/g,'&amp;').replace(/</g,'&lt;')
      .replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;');
  }
  function playersGrid(players){
  if(!players || !players.length) return '<div class="text-muted">No one joined yet.</div>';

  const MAX_SHOW = 200; // ✅ show last 200 only
  const list = players.slice(-MAX_SHOW);

  return `
    <div class="row g-2">
      ${list.map(p=>`
        <div class="col-6 col-md-3 col-lg-2">
          <div class="name-chip text-truncate" title="${escapeHtml(p.name)}">${escapeHtml(p.name)}</div>
        </div>`).join('')}
    </div>`;
}
  // function leaderboardTable(lb){
  //   if(!lb || !lb.length) return '<div class="text-muted">No scores yet.</div>';
  //   return `
  //     <div class="table-responsive">
  //       <table class="table table-sm align-middle">
  //         <thead class="table-light">
  //           <tr><th style="width:60px">#</th><th>Name</th></tr>
  //         </thead>
  //         <tbody>
  //           ${lb.slice(0,10).map((p,i)=>`
  //             <tr><td class="fw-bold">${i+1}</td><td>${escapeHtml(p.name)}</td></tr>`).join('')}
  //         </tbody>
  //       </table>
  //     </div>`;
  // }

  function leaderboardCards(lb){
    const rows = Array.isArray(lb) ? lb : [];
    const total = rows.length;
    const shown = total;

    if(!rows.length){
      return `
        <div class="lb-shell">
          <div class="lb-top">
            <div>
              <div class="lb-title">Live leaderboard</div>
              <div class="small fw-semibold" style="opacity:.75;">Waiting for scores…</div>
            </div>
            <div class="lb-count">
              <div class="num">0</div>
              <div class="txt">Players</div>
            </div>
          </div>
        </div>
      `;
    }

    return `
      <div class="lb-shell">
        <div class="lb-top">
          <div>
            <div class="lb-title">Live leaderboard</div>
            <div class="small fw-semibold" style="opacity:.75;">Top ${shown} of ${total}</div>
          </div>
          <div class="lb-count">
            <div class="num">${shown}</div>
            <div class="txt">Shown</div>
          </div>
        </div>

        <div class="lb-list">
          ${rows.map((p,i)=>{
            const rank = i+1;
            const name = (p?.name ?? '').toString();
            const score = (p?.score ?? '');
            const correct = (p?.correct ?? null);

            return `
              <div class="lb-row">
                <div class="lb-rank ${rank===1?'is-1':rank===2?'is-2':rank===3?'is-3':''}">${rank}</div>
                <div class="lb-main">
                  <div class="lb-name" title="${escapeHtml(name)}">${escapeHtml(name || '—')}</div>
                  <div class="lb-sub">${correct!==null ? `✅ ${escapeHtml(correct)} correct` : `Live score`}</div>
                </div>
                <div class="lb-score">${escapeHtml(score)}</div>
              </div>
            `;
          }).join('')}
        </div>
      </div>
    `;
  }

  function renderTiles(question, reveal){
    const palette = [
      {cls:'t-red',   shape:'triangle'},
      {cls:'t-blue',  shape:'diamond'},
      {cls:'t-gold',  shape:'circle'},
      {cls:'t-green', shape:'square'}
    ];
    const opts = Array.isArray(question?.options) ? question.options.slice(0,4) : [];
    const correctId = reveal
      ? (question.correct_option_id || (question.correct && question.correct.id) || null)
      : null;
    return `
      <div class="tiles">
        ${opts.map((o,i)=>{
          const p = palette[i%4];
          const isCorrect = reveal && String(o.id) === String(correctId);
          return `
            <div class="tile ${p.cls} ${reveal ? (isCorrect?'correct':'dim') : ''}">
              <div class="shape ${p.shape}"></div>
              <div class="caption">${escapeHtml(o.option_text || '')}</div>
            </div>`;
        }).join('')}
      </div>`;
  }

  function renderAnswers(question, reveal){
    // follow admin style
    if (displayStyle === 'simple') return renderSimpleAnswers(question, reveal);
    return renderTiles(question, reveal);
  }

  function renderSimpleAnswers(question, reveal){
    const opts = Array.isArray(question?.options) ? question.options.slice(0,4) : [];
    const letters = ['A','B','C','D'];

    const correctId = reveal
      ? (question.correct_option_id || (question.correct && question.correct.id) || null)
      : null;

    return `
      <div class="simple-list">
        ${opts.map((o,i)=>{
          const isCorrect = reveal && String(o.id) === String(correctId);
          return `
            <div class="choice" style="${reveal ? (isCorrect ? 'outline:6px solid #22c55e;' : 'opacity:.55;') : ''}">
              <div class="letter">${letters[i] || ''}</div>
              <div class="ctext">${escapeHtml(o.option_text || '')}</div>
            </div>
          `;
        }).join('')}
      </div>
    `;
  }


  /* ---------- Lobby countdown (local) ---------- */
  let lobbyTick = null;
  let lobbyLeft = null;

  function stopLobbyTimer(){
    if(lobbyTick){ clearInterval(lobbyTick); lobbyTick = null; }
  }
  function fmtMMSS(sec){
    const s = Math.max(0, Math.floor(sec));
    const m = Math.floor(s / 60).toString().padStart(2,'0');
    const r = (s % 60).toString().padStart(2,'0');
    return `${m}:${r}`;
  }

  function renderLobby(players, joinLeft, playersTotal){
    lobbyLeft = Number.isFinite(joinLeft) ? Math.max(0, parseInt(joinLeft,10)) : null;

    const playersCount = Number.isFinite(playersTotal) ? playersTotal : (players?.length ?? 0);
    const closed = lobbyLeft !== null && lobbyLeft <= 0;

    // ✅ Join URL + QR
    const joinUrl = `${location.origin}${location.pathname.replace('display.php','join.php')}?pin=${encodeURIComponent(String(pin))}`;
    const qrUrl   = `https://api.qrserver.com/v1/create-qr-code/?size=520x520&margin=10&data=${encodeURIComponent(joinUrl)}`;

    const timerHtml = closed
      ? `<span class="lobby-timer-pill"><span class="ticon">⛔</span> Joining Closed</span>`
      : lobbyLeft === null
        ? `<span class="lobby-timer-pill"><span class="ticon">🟢</span> Open to join</span>`
        : `<span class="lobby-timer-pill"><span class="ticon">⏳</span> Closes in <span class="lobby-timer-clock" id="joinClock">${fmtMMSS(lobbyLeft)}</span></span>`;

    const playersHtml = playersCount === 0
      ? `<div class="lobby-empty">
           <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" opacity=".4"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
           Waiting for players…
         </div>`
      : `<div style="display:flex;flex-wrap:wrap;gap:8px;align-content:flex-start">
           ${players.slice(-200).map(p=>`<div class="name-chip" title="${escapeHtml(p.name)}">${escapeHtml(p.name)}</div>`).join('')}
         </div>`;

    el.innerHTML = `
      <section class="lobby-shell">

        <div class="lobby-hero">

          <!-- Left: QR panel -->
          <div class="lobby-qr-panel">
            <div class="lobby-qr-label">Scan to Join</div>
            <div class="lobby-qr-frame">
              <a href="${joinUrl}" target="_blank" rel="noopener" title="Open join link">
                <img src="${qrUrl}" alt="Join QR Code">
              </a>
            </div>
            <div class="lobby-qr-hint">or use the PIN →</div>
          </div>

          <!-- Right: info panel -->
          <div class="lobby-info-panel">

            <div>
              <div class="lobby-join-label">Game PIN</div>
              <div class="lobby-pin-display">
                <div class="lobby-pin-number" id="pinText">${escapeHtml(String(pin))}</div>
                <button class="lobby-copy-btn" id="copyPinBtn" title="Copy PIN" aria-label="Copy PIN">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm4 4H8c-1.1 0-2 .9-2 2v16c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 18H8V7h12v16z"/>
                  </svg>
                </button>
                <button class="lobby-copy-btn" id="copyLinkBtn" title="Copy Join Link" aria-label="Copy Link">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M3.9 12c0-1.7 1.4-3.1 3.1-3.1h4v-2H7c-2.8 0-5.1 2.3-5.1 5.1S4.2 17.1 7 17.1h4v-2H7c-1.7 0-3.1-1.4-3.1-3.1zm5.1 1h6v-2H9v2zm8-6.1h-4v2h4c1.7 0 3.1 1.4 3.1 3.1S18.7 15.1 17 15.1h-4v2h4c2.8 0 5.1-2.3 5.1-5.1S19.8 6.9 17 6.9z"/>
                  </svg>
                </button>
              </div>
            </div>

            <div class="lobby-timer-row">
              ${timerHtml}
            </div>

            <div class="lobby-player-count">
              <div class="lpc-num">${playersCount}</div>
              <div class="lpc-text">
                <div class="lpc-label">Players Joined</div>
                <div class="lpc-sub">${playersCount === 1 ? '1 player ready' : playersCount + ' players ready'}</div>
              </div>
            </div>

            <div class="lobby-url-hint">${escapeHtml(joinUrl)}</div>

          </div>
        </div>

        <!-- Players grid -->
        <div class="players-area">
          ${playersHtml}
        </div>

      </section>
    `;
    _isLobby = true;   // ✅ disable scale so players-area can scroll
    document.getElementById('stateArea')?.classList.add('lobby-scroll');
    fitToScreen();
    setTimeout(fitToScreen, 50);

    // Copy PIN
    document.getElementById('copyPinBtn')?.addEventListener('click', async () => {
      try{ await navigator.clipboard.writeText(String(pin)); }catch(e){}
    });

    // Copy Join Link
    document.getElementById('copyLinkBtn')?.addEventListener('click', async () => {
      try{ await navigator.clipboard.writeText(joinUrl); }catch(e){}
    });

    stopLobbyTimer();
    if (lobbyLeft !== null && lobbyLeft > 0) {
      lobbyTick = setInterval(() => {
        lobbyLeft = Math.max(0, lobbyLeft - 1);
        const clk = document.getElementById('joinClock');
        if (clk) clk.textContent = fmtMMSS(lobbyLeft);
        if (lobbyLeft === 0) stopLobbyTimer();
      }, 1000);
    }
  }


  /* =========================================================
     PRE-QUESTION COUNTDOWN (3..2..1 then show question)
  ========================================================= */
  let preCountdownActive = false;
  let preCountdownUntil  = 0;
  let preCountdownTimer  = null;
  let preCountdownKey    = null;
  let lastRenderedQuestionId = null;

  // store the latest payload while counting down
  let pendingQuestionPayload = null;

  function stopPreCountdown(){
    preCountdownActive = false;
    preCountdownUntil = 0;
    pendingQuestionPayload = null;
    if (preCountdownTimer){
      clearInterval(preCountdownTimer);
      preCountdownTimer = null;
    }
    document.getElementById('preCountdownOverlay')?.remove();
  }

  function renderPreCountdown(secondsLeft){
    const n = Math.max(0, Math.ceil(secondsLeft));
    const show = (n <= 0) ? 'GO!' : String(n);

    let overlay = document.getElementById('preCountdownOverlay');
    if (!overlay) {
      overlay = document.createElement('div');
      overlay.id = 'preCountdownOverlay';
      overlay.style.cssText = 'position:fixed;inset:0;display:flex;align-items:center;justify-content:center;z-index:9999;background:rgba(2,6,23,.60);backdrop-filter:blur(12px);';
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
    if (numEl) numEl.textContent = show;
  }

  function startPreCountdown(untilMs, payloadForAfter){
    if (preCountdownTimer) { clearInterval(preCountdownTimer); preCountdownTimer = null; }

    preCountdownActive = true;
    preCountdownUntil  = (untilMs && untilMs > Date.now()) ? untilMs : (Date.now() + 1000);
    pendingQuestionPayload = payloadForAfter || pendingQuestionPayload;

    function tick() {
      const left = (preCountdownUntil - Date.now()) / 1000;
      if (left <= 0) {
        clearInterval(preCountdownTimer);
        preCountdownTimer = null;
        preCountdownActive = false;
        renderPreCountdown(0); // show GO!
        setTimeout(() => {
          document.getElementById('preCountdownOverlay')?.remove();
          // If we have a pending question payload, render it
          // Force state to 'question' so renderQuestionFromPayload works correctly
          if (pendingQuestionPayload) {
            const p = pendingQuestionPayload;
            pendingQuestionPayload = null;
            p.state = 'question';
            if (!p.seconds_left && p.question && p.question.time_limit_sec) {
              p.seconds_left = p.question.time_limit_sec;
            }
            renderQuestionFromPayload(p);
          }
          // else next poll will arrive with state=question and render it
        }, 600);
        return;
      }
      renderPreCountdown(left);
    }

    tick(); // show immediately
    preCountdownTimer = setInterval(tick, 100);
  }

  function renderQuestionFromPayload(j){
    const q = j.question;
    const players = j.players || [];
    const secs = j.seconds_left;
    const lb = j.leaderboard || [];

    if (q && q.id) lastRenderedQuestionId = String(q.id);

    handleSounds('question', (q && q.id) ? q.id : (j.current_question_id || null), secs);

    // detect style (you can set from server later; fallback = tiles)
    const style = String(j.player_style || 'tiles').toLowerCase(); // "tiles" or "simple"
    const useTiles = (style !== 'simple');

    // simple list renderer (A/B/C/D)
    const opts = Array.isArray(q?.options) ? q.options.slice(0,4) : [];
    const letters = ['A','B','C','D'];

    const simpleAnswers = `
      <div class="simple-list">
        ${opts.map((o,i)=>`
          <div class="choice">
            <div class="letter">${letters[i] || ''}</div>
            <div class="ctext">${escapeHtml(o.option_text || '')}</div>
          </div>
        `).join('')}
      </div>
    `;

    el.innerHTML = `
      <div class="q-root">

        <!-- TOP ROW: question left, timer right -->
        <div class="q-top-row">
          <div class="q-box-top">
            <div class="q-text">${escapeHtml(q?.question_text||'')}</div>
          </div>
          <div class="q-timer-col">
            <div class="q-timer-label">Time left</div>
            <div class="big-timer" style="font-size:clamp(36px,5vw,72px);font-weight:950;">${Number.isFinite(secs) ? secs : ''}</div>
          </div>
        </div>

        <!-- MAIN STAGE: answers left, leaderboard right -->
        <div class="q-stage">
          <!-- LEFT: answers only -->
          <div class="q-left">
            <div class="answers-wrap">
              ${useTiles ? renderTiles(q, false) : simpleAnswers}
            </div>
          </div>

          <!-- RIGHT: leaderboard -->
          <div class="q-right">
            <div style="font-size:clamp(13px,1.4vw,18px);font-weight:800;opacity:.8;">Live Leaderboard</div>
            ${leaderboardCards(lb)}
          </div>
        </div>

      </div>
    `;
    fitToScreen();
    applyAutoFonts();
  }


  /* =========================================================
     DISPLAY SOUND ENGINE (kept) + ✅ ended loop
  ========================================================= */
  const soundHint = document.getElementById('soundHint');

  let soundEnabled  = true;
  let soundVolume   = 0.6;
  let lobbyUrl      = '/assets/sounds/lobby.mp3';
  let audioUnlocked = false;

  const SND = {
    lobby:    new Audio(lobbyUrl),
    tick:     new Audio('/assets/sounds/ticking.mp3'),
    qend:     new Audio('/assets/sounds/question_end.mp3'),
    quizend:  new Audio('/assets/sounds/quiz_end.mp3'),
    winner:   new Audio('/assets/sounds/winner.mp3'),
    endedbg:  new Audio('/assets/sounds/ended_loop.mp3'),
  };

  SND.lobby.loop   = true;
  SND.tick.loop    = true;
  SND.endedbg.loop = false;

  function setAllVolumes(){
    Object.values(SND).forEach(a => { a.volume = soundVolume; });
  }
  setAllVolumes();

  function applySoundFromServer(j){
    if (typeof j.audience_sound_enabled !== 'undefined') {
      soundEnabled = (parseInt(j.audience_sound_enabled,10) === 1);
    }
    if (typeof j.audience_sound_volume !== 'undefined') {
      const v = parseFloat(j.audience_sound_volume);
      if (!Number.isNaN(v)) soundVolume = Math.max(0, Math.min(1, v));
    }
    if (typeof j.audience_lobby_url !== 'undefined' && j.audience_lobby_url) {
      lobbyUrl = String(j.audience_lobby_url);
      if (SND.lobby.src !== location.origin + lobbyUrl) {
        SND.lobby.src = lobbyUrl;
      }
    }
    setAllVolumes();

    if (!soundEnabled) {
      if (soundHint) soundHint.classList.remove('show');
      stopAllSounds();
    } else {
      if (!audioUnlocked && soundHint) soundHint.classList.add('show');
    }
  }

  async function unlockAudio(){
    if (audioUnlocked) return;
    if (!soundEnabled) return;

    audioUnlocked = true;
    if (soundHint) soundHint.classList.remove('show');

    if (String(lastState||'') === 'lobby') startLobby();
    if (String(lastState||'') === 'ended') startEndedBg();
  }

  document.addEventListener('pointerdown', unlockAudio, {passive:true});
  document.addEventListener('keydown', unlockAudio);

  function safePlay(aud){
    try{
      aud.volume = soundVolume;
      aud.play().catch(()=>{});
    }catch(e){}
  }
  function safeStop(aud){
    try{ aud.pause(); aud.currentTime = 0; }catch(e){}
  }
  function stopAllSounds(){
    safeStop(SND.lobby);
    safeStop(SND.tick);
    safeStop(SND.endedbg);
  }

  function startLobby(){
    if (!soundEnabled || !audioUnlocked) return;
    if (!SND.lobby.paused) return;
    safePlay(SND.lobby);
  }
  function stopLobby(){ safeStop(SND.lobby); }

  function startTick(){
    if (!soundEnabled || !audioUnlocked) return;
    if (!SND.tick.paused) return;
    safePlay(SND.tick);
  }
  function stopTick(){ safeStop(SND.tick); }

  function startEndedBg(){
    if (!soundEnabled || !audioUnlocked) return;
    if (!SND.endedbg.paused) return;
    safePlay(SND.endedbg);
  }
  function stopEndedBg(){ safeStop(SND.endedbg); }

  function playOnce(aud){
    if (!soundEnabled || !audioUnlocked) return;
    try{
      aud.pause(); aud.currentTime = 0;
      safePlay(aud);
    }catch(e){}
  }

  let lastState = null;
  let lastQid = null;
  let previousStateForTransition = null;


  let playedQEndForQid = null;
  let playedWinnerForSession = false;
  let playedQuizEndForSession = false;
  let playedEndedBgForSession = false;

  function handleSounds(state, qid, secsLeft){
    const s = String(state || '').toLowerCase();
    const q = qid ? String(qid) : null;

    if (!soundEnabled) { stopAllSounds(); return; }

    if (q && q !== lastQid) playedQEndForQid = null;

    if (s === 'lobby') {
      stopTick();
      stopEndedBg();
      startLobby();
    } else {
      stopLobby();
    }

    if (s === 'starting' || s === 'countdown') {
      stopTick();
      stopEndedBg();
      lastState = s;
      lastQid = q;
      return;
    }

    if (s === 'question') {
      stopEndedBg();
      if (Number.isFinite(secsLeft) && secsLeft > 0) startTick();
      else stopTick();

      if (q && Number.isFinite(secsLeft) && secsLeft <= 0 && playedQEndForQid !== q) {
        stopTick();
        playOnce(SND.qend);
        playedQEndForQid = q;
      }
    } else {
      stopTick();
    }

    if (s === 'reveal') {
      stopEndedBg();
      if (q && playedQEndForQid !== q) {
        playOnce(SND.qend);
        playedQEndForQid = q;
      }
    }

    if (s === 'ended') {
      stopLobby();
      stopTick();

      // ✅ play ended background ONCE (no restart on each poll)
      if (!playedEndedBgForSession) {
        playedEndedBgForSession = true;
        playOnce(SND.endedbg);
      }

      if (!playedWinnerForSession) {
        setTimeout(()=> playOnce(SND.winner), 300);
        playedWinnerForSession = true;
      }
      if (!playedQuizEndForSession) {
        playedQuizEndForSession = true;
      }
    }


    if (lastState === 'ended' && s !== 'ended') {
      playedWinnerForSession = false;
      playedQuizEndForSession = false;
      playedQEndForQid = null;
      playedEndedBgForSession = false; // ✅ reset
      stopEndedBg();
    }

    lastState = s;
    lastQid = q;
  }

  /* ---------- poll & render ---------- */
  async function poll(){
    try{
      const r = await fetch(
        'api/session_state.php?pin=' + encodeURIComponent(pin) + '&rev=' + encodeURIComponent(lastRev),
        { cache: 'no-store' }
      );
      const j = await r.json();
      if (j.rev) lastRev = j.rev;     // always save latest rev
      if (j.unchanged) return;        // nothing changed, skip render

      if(!j.ok){
        const msg = j.error || 'Unknown error';
        const detail = j.debug_pin ? ` (PIN:${j.debug_pin} DB:${j.debug_db_error||'none'})` : '';
        el.innerHTML = '<div class="alert alert-danger">' + msg + detail + '</div>';
        stopLobbyTimer();
        stopAllSounds();
        stopPreCountdown();
        return;
      }

      applySoundFromServer(j);

      // ✅ follow Admin Player UI style
      if (!styleKnown && typeof j.player_style === 'string' && j.player_style.length) {
        displayStyle = normalizeStyle(j.player_style);
        styleKnown = true;
      }


      const s = String(j.state || '').toLowerCase();
      const stateJustChanged = (previousStateForTransition !== s);
      previousStateForTransition = s;

      const q = j.question;
      const players = j.players || [];
      const secs = j.seconds_left;
      const lb = j.leaderboard || [];
      const joinLeft = (typeof j.join_cutoff_left === 'number') ? j.join_cutoff_left : null;

      if (preCountdownActive && (s !== 'starting' && s !== 'question')) {
        stopPreCountdown();
      }

      handleSounds(s, (q && q.id) ? q.id : (j.current_question_id || null), secs);

      if(s === 'lobby'){
        stopPreCountdown();
        const playersTotal = (typeof j.players_total === 'number') ? j.players_total : (players?.length ?? 0);
        renderLobby(players, joinLeft, playersTotal);
        return;
      }

      stopLobbyTimer();
      _isLobby = false;  // ✅ re-enable scale for non-lobby states
      document.getElementById('stateArea')?.classList.remove('lobby-scroll');

      if (s === 'starting') {
        const msLeft = (typeof j.countdown_ms_left === 'number' && j.countdown_ms_left > 0)
          ? j.countdown_ms_left
          : (j.pre_question_countdown > 0 ? j.pre_question_countdown * 1000 : 3000);
        const untilMs = Date.now() + msLeft;

        if (q) pendingQuestionPayload = j;

        // Key on question ID — stable across multiple polls of same starting state
        const qid = q ? String(q.id) : String(untilMs);
        const cdKey = 'starting:' + qid;

        // Only start if not already counting down for this question
        if (preCountdownKey !== cdKey) {
          preCountdownKey = cdKey;
          startPreCountdown(untilMs, pendingQuestionPayload || j);
        } else if (q) {
          // Already counting — just update pending payload
          pendingQuestionPayload = j;
        }
        return;
      }

      if (s === 'question' && q) {

          if (preCountdownActive) {
              pendingQuestionPayload = j;
              handleSounds('countdown', (q && q.id) ? q.id : null, secs);
              return;
          }

          renderQuestionFromPayload(j);
          return;
      }


      if(s === 'reveal' && q){
        stopPreCountdown();

        const opts      = Array.isArray(q?.options) ? q.options.slice(0,4) : [];
        const letters   = ['A','B','C','D'];
        const colors    = ['#ef4444','#3b82f6','#f59e0b','#22c55e'];
        const bgDims    = ['rgba(239,68,68,.18)','rgba(59,130,246,.18)','rgba(245,158,11,.18)','rgba(34,197,94,.18)'];
        const correctId = String(q.correct_option_id || '');
        const counts    = q.option_counts || {};
        const totalVotes = opts.reduce((s,o) => s + (counts[o.id]||0), 0);
        const maxVotes  = Math.max(1, ...opts.map(o => counts[o.id]||0));
        const noVotes   = totalVotes === 0;
        const answered  = j.stats?.answered ?? opts.reduce((s,o)=>s+(counts[o.id]||0),0);
        const correct   = j.stats?.correct  ?? 0;
        const total     = j.stats?.players_total ?? 0;

        window._doNext = async function(){
          const btn = document.getElementById('revealNextBtn');
          if(btn){ btn.disabled=true; btn.innerHTML='<span style="opacity:.7">Loading…</span>'; }
          try{
            await fetch('api/host_action.php',{
              method:'POST',
              headers:{'Content-Type':'application/x-www-form-urlencoded'},
              body: new URLSearchParams({pin, action:'next'})
            });
          }catch(e){}
        };

        el.innerHTML = `
          <div class="rv-root">

            <!-- TOP BAR -->
            <div class="rv-head">
              <div class="rv-head-left">
                <span class="rv-timesup">⏱ TIME'S UP</span>
                <div class="rv-stats">
                  <span class="rv-stat-pill">✅ ${correct} correct</span>
                  <span class="rv-stat-pill">👥 ${answered}${total?' / '+total:''} answered</span>
                </div>
              </div>
              <button id="revealNextBtn" class="rv-next-btn" onclick="window._doNext()">
                ▶&nbsp; Next Question
              </button>
            </div>

            <!-- QUESTION TEXT -->
            <div class="rv-question">
              ${escapeHtml(q.question_text||'')}
            </div>

            <!-- ANSWER BAR CHART — fills remaining height -->
            <div class="rv-bars">
              ${opts.map((o,i)=>{
                const isCorrect = String(o.id) === correctId;
                const cnt = counts[o.id] || 0;
                const pct = noVotes ? 100 : Math.max(4, Math.round((cnt / maxVotes) * 100));
                const col = colors[i];
                const bg  = bgDims[i];
                return `
                  <div class="rv-bar-col ${isCorrect?'rv-correct':'rv-wrong'}">
                    <!-- count label at top -->
                    <div class="rv-bar-count">${cnt}</div>
                    <!-- bar fills from bottom, text inside -->
                    <div class="rv-bar-track">
                      <div class="rv-bar-fill" style="height:${pct}%;background:${isCorrect?'linear-gradient(180deg,#4ade80,#16a34a)':'linear-gradient(180deg,${col}cc,${col})'}"></div>
                      <!-- answer text pinned inside bar -->
                      <div class="rv-bar-label">
                        ${escapeHtml(o.option_text||'')}${isCorrect?' <span class="rv-check">✓</span>':''}
                      </div>
                    </div>
                    <!-- letter badge only at bottom -->
                    <div class="rv-bar-foot">
                      <div class="rv-letter" style="background:${col}">${letters[i]}</div>
                    </div>
                  </div>
                `;
              }).join('')}
            </div>

          </div>
        `;
        fitToScreen();
        applyAutoFonts();
        return;
      }

      if (s === 'ended') {
        stopPreCountdown();

        const snap = Array.isArray(j.winners) ? j.winners.map(w => ({
          name: (w.player_name || '').trim(),
          score: Number(w.score) || 0,
          total_ms: Number(w.total_ms) || 0
        })) : [];

        const live = Array.isArray(j.leaderboard) ? j.leaderboard.map(p => ({
          name: (p.name || '').trim(),
          score: Number(p.score) || 0,
          total_ms: Number(p.total_ms) || 0
        })) : [];

        const map = new Map();
        const add = (x) => {
          const key = (x.name || '').toLowerCase();
          if (!key) return;
          if (!map.has(key)) map.set(key, x);
          else {
            const old = map.get(key);
            const better =
              (x.score > old.score) ||
              (x.score === old.score && x.total_ms > 0 && (old.total_ms === 0 || x.total_ms < old.total_ms));
            if (better) map.set(key, x);
          }
        };
        snap.forEach(add);
        live.forEach(add);

        const winners = Array.from(map.values()).sort((a,b) => {
          if (b.score !== a.score) return b.score - a.score;
          const at = a.total_ms || 999999999;
          const bt = b.total_ms || 999999999;
          if (at !== bt) return at - bt;
          return (a.name || '').localeCompare(b.name || '');
        });

        while (winners.length < 5) winners.push({ name:'—', score:0, total_ms:0 });
        const top5 = winners.slice(0, 5).map((w, i) => ({ ...w, rank: i + 1 }));

        const fmtMs = (ms) => (!Number.isFinite(ms) || ms <= 0)
          ? '—'
          : (ms >= 1000 ? (Math.round(ms/100)/10).toFixed(1)+' s' : ms+' ms');

        const podCard = (w, slotClass, cardClass, medal, place) => `
          <div class="podium-slot ${slotClass}">
            <div class="podium-card ${cardClass}">
              <span class="podium-medal">${medal}</span>
              <div class="podium-place">${place}</div>
              <div class="podium-name" title="${escapeHtml(w?.name||'')}">${escapeHtml(w?.name||'—')}</div>
              <div class="podium-pills">
                <span class="podium-pill">✅ ${w?.score??0} pts</span>
                <span class="podium-pill">⏱ ${fmtMs(w?.total_ms)}</span>
              </div>
            </div>
            <div class="podium-bar"></div>
          </div>
        `;

        const botCard = (w, cardClass, medal, place) => `
          <div class="bot-card ${cardClass}">
            <span class="bot-medal">${medal}</span>
            <div class="bot-info">
              <div class="bot-place">${place}</div>
              <div class="bot-name" title="${escapeHtml(w?.name||'')}">${escapeHtml(w?.name||'—')}</div>
              <div class="bot-pills">
                <span class="bot-pill">✅ ${w?.score??0} pts</span>
                <span class="bot-pill">⏱ ${fmtMs(w?.total_ms)}</span>
              </div>
            </div>
          </div>
        `;

        const allPlayers = winners; // server controls limit via leaderboard_limit

        el.innerHTML = `
          <div class="ended-wrap">

            <div class="ended-header" style="position:relative;z-index:2;">
              <span class="state-badge badge text-bg-dark" style="font-size:11px;padding:5px 12px;letter-spacing:.1em;">ENDED</span>
              <span class="ended-title">🏆 Final Results</span>
            </div>

            <div class="ended-body">

              <!-- LEFT: top 3 row + bottom 2 row -->
              <div class="podium-wrap">
                <div class="podium-stage">
                  ${podCard(top5[1], 'podium-slot-2', 'podium-card-2', '🥈', '2nd Place')}
                  ${podCard(top5[0], 'podium-slot-1', 'podium-card-1', '🥇', '1st Place')}
                  ${podCard(top5[2], 'podium-slot-3', 'podium-card-3', '🥉', '3rd Place')}
                </div>
                <div class="podium-bot">
                  ${podCard(top5[3], 'podium-slot-4', 'podium-card-4', '🎖️', '4th Place')}
                  ${podCard(top5[4], 'podium-slot-5', 'podium-card-5', '🎖️', '5th Place')}
                </div>
              </div>

              <!-- RIGHT: full leaderboard -->
              <div class="ended-lb-col">
                <div class="ended-lb-title">🏅 All Players</div>
                <div class="ended-lb-list">
                  ${allPlayers.map((p,i) => {
                    const rank = i+1;
                    const rc = rank===1?'r1':rank===2?'r2':rank===3?'r3':'';
                    const ms = Number(p.total_ms||0);
                    const timeStr = ms > 0 ? (ms >= 1000 ? (Math.round(ms/100)/10).toFixed(1)+'s' : ms+'ms') : '—';
                    return `
                      <div class="ended-lb-row">
                        <div class="ended-lb-rank ${rc}">${rank}</div>
                        <div class="ended-lb-name" title="${escapeHtml(p.name||'')}">${escapeHtml(p.name||'—')}</div>
                        <div class="ended-lb-time">⏱${timeStr}</div>
                        <div class="ended-lb-score">${p.score??0}</div>
                      </div>
                    `;
                  }).join('')}
                </div>
              </div>

            </div>
          </div>
        `;
        fitToScreen();
        applyAutoFonts();
        return;
      }

      el.innerHTML = '<div class="text-muted">Waiting…</div>';
    }catch(e){
      el.innerHTML = '<div class="alert alert-danger">Network error</div>';
      stopLobbyTimer();
      stopAllSounds();
      stopPreCountdown();
    }
  }

  /* ======================================
       AUTO FIT TO SCREEN (NO SCROLL)
    ====================================== */
    let _isLobby = false; // track if lobby is active

    function fitToScreen(){
      const outer = document.getElementById('stateArea');
      const inner = document.getElementById('fitWrap');
      if(!outer || !inner) return;

      // ✅ Lobby: never scale — let players-area scroll naturally
      if (_isLobby) {
        inner.style.transform = 'scale(1)';
        inner.style.transformOrigin = 'top center';
        return;
      }

      // reset scale
      inner.style.transform = 'scale(1)';

      requestAnimationFrame(() => {
        const outerW = outer.clientWidth;
        const outerH = outer.clientHeight;

        // ✅ Temporarily clamp overflow:auto children so scrollHeight = clientHeight
        // This prevents scrollable lists (lb-list, players-area) from inflating the measurement
        const scrollables = inner.querySelectorAll('.lb-list, .players-area');
        const saved = [];
        scrollables.forEach(el => {
          saved.push([el, el.style.overflow, el.style.maxHeight]);
          el.style.overflow = 'hidden';
          el.style.maxHeight = el.clientHeight + 'px';
        });

        const innerW = inner.scrollWidth;
        const innerH = inner.scrollHeight;

        // Restore
        saved.forEach(([el, ov, mh]) => {
          el.style.overflow = ov;
          el.style.maxHeight = mh;
        });

        if (!innerW || !innerH) return;

        const scale = Math.min(1, outerW / innerW, outerH / innerH);
        inner.style.transform = `scale(${scale})`;
      });
    }

    window.addEventListener('resize', () => { fitToScreen(); setTimeout(fitBarLabels, 50); });
    window.addEventListener('load', fitToScreen);

  setInterval(poll, 1200);
  poll();
  </script>
</body>
</html>