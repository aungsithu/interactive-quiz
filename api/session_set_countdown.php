<?php
// /api/session_set_countdown.php — set pre_question_countdown for a session
declare(strict_types=1);
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');

if (!function_exists('jresp')) {
  function jresp(bool $ok, array $data = [], int $code = 200): void {
    http_response_code($code);
    echo json_encode(['ok' => $ok] + $data, JSON_UNESCAPED_UNICODE);
    exit;
  }
}

admin_require_login();

$sid = (int)($_POST['session_id'] ?? 0);
$val = (int)($_POST['countdown'] ?? 3);

if ($sid <= 0) jresp(false, ['error' => 'Missing session_id'], 400);
$val = max(0, min(10, $val));

$u = $conn->prepare("UPDATE sessions SET pre_question_countdown=? WHERE id=? LIMIT 1");
$u->bind_param('ii', $val, $sid);
$u->execute();
$u->close();

jresp(true, ['countdown' => $val]);