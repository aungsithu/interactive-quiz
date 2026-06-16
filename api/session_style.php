<?php
// /api/session_style.php
declare(strict_types=1);
require_once __DIR__ . '/../includes/admin_auth.php';
admin_require_login();
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json');

$session_id = (int)($_POST['session_id'] ?? 0);
$style = trim((string)($_POST['style'] ?? ''));

if ($session_id <= 0 || !in_array($style, ['default','simple'], true)) {
  echo json_encode(['ok'=>false, 'error'=>'Bad input']); exit;
}

if (isset($conn) && $conn instanceof mysqli) {
  $stmt = $conn->prepare("UPDATE sessions SET player_style=? WHERE id=?");
  $stmt->bind_param('si', $style, $session_id);
  $ok = $stmt->execute();
  $stmt->close();
} else {
  // PDO
  /** @var PDO $conn */
  $stmt = $conn->prepare("UPDATE sessions SET player_style=:s WHERE id=:i");
  $ok = $stmt->execute([':s'=>$style, ':i'=>$session_id]);
}

echo json_encode(['ok'=> (bool)$ok]);
