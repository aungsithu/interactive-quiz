<?php
// /api/session_set_lb_limit.php
require_once __DIR__ . '/../includes/admin_auth.php';
admin_require_login();
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

$sid   = (int)($_POST['session_id'] ?? 0);
$limit = (int)($_POST['limit'] ?? 20);

if ($sid <= 0) { echo json_encode(['ok'=>false,'error'=>'Invalid session']); exit; }
if (!in_array($limit, [20, 40, 60, 100, 0])) { echo json_encode(['ok'=>false,'error'=>'Invalid limit']); exit; }

// Ensure column exists
$conn->query("ALTER TABLE sessions ADD COLUMN IF NOT EXISTS leaderboard_limit TINYINT UNSIGNED NOT NULL DEFAULT 20");

$st = $conn->prepare("UPDATE sessions SET leaderboard_limit=? WHERE id=?");
$st->bind_param('ii', $limit, $sid);
$ok = $st->execute();
$st->close();

echo json_encode(['ok' => $ok]);