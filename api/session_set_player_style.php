<?php
// /api/session_set_player_style.php
require_once __DIR__ . '/../includes/admin_auth.php';
admin_require_login(); // only admins can change
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

$id    = (int)($_POST['session_id'] ?? 0);
$style = trim((string)($_POST['player_style'] ?? ''));

$allowed = ['default','simple'];
if ($id <= 0 || !in_array($style, $allowed, true)) {
  echo json_encode(['ok'=>false, 'error'=>'Invalid params']); exit;
}

$U = $conn->prepare("UPDATE sessions SET player_style=? WHERE id=? LIMIT 1");
$U->bind_param('si', $style, $id);
$ok = $U->execute();
$U->close();

echo json_encode(['ok'=>$ok]);
