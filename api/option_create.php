<?php
require_once __DIR__ . '/../includes/db.php';
$qid = (int)($_POST['question_id'] ?? 0);
$text= trim($_POST['option_text'] ?? '');
if($qid<=0 || $text==='') jresp(false,['error'=>'Missing'],400);
$ord = $conn->query("SELECT COALESCE(MAX(option_order),0)+1 AS n FROM options WHERE question_id=$qid")->fetch_assoc()['n'];
$stmt=$conn->prepare("INSERT INTO options (question_id, option_text, option_order) VALUES (?,?,?)");
$stmt->bind_param('isi',$qid,$text,$ord);
$stmt->execute();
jresp(true, ['option_id'=>$conn->insert_id]);
