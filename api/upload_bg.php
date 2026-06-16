<?php
// /api/upload_bg.php — Upload a background image for quiz appearance
require_once __DIR__ . '/../includes/admin_auth.php';
admin_require_login();

header('Content-Type: application/json');

$uploadDir = __DIR__ . '/../assets/images/';
$maxSize   = 5 * 1024 * 1024; // 5MB
$allowed   = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];

if (empty($_FILES['bg_file'])) {
  echo json_encode(['ok' => false, 'error' => 'No file uploaded']);
  exit;
}

$f = $_FILES['bg_file'];

if ($f['error'] !== UPLOAD_ERR_OK) {
  $errMap = [
    UPLOAD_ERR_INI_SIZE   => 'File too large (server limit)',
    UPLOAD_ERR_FORM_SIZE  => 'File too large',
    UPLOAD_ERR_PARTIAL    => 'Upload incomplete',
    UPLOAD_ERR_NO_FILE    => 'No file sent',
    UPLOAD_ERR_NO_TMP_DIR => 'No temp directory',
    UPLOAD_ERR_CANT_WRITE => 'Cannot write file',
  ];
  echo json_encode(['ok' => false, 'error' => $errMap[$f['error']] ?? 'Upload error ' . $f['error']]);
  exit;
}

if ($f['size'] > $maxSize) {
  echo json_encode(['ok' => false, 'error' => 'File too large (max 5MB)']);
  exit;
}

$mime = mime_content_type($f['tmp_name']);
if (!in_array($mime, $allowed)) {
  echo json_encode(['ok' => false, 'error' => 'Only JPG, PNG, WebP, GIF allowed']);
  exit;
}

$ext = match($mime) {
  'image/jpeg', 'image/jpg' => 'jpg',
  'image/png'  => 'png',
  'image/webp' => 'webp',
  'image/gif'  => 'gif',
  default      => 'jpg'
};

$filename = 'bg_custom_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$dest     = $uploadDir . $filename;

if (!move_uploaded_file($f['tmp_name'], $dest)) {
  echo json_encode(['ok' => false, 'error' => 'Could not save file']);
  exit;
}

$webPath = '/assets/images/' . $filename;
echo json_encode(['ok' => true, 'path' => $webPath, 'filename' => $filename]);