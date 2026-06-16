<?php
// admin/seed_admin.php  (run once to create initial admin)
// visit: http://localhost/quiz/admin/seed_admin.php
require_once __DIR__ . '/../includes/db.php';

$already = $conn->query("SELECT COUNT(*) FROM admin_users")->fetch_row()[0] ?? 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if ($already > 0) { die('Admin already exists. Delete/disable this file.'); }
  $u = trim($_POST['username'] ?? '');
  $p = $_POST['password'] ?? '';
  if ($u === '' || $p === '') { $err = 'Username and password required.'; }
  else {
    $hash = password_hash($p, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("INSERT INTO admin_users (username, pass_hash) VALUES (?,?)");
    $stmt->bind_param('ss', $u, $hash);
    if ($stmt->execute()) {
      echo '<div style="font-family:system-ui;padding:20px">✅ Admin created. <a href="login.php">Go to login</a>. Now delete <code>seed_admin.php</code>.</div>';
      exit;
    } else { $err = 'DB error: '.$conn->error; }
  }
}
?>
<!doctype html><meta charset="utf-8">
<title>Seed Admin</title>
<style>body{font-family:system-ui;padding:24px;max-width:480px;margin:auto}</style>
<h2>First-time Admin Setup</h2>
<?php if ($already>0): ?>
  <p>⚠️ An admin already exists. Delete this file (<code>seed_admin.php</code>).</p>
<?php else: ?>
  <?php if (!empty($err)) echo '<p style="color:#b00">'.$err.'</p>'; ?>
  <form method="post">
    <label>Username</label><br>
    <input name="username" required style="width:100%;padding:8px"><br><br>
    <label>Password</label><br>
    <input type="password" name="password" required style="width:100%;padding:8px"><br><br>
    <button style="padding:10px 16px">Create Admin</button>
  </form>
<?php endif; ?>
