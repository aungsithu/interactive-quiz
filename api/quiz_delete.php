<?php
require_once __DIR__ . '/../includes/db.php';
$quiz_id = (int)($_POST['quiz_id'] ?? 0);
if($quiz_id<=0) jresp(false,['error'=>'quiz_id required'],400);
$conn->query("DELETE FROM quizzes WHERE id=$quiz_id");
jresp(true);
