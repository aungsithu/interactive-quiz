<?php
// /api/session_state.php — authoritative session state + live stats + lobby cutoff + audience sound fields
declare(strict_types=1);

// ✅ Never allow PHP notices/warnings to break JSON
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// ✅ Catch fatal errors and return JSON instead of blank 500
register_shutdown_function(function() {
  $err = error_get_last();
  if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'Fatal: ' . $err['message'] . ' in ' . basename($err['file']) . ':' . $err['line']]);
  }
});

require_once __DIR__ . '/../includes/db.php';

// ✅ Always output JSON
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (!function_exists('jresp')) {
  function jresp(bool $ok, array $data = [], int $code = 200): void {
    if (ob_get_length()) ob_clean();
    http_response_code($code);
    echo json_encode(['ok' => $ok] + $data, JSON_UNESCAPED_UNICODE);
    exit;
  }
}

/* ---------- Inputs ---------- */
$pin   = trim((string)($_GET['pin'] ?? ''));
$join  = isset($_GET['join']) ? trim((string)$_GET['join']) : null; // player display name (optional)
$who   = isset($_GET['who'])  ? trim((string)$_GET['who'])  : null; // player name (optional)
$revIn = isset($_GET['rev'])  ? trim((string)$_GET['rev'])  : null;

if ($pin === '') jresp(false, ['error' => 'Missing PIN'], 400);

/* ---------- Load session by PIN ---------- */
$S = $conn->prepare("
  SELECT
    s.id, s.quiz_id, s.state, s.player_style,
    s.current_question_id, s.question_started_at,
    s.join_cutoff_at,
    s.start_countdown_until,
    COALESCE(s.pre_question_countdown, 3) AS pre_question_countdown,
    s.audience_sound_enabled,
    s.audience_sound_volume,
    COALESCE(s.leaderboard_limit, 20) AS leaderboard_limit
  FROM sessions s
  WHERE s.pin_code = ?
  LIMIT 1
");
if (!$S) {
  // Column probably missing — fall back to query without new columns
  $S = $conn->prepare("
    SELECT
      s.id, s.quiz_id, s.state, s.player_style,
      s.current_question_id, s.question_started_at,
      s.join_cutoff_at,
      NULL AS start_countdown_until,
      3 AS pre_question_countdown,
      s.audience_sound_enabled,
      s.audience_sound_volume
    FROM sessions s
    WHERE s.pin_code = ?
    LIMIT 1
  ");
}
if (!$S) jresp(false, ['error' => 'DB prepare failed', 'debug_db_error' => $conn->error], 500);
$S->bind_param('s', $pin);
$S->execute();
$session = $S->get_result()->fetch_assoc();
$S->close();

if (!$session) jresp(false, ['error' => 'Session not found', 'debug_pin' => $pin, 'debug_db_error' => $conn->error], 404);

$session_id = (int)$session['id'];
$quiz_id    = (int)$session['quiz_id'];
$state      = (string)$session['state'];

/* ---------- Compute seconds until lobby cutoff (if any) ---------- */
$cutoff_seconds = null;
if (!empty($session['join_cutoff_at'])) {
  $Q = $conn->prepare("
    SELECT GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), join_cutoff_at)) AS lefts
    FROM sessions WHERE id = ?
  ");
  $Q->bind_param('i', $session_id);
  $Q->execute();
  $cutoff_seconds = (int)($Q->get_result()->fetch_assoc()['lefts'] ?? 0);
  $Q->close();
}

/* ---------- Optional: auto-join player (idempotent per name) ---------- */
$player_id = null;
if ($join !== null && $join !== '') {
  // Reject joins if cutoff exists and has passed
  if ($cutoff_seconds !== null && $cutoff_seconds <= 0) {
    jresp(false, [
      'error'   => 'join_closed',
      'message' => 'Joining is closed for this session.'
    ], 403);
  }

  $name = mb_substr($join, 0, 50);

  // Insert once per (session_id, name)
  $I = $conn->prepare("
    INSERT IGNORE INTO players (session_id, name, joined_at, score, total_ms)
    VALUES (?, ?, NOW(), 0, 0)
  ");
  $I->bind_param('is', $session_id, $name);
  $I->execute();
  $I->close();

  $P = $conn->prepare("SELECT id FROM players WHERE session_id=? AND name=? LIMIT 1");
  $P->bind_param('is', $session_id, $name);
  $P->execute();
  $player_id = $P->get_result()->fetch_assoc()['id'] ?? null;
  $P->close();
}

// If not joining, but "who" exists, still try to resolve player id
if ($player_id === null && $who !== null && $who !== '') {
  $name = mb_substr($who, 0, 50);
  $P2 = $conn->prepare("SELECT id FROM players WHERE session_id=? AND name=? LIMIT 1");
  $P2->bind_param('is', $session_id, $name);
  $P2->execute();
  $player_id = $P2->get_result()->fetch_assoc()['id'] ?? null;
  $P2->close();
}

/* ---------- Helpers ---------- */
function sql_time_left(mysqli $conn, int $session_id): ?array {
  $q = $conn->prepare("
    SELECT
      q.time_limit_sec,
      GREATEST(0, q.time_limit_sec - TIMESTAMPDIFF(SECOND, s.question_started_at, NOW())) AS seconds_left
    FROM sessions s
    JOIN questions q ON q.id = s.current_question_id
    WHERE s.id = ?
    LIMIT 1
  ");
  $q->bind_param('i', $session_id);
  $q->execute();
  $row = $q->get_result()->fetch_assoc();
  $q->close();

  return $row
    ? ['seconds_left' => (int)$row['seconds_left'], 'time_limit_sec' => (int)$row['time_limit_sec']]
    : null;
}

function next_question_row(mysqli $conn, int $quiz_id, int $current_qid): ?array {
  $o = $conn->prepare("SELECT question_order FROM questions WHERE id=? LIMIT 1");
  $o->bind_param('i', $current_qid);
  $o->execute();
  $ordRow = $o->get_result()->fetch_row();
  $o->close();

  $ord = $ordRow[0] ?? null;
  if ($ord === null) return null;

  $n = $conn->prepare("
    SELECT id, time_limit_sec
    FROM questions
    WHERE quiz_id=? AND question_order > ?
    ORDER BY question_order ASC, id ASC
    LIMIT 1
  ");
  $n->bind_param('ii', $quiz_id, $ord);
  $n->execute();
  $row = $n->get_result()->fetch_assoc();
  $n->close();

  return $row ?: null;
}

function set_question(mysqli $conn, int $session_id, ?int $qid, string $state): void {
  if ($qid === null) {
    $u = $conn->prepare("
      UPDATE sessions
         SET state=?,
             current_question_id=NULL,
             question_started_at=NULL,
             question_started_us=NULL
       WHERE id=?
    ");
    $u->bind_param('si', $state, $session_id);
  } else {
    $start_us = (int) round(microtime(true) * 1000000);

    $u = $conn->prepare("
      UPDATE sessions
         SET state=?,
             current_question_id=?,
             question_started_at=NOW(),
             question_started_us=?
       WHERE id=?
    ");
    $u->bind_param('siii', $state, $qid, $start_us, $session_id);
  }
  $u->execute();
  $u->close();
}

/* ---------- Players total (ALWAYS) ---------- */
$PT = $conn->prepare("SELECT COUNT(*) AS c FROM players WHERE session_id=?");
$PT->bind_param('i', $session_id);
$PT->execute();
$players_total = (int)($PT->get_result()->fetch_assoc()['c'] ?? 0);
$PT->close();

/* ---------- Auto-advance: starting → question when countdown expires ---------- */
if ($state === 'starting' && !empty($session['current_question_id'])) {
  // Only advance if start_countdown_until is set
  if (!empty($session['start_countdown_until'])) {
    $chk = $conn->prepare("
      SELECT TIMESTAMPDIFF(SECOND, NOW(), start_countdown_until) AS secs_left
      FROM sessions WHERE id=? LIMIT 1
    ");
    $chk->bind_param('i', $session_id);
    $chk->execute();
    $row = $chk->get_result()->fetch_assoc();
    $chk->close();
    $secsLeft = ($row && $row['secs_left'] !== null) ? (int)$row['secs_left'] : 99;

    if ($secsLeft <= 0) {
      set_question($conn, $session_id, (int)$session['current_question_id'], 'question');
      $R = $conn->prepare("
        SELECT id, quiz_id, state, player_style,
               current_question_id, question_started_at,
               join_cutoff_at, start_countdown_until,
               COALESCE(pre_question_countdown,3) AS pre_question_countdown,
               audience_sound_enabled, audience_sound_volume
        FROM sessions WHERE id=?
      ");
      $R->bind_param('i', $session_id);
      $R->execute();
      $refreshed = $R->get_result()->fetch_assoc();
      $R->close();
      if ($refreshed) $session = $refreshed;
      $state = 'question';
    }
  } else {
    // No countdown_until set — advance immediately
    set_question($conn, $session_id, (int)$session['current_question_id'], 'question');
    $state = 'question';
  }
}


if ($state === 'question' && !empty($session['current_question_id'])) {
  $left = sql_time_left($conn, $session_id);
  if ($left && $left['seconds_left'] <= 0) {
    // Timer expired → auto-reveal (host must manually click Next)
    $u = $conn->prepare("UPDATE sessions SET state='reveal' WHERE id=? LIMIT 1");
    $u->bind_param('i', $session_id);
    $u->execute();
    $u->close();
    $state = 'reveal';
  }
}

/* ---------- Build base payload ---------- */
$aud_enabled = isset($session['audience_sound_enabled']) ? (int)$session['audience_sound_enabled'] : 1;
$aud_volume  = isset($session['audience_sound_volume'])  ? (float)$session['audience_sound_volume'] : 0.60;
if ($aud_volume < 0) $aud_volume = 0;
if ($aud_volume > 1) $aud_volume = 1;

$payload = [
  'state'                  => $state,
  'player_style'           => (string)($session['player_style'] ?? 'default'),
  'server_now'             => gmdate('Y-m-d\TH:i:s\Z'),

  'seconds_to_cutoff'      => $cutoff_seconds,
  'join_cutoff_left'       => $cutoff_seconds,

  'audience_sound_enabled' => $aud_enabled,
  'audience_sound_volume'  => $aud_volume,

  'seconds_left'           => null,

  'start_countdown_until'  => $session['start_countdown_until'] ?? null,
  'pre_question_countdown' => (int)($session['pre_question_countdown'] ?? 3),
  'countdown_ms_left'      => null, // filled below if state=starting

  // ✅ important for big events
  'players_total'          => $players_total,
];

if ($player_id !== null) $payload['player_id'] = (int)$player_id;

/* ---------- countdown_ms_left for starting state ---------- */
if ($state === 'starting' && !empty($session['start_countdown_until'])) {
  $msQ = $conn->prepare("
    SELECT GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), start_countdown_until)) AS secs_left
    FROM sessions WHERE id=? LIMIT 1
  ");
  $msQ->bind_param('i', $session_id);
  $msQ->execute();
  $msRow = $msQ->get_result()->fetch_assoc();
  $msQ->close();
  $secsLeft = ($msRow && $msRow['secs_left'] !== null) ? (int)$msRow['secs_left'] : 0;
  // Add 500ms to compensate for TIMESTAMPDIFF rounding down + network latency
  $payload['countdown_ms_left'] = ($secsLeft * 1000) + 500;
}

/* ---------- Players list (LIMITED for lobby UI) ----------
   ✅ We only return last N names to protect server/bandwidth.
*/
$players = [];
$MAX_PLAYERS_RETURN = 200;

$PL = $conn->prepare("
  SELECT name
  FROM players
  WHERE session_id = ?
  ORDER BY id DESC
  LIMIT $MAX_PLAYERS_RETURN
");
$PL->bind_param('i', $session_id);
$PL->execute();
$pr = $PL->get_result();
while ($row = $pr->fetch_assoc()) $players[] = $row;
$PL->close();

$players = array_reverse($players);
$payload['players'] = $players;

/* ---------- Question block + stats ---------- */
if (($state === 'question' || $state === 'reveal' || $state === 'starting') && !empty($session['current_question_id'])) {
  $qid = (int)$session['current_question_id'];

  // seconds left — only meaningful once question has started
  if ($state !== 'starting') {
    $leftRow = sql_time_left($conn, $session_id);
    $payload['seconds_left'] = $leftRow ? (int)$leftRow['seconds_left'] : 0;
  }

  // base question
  $Q = $conn->prepare("
    SELECT id, question_text, points, time_limit_sec
    FROM questions
    WHERE id = ?
    LIMIT 1
  ");
  $Q->bind_param('i', $qid);
  $Q->execute();
  $qrow = $Q->get_result()->fetch_assoc();
  $Q->close();

  if ($qrow) {
    $opts = [];
    $O = $conn->prepare("
      SELECT id, option_text
      FROM options
      WHERE question_id = ?
      ORDER BY option_order ASC, id ASC
    ");
    $O->bind_param('i', $qid);
    $O->execute();
    $or = $O->get_result();
    while ($opt = $or->fetch_assoc()) $opts[] = $opt;
    $O->close();

    $payload['question'] = [
      'id'             => (int)$qrow['id'],
      'question_text'  => (string)$qrow['question_text'],
      'points'         => (int)$qrow['points'],
      'time_limit_sec' => (int)$qrow['time_limit_sec'],
      'options'        => $opts,
    ];

    if ($state === 'reveal') {
      $C = $conn->prepare("
        SELECT o.id AS correct_option_id, o.option_text AS correct_text
        FROM options o
        WHERE o.question_id = ? AND o.is_correct = 1
        ORDER BY o.id ASC
        LIMIT 1
      ");
      $C->bind_param('i', $qid);
      $C->execute();
      $crow = $C->get_result()->fetch_assoc();
      $C->close();

      $payload['question']['correct_option_id'] = (int)($crow['correct_option_id'] ?? 0);
      $payload['question']['correct_text']      = (string)($crow['correct_text'] ?? '');

      // Per-option answer counts for bar chart
      $AC = $conn->prepare("
        SELECT option_id, COUNT(*) AS cnt
        FROM answers
        WHERE session_id = ? AND question_id = ?
        GROUP BY option_id
      ");
      $AC->bind_param('ii', $session_id, $qid);
      $AC->execute();
      $acr = $AC->get_result();
      $option_counts = [];
      while ($arow = $acr->fetch_assoc()) {
        $option_counts[(int)$arow['option_id']] = (int)$arow['cnt'];
      }
      $AC->close();
      $payload['question']['option_counts'] = $option_counts;
    }
  }

  // live stats (answered / correct) — only during active question
  if ($state !== 'starting') {
    $SC = $conn->prepare("
      SELECT COUNT(*) AS answered, COALESCE(SUM(is_correct),0) AS correct
      FROM answers
      WHERE session_id = ? AND question_id = ?
    ");
    $SC->bind_param('ii', $session_id, $qid);
    $SC->execute();
    $sc = $SC->get_result()->fetch_assoc() ?: ['answered' => 0, 'correct' => 0];
    $SC->close();

    // ✅ reuse players_total calculated earlier
    $payload['stats'] = [
      'answered'      => (int)$sc['answered'],
      'correct'       => (int)$sc['correct'],
      'players_total' => $players_total,
    ];
  }
}

/* ---------- Winners snapshot when ended ---------- */
if ($state === 'ended') {
  require_once __DIR__ . '/../includes/winners.php';

  $W = $conn->prepare("
    SELECT player_name, score, total_ms, `rank`
    FROM session_winners
    WHERE session_id=?
    ORDER BY `rank` ASC
  ");
  $W->bind_param('i', $session_id);
  $W->execute();
  $wr = $W->get_result();
  $winners = [];
  while ($row = $wr->fetch_assoc()) $winners[] = $row;
  $W->close();

  if (!$winners) {
    save_session_winners($conn, $session_id, 5);

    $W2 = $conn->prepare("
      SELECT player_name, score, total_ms, `rank`
      FROM session_winners
      WHERE session_id=?
      ORDER BY `rank` ASC
    ");
    $W2->bind_param('i', $session_id);
    $W2->execute();
    $wr2 = $W2->get_result();
    while ($row = $wr2->fetch_assoc()) $winners[] = $row;
    $W2->close();
  }

  $payload['winners'] = $winners;
}

/* ---------- Leaderboard (size from session setting) ---------- */
$lb = [];
$lb_limit = (int)($session['leaderboard_limit'] ?? 20);
$lb_sql = "SELECT name, score, total_ms FROM players WHERE session_id = ? ORDER BY score DESC, total_ms ASC, id ASC" . ($lb_limit > 0 ? " LIMIT {$lb_limit}" : "");
$LB = $conn->prepare($lb_sql);
$LB->bind_param('i', $session_id);
$LB->execute();
$lbr = $LB->get_result();
while ($row = $lbr->fetch_assoc()) $lb[] = $row;
$LB->close();

$payload['leaderboard'] = $lb;

/* ---------- rev / unchanged support ---------- */
$rev = sha1(json_encode([
  $payload['state'],
  $payload['player_style'],
  $payload['seconds_left'],
  $payload['question']['id'] ?? 0,
  $payload['question']['correct_option_id'] ?? 0,
  $payload['players_total'],
  $payload['stats']['answered'] ?? 0,
  $payload['stats']['correct'] ?? 0,
  $payload['leaderboard'][0]['score'] ?? 0,
  $payload['start_countdown_until'] ?? '',   // ✅ unique per countdown
], JSON_UNESCAPED_UNICODE));

if ($revIn && hash_equals($rev, $revIn)) {
  jresp(true, ['unchanged' => true, 'rev' => $rev]);
}

$payload['rev'] = $rev;

/* ---------- Done ---------- */
jresp(true, $payload);