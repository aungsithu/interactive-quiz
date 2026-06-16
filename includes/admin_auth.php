<?php
// includes/admin_auth.php  (DB-backed admin auth; app at domain root)
if (session_status() === PHP_SESSION_NONE) @session_start();

require_once __DIR__ . '/db.php'; // exposes $conn

/* ---------- Helpers ---------- */

/** Canonical login check */
function admin_is_logged(): bool {
  return !empty($_SESSION['admin_logged']) && !empty($_SESSION['admin_username']);
}

/** Aliases for compatibility */
function admin_logged_in(): bool { return admin_is_logged(); }
function admin_is_logged_in(): bool { return admin_is_logged(); } // <-- add this alias

/**
 * For JSON APIs: return 401 JSON instead of redirect+exit.
 */
function admin_require_json_auth(): void {
  if (!admin_is_logged()) { // <-- use the correct helper
    if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
    http_response_code(401);
    echo json_encode(['ok'=>false,'error'=>'Not logged in']);
    exit;
  }
}

/** Detect if the caller expects JSON (AJAX/fetch) */
function _wants_json(): bool {
  $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
  $xhr    = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
  return (stripos($accept, 'application/json') !== false) || (strtolower($xhr) === 'xmlhttprequest');
}

/** Absolute path to login at domain root */
function _login_path(): string {
  return '/admin/login.php';
}

/** Require admin session; JSON 401 for fetch or redirect for normal loads */
function admin_require_login(): void {
  if (admin_is_logged()) return;

  if (_wants_json()) {
    if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'not_authenticated']);
    exit;
  }

  $current = $_SERVER['REQUEST_URI'] ?? '/admin/quizzes.php';
  $to = _login_path() . '?redirect=' . urlencode($current);
  header("Location: {$to}");
  exit;
}

/* ---------- Login / Logout ---------- */

function admin_try_login(string $username, string $password): bool {
  global $conn;
  $stmt = $conn->prepare("SELECT id, username, pass_hash, is_active FROM admin_users WHERE username=? LIMIT 1");
  $stmt->bind_param('s', $username);
  $stmt->execute();
  $u = $stmt->get_result()->fetch_assoc();
  $stmt->close();

  if ($u && (int)$u['is_active'] === 1 && password_verify($password, $u['pass_hash'])) {
    session_regenerate_id(true);
    $_SESSION['admin_logged']   = true;
    $_SESSION['admin_user_id']  = (int)$u['id'];
    $_SESSION['admin_username'] = $u['username'];
    return true;
  }
  return false;
}

function admin_logout(): void {
  unset($_SESSION['admin_logged'], $_SESSION['admin_user_id'], $_SESSION['admin_username']);
}
