<?php
require_once __DIR__ . '/../includes/db.php';
$quiz_id = (int)($_POST['quiz_id'] ?? 0);
$text    = trim($_POST['question_text'] ?? '');
$secs    = max(5, (int)($_POST['time_limit_sec'] ?? 15));
$points  = max(0, (int)($_POST['points'] ?? 1000));
if($quiz_id<=0 || $text==='') jresp(false,['error'=>'Missing'],400);

$ord = $conn->query("SELECT COALESCE(MAX(question_order),0)+1 AS n FROM questions WHERE quiz_id=$quiz_id")->fetch_assoc()['n'];
$stmt=$conn->prepare("INSERT INTO questions (quiz_id,question_text,time_limit_sec,points,question_order) VALUES (?,?,?,?,?)");
$stmt->bind_param('isiii',$quiz_id,$text,$secs,$points,$ord);
$stmt->execute();
jresp(true, ['question_id'=>$conn->insert_id]);
