<?php
// /session_landing.php — pretty join page (handles: NOT FOUND • ENDED • JOIN)
require_once __DIR__ . '/includes/db.php';

$pin = trim((string)($_GET['pin'] ?? ''));
if ($pin === '') { http_response_code(400); echo 'Missing PIN'; exit; }

$S = $conn->prepare("
  SELECT s.id, s.state, q.title
  FROM sessions s
  JOIN quizzes q ON q.id = s.quiz_id
  WHERE s.pin_code = ?
  LIMIT 1
");
$S->bind_param('s', $pin);
$S->execute();
$row = $S->get_result()->fetch_assoc();
$S->close();

/* ---------- SESSION NOT FOUND (nicely styled) ---------- */
if (!$row){
  http_response_code(404);
  ?>
  <!doctype html>
  <html lang="en">
  <head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <meta name="robots" content="noindex, nofollow">
    <title>Session not found</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
      :root{
        --card-w: 720px;
        --ink:#0f172a; --muted:#6b7280; --glass:rgba(255,255,255,.78);
      }
      html,body{height:100%;margin:0}
      body{
        display:grid;place-items:center;min-height:100vh;
        background:
          /* dark overlay for readability */
          linear-gradient(
            rgba(10,15,31,0.15),
            rgba(10,15,31,0.15)
          ),
          url('/assets/images/bg_quiz4.jpg') center / cover no-repeat;
      }
      .card-soft{ width:min(var(--card-w),92vw); background: rgba(255,255,255,.28)!important;
        border:1px solid rgba(15,23,42,.08); border-radius:22px;
        box-shadow:0 20px 45px rgba(2,6,23,.12), inset 0 1px 0 rgba(255,255,255,.35);
        backdrop-filter:blur(10px); overflow:hidden;
      }
      .hero{ padding:18px 22px 10px; text-align:center;
        background: linear-gradient(135deg, rgba(14,165,233,.08), rgba(99,102,241,.08));
        border-bottom: 1px solid rgba(2,6,23,.06);
      }
      .logo{height:48px;width:auto;opacity:.95}
      .title{font-weight:800;color:var(--ink); margin:10px 0 2px}
      .sub{color:var(--muted)}
      .card-body{padding:26px}
      .oops{font-size:clamp(22px,2.4vw,28px);font-weight:900;color:var(--ink)}
      .hint{color:var(--muted)}
      .chip{
        display:inline-flex;align-items:center;gap:8px;border-radius:12px;padding:.45rem .7rem;
        background:#fff;border:1px solid rgba(15,23,42,.08);font-weight:800;color:#0f172a;
        box-shadow:0 10px 20px rgba(2,6,23,.06);
      }
      .actions{display:flex;gap:10px;justify-content:center;margin-top:18px}
      .btn-soft{border-radius:12px;padding:.65rem 1rem;font-weight:700;border:1px solid rgba(15,23,42,.12);background:#fff}
      .btn-brand{color:#fff;background:linear-gradient(180deg,#38bdf8,#0ea5e9);border:none;box-shadow:0 10px 20px rgba(14,165,233,.28)}
      .panel{background:rgba(255,255,255,.55);border:1px solid rgba(15,23,42,.08);border-radius:14px;padding:14px 16px;margin-top:14px}
      code.pin{font-weight:900;letter-spacing:.2em}
    </style>
  </head>
  <body>
    <div class="card-soft">
      <div class="hero">
        <img class="logo" src="/assets/images/htblack.png" alt="HEAT Academy">
        <div class="title">Session not found</div>
        <div class="sub">The PIN you entered doesn’t match any active session.</div>
      </div>
      <div class="card-body text-center">
        <div class="oops mb-2">We couldn’t find PIN: <code class="pin"><?= htmlspecialchars($pin) ?></code></div>
        <div class="hint">The host may have ended the game, or you might have a typo in the PIN.</div>

        <div class="panel text-start mx-auto" style="max-width:520px;">
          <div class="fw-semibold mb-2">Try this:</div>
          <ul class="m-0 ps-3">
            <li>Double-check the PIN shared by your host.</li>
            <li>Ask the host to re-open or create a new session.</li>
            <li>Or go back and choose another session.</li>
          </ul>
        </div>

        <div class="actions">
          <a class="btn btn-soft" href="/">Back to Home</a>
          <a class="btn btn-brand" href="/index.php">See Available Sessions</a>
        </div>
      </div>
    </div>
  </body>
  </html>
  <?php
  exit;
}

$title = (string)$row['title'];
$state = strtolower((string)$row['state']);

/* ---------- ENDED (your styled summary) ---------- */
if ($state === 'ended') {
  // Load saved winners (top 3)
  $winners = [];
  $sidStmt = $conn->prepare("SELECT id FROM sessions WHERE pin_code=? LIMIT 1");
  $sidStmt->bind_param('s', $pin);
  $sidStmt->execute();
  $sidRow = $sidStmt->get_result()->fetch_assoc();
  $sidStmt->close();

  if ($sidRow) {
    $sid = (int)$sidRow['id'];
    $W = $conn->prepare("SELECT `rank`, player_name, score, total_ms
                         FROM session_winners
                         WHERE session_id=? ORDER BY `rank` ASC LIMIT 3");
    $W->bind_param('i', $sid);
    $W->execute();
    $wr = $W->get_result();
    while ($x = $wr->fetch_assoc()) $winners[] = $x;
    $W->close();
  }

  http_response_code(410);
  ?>
  <!doctype html>
  <html lang="en">
  <head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <meta name="robots" content="noindex, nofollow">
    <title>Session Ended</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
      :root{ --card-w:640px; --ink:#0f172a; --muted:#6b7280; --glass:rgba(255,255,255,.78) }
      html,body{height:100%;margin:0}
      body{
        display:grid;place-items:center;min-height:100vh;
        background:
          /* dark overlay for readability */
          linear-gradient(
            rgba(10,15,31,0.15),
            rgba(10,15,31,0.15)
          ),
          url('/assets/images/bg_quiz4.jpg') center / cover no-repeat;
      }
      .card-soft{ width:min(var(--card-w),92vw); background: rgba(255,255,255,.28)!important;
        border:1px solid rgba(15,23,42,.08); border-radius:22px;
        box-shadow:0 20px 45px rgba(2,6,23,.12), inset 0 1px 0 rgba(255,255,255,.35);
        backdrop-filter:blur(10px); overflow:hidden;
      }
      .card-head{ padding:18px 22px; background:linear-gradient(135deg,rgba(14,165,233,.08),rgba(99,102,241,.08));
        border-bottom:1px solid rgba(2,6,23,.06) }
      .logo{height:40px;width:auto;opacity:.9}
      .title{font-weight:700;color:var(--ink);margin:6px 0 0}
      .badge-state{ font-weight:800; letter-spacing:.06em; padding:.35rem .6rem; border-radius:999px }
      .card-body{padding:28px 26px}
      .ended{font-size:clamp(18px,2.2vw,22px);font-weight:800;color:var(--ink)}
      .muted{color:var(--muted)}
      .winners{ margin:16px auto 0; max-width:520px; border:1px dashed rgba(2,6,23,.08);
        border-radius:14px; padding:10px 4px; background:rgba(255,255,255,.45) }
      .winner-row{ display:flex; align-items:center; justify-content:space-between; gap:14px; padding:10px 14px; border-radius:12px }
      .winner-row + .winner-row{ margin-top:6px }
      .rankpill{ min-width:38px; height:38px; display:grid; place-items:center; border-radius:12px; font-weight:900; color:#111827; background:#fff; box-shadow:0 6px 18px rgba(2,6,23,.08)}
      .rank-1 .rankpill{background:#fffbe8} .rank-2 .rankpill{background:#f4f7ff} .rank-3 .rankpill{background:#fff0ea}
      .name{font-weight:700;color:var(--ink)} .score{font-weight:700;color:var(--ink)}
      .actions{display:flex;gap:10px;justify-content:center;margin-top:18px}
      .btn-soft{border-radius:12px;padding:.6rem 1rem;font-weight:700;border:1px solid rgba(15,23,42,.12);background:#fff}
    </style>
  </head>
  <body>
    <div class="card-soft">
      <div class="card-head d-flex align-items-center gap-3">
        <img class="logo" src="/assets/images/htblack.png" alt="HEAT Academy">
        <div class="flex-grow-1">
          <div class="title"><?= htmlspecialchars($title) ?></div>
          <div class="d-flex align-items-center gap-2 mt-1">
            <span class="badge badge-state text-bg-secondary">ENDED</span>
            <span class="muted">Thanks for playing!</span>
          </div>
        </div>
      </div>
      <div class="card-body">
        <div class="ended text-center mb-1">This session has ended.</div>
        <div class="muted text-center mb-3">Fastest-correct tiebreak applied.</div>

        <?php if ($winners) { ?>
          <div class="text-center fw-bold mb-2">Top Winners</div>
          <div class="winners">
            <?php foreach ($winners as $w): ?>
              <div class="winner-row rank-<?= (int)$w['rank'] ?>">
                <div class="d-flex align-items-center gap-3">
                  <div class="rankpill">#<?= (int)$w['rank'] ?></div>
                  <div class="name"><?= htmlspecialchars($w['player_name']) ?></div>
                </div>
                <div class="score">Score: <?= (int)$w['score'] ?></div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php } ?>

        <div class="actions">
          <a class="btn btn-soft" href="/">Back to Home</a>
        </div>
      </div>
    </div>
  </body>
  </html>
  <?php
  exit;
}

/* ---------- NORMAL (not ended): polished join UI ---------- */
$joinUrl = '/join.php?pin=' . urlencode($pin);
$absJoin = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')
         . '://' . $_SERVER['HTTP_HOST'] . $joinUrl;

$qrSrc = 'https://api.qrserver.com/v1/create-qr-code/?size=800x800&data=' . urlencode($absJoin);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1"/>
  <title>Join – PIN <?= htmlspecialchars($pin) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root{ --card-w:860px; --ink:#0f172a; --muted:#6b7280; --glass:rgba(255,255,255,.78) }
    html,body{height:100%;margin:0}
    body{
      display:grid;place-items:center;min-height:100vh;
      background:
        /* dark overlay for readability */
        linear-gradient(
          rgba(10,15,31,0.15),
          rgba(10,15,31,0.15)
        ),
        url('/assets/images/bg_quiz4.jpg') center / cover no-repeat;
    }
    .card-soft{ width:min(var(--card-w),94vw); background: rgba(255,255,255,.28)!important; border:1px solid rgba(15,23,42,.08);
      border-radius:22px; box-shadow:0 20px 45px rgba(2,6,23,.12), inset 0 1px 0 rgba(255,255,255,.35);
      backdrop-filter:blur(10px); overflow:hidden }
    .hero{ padding:18px 22px 10px; background:linear-gradient(135deg,rgba(14,165,233,.08),rgba(99,102,241,.08));
      border-bottom:1px solid rgba(2,6,23,.06); text-align:center }
    .logo{height:48px;width:auto;max-width:240px;object-fit:contain;display:inline-block;margin-bottom:6px;opacity:.95}
    .title{font-weight:700;color:var(--ink);margin:6px 0 2px}
    .badge-state{font-weight:800;letter-spacing:.06em;padding:.35rem .6rem;border-radius:999px}
    .card-body{padding:22px 24px 26px;background: rgba(255,255,255,.28)!important;}
    .pin{font-weight:900;letter-spacing:.25em;font-size:clamp(22px,3.6vw,32px);color:var(--ink);text-align:center;margin-bottom:10px}
    .qr{width:min(360px,80vw);height:auto;border-radius:16px;border:8px solid #fff;box-shadow:0 14px 28px rgba(2,6,23,.18)}
    .cols{display:grid;grid-template-columns:380px 1fr;gap:24px;align-items:start}
    @media (max-width: 900px){ .cols{ grid-template-columns:1fr; place-items:center } .qr{ width:min(320px,86vw); border-width:6px } }
    @media (max-width: 520px){ .qr{ width:min(260px,88vw); border-width:5px } }
    .panel{background:rgba(255,255,255,.52);border:1px solid rgba(15,23,42,.06);border-radius:14px;padding:14px 16px}
    .muted{color:var(--muted)}
    .btn-join{border:none;color:#fff;font-weight:800;border-radius:12px;background:linear-gradient(180deg,#38bdf8,#0ea5e9);box-shadow:0 10px 20px rgba(14,165,233,.28);padding:.8rem 1.1rem}
    .btn-outline{border-radius:12px;padding:.8rem 1.1rem;font-weight:700;border:1px solid rgba(15,23,42,.15);background:#fff}
    .hint{font-size:.9rem;color:var(--muted)}
    .chip{display:inline-flex;align-items:center;gap:8px;border-radius:999px;padding:.3rem .6rem;background:#fff;border:1px solid rgba(15,23,42,.08);font-weight:700;color:#0f172a}
    .chip .dot{width:8px;height:8px;border-radius:50%} .chip.blue .dot{background:#3b82f6} .chip.gray .dot{background:#9ca3af} .chip.red .dot{background:#ef4444}
  </style>
</head>
<body>
  <div class="card-soft">
    <div class="hero">
      <img class="logo" src="/assets/images/htblack.png" alt="HEAT Academy">
      <div class="title"><?= htmlspecialchars($title) ?></div>
      <div class="d-inline-flex align-items-center gap-2">
        <span id="stateBadge" class="badge badge-state text-bg-info">LOBBY</span>
        <span class="text-muted">• Session #<?= (int)$row['id'] ?></span>
      </div>
    </div>

    <div class="card-body">
      <div class="d-flex justify-content-between align-items-center mb-2">
        <div class="pin">PIN: <?= htmlspecialchars($pin) ?></div>
        <div id="cutoffChip" class="chip gray">
          <span class="dot"></span>
          <span id="cutoffText">Joining open</span>
        </div>
      </div>

      <div class="cols">
        <div class="text-center">
          <img class="qr" src="<?= htmlspecialchars($qrSrc) ?>" alt="QR to join">
        </div>
        <div>
          <div class="panel mb-3">
            <div class="fw-semibold mb-2">Quick Join</div>
            <div class="d-grid d-sm-flex gap-2">
              <a id="joinBtn" class="btn btn-join" href="<?= htmlspecialchars($joinUrl) ?>">Join Now</a>
              <button id="copyBtn" class="btn btn-outline" type="button">Copy Link</button>
            </div>
            <div class="hint mt-2">or open: <span class="text-body-secondary"><?= htmlspecialchars($absJoin) ?></span></div>
          </div>

          <div class="panel">
            <div class="fw-semibold mb-2">How it works</div>
            <ol class="m-0 ps-3 muted">
              <li>Open the link or scan the QR.</li>
              <li>Enter your display name.</li>
              <li>Wait for the host to start. Answer fast for more points!</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
  (function(){
    const pin = <?= json_encode($pin) ?>;
    const badge = document.getElementById('stateBadge');
    const cutoffChip = document.getElementById('cutoffChip');
    const cutoffText = document.getElementById('cutoffText');
    const joinBtn = document.getElementById('joinBtn');

    // Copy link
    document.getElementById('copyBtn')?.addEventListener('click', async ()=>{
      try{
        await navigator.clipboard.writeText(<?= json_encode($absJoin) ?>);
        cutoffText.textContent = 'Link copied!';
        setTimeout(()=>{ cutoffText.textContent = 'Joining open'; }, 1500);
      }catch(e){}
    });

    function fmt(sec){
      sec = Math.max(0, parseInt(sec||0,10));
      const m = String(Math.floor(sec/60)).padStart(2,'0');
      const s = String(sec%60).padStart(2,'0');
      return m+':'+s;
    }

    async function tick(){
      try{
        const r = await fetch('/api/session_state.php?pin='+encodeURIComponent(pin), {cache:'no-store'});
        const j = await r.json();
        if(!j || !j.ok) return;

        if (String(j.state) === 'ended'){ location.reload(); return; }

        const st = String(j.state || '').toUpperCase();
        badge.textContent = (st==='LOBBY' ? 'LOBBY' : st==='QUESTION' ? 'IN PROGRESS' : st==='REVEAL' ? 'REVEAL' : st);
        badge.className = 'badge badge-state ' + (
          st==='LOBBY' ? 'text-bg-info' :
          st==='QUESTION' ? 'text-bg-primary' :
          st==='REVEAL' ? 'text-bg-warning' : 'text-bg-secondary'
        );

        const left = (typeof j.seconds_to_cutoff === 'number') ? j.seconds_to_cutoff : null;
        if (left === null){
          cutoffChip.className = 'chip blue';
          cutoffText.textContent = 'Joining open';
          joinBtn.removeAttribute('disabled'); joinBtn.classList.remove('disabled');
        } else if (left > 0){
          cutoffChip.className = 'chip blue';
          cutoffText.textContent = 'Join closes in ' + fmt(left);
          joinBtn.removeAttribute('disabled'); joinBtn.classList.remove('disabled');
        } else {
          cutoffChip.className = 'chip red';
          cutoffText.textContent = 'Joining closed';
          joinBtn.setAttribute('disabled','disabled'); joinBtn.classList.add('disabled');
        }
      }catch(e){}
    }

    tick();
    setInterval(tick, 1500);
  })();
  </script>
</body>
</html>
