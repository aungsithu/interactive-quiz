<?php
// /index.php — Featured card + list of active sessions
require_once __DIR__ . '/includes/db.php';

/* ---------- Normalize DB handle to $conn (mysqli or PDO) ---------- */
if (!isset($conn)) {
  if (function_exists('db'))        $conn = db();   // your helper returning mysqli/PDO
  elseif (isset($mysqli))           $conn = $mysqli;
  elseif (isset($db))               $conn = $db;
  elseif (isset($pdo))              $conn = $pdo;
}
if (!$conn) {
  http_response_code(500);
  die('DB not initialized. Ensure includes/db.php sets $conn/$mysqli/$pdo or provides db().');
}

/* ---------- Helpers ---------- */
function scheme(): string {
  $https = $_SERVER['HTTPS'] ?? '';
  $proto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
  return ($https && $https !== 'off') || $proto === 'https' ? 'https' : 'http';
}
function base_path(): string {
  $base = rtrim(str_replace('\\','/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
  return ($base === '' ? '/' : $base . '/');
}
function abs_base(): string {
  return scheme().'://'.$_SERVER['HTTP_HOST'].base_path();
}
function join_url_for_pin(string $pin): string {
  return abs_base().'join.php?pin='.rawurlencode($pin);
}
function qr_url_for_pin(string $pin): string {
  return 'https://api.qrserver.com/v1/create-qr-code/?size=420x420&data='.rawurlencode(join_url_for_pin($pin));
}
function pretty_session_url(string $pin): string {
  // requires .htaccess:  ^s/([0-9]{4,10})$ -> session_landing.php?pin=$1
  return base_path().'s/'.rawurlencode($pin);
}

/* ---------- Fetch FEATURED (not ended) ---------- */
$sqlFeatured = "
  SELECT s.id, s.pin_code, s.state, s.created_at, q.title
  FROM sessions s
  JOIN quizzes q ON q.id = s.quiz_id
  WHERE s.is_featured = 1 AND s.state <> 'ended'
  ORDER BY s.created_at DESC
  LIMIT 1
";
$featured = null;
if ($conn instanceof mysqli) {
  if ($res = $conn->query($sqlFeatured)) {
    $featured = $res->fetch_assoc();
    $res->free();
  }
} else { // PDO
  $stmt = $conn->query($sqlFeatured);
  $featured = $stmt ? $stmt->fetch(PDO::FETCH_ASSOC) : null;
}

/* ---------- Fetch ALL ACTIVE (not ended) ---------- */
$sqlActive = "
  SELECT s.id, s.pin_code, s.state, s.created_at, q.title
  FROM sessions s
  JOIN quizzes q ON q.id = s.quiz_id
  WHERE s.state <> 'ended'
  ORDER BY s.created_at DESC
";
$activeRows = [];
if ($conn instanceof mysqli) {
  if ($res = $conn->query($sqlActive)) {
    while ($row = $res->fetch_assoc()) $activeRows[] = $row;
    $res->free();
  }
} else { // PDO
  $stmt = $conn->query($sqlActive);
  if ($stmt) $activeRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Join Quiz</title>
<style>
:root{
  /* lighter UI like the screenshot */
  --bg:#f6f9ff;
  --card:#ffffff;
  --text:#1f2937;
  --muted:#6b7280;
  --accent:#0ea5e9;
  --accent-2:#3b82f6;
  --radius:22px;
}
*{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%;width:100%;overflow:auto}

body{
  /* pastel corner glows + subtle vertical fade */
  background:
    radial-gradient(900px 500px at 0% 0%,    rgba(134,197,255,.45) 0%,  rgba(134,197,255,0) 60%),
    radial-gradient(800px 440px at 100% 0%,  rgba(149,255,203,.45) 0%,  rgba(149,255,203,0) 60%),
    radial-gradient(900px 520px at 50% 110%, rgba(255,214,170,.40) 0%, rgba(255,214,170,0) 60%),
    linear-gradient(180deg, #f6f9ff 0%, #fbfdff 35%, #ffffff 100%);
  color:var(--text);
  font-family:system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif;
  display:flex; flex-direction:column; align-items:center;
  padding:24px 12px 48px;
}
.container{ width:min(1100px, 94vw); margin:0 auto; }

/* Featured card */
.card{
  background:var(--card);
  border-radius:var(--radius);
  border:1px solid rgba(15,23,42,.06);
  box-shadow:0 18px 40px rgba(15,23,42,.12);
  text-align:center;
  padding:clamp(14px,3.5vw,32px);
  width:100%;
  display:flex; flex-direction:column; justify-content:center; align-items:center; gap:1rem;
}
.title{ font-size:clamp(16px,3vw,22px); opacity:.9; }
.pin{ font-weight:900; letter-spacing:.15em; font-size:clamp(28px,6vw,56px); color:#fff; }
.qr img{ width:clamp(180px,60vw,320px); height:auto; border-radius:12px; background:#fff; padding:8px; }
.btn{
  display:inline-block; padding:14px 24px; border-radius:14px;
  background:linear-gradient(180deg,var(--accent),var(--accent-2));
  color:#fff; text-decoration:none; font-weight:700; width:min(400px,90%);
  transition:transform .15s ease;
}
.btn:active{transform:scale(.97);}
.hint{ color:var(--muted); font-size:clamp(12px,2vw,14px); }
.how{ text-align:left; color:#cbd5e1; width:90%; margin-top:1rem; font-size:clamp(12px,1.8vw,15px); line-height:1.4; }

/* Active sessions list */
.section{ margin-top:28px; }
.section h3{ margin:0 0 12px; font-size:18px; }
.list{ list-style:none; padding:0; margin:0; display:grid; gap:10px; }
.row{
  display:flex; gap:10px; align-items:center; justify-content:space-between;
  background:#0f1830; border:1px solid rgba(255,255,255,.06);
  padding:12px 14px; border-radius:12px;
}
.meta{ display:flex; gap:14px; align-items:center; flex-wrap:wrap; }
.badge{
  display:inline-block; padding:4px 8px; border-radius:999px;
  background:#0b264e; color:#bcd4ff; font-size:12px; letter-spacing:.04em;
}
.link{
  color:#90c2ff; text-decoration:none; font-weight:700;
}
.subtle{
  color:#93a2c8; text-decoration:none; font-weight:600; font-size:13px; margin-left:8px;
}
.small{ color:#9fb1d4; font-size:12px; }

@media (max-height:650px){
  body{padding-top:16px;}
}
</style>
</head>
<body>
  <div class="container">

    <?php if ($featured): ?>
      <div class="card">
        <div class="title"><?= htmlspecialchars($featured['title']) ?></div>
        <div class="pin">PIN: <?= htmlspecialchars($featured['pin_code']) ?></div>
        <div class="qr"><img src="<?= htmlspecialchars(qr_url_for_pin($featured['pin_code'])) ?>" alt="Join QR"></div>
        <a class="btn" href="join.php?pin=<?= urlencode($featured['pin_code']) ?>">Join Now</a>
        <div class="hint">or open: <code><?= htmlspecialchars(join_url_for_pin($featured['pin_code'])) ?></code></div>
        <ol class="how">
          <li>Open the link or scan the QR.</li>
          <li>Enter your display name.</li>
          <li>Wait for the host to start. Answer fast for more points!</li>
        </ol>
      </div>
    <?php else: ?>
      <div class="card">
        <div class="title">No live featured session yet</div>
        <p class="hint">Ask the host to feature a session from the Admin Panel.</p>
      </div>
    <?php endif; ?>

    <!-- Active sessions list -->
    <?php if (!empty($activeRows)): ?>
      <div class="section">
        <h3>Active Sessions</h3>
        <ul class="list">
          <?php foreach ($activeRows as $row): ?>
            <li class="row">
              <div class="meta">
                <span style="font-weight:700"><?= htmlspecialchars($row['title']) ?></span>
                <span class="badge">PIN <?= htmlspecialchars($row['pin_code']) ?></span>
                <span class="small"><?= strtoupper(htmlspecialchars($row['state'])) ?></span>
                <span class="small">• <?= htmlspecialchars($row['created_at']) ?></span>
              </div>
              <div>
                <a class="link" href="<?= htmlspecialchars(pretty_session_url($row['pin_code'])) ?>" target="_blank" rel="noopener">Open</a>
                <a class="subtle" href="session_landing.php?pin=<?= urlencode($row['pin_code']) ?>" target="_blank" rel="noopener">(direct)</a>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>

  </div>
</body>
</html>
