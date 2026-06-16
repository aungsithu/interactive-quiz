<?php
// /api/winners_for_session.php
require_once __DIR__ . '/../includes/admin_auth.php';
admin_require_login();
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

$session_id = (int)($_GET['sid'] ?? 0);
if ($session_id <= 0) { echo json_encode(['ok'=>false,'error'=>'bad sid']); exit; }

$W = $conn->prepare("
  SELECT rank, player_name, score, total_ms, saved_at
  FROM session_winners
  WHERE session_id=?
  ORDER BY rank ASC
");
$W->bind_param('i', $session_id);
$W->execute();
$res = $W->get_result();
$rows = [];
while ($r = $res->fetch_assoc()) $rows[] = $r;
$W->close();

echo json_encode(['ok'=>true,'winners'=>$rows]);
