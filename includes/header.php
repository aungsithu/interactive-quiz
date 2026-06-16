<?php
// includes/header.php
require_once __DIR__ . '/admin_auth.php'; // safe include (no output)
if (!function_exists('admin_is_logged')) {
  function admin_is_logged(){ return false; }
}

/* --- App base URL from filesystem paths --- */
$APP_FS   = str_replace('\\','/', realpath(dirname(__DIR__)));          // …/your-app
$DOC_FS   = str_replace('\\','/', realpath($_SERVER['DOCUMENT_ROOT'])); // …/public_html
$base     = rtrim(str_replace($DOC_FS, '', $APP_FS), '/');              // '' or '/quiz'
$BASE_URL = ($base === '') ? '/' : $base . '/';

/* small helper to build URLs under the app base */
function u(string $path) {
  global $BASE_URL;
  return $BASE_URL . ltrim($path, '/');
}

/* Page context */
$here = basename($_SERVER['SCRIPT_NAME']); // e.g. index.php, join.php
function nav_active($files){ global $here; return in_array($here, (array)$files, true) ? 'active' : ''; }

/* ---- Compact/user mode flag (center logo, no menus) ---- */
$compact = !empty($compactHeader);   // set $compactHeader=true from page to enable
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title><?= htmlspecialchars($pageTitle ?? 'H.E.A.T.'); ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root { --brand:#0ea5e9; }
    body { background:#f7f8fa; }
    .brand { color:var(--brand); font-weight:800; letter-spacing:.2px }
    .card-soft { border:none; border-radius:16px; box-shadow:0 8px 30px rgba(0,0,0,.06); }
    .pin-badge { font-weight:700; letter-spacing:.15em; }
    .nav-link.active, .btn.active { pointer-events:none; }
    /* Compact header tweaks */
    <?php if ($compact): ?>
    .navbar .navbar-toggler { display:none !important; }
    .navbar .navbar-collapse { display:none !important; }
    .navbar .container { justify-content:center; }
    .navbar-brand { margin:0 auto !important; }
    <?php endif; ?>
  </style>
</head>
<body>
<nav class="navbar <?= !empty($compactHeader) ? '' : 'navbar-expand-lg' ?> bg-white shadow-sm">
  <div class="container <?= $compact ? 'justify-content-center' : '' ?>">
    <a class="navbar-brand <?= $compact ? 'mx-auto' : '' ?>" href="<?= u('index.php') ?>">
      <img src="<?= u('assets/images/htblack.png') ?>" alt="H.E.A.T." height="40" style="max-height:40px;">
    </a>

    <?php if (!$compact): ?>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topnav" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div id="topnav" class="collapse navbar-collapse">
        <ul class="navbar-nav ms-auto align-items-center gap-2">
          <?php if (!admin_is_logged()): ?>
            <li class="nav-item">
              <a class="btn btn-outline-primary" href="<?= u('join.php') ?>">Join</a>
            </li>
          <?php endif; ?>
          <li class="nav-item dropdown">
            <a class="btn btn-outline-secondary dropdown-toggle" href="#" role="button"
               data-bs-toggle="dropdown" aria-expanded="false">
              Admin
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?= u('admin/quizzes.php') ?>">Quizzes</a></li>
              <li><a class="dropdown-item" href="<?= u('admin/sessions.php') ?>">Sessions</a></li>
            </ul>
          </li>
          <?php if (admin_is_logged()): ?>
            <li class="nav-item">
              <a class="btn btn-outline-danger" href="<?= u('admin/logout.php') ?>">Logout</a>
            </li>
          <?php else: ?>
            <li class="nav-item">
              <a class="btn btn-outline-success" href="<?= u('admin/login.php') ?>">Login</a>
            </li>
          <?php endif; ?>
        </ul>
      </div>
    <?php endif; ?>
  </div>
</nav>
<main class="container-fluid px-4 my-4">
