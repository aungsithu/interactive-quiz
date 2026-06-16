<?php
require_once __DIR__ . '/../includes/admin_auth.php';

// Simple auto-base redirect (works in any folder)
$base = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
if ($base === '' || $base === '.') $base = '';
$BASE_URL = ($base ? '/' . trim($base, '/') . '/' : '/');

function u(string $path) {
  global $BASE_URL;
  return $BASE_URL . ltrim($path, '/');
}

// logout and go back to login
admin_logout();
header('Location: ' . u('admin/login.php'));
exit;
