<?php
require_once __DIR__ . '/../includes/db.php';
$pin = $_GET['pin'] ?? '';
$s = $conn->prepare("SELECT id FROM sessions WHERE pin_code=?");
$s->bind_param('s',$pin);
$s->execute();
$ses = $s->get_result()->fetch_assoc();
if(!$ses) jresp(false, ['error'=>'Session not found'], 404);
$session_id = (int)$ses['id'];

$rows=[];
$r=$conn->query("SELECT name,score FROM players WHERE session_id=$session_id ORDER BY score DESC,id ASC");
while($row=$r->fetch_assoc()) $rows[]=$row;
jresp(true, ['leaderboard'=>$rows]);
