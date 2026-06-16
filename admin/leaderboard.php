<?php
// /admin/leaderboard.php
require_once __DIR__ . '/../includes/admin_auth.php';
admin_require_login();
require_once __DIR__ . '/../includes/db.php';
$pageTitle = 'Leaderboard';
include __DIR__ . '/../includes/admin_header.php';
$pin = htmlspecialchars($_GET['pin'] ?? '');
if (!$pin) {
  // No PIN — show session picker
  $sessions = [];
  $sr = $conn->query("SELECT s.id, s.pin_code, s.state, s.created_at, q.title FROM sessions s JOIN quizzes q ON q.id=s.quiz_id ORDER BY s.id DESC LIMIT 60");
  if ($sr) while ($r = $sr->fetch_assoc()) $sessions[] = $r;
  echo '<div style="max-width:600px">';
  echo '<h2 style="font-size:20px;font-weight:900;margin-bottom:16px">📊 Leaderboard — Select a Session</h2>';
  if (empty($sessions)) {
    echo '<div class="alert alert-info">No sessions found.</div>';
  } else {
    echo '<div style="display:flex;flex-direction:column;gap:8px">';
    foreach ($sessions as $s) {
      $badge = $s['state'] === 'ended' ? '#22c55e' : ($s['state'] === 'lobby' ? '#6366f1' : '#f59e0b');
      echo '<a href="/admin/leaderboard.php?pin='.htmlspecialchars($s['pin_code']).'" style="display:flex;align-items:center;gap:12px;padding:14px 16px;background:#fff;border:1.5px solid #e8ecf1;border-radius:14px;text-decoration:none;color:#0f172a;font-weight:600;transition:border-color .12s" onmouseover="this.style.borderColor=\'#6366f1\'" onmouseout="this.style.borderColor=\'#e8ecf1\'">';
      echo '<span style="font-size:13px;font-weight:800;background:'.$badge.';color:#fff;padding:3px 10px;border-radius:999px">'.htmlspecialchars(strtoupper($s['state'])).'</span>';
      echo '<span style="flex:1">'.htmlspecialchars($s['title']).'</span>';
      echo '<span style="font-family:monospace;font-size:13px;color:#6366f1;font-weight:800">PIN '.htmlspecialchars($s['pin_code']).'</span>';
      echo '</a>';
    }
    echo '</div>';
  }
  echo '</div>';
  include __DIR__ . '/../includes/admin_footer.php'; exit;
}
$adminNames = [];
$res = $conn->query("SELECT username FROM admin_users WHERE COALESCE(is_active,1)=1");
if ($res) {
  while ($row = $res->fetch_assoc()) {
    $adminNames[] = mb_strtolower(trim((string)$row['username']));
  }
}
?>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,600;9..40,700;9..40,800;9..40,900&family=DM+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
body{background:#f1f5f9!important;font-family:'DM Sans',system-ui,sans-serif!important}

.lb-wrap{max-width:640px;margin:0 auto;padding-bottom:40px}

/* Header */
.lb-header{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:20px;flex-wrap:wrap}
.lb-header-left h1{font-size:22px;font-weight:900;margin:0 0 3px;color:#0f172a;letter-spacing:-.3px}
.lb-header-left p{font-size:13px;color:#94a3b8;margin:0;font-weight:500}
.lb-actions{display:flex;gap:8px;flex-shrink:0}
.lb-btn{display:inline-flex;align-items:center;gap:6px;padding:9px 15px;border-radius:10px;font-size:13px;font-weight:700;text-decoration:none;transition:all .15s;border:1.5px solid transparent;font-family:'DM Sans',sans-serif;white-space:nowrap}
.lb-btn-display{background:#6366f1;color:#fff;border-color:#6366f1}
.lb-btn-display:hover{background:#4f46e5;color:#fff}
.lb-btn-host{background:#fff;color:#374151;border-color:#e2e8f0}
.lb-btn-host:hover{border-color:#6366f1;color:#6366f1}

/* PIN strip */
.pin-strip{display:flex;align-items:center;gap:10px;margin-bottom:18px}
.pin-badge{display:inline-flex;align-items:center;gap:7px;background:#0f172a;color:#fff;padding:7px 14px;border-radius:10px;font-family:'DM Mono',monospace;font-size:13px;font-weight:600;letter-spacing:.12em}
.pin-dot{width:7px;height:7px;border-radius:50%;background:#22c55e;flex-shrink:0;animation:blink 1.2s ease-in-out infinite}
@keyframes blink{0%,100%{opacity:1}50%{opacity:.25}}
.lb-live-label{font-size:12px;font-weight:700;color:#22c55e;letter-spacing:.08em;text-transform:uppercase}

/* Main card */
.lb-card{background:#fff;border:1px solid #e8ecf1;border-radius:20px;overflow:hidden;box-shadow:0 4px 24px rgba(15,23,42,.08)}

.lb-card-head{
  background:linear-gradient(135deg,#4f46e5 0%,#7c3aed 100%);
  padding:18px 24px;
  display:flex;align-items:center;justify-content:space-between;
}
.lb-card-head-title{font-size:15px;font-weight:800;color:#fff;letter-spacing:.02em}
.lb-live-pill{display:inline-flex;align-items:center;gap:5px;background:rgba(255,255,255,.18);padding:5px 11px;border-radius:999px;font-size:11px;font-weight:800;color:#fff;letter-spacing:.06em}

/* Rows */
.lb-list{padding:8px}
.lb-row{
  display:flex;align-items:center;gap:12px;
  padding:10px 14px;border-radius:13px;
  transition:background .1s;
  position:relative;
  margin-bottom:3px;
}
.lb-row:last-child{margin-bottom:0}
.lb-row:hover{background:#f8fafc}
.lb-row.top-1{background:linear-gradient(135deg,#fefce8,#fef9c3);border:1px solid #fde68a}
.lb-row.top-2{background:linear-gradient(135deg,#f9fafb,#f3f4f6);border:1px solid #e5e7eb}
.lb-row.top-3{background:linear-gradient(135deg,#fff7ed,#ffedd5);border:1px solid #fed7aa}

.lb-rank{
  width:36px;height:36px;border-radius:10px;
  display:grid;place-items:center;
  font-weight:900;font-size:12.5px;
  font-family:'DM Mono',monospace;
  flex:0 0 auto;background:#f1f5f9;color:#64748b;
}
.lb-rank.r1{background:linear-gradient(135deg,#facc15,#f59e0b);color:#111;font-size:20px}
.lb-rank.r2{background:linear-gradient(135deg,#e5e7eb,#9ca3af);color:#111;font-size:20px}
.lb-rank.r3{background:linear-gradient(135deg,#fb923c,#f97316);color:#fff;font-size:20px}

.lb-avatar{
  width:38px;height:38px;border-radius:11px;
  display:grid;place-items:center;
  font-size:15px;font-weight:900;color:#fff;
  flex:0 0 auto;
}
.lb-name{flex:1;font-size:14px;font-weight:700;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.lb-score{font-size:16px;font-weight:900;color:#4f46e5;font-family:'DM Mono',monospace;flex:0 0 auto}

/* Footer */
.lb-foot{
  padding:12px 24px;
  background:#f8fafc;border-top:1px solid #f1f5f9;
  display:flex;align-items:center;justify-content:space-between;
}
.lb-foot-count{font-size:12px;color:#94a3b8;font-weight:700}
.lb-foot-time{font-size:11px;color:#cbd5e1;font-weight:500;font-family:'DM Mono',monospace}

/* Empty / error states */
.lb-empty{padding:52px 24px;text-align:center}
.lb-empty-icon{font-size:36px;display:block;margin-bottom:10px}
.lb-empty strong{display:block;font-size:14px;color:#475569;margin-bottom:4px}
.lb-empty p{font-size:13px;color:#94a3b8;margin:0}
.lb-error{padding:16px 24px;background:#fef2f2;color:#991b1b;font-size:13.5px;font-weight:600;border-top:1px solid #fee2e2;display:flex;align-items:center;gap:8px}
</style>

<div class="lb-wrap">
  <div class="lb-header">
    <div class="lb-header-left">
      <h1>📊 Leaderboard</h1>
      <p>Live rankings · auto-updates every second</p>
    </div>
    <div class="lb-actions">
      <a class="lb-btn lb-btn-display" target="_blank" href="../display.php?pin=<?= $pin ?>">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
        Display
      </a>
      <a class="lb-btn lb-btn-host" target="_blank" href="../host.php?pin=<?= $pin ?>">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14"/><path d="M4.93 4.93a10 10 0 0 0 0 14.14"/></svg>
        Host
      </a>
    </div>
  </div>

  <div class="pin-strip">
    <div class="pin-badge"><span class="pin-dot"></span>PIN <?= $pin ?></div>
    <span class="lb-live-label">● Live</span>
  </div>

  <div class="lb-card">
    <div class="lb-card-head">
      <span class="lb-card-head-title">🏆 Rankings</span>
      <span class="lb-live-pill"><span class="pin-dot"></span> LIVE</span>
    </div>
    <div id="lb-body"></div>
    <div class="lb-foot">
      <span class="lb-foot-count" id="lb-count">— players</span>
      <span class="lb-foot-time" id="lb-time">–</span>
    </div>
  </div>
</div>

<script>
const pin = '<?= $pin ?>';
const body = document.getElementById('lb-body');
const countEl = document.getElementById('lb-count');
const timeEl = document.getElementById('lb-time');
const ADMIN_SET = new Set(<?= json_encode(array_values($adminNames)) ?>);

const GRAD = [
  ['#6366f1','#a78bfa'],['#0ea5e9','#38bdf8'],['#ec4899','#f9a8d4'],
  ['#10b981','#6ee7b7'],['#f59e0b','#fcd34d'],['#8b5cf6','#c4b5fd'],
  ['#ef4444','#fca5a5'],['#14b8a6','#5eead4'],['#f97316','#fdba74'],
];

function avatarStyle(name) {
  const idx = [...(name||'')].reduce((a,c) => a + c.charCodeAt(0), 0) % GRAD.length;
  return `background:linear-gradient(135deg,${GRAD[idx][0]},${GRAD[idx][1]})`;
}

function esc(s) {
  return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function excludeAdmins(list) {
  return (list||[]).filter(p => !ADMIN_SET.has(String(p.name||'').toLowerCase()));
}

const MEDALS = ['🥇','🥈','🥉'];
const ROW_CLS = ['top-1','top-2','top-3'];
const RANK_CLS = ['r1','r2','r3'];

function render(lb) {
  if (!lb.length) return `
    <div class="lb-empty">
      <span class="lb-empty-icon">👥</span>
      <strong>No players yet</strong>
      <p>Waiting for players to join and answer questions…</p>
    </div>`;

  return `<div class="lb-list">${lb.map((p,i) => {
    const rank = i+1;
    const initial = (p.name||'?')[0].toUpperCase();
    return `
      <div class="lb-row ${ROW_CLS[i]||''}">
        <div class="lb-rank ${RANK_CLS[i]||''}">${rank<=3 ? MEDALS[i] : rank}</div>
        <div class="lb-avatar" style="${avatarStyle(p.name)}">${esc(initial)}</div>
        <div class="lb-name" title="${esc(p.name)}">${esc(p.name)}</div>
        <div class="lb-score">${p.score}</div>
      </div>`;
  }).join('')}</div>`;
}

let lastRev = '';

async function poll() {
  try {
    const r = await fetch('../api/session_state.php?pin='+encodeURIComponent(pin), {cache:'no-store'});
    const j = await r.json();
    if (!j.ok) {
      body.innerHTML = `<div class="lb-error">❌ Session not found or has ended.</div>`;
      return;
    }
    const lb = excludeAdmins(j.leaderboard||[]);
    if (j.rev !== lastRev) {
      body.innerHTML = render(lb);
      lastRev = j.rev;
    }
    countEl.textContent = (j.players_total ?? lb.length) + ' players';
    timeEl.textContent = new Date().toLocaleTimeString('en-GB');
  } catch(e) {
    body.innerHTML = `<div class="lb-error">⚠️ Network error — retrying…</div>`;
  }
}

setInterval(poll, 1000);
poll();
</script>
<?php include __DIR__ . '/../includes/admin_footer.php'; ?>