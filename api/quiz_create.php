<?php
require_once __DIR__ . '/../includes/db.php';
$title = trim($_POST['title'] ?? '');
if($title==='') jresp(false, ['error'=>'Title required'], 400);
$stmt=$conn->prepare("INSERT INTO quizzes (title) VALUES (?)");
$stmt->bind_param('s',$title);
if(!$stmt->execute()) jresp(false,['error'=>$conn->error],500);
jresp(true, ['quiz_id'=>$conn->insert_id]);
