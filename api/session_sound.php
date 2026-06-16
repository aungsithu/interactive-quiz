<?php
// /api/session_sound.php — Save audience sound settings (admin only, JSON)
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

ini_set('display_errors', '0');
error_reporting(0);

require_once __DIR__ . '/../includes/admin_auth.php'; // starts session + auth helpers
require_once __DIR__ . '/../includes/db.php';

// ✅ Must be POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['ok' => false, 'error' => 'METHOD_NOT_ALLOWED']);
  exit;
}

// ✅ Must be logged in as admin (JSON 401 if not)
admin_require_json_auth();

// ✅ Validate inputs
$session_id = isset($_POST['session_id']) ? (int)$_POST['session_id'] : 0;
$enabled    = isset($_POST['enabled'])    ? (int)$_POST['enabled']    : 1;
$volume     = isset($_POST['volume'])     ? (float)$_POST['volume']   : 0.7;

if ($session_id <= 0) {
  http_response_code(400);
  echo json_encode(['ok' => false, 'error' => 'INVALID_SESSION_ID']);
  exit;
}

$enabled = ($enabled === 1) ? 1 : 0;
if (!is_finite($volume)) $volume = 0.7;
if ($volume < 0) $volume = 0;
if ($volume > 1) $volume = 1;

// ✅ Update DB
$stmt = $conn->prepare("
  UPDATE sessions
  SET audience_sound_enabled = ?, audience_sound_volume = ?
  WHERE id = ?
  LIMIT 1
");
if (!$stmt) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'PREPARE_FAILED']);
  exit;
}

$stmt->bind_param('idi', $enabled, $volume, $session_id);

if (!$stmt->execute()) {
  http_response_code(500);
  echo json_encode(['ok' => false, 'error' => 'DB_UPDATE_FAILED']);
  exit;
}

echo json_encode([
  'ok'         => true,
  'session_id' => $session_id,
  'enabled'    => $enabled,
  'volume'     => $volume,
]);
exit;
