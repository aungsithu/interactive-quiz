<?php
// /api/submit_answer.php — accepts answer from a player (now also saves timing)
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

function jerr($msg, $code=400){ http_response_code($code); echo json_encode(['ok'=>false,'error'=>$msg]); exit; }
function jok($data=[]){ echo json_encode(['ok'=>true]+$data); exit; }

$option_id = (int)($_POST['option_id'] ?? 0);
$player_id = isset($_POST['player_id']) && $_POST['player_id'] !== '' ? (int)$_POST['player_id'] : null;
$pin       = trim($_POST['pin'] ?? '');
$name      = trim($_POST['name'] ?? '');

if ($option_id <= 0) jerr('bad input');

/* -------- resolve player -> session -------- */
$session_id = null;

if ($player_id) {
  $ps = $conn->prepare("SELECT session_id FROM players WHERE id=? LIMIT 1");
  $ps->bind_param('i', $player_id);
  $ps->execute();
  $prow = $ps->get_result()->fetch_assoc();
  if (!$prow) jerr('player not found',404);
  $session_id = (int)$prow['session_id'];
} else {
  if ($pin === '' || $name === '') jerr('bad input');
  $s = $conn->prepare("SELECT id FROM sessions WHERE pin_code=? LIMIT 1");
  $s->bind_param('s', $pin);
  $s->execute();
  $sr = $s->get_result()->fetch_assoc();
  if (!$sr) jerr('session not found',404);
  $session_id = (int)$sr['id'];

  $p = $conn->prepare("SELECT id FROM players WHERE session_id=? AND name=? LIMIT 1");
  $p->bind_param('is', $session_id, $name);
  $p->execute();
  $pr = $p->get_result()->fetch_assoc();
  if (!$pr) jerr('player not joined',403);
  $player_id = (int)$pr['id'];
}

/* -------- session state & timing -------- */
$GRACE = 2; // seconds
$S = $conn->prepare("
  SELECT s.state, s.current_question_id, s.question_started_us,
         q.time_limit_sec,
         -- raw remaining (can be negative)
         q.time_limit_sec - TIMESTAMPDIFF(SECOND, s.question_started_at, NOW()) AS left_raw
  FROM sessions s
  JOIN questions q ON q.id = s.current_question_id
  WHERE s.id=? LIMIT 1
");
$S->bind_param('i', $session_id);
$S->execute();
$st = $S->get_result()->fetch_assoc();
if (!$st) jerr('session not found',404);
if ($st['state'] !== 'question') jerr('not accepting answers now');

$current_qid = (int)$st['current_question_id'];
$raw_left    = (int)$st['left_raw'];

/* -------- find the correct option for this question -------- */
$QC = $conn->prepare("SELECT id, option_text FROM options WHERE question_id=? AND is_correct=1 LIMIT 1");
$QC->bind_param('i', $current_qid);
$QC->execute();
$correct = $QC->get_result()->fetch_assoc();
if (!$correct) jerr('no correct option configured',500);
$correct_id   = (int)$correct['id'];
$correct_text = (string)$correct['option_text'];

/* -------- validate submitted option belongs to this question -------- */
$O = $conn->prepare("SELECT id, question_id, is_correct FROM options WHERE id=? LIMIT 1");
$O->bind_param('i', $option_id);
$O->execute();
$opt = $O->get_result()->fetch_assoc();
if (!$opt) jerr('option not found',404);
if ((int)$opt['question_id'] !== $current_qid) jerr('wrong question');

/* -------- prevent double answer - return previous result -------- */
$A = $conn->prepare("SELECT is_correct FROM answers WHERE session_id=? AND player_id=? AND question_id=? LIMIT 1");
$A->bind_param('iii', $session_id, $player_id, $current_qid);
$A->execute();
if ($prev = $A->get_result()->fetch_assoc()) {
  jok([
    'answered'           => true,
    'already_answered'   => true,
    'is_correct'         => (bool)$prev['is_correct'],
    'correct_option_id'  => $correct_id,
    'correct_text'       => $correct_text
  ]);
}

/* -------- timeout (with small grace) -------- */
if ($raw_left < -$GRACE) {
  jok([
    'late'               => true,
    'answered'           => false,
    'is_correct'         => false,
    'correct_option_id'  => $correct_id,
    'correct_text'       => $correct_text
  ]);
}

/* -------- compute server-side ms_from_start (CHEAT-PROOF) -------- */
$ms_from_start = 0;

$limit_sec = (int)($st['time_limit_sec'] ?? 10);
$limit_ms  = max(1000, $limit_sec * 1000);

$start_us = (int)($st['question_started_us'] ?? 0);

if ($start_us > 0) {
    $now_us = (int) round(microtime(true) * 1000000);
    $ms_from_start = max(0, (int) floor(($now_us - $start_us) / 1000));
} else {
    // fallback (if question_started_us not set)
    $elapsed_sec = max(0, $limit_sec - max(0, $raw_left));
    $ms_from_start = $elapsed_sec * 1000;
}

// ✅ IMPORTANT: clamp to max question time
if ($ms_from_start > $limit_ms) {
    $ms_from_start = $limit_ms;
}

/* -------- record answer (still 0 points here) -------- */
$is_correct = (int)$opt['is_correct']; // 1 or 0
$Ins = $conn->prepare("
  INSERT INTO answers (session_id, player_id, question_id, option_id, is_correct, points_awarded, answered_at, ms_from_start)
  VALUES (?, ?, ?, ?, ?, 0, NOW(), ?)
");
$Ins->bind_param('iiiiii', $session_id, $player_id, $current_qid, $option_id, $is_correct, $ms_from_start);
$Ins->execute();

/* -------- OPTIONAL: keep players.score & total_ms up-to-date for live leaderboard -------- */
$Upd = $conn->prepare("
  UPDATE players p
  JOIN (
    SELECT player_id,
           COALESCE(SUM(is_correct),0) AS score_sum,
           COALESCE(SUM(CASE WHEN is_correct=1 THEN ms_from_start ELSE 0 END),0) AS total_ms_sum
    FROM answers
    WHERE session_id=?
    GROUP BY player_id
  ) a ON a.player_id = p.id
  SET p.score = a.score_sum,
      p.total_ms = a.total_ms_sum
  WHERE p.session_id = ?
");
$Upd->bind_param('ii', $session_id, $session_id);
$Upd->execute();

/* -------- respond with correctness & the correct option -------- */
jok([
  'answered'           => true,
  'is_correct'         => (bool)$is_correct,
  'correct_option_id'  => $correct_id,
  'correct_text'       => $correct_text,
  // (optional) expose for debugging:
  // 'ms_from_start'   => $ms_from_start
]);
