<?php
// includes/admin_header.php — Admin sidebar layout
// Note: admin_auth.php and admin_require_login() are already called by each page before this include
require_once __DIR__ . '/admin_auth.php'; // safe: require_once won't double-load

$here = basename($_SERVER['SCRIPT_NAME']);

if (!function_exists('admin_nav_active')) {
  function admin_nav_active(string|array $files): string {
    global $here;
    return in_array($here, (array)$files, true) ? 'active' : '';
  }
}

$adminNav = [
  [
    'label' => 'Sessions',
    'icon'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>',
    'href'  => '/admin/sessions.php',
    'pages' => ['sessions.php'],
  ],
  [
    'label' => 'Quizzes',
    'icon'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>',
    'href'  => '/admin/quizzes.php',
    'pages' => ['quizzes.php','quiz_edit.php'],
  ],
  [
    'label' => 'Leaderboard',
    'icon'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>',
    'href'  => '/admin/leaderboard.php',
    'pages' => ['leaderboard.php'],
  ],
  [
    'label' => 'Winners',
    'icon'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>',
    'href'  => '/admin/winners.php',
    'pages' => ['winners.php'],
  ],
  [
    'label' => 'Appearance',
    'icon'  => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
    'href'  => '/admin/settings.php',
    'pages' => ['settings.php'],
  ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?= htmlspecialchars($pageTitle ?? 'Admin — H.E.A.T. Quiz') ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,500;9..40,600;9..40,700;9..40,800;9..40,900&display=swap" rel="stylesheet">
  <style>
  *, *::before, *::after { box-sizing: border-box; }

  :root {
    --sb-w: 240px;
    --sb-bg: #18181b;
    --sb-border: rgba(255,255,255,.07);
    --sb-text: #a1a1aa;
    --sb-text-active: #ffffff;
    --sb-active-bg: rgba(99,102,241,.18);
    --sb-active-border: #6366f1;
    --sb-hover-bg: rgba(255,255,255,.05);
    --top-h: 56px;
    --accent: #6366f1;
    --page-bg: #f1f5f9;
  }

  html, body { height: 100%; margin: 0; font-family: 'DM Sans', system-ui, sans-serif; background: var(--page-bg); }

  /* ── Sidebar ── */
  #adminSidebar {
    position: fixed;
    top: 0; left: 0; bottom: 0;
    width: var(--sb-w);
    background: var(--sb-bg);
    border-right: 1px solid var(--sb-border);
    display: flex;
    flex-direction: column;
    z-index: 1040;
    transition: transform .25s cubic-bezier(.4,0,.2,1);
  }

  .sb-logo {
    padding: 18px 20px 16px;
    border-bottom: 1px solid var(--sb-border);
    flex-shrink: 0;
  }
  .sb-logo img { height: 34px; width: auto; filter: brightness(0) invert(1); opacity: .92; }

  .sb-nav {
    flex: 1 1 auto;
    overflow-y: auto;
    padding: 10px 10px;
  }
  .sb-section-label {
    font-size: 10px;
    font-weight: 800;
    letter-spacing: .12em;
    text-transform: uppercase;
    color: #52525b;
    padding: 14px 10px 6px;
  }
  .sb-link {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 9px 12px;
    border-radius: 10px;
    color: var(--sb-text);
    text-decoration: none;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 2px;
    border-left: 2.5px solid transparent;
    transition: background .12s, color .12s, border-color .12s;
  }
  .sb-link:hover { background: var(--sb-hover-bg); color: #e4e4e7; }
  .sb-link.active {
    background: var(--sb-active-bg);
    color: var(--sb-text-active);
    border-left-color: var(--sb-active-border);
  }
  .sb-link svg { flex-shrink: 0; opacity: .75; }
  .sb-link.active svg { opacity: 1; }

  .sb-footer {
    padding: 14px 12px;
    border-top: 1px solid var(--sb-border);
    flex-shrink: 0;
  }
  .sb-logout {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    padding: 9px 12px;
    border-radius: 10px;
    color: #f87171;
    background: none;
    border: none;
    font-size: 14px;
    font-weight: 600;
    font-family: 'DM Sans', sans-serif;
    cursor: pointer;
    text-decoration: none;
    transition: background .12s;
  }
  .sb-logout:hover { background: rgba(239,68,68,.12); }

  /* ── Top bar (mobile) ── */
  #adminTopbar {
    display: none;
    position: fixed;
    top: 0; left: 0; right: 0;
    height: var(--top-h);
    background: var(--sb-bg);
    border-bottom: 1px solid var(--sb-border);
    align-items: center;
    justify-content: space-between;
    padding: 0 16px;
    z-index: 1041;
  }
  #adminTopbar img { height: 28px; filter: brightness(0) invert(1); opacity: .9; }
  #menuToggle {
    background: none; border: none; cursor: pointer; padding: 6px;
    display: flex; flex-direction: column; gap: 4.5px; align-items: flex-end;
  }
  #menuToggle span {
    display: block; height: 2px; background: #a1a1aa; border-radius: 2px;
    transition: all .2s;
  }
  #menuToggle span:nth-child(1) { width: 22px; }
  #menuToggle span:nth-child(2) { width: 16px; }
  #menuToggle span:nth-child(3) { width: 22px; }
  #menuToggle.open span:nth-child(1) { transform: translateY(6.5px) rotate(45deg); width: 22px; }
  #menuToggle.open span:nth-child(2) { opacity: 0; }
  #menuToggle.open span:nth-child(3) { transform: translateY(-6.5px) rotate(-45deg); width: 22px; }

  /* Overlay (mobile) */
  #sbOverlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0,0,0,.55);
    z-index: 1039;
  }
  #sbOverlay.show { display: block; }

  /* ── Main content ── */
  #adminMain {
    margin-left: var(--sb-w);
    min-height: 100vh;
    padding: 28px 28px 40px;
  }

  /* ── Page card system ── */
  .admin-card {
    background: #fff;
    border: 1px solid #e8ecf1;
    border-radius: 18px;
    box-shadow: 0 2px 12px rgba(15,23,42,.05);
  }
  .card-soft {
    border: none;
    border-radius: 16px;
    box-shadow: 0 8px 30px rgba(0,0,0,.06);
  }

  /* ── Mobile breakpoint ── */
  @media (max-width: 768px) {
    #adminSidebar { transform: translateX(-100%); }
    #adminSidebar.open { transform: translateX(0); }
    #adminTopbar { display: flex; }
    #adminMain { margin-left: 0; padding: 76px 16px 32px; }
  }
  </style>
</head>
<body>

<!-- Mobile topbar -->
<div id="adminTopbar">
  <a href="/admin/sessions.php">
    <img src="/assets/images/htblack.png" alt="H.E.A.T.">
  </a>
  <button id="menuToggle" aria-label="Toggle menu">
    <span></span><span></span><span></span>
  </button>
</div>

<!-- Overlay (mobile) -->
<div id="sbOverlay"></div>

<!-- Sidebar -->
<aside id="adminSidebar">
  <div class="sb-logo">
    <a href="/admin/sessions.php">
      <img src="/assets/images/htblack.png" alt="H.E.A.T. Quiz Admin">
    </a>
  </div>

  <nav class="sb-nav">
    <div class="sb-section-label">Management</div>

    <?php foreach ($adminNav as $item): ?>
      <a class="sb-link <?= admin_nav_active($item['pages']) ?>" href="<?= htmlspecialchars($item['href']) ?>">
        <?= $item['icon'] ?>
        <?= htmlspecialchars($item['label']) ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="sb-footer">
    <a class="sb-logout" href="/admin/logout.php">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
      Logout
    </a>
  </div>
</aside>

<!-- Main content wrapper -->
<main id="adminMain">
  <!-- Page content starts here -->

<script>
// Mobile sidebar toggle
const sidebar  = document.getElementById('adminSidebar');
const overlay  = document.getElementById('sbOverlay');
const toggle   = document.getElementById('menuToggle');

function openSidebar() {
  sidebar.classList.add('open');
  overlay.classList.add('show');
  toggle.classList.add('open');
  document.body.style.overflow = 'hidden';
}
function closeSidebar() {
  sidebar.classList.remove('open');
  overlay.classList.remove('show');
  toggle.classList.remove('open');
  document.body.style.overflow = '';
}

toggle?.addEventListener('click', () => sidebar.classList.contains('open') ? closeSidebar() : openSidebar());
overlay?.addEventListener('click', closeSidebar);

// Close on nav link click (mobile)
document.querySelectorAll('.sb-link').forEach(l => l.addEventListener('click', closeSidebar));
</script>