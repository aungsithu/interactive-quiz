<?php
require_once __DIR__ . '/../includes/db.php';
$qid = (int)($_POST['question_id'] ?? 0);
if($qid<=0) jresp(false,['error'=>'question_id required'],400);
$conn->query("DELETE FROM questions WHERE id=$qid");
jresp(true);
