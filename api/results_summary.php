<?php
// /quiz/api/results_summary.php
require_once __DIR__ . '/../includes/db.php';
$pin = $_GET['pin'] ?? '';
if (!$pin) jresp(false, ['error'=>'missing pin'], 400);
$S = $conn->prepare("SELECT id, quiz_id FROM sessions WHERE pin_code=? LIMIT 1");
$S->bind_param('s', $pin);
$S->execute();
$sess = $S->get_result()->fetch_assoc();
if (!$sess) jresp(false, ['error'=>'session not found'], 404);
$session_id = (int)$sess['id'];
$quiz_id    = (int)$sess['quiz_id'];
$summary = [];
$qres = $conn->query("SELECT id, question_text FROM questions WHERE quiz_id={$quiz_id} ORDER BY question_order ASC");
while ($q = $qres->fetch_assoc()) {
  $qid = (int)$q['id'];
  // options (and mark which is correct)
  $opts = [];
  $opt_ids = [];
  $correct = null;
  $ores = $conn->query("SELECT id, option_text, is_correct FROM options WHERE question_id={$qid} ORDER BY option_order ASC");
  while ($o = $ores->fetch_assoc()) {
    $oid = (int)$o['id'];
    $opt_ids[] = $oid;
    $opts[$oid] = ['option_id'=>$oid, 'text'=>$o['option_text'], 'count'=>0];
    if ((int)$o['is_correct'] === 1) {
      $correct = ['id'=>$oid, 'text'=>$o['option_text']];
    }
  }
  if ($opt_ids) {
    $in = implode(',', $opt_ids);
    $cres = $conn->query("
      SELECT option_id, COUNT(*) c
      FROM answers
      WHERE session_id={$session_id} AND question_id={$qid} AND option_id IN ($in)
      GROUP BY option_id
    ");
    while ($c = $cres->fetch_assoc()) {
      $oid = (int)$c['option_id'];
      if (isset($opts[$oid])) $opts[$oid]['count'] = (int)$c['c'];
    }
  }
  $summary[] = [
    'question_id'   => $qid,
    'question_text' => $q['question_text'],
    'correct'       => $correct,
    'options'       => array_values($opts),
  ];
}
jresp(true, ['summary'=>$summary]);
