<?php
require_once __DIR__ . '/../includes/db.php';
$quiz_id = (int)($_POST['quiz_id'] ?? 0);
$title   = trim($_POST['title'] ?? '');
if($quiz_id<=0 || $title==='') jresp(false,['error'=>'Missing'],400);
$stmt=$conn->prepare("UPDATE quizzes SET title=? WHERE id=?");
$stmt->bind_param('si',$title,$quiz_id);
$stmt->execute();
jresp(true);
