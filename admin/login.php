<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/db.php';

$APP_FS   = str_replace('\\','/', realpath(dirname(__DIR__)));
$DOC_FS   = str_replace('\\','/', realpath($_SERVER['DOCUMENT_ROOT']));
$base     = rtrim(str_replace($DOC_FS, '', $APP_FS), '/');
$BASE_URL = ($base === '') ? '/' : $base . '/';

$redirect = $_GET['redirect'] ?? ($BASE_URL . 'admin/quizzes.php');
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $u = trim($_POST['user'] ?? '');
  $p = $_POST['pass'] ?? '';
  if (admin_try_login($u, $p)) {
    header("Location: " . $redirect);
    exit;
  } else {
    $error = 'Invalid username or password.';
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin Login — H.E.A.T. Quiz</title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700&display=swap" rel="stylesheet">
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

    body {
      min-height: 100vh;
      font-family: 'DM Sans', system-ui, sans-serif;
      background: #f8fafc;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 24px 16px;

      /* subtle dot grid background */
      background-color: #f1f5f9;
      background-image: radial-gradient(circle, #cbd5e1 1px, transparent 1px);
      background-size: 28px 28px;
    }

    .login-wrap {
      width: 100%;
      max-width: 420px;
    }

    /* Logo area */
    .login-logo {
      text-align: center;
      margin-bottom: 28px;
    }
    .login-logo img {
      height: 52px;
      width: auto;
    }

    /* Card */
    .login-card {
      background: #fff;
      border: 1px solid #e2e8f0;
      border-radius: 20px;
      padding: 36px 36px 32px;
      box-shadow:
        0 1px 3px rgba(15,23,42,.06),
        0 8px 32px rgba(15,23,42,.08),
        0 24px 56px rgba(15,23,42,.05);
    }

    .login-heading {
      font-size: 22px;
      font-weight: 700;
      color: #0f172a;
      letter-spacing: -.3px;
      margin-bottom: 4px;
    }
    .login-sub {
      font-size: 13.5px;
      color: #94a3b8;
      margin-bottom: 28px;
    }

    /* Error */
    .login-error {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 11px 14px;
      border-radius: 10px;
      background: #fef2f2;
      border: 1px solid #fecaca;
      color: #dc2626;
      font-size: 13.5px;
      font-weight: 600;
      margin-bottom: 20px;
    }

    /* Fields */
    .field {
      margin-bottom: 16px;
    }
    .field label {
      display: block;
      font-size: 12.5px;
      font-weight: 700;
      color: #475569;
      letter-spacing: .3px;
      text-transform: uppercase;
      margin-bottom: 6px;
    }
    .field input {
      width: 100%;
      padding: 11px 14px;
      font-size: 14.5px;
      font-family: 'DM Sans', sans-serif;
      color: #0f172a;
      background: #f8fafc;
      border: 1.5px solid #e2e8f0;
      border-radius: 10px;
      outline: none;
      transition: border-color .15s, box-shadow .15s, background .15s;
    }
    .field input:focus {
      border-color: #6366f1;
      background: #fff;
      box-shadow: 0 0 0 3px rgba(99,102,241,.12);
    }
    .field input::placeholder { color: #cbd5e1; }

    /* Submit */
    .btn-login {
      width: 100%;
      margin-top: 8px;
      padding: 12px;
      font-size: 15px;
      font-weight: 700;
      font-family: 'DM Sans', sans-serif;
      color: #fff;
      background: linear-gradient(135deg, #6366f1, #818cf8);
      border: none;
      border-radius: 10px;
      cursor: pointer;
      box-shadow: 0 4px 14px rgba(99,102,241,.32);
      transition: transform .12s, box-shadow .12s, filter .12s;
      letter-spacing: .01em;
    }
    .btn-login:hover {
      transform: translateY(-1px);
      box-shadow: 0 6px 20px rgba(99,102,241,.40);
      filter: brightness(1.04);
    }
    .btn-login:active { transform: translateY(0); }

    /* Footer note */
    .login-footer {
      text-align: center;
      margin-top: 20px;
      font-size: 12px;
      color: #94a3b8;
    }
  </style>
</head>
<body>
  <div class="login-wrap">

    <div class="login-logo">
      <img src="<?= ($BASE_URL) ?>assets/images/htblack.png" alt="H.E.A.T. Quiz">
    </div>

    <div class="login-card">
      <div class="login-heading">Welcome back</div>
      <div class="login-sub">Sign in to the admin panel</div>

      <?php if ($error): ?>
        <div class="login-error">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
          <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <form method="post">
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

        <div class="field">
          <label for="user">Username</label>
          <input id="user" type="text" name="user" placeholder="Enter username" required autofocus>
        </div>

        <div class="field">
          <label for="pass">Password</label>
          <input id="pass" type="password" name="pass" placeholder="••••••••••" required>
        </div>

        <button type="submit" class="btn-login">Sign in</button>
      </form>
    </div>

    <div class="login-footer">
      © <?= date('Y') ?> Health Education &amp; Academic Thailand Co., Ltd.
    </div>

  </div>
</body>
</html>