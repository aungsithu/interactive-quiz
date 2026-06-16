<?php
require_once __DIR__.'/../includes/db.php';
require_once __DIR__.'/../includes/admin_auth.php'; // optional, but recommended
// admin_require_login(); // uncomment if your API is protected by login

$qid = (int)($_POST['question_id'] ?? 0);
$oid = (int)($_POST['option_id']   ?? 0);
if ($qid <= 0 || $oid <= 0) jresp(false, ['error'=>'bad input'], 400);

// Ensure the option belongs to the question
$chk = $conn->prepare("SELECT 1 FROM options WHERE id=? AND question_id=?");
$chk->bind_param('ii',$oid,$qid);
$chk->execute();
if (!$chk->get_result()->fetch_row()) jresp(false, ['error'=>'option mismatch'], 400);

$conn->begin_transaction();
try {
  $stmt = $conn->prepare("UPDATE options SET is_correct=0 WHERE question_id=?");
  $stmt->bind_param('i',$qid);
  $stmt->execute();

  $stmt = $conn->prepare("UPDATE options SET is_correct=1 WHERE id=?");
  $stmt->bind_param('i',$oid);
  $stmt->execute();

  $conn->commit();
  jresp(true, ['ok'=>true]);
} catch (Throwable $e) {
  $conn->rollback();
  jresp(false, ['error'=>'db error'], 500);
}
