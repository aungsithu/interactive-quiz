<?php
// /api/my_summary.php  — per-player end summary (with speed tiebreakers)
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

function jerr($msg,$code=400){ http_response_code($code); echo json_encode(['ok'=>false,'error'=>$msg]); exit; }
function jok($data=[]){ echo json_encode(['ok'=>true]+$data); exit; }

$pin  = trim((string)($_GET['pin'] ?? ''));
$name = trim((string)($_GET['name'] ?? ''));
if ($pin==='' || $name==='') jerr('bad input');

$S = $conn->prepare("SELECT id, quiz_id, state FROM sessions WHERE pin_code=? LIMIT 1");
$S->bind_param('s',$pin);
$S->execute();
$session = $S->get_result()->fetch_assoc();
if (!$session) jerr('session not found',404);

$session_id = (int)$session['id'];
$quiz_id    = (int)$session['quiz_id'];

$P = $conn->prepare("SELECT id, score, total_ms FROM players WHERE session_id=? AND name=? LIMIT 1");
$P->bind_param('is',$session_id,$name);
$P->execute();
$player = $P->get_result()->fetch_assoc();
if (!$player) jerr('player not found',404);

$player_id = (int)$player['id'];
$myscore   = (int)$player['score'];
$myms      = (int)$player['total_ms'];

/* totals */
$tot = $conn->query("SELECT COUNT(*) AS c FROM questions WHERE quiz_id={$quiz_id}")->fetch_assoc()['c'] ?? 0;
$ans = $conn->query("SELECT COUNT(*) AS c FROM answers WHERE session_id={$session_id} AND player_id={$player_id}")->fetch_assoc()['c'] ?? 0;
$cor = $conn->query("SELECT COUNT(*) AS c FROM answers WHERE session_id={$session_id} AND player_id={$player_id} AND is_correct=1")->fetch_assoc()['c'] ?? 0;

/* ---------- rank with extended tiebreak ---------- */
$R = $conn->prepare("
  SELECT COUNT(*) + 1 AS r
  FROM (
    SELECT
      p.id,
      p.score,
      p.total_ms,
      MIN(CASE WHEN a.is_correct=1 THEN a.ms_from_start END) AS earliest_correct_ms,
      MIN(a.answered_at) AS first_answered_at
    FROM players p
    LEFT JOIN answers a
      ON a.session_id = p.session_id
     AND a.player_id  = p.id
    WHERE p.session_id = ?
    GROUP BY p.id, p.score, p.total_ms
  ) sub
  WHERE
    (sub.score > ?)
    OR (sub.score = ? AND sub.total_ms < ?)
    OR (sub.score = ? AND sub.total_ms = ? AND sub.earliest_correct_ms < (
         SELECT MIN(CASE WHEN a2.is_correct=1 THEN a2.ms_from_start END)
           FROM answers a2
          WHERE a2.session_id=? AND a2.player_id=?
       ))
    OR (sub.score = ? AND sub.total_ms = ? AND sub.earliest_correct_ms = (
         SELECT MIN(CASE WHEN a3.is_correct=1 THEN a3.ms_from_start END)
           FROM answers a3
          WHERE a3.session_id=? AND a3.player_id=?
       )
       AND sub.first_answered_at < (
         SELECT MIN(a4.answered_at)
           FROM answers a4
          WHERE a4.session_id=? AND a4.player_id=?
       ))
");
$R->bind_param(
  'iiiiiiiiiiiiii',
  $session_id,
  $myscore,
  $myscore, $myms,
  $myscore, $myms, $session_id, $player_id,
  $myscore, $myms, $session_id, $player_id,
  $session_id, $player_id
);
$R->execute();
$row = $R->get_result()->fetch_assoc();
$rank = $row ? (int)$row['r'] : null;

/* ---------- output ---------- */
jok([
  'total_questions' => (int)$tot,
  'answered'        => (int)$ans,
  'correct'         => (int)$cor,
  'score'           => (int)$myscore,
  'rank'            => (int)$rank,
]);
