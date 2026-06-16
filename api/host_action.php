<?php
// /api/host_action.php
// Admin/host controls for a running session (start / reveal / next / end)

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/admin_auth.php';
admin_require_login();
require_once __DIR__ . '/../includes/db.php';

/* JSON helper (compatible with your other APIs) */
if (!function_exists('jresp')) {
  function jresp($ok, $data = [], $code = 200) {
    http_response_code($code);
    echo json_encode(['ok' => $ok] + $data);
    exit;
  }
}

/* ---------- tiny helpers using prepared statements ---------- */

function sess_by_pin(mysqli $conn, string $pin): ?array {
  $s = $conn->prepare("SELECT id, quiz_id, state, current_question_id, COALESCE(pre_question_countdown,3) AS pre_question_countdown FROM sessions WHERE pin_code=? LIMIT 1");
  $s->bind_param('s', $pin);
  $s->execute();
  return $s->get_result()->fetch_assoc() ?: null;
}

function first_question(mysqli $conn, int $quiz_id): ?array {
  $q = $conn->prepare("
    SELECT id, time_limit_sec
    FROM questions
    WHERE quiz_id=?
    ORDER BY question_order ASC, id ASC
    LIMIT 1
  ");
  $q->bind_param('i', $quiz_id);
  $q->execute();
  return $q->get_result()->fetch_assoc() ?: null;
}

function next_question_from(mysqli $conn, int $quiz_id, int $current_qid): ?array {
  // fetch current order
  $o = $conn->prepare("SELECT question_order FROM questions WHERE id=? LIMIT 1");
  $o->bind_param('i', $current_qid);
  $o->execute();
  $ord = $o->get_result()->fetch_row()[0] ?? null;
  if ($ord === null) return null;

  // next by order
  $n = $conn->prepare("
    SELECT id, time_limit_sec
    FROM questions
    WHERE quiz_id=? AND question_order > ?
    ORDER BY question_order ASC, id ASC
    LIMIT 1
  ");
  $n->bind_param('ii', $quiz_id, $ord);
  $n->execute();
  return $n->get_result()->fetch_assoc() ?: null;
}

/**
 * Set session state/question and stamp precise start time when entering a question.
 * IMPORTANT: requires `sessions.question_started_us BIGINT` to exist.
 */
function set_question(mysqli $conn, int $session_id, ?int $qid, string $state): void {
  if ($qid === null) {
    $u = $conn->prepare("
      UPDATE sessions
      SET state=?, current_question_id=NULL, question_started_at=NULL, question_started_us=NULL
      WHERE id=? LIMIT 1
    ");
    $u->bind_param('si', $state, $session_id);
    $u->execute();
  } else {
    $us = (int) round(microtime(true) * 1000000); // microseconds since epoch
    $u = $conn->prepare("
      UPDATE sessions
      SET state=?, current_question_id=?, question_started_at=NOW(), question_started_us=?
      WHERE id=? LIMIT 1
    ");
    $u->bind_param('siii', $state, $qid, $us, $session_id);
    $u->execute();
  }
}

function set_starting(mysqli $conn, int $session_id, int $qid, int $countdown_sec): void {
  $sec = max(0, min(10, $countdown_sec));
  if ($sec === 0) {
    // no countdown — go straight to question
    set_question($conn, $session_id, $qid, 'question');
    return;
  }
  $u = $conn->prepare("
    UPDATE sessions
    SET state='starting',
        current_question_id=?,
        start_countdown_until=DATE_ADD(NOW(), INTERVAL ? SECOND),
        question_started_at=NULL,
        question_started_us=NULL
    WHERE id=? LIMIT 1
  ");
  $u->bind_param('iii', $qid, $sec, $session_id);
  $u->execute();
}

function quiz_has_missing_correct(mysqli $conn, int $session_id): bool {
  // ensure each question has at least one correct option
  $sql = "
    SELECT q.id
    FROM sessions s
    JOIN questions q ON q.quiz_id = s.quiz_id
    LEFT JOIN options   o ON o.question_id = q.id AND o.is_correct = 1
    WHERE s.id = ?
    GROUP BY q.id
    HAVING COUNT(o.id) = 0
  ";
  $st = $conn->prepare($sql);
  $st->bind_param('i', $session_id);
  $st->execute();
  $r = $st->get_result();
  return $r && $r->num_rows > 0;
}

/* ---------- inputs ---------- */

$pin    = trim((string)($_POST['pin'] ?? ''));
$action = trim((string)($_POST['action'] ?? ''));

if ($pin === '' || $action === '') {
  jresp(false, ['error' => 'bad input'], 400);
}

$session = sess_by_pin($conn, $pin);
if (!$session) jresp(false, ['error' => 'session not found'], 404);

$session_id = (int)$session['id'];
$quiz_id    = (int)$session['quiz_id'];

/* ---------- actions ---------- */

if ($action === 'start') {
  // sanity: at least one correct option per question
  if (quiz_has_missing_correct($conn, $session_id)) {
    jresp(false, ['error' => 'Some questions have no correct option set. Please mark a correct answer in the quiz editor.']);
  }

  // move to the first question; stamp started time (including microseconds)
  $first = first_question($conn, $quiz_id);
  if (!$first) {
    // no questions → end immediately
    set_question($conn, $session_id, null, 'ended');
    jresp(true, ['state' => 'ended']);
  }

  $cd = (int)($session['pre_question_countdown'] ?? 3);
  set_starting($conn, $session_id, (int)$first['id'], $cd);
  jresp(true, ['state' => 'starting', 'question_id' => (int)$first['id'], 'countdown_sec' => $cd]);
}

if ($action === 'reveal') {
  $u = $conn->prepare("UPDATE sessions SET state='reveal' WHERE id=?");
  $u->bind_param('i', $session_id);
  $u->execute();
  jresp(true, ['state' => 'reveal']);
}

if ($action === 'next') {
  $current_qid = (int)($session['current_question_id'] ?? 0);
  if ($current_qid === 0) {
    $first = first_question($conn, $quiz_id);
    if (!$first) {
      set_question($conn, $session_id, null, 'ended');
      jresp(true, ['state' => 'ended']);
    }
    $cd = (int)($session['pre_question_countdown'] ?? 3);
    set_starting($conn, $session_id, (int)$first['id'], $cd);
    jresp(true, ['state' => 'starting', 'question_id' => (int)$first['id'], 'countdown_sec' => $cd]);
  }

  $next = next_question_from($conn, $quiz_id, $current_qid);
  if (!$next) {
    // No more questions — save winners and end
    set_question($conn, $session_id, null, 'ended');
    require_once __DIR__ . '/../includes/winners.php';
    $winners = save_session_winners($conn, $session_id, 3);
    jresp(true, ['state' => 'ended', 'winners' => $winners]);
  }

  $cd = (int)($session['pre_question_countdown'] ?? 3);
  set_starting($conn, $session_id, (int)$next['id'], $cd);
  jresp(true, ['state' => 'starting', 'question_id' => (int)$next['id'], 'countdown_sec' => $cd]);
}

if ($action === 'end') {
  // flip to ended
  set_question($conn, $session_id, null, 'ended');

  // OPTIONAL: snapshot winners now so UI can show them immediately
  // Requires /includes/winners.php from earlier step
  // (safe even if you skip; just comment out these 4 lines)
  require_once __DIR__ . '/../includes/winners.php';
  $winners = save_session_winners($conn, $session_id, 3);

  jresp(true, ['state' => 'ended', 'winners' => $winners]);
}

jresp(false, ['error' => 'unknown action'], 400);