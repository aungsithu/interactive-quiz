<?php
// /api/session_feature.php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../includes/admin_auth.php';
admin_require_login();
require_once __DIR__ . '/../includes/db.php';

/* Simple JSON helper (used everywhere) */
if (!function_exists('jresp')) {
  function jresp($ok, $data = [], $code = 200) {
    http_response_code($code);
    echo json_encode(['ok' => $ok] + $data);
    exit;
  }
}

$session_id = (int)($_POST['session_id'] ?? 0);
$feature    = (int)($_POST['feature'] ?? 0);

if ($session_id <= 0) {
  jresp(false, ['error' => 'Missing session_id']);
}

/* --- update DB --- */
if ($feature === 1) {
  // Only one session can be featured at once
  $conn->query("UPDATE sessions SET is_featured = 0");
  $stmt = $conn->prepare("UPDATE sessions SET is_featured = 1 WHERE id = ?");
  $stmt->bind_param('i', $session_id);
  $stmt->execute();
  $stmt->close();
} else {
  $stmt = $conn->prepare("UPDATE sessions SET is_featured = 0 WHERE id = ?");
  $stmt->bind_param('i', $session_id);
  $stmt->execute();
  $stmt->close();
}

/* Return success */
jresp(true, ['featured' => $feature]);
