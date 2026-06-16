<?php
// /admin/winners.php
require_once __DIR__ . '/../includes/admin_auth.php';
admin_require_login();
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/winners.php';

$sid = (int)($_GET['sid'] ?? 0);
$pin = trim((string)($_GET['pin'] ?? ''));

if ($sid <= 0 && $pin !== '') {
  $st = $conn->prepare("SELECT id FROM sessions WHERE pin_code=? LIMIT 1");
  $st->bind_param('s', $pin);
  $st->execute();
  $row = $st->get_result()->fetch_assoc();
  $sid = (int)($row['id'] ?? 0);
  $st->close();
}
if ($sid <= 0) {
  // No session selected — show a picker
  $pageTitle = 'Winners';
  include __DIR__ . '/../includes/admin_header.php';
  $sessions = [];
  $sr = $conn->query("SELECT s.id, s.pin_code, s.state, s.created_at, q.title FROM sessions s JOIN quizzes q ON q.id=s.quiz_id ORDER BY s.id DESC LIMIT 60");
  if ($sr) while ($r = $sr->fetch_assoc()) $sessions[] = $r;
  echo '<div style="max-width:600px">';
  echo '<h2 style="font-size:20px;font-weight:900;margin-bottom:16px">🏆 Winners — Select a Session</h2>';
  if (empty($sessions)) {
    echo '<div class="alert alert-info">No sessions found.</div>';
  } else {
    echo '<div style="display:flex;flex-direction:column;gap:8px">';
    foreach ($sessions as $s) {
      $badge = $s['state'] === 'ended' ? '#22c55e' : '#6366f1';
      echo '<a href="/admin/winners.php?sid='.(int)$s['id'].'" style="display:flex;align-items:center;gap:12px;padding:14px 16px;background:#fff;border:1.5px solid #e8ecf1;border-radius:14px;text-decoration:none;color:#0f172a;font-weight:600;transition:border-color .12s" onmouseover="this.style.borderColor=\'#6366f1\'" onmouseout="this.style.borderColor=\'#e8ecf1\'">';
      echo '<span style="font-size:13px;font-weight:800;background:'.$badge.';color:#fff;padding:3px 10px;border-radius:999px">'.htmlspecialchars(strtoupper($s['state'])).'</span>';
      echo '<span style="flex:1">'.htmlspecialchars($s['title']).'</span>';
      echo '<span style="font-family:monospace;font-size:13px;color:#6366f1;font-weight:800">PIN '.htmlspecialchars($s['pin_code']).'</span>';
      echo '</a>';
    }
    echo '</div>';
  }
  echo '</div>';
  include __DIR__ . '/../includes/admin_footer.php';
  exit;
}

winners_ensure_schema($conn);

// Session info
$H = $conn->prepare("
  SELECT s.pin_code, s.state, s.created_at, q.title AS quiz_title,
         (SELECT COUNT(*) FROM players p WHERE p.session_id=s.id AND COALESCE(p.is_admin,0)=0) AS player_count
  FROM sessions s JOIN quizzes q ON q.id=s.quiz_id WHERE s.id=? LIMIT 1
");
$H->bind_param('i', $sid); $H->execute();
$info = $H->get_result()->fetch_assoc(); $H->close();
if (!$info) { http_response_code(404); echo 'Session not found.'; exit; }

// Total questions in this quiz
$TQ = $conn->query("
  SELECT COUNT(*) AS cnt FROM questions q
  JOIN sessions s ON s.quiz_id=q.quiz_id
  WHERE s.id={$sid}
");
$totalQuestions = (int)($TQ->fetch_assoc()['cnt'] ?? 0);

// Top 40 players with correct count + total time
$players = [];
$PL = $conn->prepare("
  SELECT
    p.name,
    COALESCE(p.score, 0)    AS score,
    COALESCE(p.total_ms, 0) AS total_ms,
    COUNT(CASE WHEN a.is_correct=1 THEN 1 END) AS correct_count,
    COUNT(a.id) AS answered_count
  FROM players p
  LEFT JOIN answers a ON a.session_id=p.session_id AND a.player_id=p.id
  WHERE p.session_id=? AND COALESCE(p.is_admin,0)=0
  GROUP BY p.id, p.name, p.score, p.total_ms
  ORDER BY p.score DESC, p.total_ms ASC, p.id ASC
  LIMIT 40
");
$PL->bind_param('i', $sid); $PL->execute();
$pr = $PL->get_result();
while ($r = $pr->fetch_assoc()) $players[] = $r;
$PL->close();

// Saved podium winners
$winners = [];
$W = $conn->prepare("SELECT `rank`, player_name, score, total_ms FROM session_winners WHERE session_id=? ORDER BY `rank` ASC LIMIT 5");
$W->bind_param('i', $sid); $W->execute();
$wr = $W->get_result();
while ($r = $wr->fetch_assoc()) $winners[] = $r;
$W->close();

$pageTitle = 'Winners';
include __DIR__ . '/../includes/admin_header.php';

function fmtTime(int $ms): string {
  if ($ms <= 0) return '—';
  if ($ms < 1000) return $ms.'ms';
  return number_format($ms/1000, 1).'s';
}
function medal(int $rank): string {
  return ['🥇','🥈','🥉'][$rank-1] ?? '';
}
?>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,600;9..40,700;9..40,800;9..40,900&family=DM+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
body{background:#f1f5f9!important;font-family:'DM Sans',system-ui,sans-serif!important;color:#0f172a}

/* Page header */
.wph{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:24px;flex-wrap:wrap}
.wph-left h1{font-size:22px;font-weight:800;margin:0 0 3px;color:#0f172a;letter-spacing:-.3px}
.wph-left p{font-size:13px;color:#64748b;margin:0}
.btn-back{display:inline-flex;align-items:center;gap:6px;padding:9px 16px;font-size:13.5px;font-weight:600;font-family:'DM Sans',sans-serif;border-radius:10px;border:1.5px solid #e2e8f0;background:#fff;color:#475569;text-decoration:none;transition:all .15s}
.btn-back:hover{border-color:#6366f1;color:#6366f1}

/* Session info card */
.info-card{background:#fff;border:1px solid #e8ecf1;border-radius:16px;padding:18px 22px;margin-bottom:20px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;box-shadow:0 2px 10px rgba(15,23,42,.05)}
.info-quiz{font-size:16px;font-weight:800;color:#0f172a;flex:1;min-width:0}
.info-meta{font-size:12px;color:#94a3b8;margin-top:2px;font-weight:500}
.info-badges{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.ibadge{display:inline-flex;align-items:center;gap:5px;padding:5px 12px;border-radius:999px;font-size:11.5px;font-weight:700;letter-spacing:.06em}
.ibadge-pin{background:#0f172a;color:#fff;font-family:'DM Mono',monospace;letter-spacing:.12em}
.ibadge-state{background:#f1f5f9;color:#475569;text-transform:uppercase;font-size:10.5px}
.ibadge-state.ended{background:#f0fdf4;color:#166534}
.ibadge-count{background:#eff6ff;color:#1d4ed8}

/* Podium section */
.podium-section{margin-bottom:24px}
.section-label{font-size:11px;font-weight:800;letter-spacing:.16em;text-transform:uppercase;color:#94a3b8;margin-bottom:12px}
.podium-row{display:grid;grid-template-columns:repeat(3,1fr);gap:12px}
.podium-card{border-radius:16px;padding:18px 16px;text-align:center;border:1px solid rgba(255,255,255,.60);position:relative;overflow:hidden}
.podium-card::before{content:'';position:absolute;inset:0;background:radial-gradient(ellipse at 30% 10%,rgba(255,255,255,.55),transparent 65%);pointer-events:none}
.pc-1{background:linear-gradient(145deg,#fef9c3,#fde68a,#fbbf24);box-shadow:0 8px 28px rgba(251,191,36,.28)}
.pc-2{background:linear-gradient(145deg,#f3f4f6,#e5e7eb,#d1d5db);box-shadow:0 8px 28px rgba(148,163,184,.20)}
.pc-3{background:linear-gradient(145deg,#ffedd5,#fed7aa,#fb923c);box-shadow:0 8px 28px rgba(251,146,60,.22)}
.pod-medal{font-size:28px;display:block;margin-bottom:4px}
.pod-place{font-size:10px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:rgba(11,18,32,.55)}
.pod-name{font-size:clamp(15px,2vw,22px);font-weight:900;color:#0b1220;margin:4px 0 8px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pod-pills{display:flex;justify-content:center;gap:6px;flex-wrap:wrap}
.pod-pill{display:inline-flex;align-items:center;gap:4px;padding:4px 9px;border-radius:999px;background:rgba(255,255,255,.80);border:1px solid rgba(17,24,39,.10);font-size:11px;font-weight:800;color:#0b1220}

/* Players grid */
.players-section{margin-bottom:24px}
.players-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:10px}

.player-card{
  background:#fff;
  border:1px solid #e8ecf1;
  border-radius:14px;
  padding:13px 14px;
  display:flex;
  align-items:center;
  gap:12px;
  box-shadow:0 2px 8px rgba(15,23,42,.04);
  transition:box-shadow .12s;
  position:relative;
}
.player-card:hover{box-shadow:0 4px 18px rgba(15,23,42,.10)}
.player-card.rank-1{border-color:#fbbf24;background:linear-gradient(135deg,#fefce8,#fff)}
.player-card.rank-2{border-color:#d1d5db;background:linear-gradient(135deg,#f9fafb,#fff)}
.player-card.rank-3{border-color:#fb923c;background:linear-gradient(135deg,#fff7ed,#fff)}

.pc-rank{
  width:34px;height:34px;border-radius:10px;
  display:grid;place-items:center;
  font-weight:900;font-size:13px;
  background:#f1f5f9;color:#475569;
  font-family:'DM Mono',monospace;
  flex:0 0 auto;
}
.pc-rank.r1{background:linear-gradient(135deg,#facc15,#f59e0b);color:#111}
.pc-rank.r2{background:linear-gradient(135deg,#e5e7eb,#9ca3af);color:#111}
.pc-rank.r3{background:linear-gradient(135deg,#fb923c,#f97316);color:#fff}

.pc-avatar{
  width:36px;height:36px;border-radius:10px;
  background:linear-gradient(135deg,#6366f1,#a78bfa);
  display:grid;place-items:center;
  font-size:14px;font-weight:900;color:#fff;
  flex:0 0 auto;
}
.pc-info{flex:1;min-width:0}
.pc-name{font-size:13.5px;font-weight:800;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pc-stats{display:flex;gap:8px;margin-top:3px;flex-wrap:wrap}
.pc-stat{display:inline-flex;align-items:center;gap:3px;font-size:11px;font-weight:700;color:#64748b}
.pc-stat .dot{width:6px;height:6px;border-radius:50%;background:#22c55e;display:inline-block}
.pc-stat .dot.time{background:#6366f1}
.pc-score{font-size:14px;font-weight:900;color:#4f46e5;font-family:'DM Mono',monospace;flex:0 0 auto}

/* correct bar on left edge */
.player-card::after{
  content:'';
  position:absolute;
  left:0;top:20%;bottom:20%;
  width:3px;border-radius:0 3px 3px 0;
  background:#e2e8f0;
}
.player-card.all-correct::after{background:#22c55e}
.player-card.most-correct::after{background:#86efac}
.player-card.half-correct::after{background:#fbbf24}
.player-card.few-correct::after{background:#f87171}

/* Empty */
.empty-state{padding:48px;text-align:center;color:#94a3b8;background:#fff;border-radius:16px;border:1px solid #e8ecf1}

/* No winners alert */
.no-winners{background:#fefce8;border:1px solid #fde68a;border-radius:12px;padding:14px 18px;font-size:13.5px;color:#92400e;font-weight:600;margin-bottom:16px}
</style>

<!-- Page header -->
<div class="wph">
  <div class="wph-left">
    <h1>🏆 Winners & Results</h1>
    <p>Top 40 players ranked by score · <?= htmlspecialchars($info['quiz_title']) ?></p>
  </div>
  <a class="btn-back" href="/admin/sessions.php">
    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
    Back
  </a>
</div>

<!-- Session info -->
<div class="info-card">
  <div style="flex:1;min-width:0">
    <div class="info-quiz"><?= htmlspecialchars($info['quiz_title']) ?></div>
    <div class="info-meta"><?= date('d M Y, H:i', strtotime($info['created_at'])) ?></div>
  </div>
  <div class="info-badges">
    <span class="ibadge ibadge-pin"><?= htmlspecialchars($info['pin_code']) ?></span>
    <span class="ibadge ibadge-state <?= $info['state']==='ended'?'ended':'' ?>"><?= strtoupper($info['state']) ?></span>
    <span class="ibadge ibadge-count">
      <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
      <?= (int)$info['player_count'] ?> players
    </span>
    <?php if ($totalQuestions > 0): ?>
    <span class="ibadge" style="background:#f5f3ff;color:#6d28d9">
      <?= $totalQuestions ?> questions
    </span>
    <?php endif; ?>
  </div>
</div>

<?php if ($winners): ?>
<!-- Podium -->
<div class="podium-section">
  <div class="section-label">🏅 Top 3 Podium</div>
  <div class="podium-row">
    <?php
    $podOrder = [1 => 0, 2 => 1, 0 => 2]; // 2nd, 1st, 3rd display order
    $podWinners = array_slice($winners, 0, 3);
    // reorder: 2nd, 1st, 3rd
    $display = [];
    if (isset($podWinners[1])) $display[] = $podWinners[1];
    if (isset($podWinners[0])) $display[] = $podWinners[0];
    if (isset($podWinners[2])) $display[] = $podWinners[2];
    foreach ($display as $w):
      $r = (int)$w['rank'];
      $pcClass = "pc-$r";
      $medals = ['🥇','🥈','🥉'];
      $places = ['1st Place','2nd Place','3rd Place'];
    ?>
    <div class="podium-card <?= $pcClass ?>">
      <span class="pod-medal"><?= $medals[$r-1] ?? '🎖️' ?></span>
      <div class="pod-place"><?= $places[$r-1] ?? '' ?></div>
      <div class="pod-name" title="<?= htmlspecialchars($w['player_name']) ?>"><?= htmlspecialchars($w['player_name']) ?></div>
      <div class="pod-pills">
        <span class="pod-pill">✅ <?= (int)$w['score'] ?> pts</span>
        <span class="pod-pill">⏱ <?= fmtTime((int)$w['total_ms']) ?></span>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php else: ?>
<div class="no-winners">⚠️ No saved winners yet — winners are saved automatically when the session ends. Player stats below are live.</div>
<?php endif; ?>

<!-- Players grid -->
<div class="players-section">
  <div class="section-label">📊 All Players (Top 40)</div>

  <?php if (empty($players)): ?>
    <div class="empty-state">
      <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.5" style="display:block;margin:0 auto 12px"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
      <strong style="color:#475569">No players yet</strong>
      <p style="font-size:13px;margin:4px 0 0">Players will appear here once they join.</p>
    </div>
  <?php else: ?>
  <div class="players-grid">
    <?php foreach ($players as $i => $p):
      $rank = $i + 1;
      $rankClass = $rank === 1 ? 'rank-1' : ($rank === 2 ? 'rank-2' : ($rank === 3 ? 'rank-3' : ''));
      $rankBadge = $rank <= 3 ? "r$rank" : '';
      $correct = (int)$p['correct_count'];
      $answered = (int)$p['answered_count'];
      $total_ms = (int)$p['total_ms'];
      $score = (int)$p['score'];

      // colour accent based on performance
      $ratio = $totalQuestions > 0 ? $correct / $totalQuestions : ($answered > 0 ? $correct / $answered : 0);
      $perfClass = $ratio >= 1 ? 'all-correct' : ($ratio >= .75 ? 'most-correct' : ($ratio >= .5 ? 'half-correct' : 'few-correct'));

      $initials = mb_strtoupper(mb_substr($p['name'] ?? '?', 0, 1));
    ?>
    <div class="player-card <?= $rankClass ?> <?= $perfClass ?>">
      <div class="pc-rank <?= $rankBadge ?>"><?= $rank <= 3 ? ['🥇','🥈','🥉'][$rank-1] : $rank ?></div>
      <div class="pc-avatar"><?= htmlspecialchars($initials) ?></div>
      <div class="pc-info">
        <div class="pc-name" title="<?= htmlspecialchars($p['name']) ?>"><?= htmlspecialchars($p['name']) ?></div>
        <div class="pc-stats">
          <span class="pc-stat"><span class="dot"></span> <?= $correct ?><?= $totalQuestions > 0 ? '/'.$totalQuestions : '' ?> correct</span>
          <?php if ($total_ms > 0): ?>
          <span class="pc-stat"><span class="dot time"></span> <?= fmtTime($total_ms) ?></span>
          <?php endif; ?>
        </div>
      </div>
      <div class="pc-score"><?= $score ?></div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>