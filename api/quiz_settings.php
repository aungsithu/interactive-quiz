<?php
// /api/quiz_settings.php — get or save global appearance settings
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json');

// Ensure table exists
$conn->query("CREATE TABLE IF NOT EXISTS quiz_settings (
  `key` VARCHAR(80) NOT NULL PRIMARY KEY,
  `value` TEXT NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

function get_all_settings(mysqli $conn): array {
  $defaults = [
    'bg_type'          => 'image',
    'bg_solid_color'   => '#1e1b4b',
    'bg_image'         => '/assets/images/bg_quiz4.jpg',
    'bg_overlay'       => 'rgba(10,15,31,0.15)',
    'card_bg'          => 'rgba(255,255,255,0.28)',
    'card_border'      => 'rgba(15,23,42,0.12)',
    'text_primary'     => '#0f172a',
    'text_white'       => '#ffffff',
    'accent_color'     => '#6366f1',
    'answer_a_color'   => '#ef4444',
    'answer_b_color'   => '#3b82f6',
    'answer_c_color'   => '#f59e0b',
    'answer_d_color'   => '#22c55e',
    'timer_color'      => '#ffffff',
    'lobby_pin_color'  => '#ffffff',
    'lobby_bg_panel'   => 'linear-gradient(145deg,#1e1b4b,#312e81)',
    'play_card_bg'     => 'rgba(255,255,255,0.22)',
    'play_btn_correct' => '#22c55e',
    'play_btn_wrong'   => '#ef4444',
  ];
  $res = $conn->query("SELECT `key`, `value` FROM quiz_settings");
  if ($res) {
    while ($r = $res->fetch_assoc()) {
      $defaults[$r['key']] = $r['value'];
    }
  }
  return $defaults;
}

// GET — return all settings
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  echo json_encode(['ok' => true, 'settings' => get_all_settings($conn)]);
  exit;
}

// POST — save settings (admin only)
require_once __DIR__ . '/../includes/admin_auth.php';
admin_require_login();

$data = $_POST;
if (empty($data)) {
  $data = json_decode(file_get_contents('php://input'), true) ?? [];
}

$allowed = ['bg_type','bg_solid_color','bg_image','bg_overlay','card_bg','card_border','text_primary','text_white',
  'accent_color','answer_a_color','answer_b_color','answer_c_color','answer_d_color',
  'timer_color','lobby_pin_color','lobby_bg_panel','play_card_bg','play_btn_correct','play_btn_wrong'];

$st = $conn->prepare("INSERT INTO quiz_settings (`key`, `value`) VALUES (?,?) ON DUPLICATE KEY UPDATE `value`=VALUES(`value`), updated_at=NOW()");
$saved = 0;
foreach ($allowed as $k) {
  if (!isset($data[$k])) continue;
  $v = substr(trim((string)$data[$k]), 0, 500);
  $st->bind_param('ss', $k, $v);
  $st->execute();
  $saved++;
}
$st->close();

echo json_encode(['ok' => true, 'saved' => $saved, 'settings' => get_all_settings($conn)]);