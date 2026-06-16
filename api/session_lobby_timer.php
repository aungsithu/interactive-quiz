<?php
// /api/session_lobby_timer.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

// Hardened: convert any warning/notice/fatal to JSON
$__printed = false;
ob_start();
register_shutdown_function(function() use (&$__printed){
    if ($__printed) return;
    $err = error_get_last();
    ob_end_clean();
    if ($err) {
        http_response_code(500);
        echo json_encode(['ok'=>false, 'error'=>'Server error: '.$err['message']]);
    } else {
        http_response_code(500);
        echo json_encode(['ok'=>false, 'error'=>'Empty response']);
    }
});
set_error_handler(function($no,$str,$file,$line){ throw new ErrorException($str, 0, $no, $file, $line); });
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/db.php';

// JSON auth (no redirects)
if (function_exists('admin_require_json_auth')) {
  admin_require_json_auth();
} else {
  if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
  if (empty($_SESSION['admin_logged'])) {
    http_response_code(401);
    echo json_encode(['ok'=>false,'error'=>'Not logged in']); $GLOBALS['__printed']=true; exit;
  }
}

// ----- single helper (do NOT duplicate) -----
function json_exit(bool $ok, array $data = [], int $code = 200){
  $GLOBALS['__printed'] = true;
  http_response_code($code);
  echo json_encode(['ok'=>$ok] + $data);
  exit;
}

// Inputs
$session_id = (int)($_POST['session_id'] ?? 0);
$minutesRaw = trim((string)($_POST['minutes'] ?? ''));
$minutes    = ($minutesRaw === '' ? null : max(0, (int)$minutesRaw));
if ($session_id <= 0) json_exit(false, ['error'=>'Missing session_id'], 400);

// Ensure schema (safe if already present)
try { $conn->query("ALTER TABLE sessions ADD COLUMN IF NOT EXISTS join_duration_min INT NULL"); } catch (Throwable $e) {}
try { $conn->query("SELECT join_cutoff_at FROM sessions LIMIT 1"); }
catch (Throwable $e) { $conn->query("ALTER TABLE sessions ADD COLUMN join_cutoff_at DATETIME NULL"); }

// Require LOBBY
$st = $conn->prepare("SELECT id, state FROM sessions WHERE id=?");
$st->bind_param('i', $session_id);
$st->execute();
$sess = $st->get_result()->fetch_assoc();
$st->close();
if (!$sess) json_exit(false, ['error'=>'Session not found'], 404);
if (strtolower((string)$sess['state']) !== 'lobby') {
  json_exit(false, ['error'=>'You can only set the join timer while in LOBBY.']);
}

// Clear or set
if ($minutes === null || $minutes === 0) {
  $u = $conn->prepare("UPDATE sessions SET join_duration_min=NULL, join_cutoff_at=NULL WHERE id=?");
  $u->bind_param('i', $session_id);
  $u->execute();
  $u->close();
  json_exit(true, ['minutes'=>0, 'seconds_left'=>null, 'message'=>'Lobby timer cleared.']);
}

if ($minutes > 240) $minutes = 240;
$u = $conn->prepare("UPDATE sessions SET join_duration_min=?, join_cutoff_at = DATE_ADD(NOW(), INTERVAL ? MINUTE) WHERE id=?");
$u->bind_param('iii', $minutes, $minutes, $session_id);
$u->execute();
$u->close();

$q = $conn->prepare("SELECT GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), join_cutoff_at)) AS left_sec FROM sessions WHERE id=?");
$q->bind_param('i', $session_id);
$q->execute();
$left = (int)($q->get_result()->fetch_assoc()['left_sec'] ?? 0);
$q->close();

json_exit(true, ['minutes'=>$minutes, 'seconds_left'=>$left, 'message'=>"Lobby timer set to {$minutes} min."]);
