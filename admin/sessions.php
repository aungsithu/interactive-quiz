<?php
// admin/sessions.php
require_once __DIR__ . '/../includes/admin_auth.php';
admin_require_login();
require_once __DIR__ . '/../includes/db.php';

$pageTitle = 'Admin - Sessions';
include __DIR__ . '/../includes/admin_header.php';

function scheme_host(): string {
  $https = $_SERVER['HTTPS'] ?? '';
  $proto = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';
  $sch = ($https && $https !== 'off') || $proto === 'https' ? 'https' : 'http';
  return $sch.'://'.$_SERVER['HTTP_HOST'];
}
function base_path(): string {
  $root = rtrim(str_replace('\\\\','/', dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
  return ($root === '' ? '/' : $root . '/');
}

/* ---------- Hard delete ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_session_id'])) {
  $sid = (int)$_POST['delete_session_id'];
  if ($sid > 0) {
    $conn->query("DELETE FROM answers  WHERE session_id={$sid}");
    $conn->query("DELETE FROM players  WHERE session_id={$sid}");
    $conn->query("DELETE FROM sessions WHERE id={$sid}");
    echo '<div class="adm-flash adm-flash-ok">Session deleted successfully.</div>';
  }
}

/* ---------- Data ---------- */
// Ensure leaderboard_limit column exists before querying it
$conn->query("ALTER TABLE sessions ADD COLUMN IF NOT EXISTS leaderboard_limit TINYINT UNSIGNED NOT NULL DEFAULT 20");

$quizzes = $conn->query("SELECT id, title FROM quizzes ORDER BY id DESC");
$sessions = $conn->query("
  SELECT s.id, s.quiz_id, s.pin_code, s.state, s.player_style, s.current_question_id,
         s.created_at, s.is_featured,
         s.audience_sound_enabled, s.audience_sound_volume,
         COALESCE(s.leaderboard_limit, 20) AS leaderboard_limit,
         q.title AS quiz_title,
         (SELECT COUNT(*) FROM players p WHERE p.session_id = s.id AND COALESCE(p.is_admin,0) = 0) AS players_count,
         EXISTS(SELECT 1 FROM session_winners w WHERE w.session_id = s.id) AS has_winners
  FROM sessions s
  JOIN quizzes  q ON q.id = s.quiz_id
  ORDER BY s.id DESC
");
?>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600;9..40,700&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
body{background:#f1f5f9!important;font-family:'DM Sans',system-ui,sans-serif!important;color:#0f172a}

/* Page header */
.ph{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:28px;flex-wrap:wrap}
.ph h1{font-size:22px;font-weight:700;color:#0f172a;margin:0 0 3px;letter-spacing:-.3px}
.ph p{font-size:13.5px;color:#64748b;margin:0}
.btn-quizzes{display:inline-flex;align-items:center;gap:6px;padding:9px 16px;font-size:13.5px;font-weight:600;font-family:'DM Sans',sans-serif;border-radius:10px;border:1.5px solid #e2e8f0;background:#fff;color:#475569;text-decoration:none;transition:all .15s;white-space:nowrap}
.btn-quizzes:hover{border-color:#6366f1;color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.08)}

/* Cards */
.acard{background:#fff;border:1px solid #e8ecf1;border-radius:16px;box-shadow:0 2px 12px rgba(15,23,42,.05)}
.adm-flash-ok{padding:12px 16px;border-radius:10px;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-size:13.5px;font-weight:600;margin-bottom:20px}

/* Create panel */
.cp{padding:24px 28px 20px}
.cp-head{display:flex;align-items:center;gap:10px;margin-bottom:18px}
.cp-icon{width:34px;height:34px;background:linear-gradient(135deg,#6366f1,#818cf8);border-radius:9px;display:grid;place-items:center;flex:0 0 auto}
.cp-head h2{font-size:15px;font-weight:700;margin:0}
.adm-label{display:block;font-size:12px;font-weight:700;color:#475569;letter-spacing:.3px;margin-bottom:5px;text-transform:uppercase}
.adm-select{width:100%;padding:10px 36px 10px 14px;font-size:14px;font-family:'DM Sans',sans-serif;font-weight:500;border:1.5px solid #e2e8f0;border-radius:10px;background:#f8fafc url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24'%3E%3Cpath fill='%2394a3b8' d='M7 10l5 5 5-5z'/%3E%3C/svg%3E") no-repeat right 12px center;color:#0f172a;appearance:none;transition:border-color .15s,box-shadow .15s}
.adm-select:focus{outline:none;border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.12);background-color:#fff}
.adm-hint{font-size:12px;color:#94a3b8;margin-top:5px}
.btn-create{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:11px 22px;font-size:14px;font-weight:700;font-family:'DM Sans',sans-serif;border-radius:10px;border:none;background:linear-gradient(135deg,#6366f1,#818cf8);color:#fff;cursor:pointer;box-shadow:0 4px 14px rgba(99,102,241,.3);transition:transform .12s,box-shadow .12s;white-space:nowrap}
.btn-create:hover{transform:translateY(-1px);box-shadow:0 6px 20px rgba(99,102,241,.38)}
.btn-create:active{transform:translateY(0)}

/* Sessions list */
.lp{padding:20px 24px 0}
.ltoolbar{display:flex;align-items:center;gap:12px;margin-bottom:16px;flex-wrap:wrap}
.ltoolbar h2{font-size:15px;font-weight:700;margin:0;flex:1;color:#0f172a}
.si-wrap{position:relative}
.si-wrap svg{position:absolute;left:11px;top:50%;transform:translateY(-50%);color:#94a3b8;pointer-events:none}
.si{padding:8px 12px 8px 34px;font-size:13.5px;font-family:'DM Sans',sans-serif;border:1.5px solid #e2e8f0;border-radius:10px;background:#f8fafc;color:#0f172a;width:260px;transition:border-color .15s,box-shadow .15s}
.si:focus{outline:none;border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.1);background:#fff}

/* Column headers */
.col-heads{display:grid;grid-template-columns:52px 1fr 120px 110px 340px;padding:8px 24px 9px;border-top:1px solid #f1f5f9;border-bottom:1px solid #f1f5f9;background:#fafbfc}
.col-heads span{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#94a3b8}
.col-heads span:last-child{text-align:right}

/* Session row */
.srow{display:grid;grid-template-columns:52px 1fr 120px 110px 340px;align-items:center;gap:0;padding:15px 24px;border-top:1px solid #f1f5f9;transition:background .12s;position:relative}
.srow:hover{background:#fafbfe}
.srow:first-child{border-top:none}

.sc-id{font-size:12px;font-weight:700;color:#94a3b8;font-family:'DM Mono',monospace}
.sc-info{padding-right:12px;min-width:0}
.sc-title{font-size:14px;font-weight:600;color:#0f172a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.sc-meta{display:flex;align-items:center;gap:7px;margin-top:4px;flex-wrap:wrap}
.sc-pin{font-size:11.5px;font-weight:700;font-family:'DM Mono',monospace;letter-spacing:.12em;color:#475569;background:#f1f5f9;padding:2px 7px;border-radius:5px;border:1px solid #e2e8f0}
.sc-date{font-size:11px;color:#94a3b8}
.sc-players{font-size:11.5px;color:#64748b;display:flex;align-items:center;gap:3px}

/* State pill */
.sp{display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;padding:4px 10px;border-radius:999px}
.sp::before{content:'';width:6px;height:6px;border-radius:50%;background:currentColor;display:block}
.sp.lobby{background:#eff6ff;color:#2563eb}
.sp.question{background:#fefce8;color:#a16207}
.sp.reveal{background:#fff7ed;color:#c2410c}
.sp.leaderboard{background:#f0fdf4;color:#166534}
.sp.ended{background:#f1f5f9;color:#475569}
.sp.starting{background:#faf5ff;color:#7c3aed}

/* Featured */
.feat{display:inline-flex;align-items:center;gap:5px;font-size:11px;font-weight:700;padding:4px 10px;border-radius:999px;background:linear-gradient(135deg,#d1fae5,#a7f3d0);color:#065f46;border:1px solid #6ee7b7}

/* Actions col */
.sc-actions{display:flex;align-items:center;justify-content:flex-end;gap:5px;flex-wrap:nowrap}

/* Buttons */
.ib{display:inline-flex;align-items:center;gap:5px;font-size:12.5px;font-weight:600;font-family:'DM Sans',sans-serif;padding:6px 11px;border-radius:8px;border:1.5px solid transparent;cursor:pointer;transition:all .12s;white-space:nowrap;text-decoration:none;line-height:1.3}
.ib:hover{transform:translateY(-1px)}
.ib:active{transform:translateY(0)}
.ib-indigo{background:#6366f1;color:#fff;border-color:#6366f1;box-shadow:0 2px 8px rgba(99,102,241,.25)}
.ib-indigo:hover{background:#4f46e5;border-color:#4f46e5;color:#fff}
.ib-ghost{background:transparent;color:#475569;border-color:#e2e8f0}
.ib-ghost:hover{border-color:#6366f1;color:#6366f1;background:#f5f3ff}
.ib-green{background:#22c55e;color:#fff;border-color:#22c55e;box-shadow:0 2px 8px rgba(34,197,94,.25)}
.ib-green:hover{background:#16a34a;border-color:#16a34a;color:#fff}

/* Run group */
.rg{display:flex;border:1.5px solid #e2e8f0;border-radius:9px;overflow:hidden;background:#fff}
.rb{font-size:11.5px;font-weight:700;font-family:'DM Sans',sans-serif;padding:6px 9px;border:none;border-right:1px solid #e2e8f0;background:transparent;color:#475569;cursor:pointer;transition:background .1s,color .1s;white-space:nowrap}
.rb:last-child{border-right:none}
.rb:hover{background:#f5f3ff;color:#6366f1}
.rb.start:hover{background:#f0fdf4;color:#16a34a}
.rb.reveal:hover{background:#fffbeb;color:#d97706}
.rb.next:hover{background:#eff6ff;color:#2563eb}
.rb.end:hover{background:#fef2f2;color:#dc2626}

/* Settings panel */
.ssettings{display:none;background:#fafbfc;border-top:1px solid #f1f5f9;padding:16px 24px;grid-column:1/-1}
.ssettings.open{display:flex}
.si-inner{display:flex;gap:20px;align-items:flex-start;flex-wrap:wrap;width:100%}
.sg{display:flex;flex-direction:column;gap:6px;min-width:150px}
.sg label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
.ssm{padding:7px 30px 7px 12px;font-size:13px;font-family:'DM Sans',sans-serif;font-weight:500;border:1.5px solid #e2e8f0;border-radius:8px;background:#fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24'%3E%3Cpath fill='%2394a3b8' d='M7 10l5 5 5-5z'/%3E%3C/svg%3E") no-repeat right 8px center;color:#0f172a;appearance:none;min-width:140px}
.ssm:focus{outline:none;border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.1)}

/* Sound toggle */
.stog{position:relative;width:36px;height:20px;flex:0 0 auto;display:inline-block}
.stog input{display:none}
.stog .track{position:absolute;inset:0;background:#e2e8f0;border-radius:999px;cursor:pointer;transition:background .2s}
.stog input:checked+.track{background:#6366f1}
.stog .track::after{content:'';position:absolute;top:3px;left:3px;width:14px;height:14px;border-radius:50%;background:#fff;transition:transform .2s;box-shadow:0 1px 4px rgba(0,0,0,.2)}
.stog input:checked+.track::after{transform:translateX(16px)}

/* Vol slider */
.vsl{-webkit-appearance:none;width:96px;height:4px;background:#e2e8f0;border-radius:99px;outline:none;cursor:pointer}
.vsl::-webkit-slider-thumb{-webkit-appearance:none;width:14px;height:14px;border-radius:50%;background:#6366f1;box-shadow:0 1px 4px rgba(99,102,241,.4)}
.smsg{font-size:12px;font-weight:600;min-width:36px}

/* Join timer */
.jtrow{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.tbadge{font-size:11px;font-weight:700;padding:3px 8px;border-radius:6px;background:#fef3c7;color:#92400e;border:1px solid #fde68a;font-family:'DM Mono',monospace}

/* More menu */
.mmenu{position:relative}
.dpanel{display:none;position:absolute;right:0;top:calc(100% + 6px);min-width:178px;background:#fff;border:1.5px solid #e2e8f0;border-radius:12px;box-shadow:0 12px 36px rgba(15,23,42,.12),0 3px 8px rgba(15,23,42,.06);z-index:100;overflow:hidden;padding:6px 0}
.mmenu.open .dpanel{display:block}
.dpi{display:flex;align-items:center;gap:8px;width:100%;padding:9px 14px;font-size:13px;font-weight:500;font-family:'DM Sans',sans-serif;color:#374151;background:transparent;border:none;text-decoration:none;cursor:pointer;transition:background .1s;text-align:left}
.dpi:hover{background:#f8fafc;color:#6366f1}
.dpi.danger{color:#ef4444}
.dpi.danger:hover{background:#fef2f2;color:#dc2626}
.ddiv{height:1px;background:#f1f5f9;margin:4px 0}

/* Empty */
.empty-state{padding:48px 24px;text-align:center;color:#94a3b8}
.empty-state p{margin:6px 0 0;font-size:13px}

/* Create result */
.cr-ok{display:flex;align-items:center;gap:12px;flex-wrap:wrap;padding:13px 16px;border-radius:10px;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-size:13.5px;font-weight:600;margin-top:14px}
.cr-pin{font-family:'DM Mono',monospace;font-weight:700;font-size:15px;letter-spacing:.1em;background:#fff;padding:2px 10px;border-radius:6px;border:1px solid #bbf7d0}
.cr-btns{display:flex;gap:8px}

/* Responsive */
@media(max-width:1100px){.srow,.col-heads{grid-template-columns:44px 1fr 110px 100px 1fr}}
@media(max-width:900px){.srow{grid-template-columns:1fr;gap:10px;padding:16px}.sc-id{display:none}.sc-actions{justify-content:flex-start}.col-heads{display:none}}
@media(max-width:600px){.si{width:100%}.si-inner{gap:14px}.rg{flex-wrap:wrap}}
</style>

<!-- Page header -->
<div class="ph">
  <div>
    <h1>Sessions</h1>
    <p>Manage live quiz contests and configure display settings.</p>
  </div>
</div>

<!-- Create Session -->
<div class="acard cp mb-4">
  <div class="cp-head">
    <div class="cp-icon">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.8"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    </div>
    <h2>New Session</h2>
  </div>
  <form id="createForm" style="max-width:640px">
    <div style="display:grid;grid-template-columns:1fr auto;gap:12px;align-items:end">
      <div>
        <label class="adm-label">Select Quiz</label>
        <select class="adm-select" name="quiz_id" required>
          <option value="">— Choose a quiz —</option>
          <?php while ($q = $quizzes->fetch_assoc()): ?>
            <option value="<?= (int)$q['id'] ?>">#<?= (int)$q['id'] ?> — <?= htmlspecialchars($q['title']) ?></option>
          <?php endwhile; ?>
        </select>
        <p class="adm-hint">Each session gets a unique PIN. Multiple contests can run simultaneously.</p>
      </div>
      <button type="submit" class="btn-create">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Create
      </button>
    </div>
  </form>
  <div id="createResult"></div>
</div>

<!-- Sessions list -->
<div class="acard mb-4">
  <div class="lp">
    <div class="ltoolbar">
      <h2>Active Sessions</h2>
      <div class="si-wrap">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input id="filter" type="search" class="si" placeholder="Search quiz or PIN…">
      </div>
    </div>
  </div>

  <div class="col-heads">
    <span>#</span>
    <span>Quiz / PIN</span>
    <span>State</span>
    <span>Featured</span>
    <span style="text-align:right">Actions</span>
  </div>

  <div id="sessionRows">
    <?php
    $rowCount = 0;
    while ($s = $sessions->fetch_assoc()):
      $rowCount++;
      $state      = strtolower($s['state']);
      $stateClass = in_array($state, ['lobby','question','reveal','leaderboard','ended','starting']) ? $state : 'lobby';

      $rawPin  = trim((string)($s['pin_code'] ?? $s['pin'] ?? ''));
      $pinHtml = htmlspecialchars($rawPin, ENT_QUOTES, 'UTF-8');
      $pinUrl  = rawurlencode($rawPin);

      $prettyUrl = scheme_host().base_path().'s/'.$pinUrl;
      $directUrl = scheme_host().base_path().'session_landing.php?pin='.$pinUrl;
      $joinUrl   = scheme_host().base_path().'join.php?pin='.$pinUrl;

      $sndEnabled = (int)($s['audience_sound_enabled'] ?? 1);
      $sndVol     = (float)($s['audience_sound_volume'] ?? 0.70);
      if (!is_numeric($sndVol) || $sndVol < 0) $sndVol = 0;
      if ($sndVol > 1) $sndVol = 1;
      $sndVolPct = round($sndVol * 100);
    ?>

    <div class="srow" data-pin="<?= $pinHtml ?>" data-id="<?= (int)$s['id'] ?>" data-title="<?= htmlspecialchars($s['quiz_title']) ?>">
      <div class="sc-id">#<?= (int)$s['id'] ?></div>
      <div class="sc-info">
        <div class="sc-title"><?= htmlspecialchars($s['quiz_title']) ?></div>
        <div class="sc-meta">
          <span class="sc-pin"><?= $pinHtml ?></span>
          <button class="ib ib-ghost" style="padding:2px 7px;font-size:11px" data-copy="<?= $pinHtml ?>" title="Copy PIN">📋</button>
          <?php if (!empty($s['has_winners'])): ?><span title="Winners saved">🏆</span><?php endif; ?>
          <?php if ($s['players_count'] > 0): ?>
            <span class="sc-players">
              <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
              <?= (int)$s['players_count'] ?>
            </span>
          <?php endif; ?>
          <span class="sc-date"><?= date('d M Y, H:i', strtotime($s['created_at'])) ?></span>
        </div>
      </div>

      <div><span class="sp <?= $stateClass ?>"><?= strtoupper($s['state']) ?></span></div>

      <div>
        <?php if ((int)$s['is_featured'] === 1): ?>
          <span class="feat">
            <svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
            Featured
          </span>
        <?php else: ?><span style="color:#cbd5e1">—</span><?php endif; ?>
      </div>

      <div class="sc-actions">
        <div class="rg">
          <button class="rb start"  data-action="start"  title="Start first question">▶ Start</button>
          <button class="rb next"   data-action="next"   title="Next question (after reveal)">⏭ Next</button>
          <button class="rb end"    data-action="end"    title="End game">⏹ End</button>
        </div>
        <a class="ib ib-green" target="_blank" href="/host.php?pin=<?= $pinUrl ?>">🎮 Host</a>
        <a class="ib ib-ghost" target="_blank" href="/display.php?pin=<?= $pinUrl ?>">
          <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
          Display
        </a>
        <button class="ib ib-ghost js-settings-toggle" data-sid="<?= (int)$s['id'] ?>" title="Settings" style="padding:6px 9px">
          <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></circle></svg>
        </button>
        <div class="mmenu" id="more-<?= (int)$s['id'] ?>">
          <button class="ib ib-ghost js-more-toggle" style="padding:6px 8px">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="5" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="19" r="1.5"/></svg>
          </button>
          <div class="dpanel">
            <a class="dpi" target="_blank" href="/admin/leaderboard.php?pin=<?= $pinUrl ?>">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
              Leaderboard
            </a>
            <a class="dpi" target="_blank" href="/admin/winners.php?sid=<?= (int)$s['id'] ?>">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89L17 22l-5-3-5 3 1.523-9.11"/></svg>
              Winners
            </a>
            <a class="dpi" target="_blank" href="https://api.qrserver.com/v1/create-qr-code/?size=220x220&data=<?= urlencode($joinUrl) ?>">
              <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
              QR Code
            </a>
            <div class="ddiv"></div>
            <?php if ($s['state'] !== 'ended'): ?>
              <?php if ((int)$s['is_featured'] === 1): ?>
                <button class="dpi feature-toggle" data-id="<?= (int)$s['id'] ?>" data-feature="0">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                  Unfeature
                </button>
              <?php else: ?>
                <button class="dpi feature-toggle" data-id="<?= (int)$s['id'] ?>" data-feature="1">
                  <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                  Feature on landing
                </button>
              <?php endif; ?>
              <div class="ddiv"></div>
            <?php endif; ?>
            <form method="post" onsubmit="return confirm('Delete this session? Removes all players and answers.');" style="margin:0">
              <input type="hidden" name="delete_session_id" value="<?= (int)$s['id'] ?>">
              <button type="submit" class="dpi danger">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14H6L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
                Delete Session
              </button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Settings expandable row -->
    <div class="ssettings" id="settings-<?= (int)$s['id'] ?>">
      <div class="si-inner">
        <div class="sg">
          <label>Player UI Style</label>
          <div style="display:flex;align-items:center;gap:8px">
            <select class="js-style ssm" data-sid="<?= (int)$s['id'] ?>">
              <option value="default" <?= ($s['player_style'] !== 'simple') ? 'selected' : '' ?>>Default (tiles)</option>
              <option value="simple"  <?= ($s['player_style'] === 'simple') ? 'selected' : '' ?>>Simple (stacked)</option>
            </select>
            <button type="button" class="ib ib-indigo js-apply" disabled style="padding:6px 12px;font-size:12.5px">Apply</button>
            <span class="js-save-state smsg"></span>
          </div>
        </div>

        <div class="sg">
          <label>Leaderboard Size</label>
          <div style="display:flex;align-items:center;gap:8px">
            <?php $lbLimitVal = (int)($s['leaderboard_limit'] ?? 20); ?>
            <select class="ssm js-lb-limit" data-sid="<?= (int)$s['id'] ?>">
              <option value="20"  <?= $lbLimitVal===20  ?'selected':'' ?>>Top 20</option>
              <option value="40"  <?= $lbLimitVal===40  ?'selected':'' ?>>Top 40</option>
              <option value="60"  <?= $lbLimitVal===60  ?'selected':'' ?>>Top 60</option>
              <option value="100" <?= $lbLimitVal===100 ?'selected':'' ?>>Top 100</option>
              <option value="0"   <?= $lbLimitVal===0   ?'selected':'' ?>>Show All</option>
            </select>
            <button type="button" class="ib ib-indigo js-lb-limit-save" data-sid="<?= (int)$s['id'] ?>" style="padding:6px 12px;font-size:12.5px">Save</button>
            <span class="smsg js-lb-limit-msg"></span>
          </div>
        </div>

        <div class="sg">
          <label>Pre-Question Countdown</label>
          <div style="display:flex;align-items:center;gap:8px">
            <select class="ssm js-countdown" data-sid="<?= (int)$s['id'] ?>">
              <?php
                $cdVal = (int)($conn->query("SELECT COALESCE(pre_question_countdown,3) AS v FROM sessions WHERE id=".(int)$s['id'])->fetch_assoc()['v'] ?? 3);
                foreach([0=>['0 sec','No countdown'],1=>['1 sec'],2=>['2 sec'],3=>['3 sec'],5=>['5 sec'],10=>['10 sec']] as $v=>$lbl):
              ?>
              <option value="<?= $v ?>" <?= ($cdVal===$v)?'selected':'' ?>><?= $lbl[0] ?><?= isset($lbl[1])?' — '.$lbl[1]:'' ?></option>
              <?php endforeach; ?>
            </select>
            <button type="button" class="ib ib-indigo js-countdown-save" data-sid="<?= (int)$s['id'] ?>" style="padding:6px 12px;font-size:12.5px">Save</button>
            <span class="smsg js-countdown-msg"></span>
          </div>
        </div>

        <div class="sg">
          <label>Join Timer</label>
          <div class="jtrow">
            <select class="ssm join-mins" data-id="<?= (int)$s['id'] ?>">
              <option value="0"  <?= empty($s['join_cutoff_at'])?'selected':'' ?>>No timer</option>
              <option value="5">5 min</option>
              <option value="10">10 min</option>
              <option value="15">15 min</option>
              <option value="20">20 min</option>
            </select>
            <button class="ib ib-indigo set-join" data-id="<?= (int)$s['id'] ?>" style="padding:6px 12px;font-size:12.5px">Set</button>
            <?php
              $remain = null;
              if (!empty($s['join_cutoff_at'])) {
                $q2 = $conn->query("SELECT GREATEST(0, TIMESTAMPDIFF(SECOND, NOW(), '".$conn->real_escape_string($s['join_cutoff_at'])."')) AS lefts");
                $remain = (int)($q2->fetch_assoc()['lefts'] ?? 0);
              }
              if ($remain !== null && $remain > 0):
            ?>
              <span class="tbadge" data-join-left="<?= $remain ?>" data-sid="<?= (int)$s['id'] ?>"></span>
            <?php endif; ?>
          </div>
        </div>

        <div class="sg">
          <label>Audience Sound</label>
          <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap" class="sound-box" data-sid="<?= (int)$s['id'] ?>">
            <label class="stog">
              <input type="checkbox" class="js-snd-enabled" <?= ($sndEnabled === 1) ? 'checked' : '' ?>>
              <span class="track"></span>
            </label>
            <span class="vol-pct" style="font-size:12px;color:#64748b;font-weight:600;min-width:32px"><?= $sndVolPct ?>%</span>
            <input type="range" min="0" max="1" step="0.05" class="vsl js-snd-vol" value="<?= htmlspecialchars((string)$sndVol) ?>">
            <button type="button" class="ib ib-indigo js-snd-save" style="padding:6px 12px;font-size:12.5px">Save</button>
            <span class="smsg js-snd-msg"></span>
          </div>
        </div>

        <div class="sg" style="margin-left:auto">
          <label>Links</label>
          <div style="display:flex;gap:6px;flex-wrap:wrap">
            <a class="ib ib-ghost" href="<?= $prettyUrl ?>" target="_blank" style="font-size:12px">Join</a>
            <a class="ib ib-ghost" href="<?= $directUrl ?>" target="_blank" style="font-size:12px">Direct</a>
          </div>
        </div>
      </div>
    </div>

    <?php endwhile; ?>

    <?php if ($rowCount === 0): ?>
    <div class="empty-state">
      <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.5" style="display:block;margin:0 auto 12px"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
      <strong style="color:#475569">No sessions yet</strong>
      <p>Create one above to get started.</p>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
/* vol % live update */
document.querySelectorAll('.js-snd-vol').forEach(slider => {
  const box = slider.closest('.sound-box');
  const pct = box?.querySelector('.vol-pct');
  slider.addEventListener('input', () => {
    if(pct) pct.textContent = Math.round(parseFloat(slider.value)*100)+'%';
  });
});

async function fetchJSON(url, opts={}) {
  const r = await fetch(url, opts);
  const ct = r.headers.get('content-type')||'';
  if(ct.includes('application/json')) return await r.json();
  const txt = await r.text();
  alert('Server response was not JSON:\n\n'+txt.slice(0,800));
  throw new Error('Non-JSON response');
}

/* Create session */
document.getElementById('createForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const btn = e.target.querySelector('button[type=submit]');
  btn.disabled = true; btn.textContent = 'Creating…';
  try {
    const j = await fetchJSON('/api/session_create.php',{method:'POST',body:new FormData(e.target)});
    if(j.ok){
      document.getElementById('createResult').innerHTML = `
        <div class="cr-ok">
          <span>Session created — PIN</span>
          <span class="cr-pin">${j.pin}</span>
          <div class="cr-btns">
            <a class="ib ib-green" style="font-size:13px" target="_blank" href="/host.php?pin=${j.pin}">▶ Host</a>
            <a class="ib ib-ghost" style="font-size:13px" target="_blank" href="/display.php?pin=${j.pin}">🖥 Display</a>
          </div>
        </div>`;
      setTimeout(()=>location.reload(), 1200);
    } else {
      document.getElementById('createResult').innerHTML = `<div style="margin-top:12px;color:#dc2626;font-size:13px;font-weight:600">❌ ${j.error||'Failed'}</div>`;
    }
  } catch(e){}
  finally{ btn.disabled=false; btn.innerHTML='<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg> Create'; }
});

/* Run actions */
document.querySelectorAll('[data-action]').forEach(btn => {
  btn.addEventListener('click', async () => {
    const row = btn.closest('[data-pin]');
    const pin = row.dataset.pin;
    const action = btn.dataset.action;
    btn.disabled = true;
    try {
      const j = await fetchJSON('/api/host_action.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({pin,action})});
      if(!j.ok) alert(j.error||'Action failed');
    } catch(e){}
    finally{ btn.disabled = false; }
  });
});

/* Feature toggle */
document.querySelectorAll('.feature-toggle').forEach(btn => {
  btn.addEventListener('click', async () => {
    btn.disabled = true;
    const fd = new FormData();
    fd.append('session_id', btn.dataset.id);
    fd.append('feature', btn.dataset.feature);
    try {
      const j = await fetchJSON('/api/session_feature.php',{method:'POST',body:fd});
      if(j.ok) location.reload(); else alert(j.error||'Failed');
    } catch(e){}
    finally{ btn.disabled=false; }
  });
});

/* Copy PIN */
document.querySelectorAll('[data-copy]').forEach(b => {
  b.addEventListener('click', async () => {
    try{
      await navigator.clipboard.writeText(b.dataset.copy);
      const o=b.textContent; b.textContent='✓';
      setTimeout(()=>b.textContent=o, 900);
    }catch(e){}
  });
});

/* Filter */
document.getElementById('filter').addEventListener('input', function(){
  const q = this.value.trim().toLowerCase();
  document.querySelectorAll('#sessionRows > .srow').forEach(row => {
    const v = (row.dataset.title||'').toLowerCase().includes(q) || (row.dataset.pin||'').toLowerCase().includes(q);
    const sid = row.dataset.id;
    const settings = document.getElementById('settings-'+sid);
    row.style.display = v?'':'none';
    if(settings) settings.style.display = v&&settings.classList.contains('open')?'flex':'none';
  });
});

/* Settings toggle */
document.querySelectorAll('.js-settings-toggle').forEach(btn => {
  btn.addEventListener('click', () => {
    const sid = btn.dataset.sid;
    const panel = document.getElementById('settings-'+sid);
    if(!panel) return;
    const isOpen = panel.classList.toggle('open');
    btn.style.background = isOpen?'#f5f3ff':'';
    btn.style.color = isOpen?'#6366f1':'';
    btn.style.borderColor = isOpen?'#c7d2fe':'';
  });
});

/* More dropdown */
document.querySelectorAll('.js-more-toggle').forEach(btn => {
  btn.addEventListener('click', e => {
    e.stopPropagation();
    const menu = btn.closest('.mmenu');
    document.querySelectorAll('.mmenu.open').forEach(m=>{ if(m!==menu) m.classList.remove('open'); });
    menu.classList.toggle('open');
  });
});
document.addEventListener('click', ()=>{ document.querySelectorAll('.mmenu.open').forEach(m=>m.classList.remove('open')); });

/* Player style */
document.querySelectorAll('.js-style').forEach(sel => {
  sel.addEventListener('change', () => {
    const p = sel.closest('.ssettings');
    const btn = p?.querySelector('.js-apply');
    const msg = p?.querySelector('.js-save-state');
    if(btn) btn.disabled=false;
    if(msg){ msg.textContent='Unsaved'; msg.style.color='#f59e0b'; }
  });
});
document.querySelectorAll('.js-apply').forEach(btn => {
  btn.addEventListener('click', async () => {
    const p = btn.closest('.ssettings');
    const sel = p?.querySelector('.js-style');
    const msg = p?.querySelector('.js-save-state');
    const sid = parseInt(sel?.dataset.sid||'0',10);
    const style = sel?.value==='simple'?'simple':'default';
    if(!sid){ alert('Invalid'); return; }
    btn.textContent='Saving…'; btn.disabled=true;
    try{
      const fd=new FormData(); fd.append('session_id',String(sid)); fd.append('player_style',style);
      const j = await fetchJSON('/api/session_set_player_style.php',{method:'POST',body:fd});
      if(!j.ok) throw new Error(j.error||'Failed');
      btn.textContent='Apply';
      if(msg){ msg.textContent='Saved ✓'; msg.style.color='#22c55e'; setTimeout(()=>{ if(msg) msg.textContent=''; },2000); }
    }catch(err){
      alert('Could not save: '+err.message);
      btn.textContent='Apply'; btn.disabled=false;
      if(msg){ msg.textContent='Failed'; msg.style.color='#ef4444'; }
    }
  });
});

/* Join timer */
function secToMMSS(t){ const m=Math.floor(t/60),s=t%60; return m+':'+String(s).padStart(2,'0'); }
document.querySelectorAll('.set-join').forEach(btn => {
  btn.addEventListener('click', async () => {
    const sid=btn.dataset.id;
    const sel=btn.closest('.jtrow').querySelector('.join-mins[data-id="'+sid+'"]');
    if(!sel) return;
    const minutes=parseInt(sel.value||'0',10);
    btn.disabled=true; sel.disabled=true;
    try{
      const r = await fetch('/api/session_lobby_timer.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded','X-Requested-With':'XMLHttpRequest'},body:new URLSearchParams({session_id:sid,minutes})});
      const ct=r.headers.get('content-type')||'';
      if(!ct.includes('application/json')){ alert('Non-JSON response'); return; }
      const j=await r.json();
      if(!j.ok){ alert(j.error||'Failed'); return; }
      let badge=btn.closest('.jtrow').querySelector('[data-join-left]');
      if(!badge&&minutes>0){ badge=document.createElement('span'); badge.className='tbadge'; badge.setAttribute('data-sid',sid); badge.setAttribute('data-join-left',j.seconds_left??0); btn.after(badge); }
      if(badge){
        if(minutes===0||j.seconds_left==null){ badge.remove(); }
        else{
          let left=j.seconds_left|0;
          badge.textContent=secToMMSS(left);
          clearInterval(badge._tick);
          badge._tick=setInterval(()=>{ left-=1; if(left<=0){ badge.textContent='Closed'; clearInterval(badge._tick); } else badge.textContent=secToMMSS(left); },1000);
        }
      }
    }catch(e){ alert('Network error: '+(e?.message||'failed')); }
    finally{ btn.disabled=false; sel.disabled=false; }
  });
});
document.querySelectorAll('[data-join-left]').forEach(badge => {
  let left=parseInt(badge.getAttribute('data-join-left'),10);
  if(!left||left<=0){ badge.remove(); return; }
  badge.textContent=secToMMSS(left);
  badge._tick=setInterval(()=>{ left-=1; if(left<=0){ badge.textContent='Closed'; clearInterval(badge._tick); } else badge.textContent=secToMMSS(left); },1000);
});

/* Sound */
document.querySelectorAll('.js-snd-save').forEach(btn => {
  btn.addEventListener('click', async () => {
    const box=btn.closest('.sound-box');
    if(!box) return;
    const sid=box.dataset.sid;
    const enabled=box.querySelector('.js-snd-enabled')?.checked?1:0;
    const volume=parseFloat(box.querySelector('.js-snd-vol')?.value||'0.7');
    const msgEl=box.querySelector('.js-snd-msg');
    btn.disabled=true;
    if(msgEl){ msgEl.textContent='Saving…'; msgEl.style.color='#94a3b8'; }
    try{
      const fd=new FormData(); fd.append('session_id',String(sid)); fd.append('enabled',String(enabled)); fd.append('volume',String(volume));
      const j=await fetchJSON('/api/session_sound.php',{method:'POST',credentials:'same-origin',headers:{'X-Requested-With':'XMLHttpRequest'},body:fd});
      if(!j.ok) throw new Error(j.error||'Failed');
      if(msgEl){ msgEl.textContent='Saved ✓'; msgEl.style.color='#22c55e'; }
    }catch(e){
      if(msgEl){ msgEl.textContent='Failed'; msgEl.style.color='#ef4444'; }
      alert('Could not save: '+(e?.message||'Error'));
    }finally{
      btn.disabled=false;
      setTimeout(()=>{ if(msgEl) msgEl.textContent=''; },2000);
    }
  });
});
document.querySelectorAll('.js-countdown-save').forEach(btn => {
  btn.addEventListener('click', async () => {
    const sid = btn.dataset.sid;
    const sel = btn.closest('.sg')?.querySelector('.js-countdown');
    const msgEl = btn.closest('.sg')?.querySelector('.js-countdown-msg');
    const val = sel?.value ?? '3';
    btn.disabled = true;
    if (msgEl) { msgEl.textContent = 'Saving…'; msgEl.style.color = '#94a3b8'; }
    try {
      const fd = new FormData();
      fd.append('session_id', String(sid));
      fd.append('countdown', String(val));
      const j = await fetchJSON('/api/session_set_countdown.php', {method:'POST', body:fd});
      if (!j.ok) throw new Error(j.error || 'Failed');
      if (msgEl) { msgEl.textContent = 'Saved ✓'; msgEl.style.color = '#22c55e'; }
    } catch(e) {
      if (msgEl) { msgEl.textContent = 'Failed'; msgEl.style.color = '#ef4444'; }
    } finally {
      btn.disabled = false;
      setTimeout(() => { if (msgEl) msgEl.textContent = ''; }, 2000);
    }
  });
});

/* Leaderboard limit */
document.querySelectorAll('.js-lb-limit-save').forEach(btn => {
  btn.addEventListener('click', async () => {
    const sid = btn.dataset.sid;
    const sel = btn.closest('.sg')?.querySelector('.js-lb-limit');
    const msgEl = btn.closest('.sg')?.querySelector('.js-lb-limit-msg');
    const val = sel?.value ?? '20';
    btn.disabled = true;
    if (msgEl) { msgEl.textContent = 'Saving…'; msgEl.style.color = '#94a3b8'; }
    try {
      const fd = new FormData();
      fd.append('session_id', String(sid));
      fd.append('limit', String(val));
      const j = await fetchJSON('/api/session_set_lb_limit.php', {method:'POST', body:fd});
      if (!j.ok) throw new Error(j.error || 'Failed');
      if (msgEl) { msgEl.textContent = 'Saved ✓'; msgEl.style.color = '#22c55e'; }
    } catch(e) {
      if (msgEl) { msgEl.textContent = 'Failed'; msgEl.style.color = '#ef4444'; }
    } finally {
      btn.disabled = false;
      setTimeout(() => { if (msgEl) msgEl.textContent = ''; }, 2000);
    }
  });
});
</script>
<?php include __DIR__ . '/../includes/admin_footer.php'; ?>