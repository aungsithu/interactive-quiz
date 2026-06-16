<?php
// /api/question_update_meta.php
// Update time (seconds) and points for a given question (admin only)

declare(strict_types=1);
require_once __DIR__ . '/../includes/admin_auth.php';
admin_require_login();
require_once __DIR__ . '/../includes/db.php';
header('Content-Type: application/json; charset=utf-8');

/* small helper */
if (!function_exists('jresp')) {
  function jresp($ok, $data = [], $code = 200) {
    http_response_code($code);
    echo json_encode(['ok' => $ok] + $data);
    exit;
  }
}

/* -------- inputs -------- */
$qid  = (int)($_POST['question_id'] ?? 0);
$secs = (int)($_POST['time_limit_sec'] ?? 0);
$pts  = (int)($_POST['points'] ?? 0);

if ($qid <= 0) {
  jresp(false, ['error' => 'Missing question_id'], 400);
}

/* Sanitize values */
if ($secs < 3)   $secs = 3;     // minimum 3 seconds
if ($secs > 300) $secs = 300;   // maximum 5 minutes
if ($pts  < 0)   $pts  = 0;

/* -------- update -------- */
$stmt = $conn->prepare("UPDATE questions SET time_limit_sec = ?, points = ? WHERE id = ?");
$stmt->bind_param('iii', $secs, $pts, $qid);
$ok = $stmt->execute();
$stmt->close();

/* -------- output -------- */
if ($ok) {
  jresp(true, [
    'question_id'    => $qid,
    'time_limit_sec' => $secs,
    'points'         => $pts
  ]);
} else {
  jresp(false, ['error' => 'Database update failed']);
}
