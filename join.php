<?php
// /quiz/join.php — join quiz screen with cookies + auto-fill + lobby cutoff

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/admin_auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$pin  = trim((string)($_GET['pin'] ?? $_POST['pin'] ?? ''));
$name = trim((string)($_POST['name'] ?? ''));
$err  = '';

/* --- Read from cookies if empty --- */
if ($name === '' && !empty($_COOKIE['heatquiz_name'])) {
  $name = $_COOKIE['heatquiz_name'];
}
if ($pin === '' && !empty($_COOKIE['heatquiz_pin_last'])) {
  $pin = $_COOKIE['heatquiz_pin_last'];
}

/* --- helpers --- */
function find_session(mysqli $conn, string $pin) {
  if ($pin === '') return null;
  $S = $conn->prepare("
    SELECT id, quiz_id, state, join_cutoff_at
    FROM sessions
    WHERE pin_code = ?
    LIMIT 1
  ");
  $S->bind_param('s', $pin);
  $S->execute();
  $row = $S->get_result()->fetch_assoc();
  $S->close();
  return $row ?: null;
}
function is_admin_logged(): bool {
  return function_exists('admin_logged_in') ? admin_logged_in() : !empty($_SESSION['admin_user_id']);
}

/* --- load session (needed for cutoff notice on GET) --- */
$sess = ($pin !== '') ? find_session($conn, $pin) : null;
$session_id = $sess ? (int)$sess['id'] : 0;
$state      = $sess ? strtolower((string)$sess['state']) : '';
$cutoff_left = null; // seconds left until join closes (or null when no timer)

/* ✅ PIN LOCK RULE:
   - If user came with ?pin=xxxx -> lock it
   - If session exists for that pin -> lock it (prevents editing to another pin)
*/
$pin_locked = false;
if (isset($_GET['pin']) && trim((string)$_GET['pin']) !== '') $pin_locked = true;
if ($sess) $pin_locked = true;

if ($sess && !is_null($sess['join_cutoff_at'])) {
  $Q = $conn->prepare("
    SELECT GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), join_cutoff_at)) AS lefts
    FROM sessions WHERE id = ?
  ");
  $Q->bind_param('i', $session_id);
  $Q->execute();
  $cutoff_left = (int)($Q->get_result()->fetch_assoc()['lefts'] ?? 0);
  $Q->close();
}
$joining_closed = ($cutoff_left !== null && $cutoff_left <= 0);

/* --- POST: validate + join --- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // ✅ If pin is locked, force it from the current $pin (ignore any tampering)
  if ($pin_locked && isset($_GET['pin']) && trim((string)$_GET['pin']) !== '') {
    $pin = trim((string)$_GET['pin']);
  }

  if ($pin === '' || $name === '') {
    $err = 'Please enter the PIN and your name.';
  } else {
    $sess = find_session($conn, $pin);
    if (!$sess) {
      $err = 'Invalid session PIN.';
    } elseif (strtolower($sess['state']) === 'ended') {
      $err = 'This session has ended.';
    } else {
      // recompute cutoff on submit
      $session_id = (int)$sess['id'];
      $cutoff_left = null;
      if (!is_null($sess['join_cutoff_at'])) {
        $Q = $conn->prepare("
          SELECT GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), join_cutoff_at)) AS lefts
          FROM sessions WHERE id = ?
        ");
        $Q->bind_param('i', $session_id);
        $Q->execute();
        $cutoff_left = (int)($Q->get_result()->fetch_assoc()['lefts'] ?? 0);
        $Q->close();
      }
      if ($cutoff_left !== null && $cutoff_left <= 0) {
        $err = 'Joining is closed for this session.';
      }
    }

    if ($err === '') {
      if (empty($_SESSION['player_ids'])) $_SESSION['player_ids'] = [];
      $key = 'sess_' . $session_id;

      if (empty($_SESSION['player_ids'][$key])) {
        $name = mb_substr($name, 0, 50);
        $is_admin = is_admin_logged() ? 1 : 0;

        $I = $conn->prepare("
          INSERT IGNORE INTO players (session_id, name, joined_at, is_admin, score, total_ms)
          VALUES (?, ?, NOW(), ?, 0, 0)
        ");
        $I->bind_param('isi', $session_id, $name, $is_admin);
        if ($I->execute()) {
          if ($I->insert_id) {
            $_SESSION['player_ids'][$key] = $I->insert_id;
          } else {
            $P = $conn->prepare("SELECT id FROM players WHERE session_id=? AND name=? LIMIT 1");
            $P->bind_param('is', $session_id, $name);
            $P->execute();
            $_SESSION['player_ids'][$key] = (int)($P->get_result()->fetch_assoc()['id'] ?? 0);
            $P->close();
          }
        } else {
          $err = 'Could not join this session. Please try again.';
        }
        $I->close();
      }

      if ($err === '') {
        $expire = time() + 60 * 60 * 24 * 180; // 6 months
        setcookie('heatquiz_name', $name, $expire, '/', '', isset($_SERVER['HTTPS']), true);
        setcookie('heatquiz_pin_last', $pin, $expire, '/', '', isset($_SERVER['HTTPS']), true);

        header('Location: play.php?pin=' . urlencode($pin) . '&name=' . urlencode($name));
        exit;
      }
    }
  }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover"/>
  <title>Join Quiz</title>
  <style>
    /* ✅ Samsung-safe base sizing */
    html {
      box-sizing: border-box;
      font-size: 16px;              /* force readable base */
      -webkit-text-size-adjust: 100%;
      text-size-adjust: 100%;
    }
    *, *::before, *::after { box-sizing: inherit; }

    body{
      margin:0;
      min-height: 100vh;
      min-height: 100dvh;
      display:flex;
      align-items:center;
      justify-content:center;
      padding:
        max(16px, env(safe-area-inset-top))
        max(16px, env(safe-area-inset-right))
        max(16px, env(safe-area-inset-bottom))
        max(16px, env(safe-area-inset-left));
      background:
        linear-gradient(rgba(10,15,31,0.12), rgba(10,15,31,0.12)),
        url('/assets/images/bg_quiz4.jpg') center / cover no-repeat;
      color:#0f172a;
      overflow:auto;
      -webkit-font-smoothing: antialiased;
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
    }

    /* ✅ right-side glass panel (desktop only) */
    body::after{
      content:"";
      position: fixed;
      top: 24px;
      right: 24px;
      bottom: 24px;
      width: min(44vw, 680px);
      border-radius: 28px;
      background: rgba(255,255,255,.10);
      border: 1px solid rgba(255,255,255,.18);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      box-shadow: 0 18px 50px rgba(2,6,23,.18);
      pointer-events: none;
      z-index: 0;
    }

    .card-soft{
      position: relative;
      z-index: 1;
      width: min(520px, 96vw);      /* ✅ bigger on phones */
      border-radius: 22px;
      padding: clamp(18px, 4.5vw, 30px) clamp(16px, 4.2vw, 24px);
      text-align: center;
      background: rgba(255,255,255,.22);
      border: 1px solid rgba(255,255,255,.35);
      backdrop-filter: blur(14px);
      -webkit-backdrop-filter: blur(14px);
      box-shadow:
        0 22px 60px rgba(2,6,23,.22),
        inset 0 1px 0 rgba(255,255,255,.35);
      overflow:hidden;
    }

    .logo {
      height: auto;
      width: auto;
      max-height: clamp(38px, 8vw, 46px);  /* ✅ scales up on small screens */
      margin-bottom: 12px;
    }

    .title {
      font-weight:800;
      margin:0 0 6px;
      color:#222;
      font-size: clamp(20px, 5.5vw, 28px); /* ✅ fluid title */
      line-height: 1.15;
    }

    .subtitle {
      color:#555;
      margin:0 0 18px;
      font-size: clamp(14px, 3.9vw, 16px);
    }

    .field, .btn {
      display:block;
      width:100%;
      max-width:100%;
      margin:0 0 14px 0;
    }

    .field {
      width:100%;
      padding: clamp(12px, 3.6vw, 14px) clamp(12px, 3.6vw, 14px);
      border-radius: 12px;
      border:1px solid rgba(0,0,0,.12);
      background:#fff;
      font-size: clamp(16px, 4.2vw, 18px); /* ✅ never tiny */
      line-height: 1.2;
      min-height: 48px;                    /* ✅ good tap target */
    }

    /* ✅ Locked PIN style */
    .field.pin-locked{
      background: rgba(255,255,255,.70);
      border: 1px solid rgba(15,23,42,.18);
      font-weight: 900;
      letter-spacing: .08em;
      text-align: center;
      cursor: not-allowed;
    }

    .btn {
      padding: clamp(12px, 3.8vw, 14px);
      border-radius: 14px;
      font-weight: 900;
      font-size: clamp(16px, 4.4vw, 18px);
      color:#fff;
      background:linear-gradient(180deg,#3b82f6,#2563eb);
      border:0;
      cursor:pointer;
      box-shadow:0 10px 24px rgba(37,99,235,.35);
      transition: transform .15s ease;
      min-height: 50px; /* ✅ tap target */
    }
    .btn:active { transform: translateY(1px); }
    .btn:hover  { transform: translateY(-1px); }

    .err {
      background:rgba(239,68,68,.1);
      color:#b91c1c;
      border:1px solid rgba(239,68,68,.25);
      padding:12px;
      border-radius:12px;
      margin-bottom:14px;
      font-weight:600;
      font-size: clamp(14px, 3.8vw, 16px);
    }

    .note {
      background:rgba(37,99,235,.1);
      color:#1e3a8a;
      border:1px solid rgba(37,99,235,.25);
      padding:12px;
      border-radius:12px;
      margin-bottom:14px;
      font-weight:600;
      font-size: clamp(14px, 3.8vw, 16px);
    }

    .footer {
      margin-top: 14px;
      font-size: clamp(12px, 3.4vw, 14px);
      color:#555;
    }

    /* ✅ mobile/tablet: remove side glass */
    @media (max-width: 768px){
      body::after{ display:none; }
      .card-soft{ width: min(560px, 96vw); }
    }

    /* ✅ extra small phones (many Samsung) */
    @media (max-width: 420px){
      body { padding: 14px; }
      .card-soft { border-radius: 18px; }
      .subtitle { margin-bottom: 14px; }
      .field { border-radius: 12px; }
      .btn { border-radius: 14px; }
    }

    /* ✅ accessibility: reduce motion */
    @media (prefers-reduced-motion: reduce){
      .btn { transition: none; }
      .btn:hover, .btn:active { transform:none; }
    }
  </style>
</head>
<body>
  <div class="card-soft">
    <img src="/assets/images/htblack.png" alt="HEAT Academy" class="logo">
    <h2 class="title">Join Quiz</h2>
    <p class="subtitle">Enter your <strong>PIN</strong> and name to join.</p>

    <?php if ($err !== ''): ?>
      <div class="err"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <?php if ($sess && strtolower($state) === 'ended'): ?>
      <div class="err">This session has ended.</div>
    <?php elseif ($joining_closed): ?>
      <div class="err">Joining is closed for this session.</div>
    <?php elseif ($sess && $cutoff_left !== null): ?>
      <div class="note">Joining closes in <strong id="left"><?= (int)$cutoff_left ?></strong> seconds.</div>
    <?php endif; ?>

    <?php if (!$joining_closed && strtolower($state) !== 'ended'): ?>
      <form method="post" autocomplete="off">
        <input
          class="field <?= $pin_locked ? 'pin-locked' : '' ?>"
          id="pinField"
          inputmode="numeric"
          pattern="[0-9]*"
          name="pin"
          placeholder="Enter 6-digit PIN"
          value="<?= htmlspecialchars($pin) ?>"
          maxlength="8"
          required
          <?= $pin_locked ? 'readonly data-locked="1"' : '' ?>
        >

        <input class="field" name="name" maxlength="50"
               placeholder="Your name" value="<?= htmlspecialchars($name) ?>" required>

        <button class="btn">Join Now</button>
      </form>
    <?php else: ?>
      <a href="/display.php?pin=<?= urlencode($pin) ?>" class="btn" style="display:inline-block;margin-top:10px;">View Display</a>
    <?php endif; ?>

    <div class="footer">We’ll remember you for next time 🍪</div>
  </div>

  <?php if ($sess && !$joining_closed && $cutoff_left !== null): ?>
  <script>
    let left = <?= (int)$cutoff_left ?>;
    const el = document.getElementById('left');
    const t  = setInterval(()=>{
      left = Math.max(0, left - 1);
      if (el) el.textContent = left;
      if (left === 0) { clearInterval(t); location.reload(); }
    }, 1000);
  </script>
  <?php endif; ?>

  <!-- ✅ Hard-lock PIN box on client too -->
  <script>
  document.addEventListener('DOMContentLoaded', () => {
    const pin = document.getElementById('pinField');
    if (!pin) return;

    const locked = pin.getAttribute('data-locked') === '1' || pin.hasAttribute('readonly');
    if (!locked) return;

    const original = pin.value;

    pin.readOnly = true;
    pin.setAttribute('readonly', 'readonly');
    pin.style.pointerEvents = 'none';

    pin.addEventListener('keydown', (e) => e.preventDefault());
    pin.addEventListener('paste', (e) => e.preventDefault());
    pin.addEventListener('drop', (e) => e.preventDefault());
    pin.addEventListener('input', () => { pin.value = original; });
  });
  </script>
</body>
</html>