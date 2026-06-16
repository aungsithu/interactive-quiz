<?php
// /admin/settings.php — Global Appearance Settings
require_once __DIR__ . '/../includes/admin_auth.php';
admin_require_login();
require_once __DIR__ . '/../includes/db.php';

// Load current settings via same logic as API
$conn->query("CREATE TABLE IF NOT EXISTS quiz_settings (
  `key` VARCHAR(80) NOT NULL PRIMARY KEY,
  `value` TEXT NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$defaults = [
  'bg_type'          => 'image',
  'bg_solid_color'   => '#1e1b4b',
  'bg_image'         => '/assets/images/bg_quiz4.jpg',
  'bg_overlay'       => 'rgba(10,15,31,0.15)',
  'card_bg'          => 'rgba(255,255,255,0.28)',
  'card_border'      => 'rgba(15,23,42,0.12)',
  'text_primary'     => '#0f172a',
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
if ($res) while ($r = $res->fetch_assoc()) $defaults[$r['key']] = $r['value'];
$S = $defaults;

// Available bg images
$bgImages = [
  '/assets/images/bg_quiz4.jpg'  => 'Purple Stars (default)',
  '/assets/images/bg_quiz42.jpg' => 'Purple Stars Alt',
  '/assets/images/bg_quiz.jpg'   => 'Classic Blue',
  '/assets/images/bg-quiz2.jpg'  => 'Dark Blue',
  '/assets/images/bg-quiz22.jpg' => 'Dark Blue Alt',
];

$pageTitle = 'Appearance Settings';
include __DIR__ . '/../includes/admin_header.php';
?>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,600;9..40,700;9..40,800;9..40,900&family=DM+Mono:wght@400;500;600&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
body{background:#f1f5f9!important;font-family:'DM Sans',system-ui,sans-serif!important;color:#0f172a}

.set-wrap{max-width:900px}

/* Header */
.set-header{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:24px;flex-wrap:wrap}
.set-header h1{font-size:22px;font-weight:900;margin:0 0 3px;letter-spacing:-.3px}
.set-header p{font-size:13px;color:#94a3b8;margin:0}
.btn-back{display:inline-flex;align-items:center;gap:6px;padding:9px 16px;font-size:13.5px;font-weight:600;border-radius:10px;border:1.5px solid #e2e8f0;background:#fff;color:#475569;text-decoration:none;transition:all .15s}
.btn-back:hover{border-color:#6366f1;color:#6366f1}

/* Section cards */
.set-card{background:#fff;border:1px solid #e8ecf1;border-radius:18px;padding:22px 24px;margin-bottom:18px;box-shadow:0 2px 12px rgba(15,23,42,.05)}
.set-card-head{display:flex;align-items:center;gap:10px;margin-bottom:18px;padding-bottom:14px;border-bottom:1px solid #f1f5f9}
.set-card-icon{width:34px;height:34px;border-radius:10px;display:grid;place-items:center;flex:0 0 auto}
.set-card-head h2{font-size:15px;font-weight:800;margin:0;color:#0f172a}
.set-card-head p{font-size:12px;color:#94a3b8;margin:2px 0 0}

/* Grid */
.set-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:16px}
.set-field{display:flex;flex-direction:column;gap:6px}
.set-label{font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.3px;color:#475569}
.set-hint{font-size:11px;color:#94a3b8;margin-top:2px}

/* Color input */
.color-row{display:flex;align-items:center;gap:8px}
.color-swatch{width:38px;height:38px;border-radius:10px;border:2px solid #e2e8f0;cursor:pointer;flex:0 0 auto;overflow:hidden;padding:0}
.color-swatch input[type=color]{width:100%;height:100%;border:none;padding:0;cursor:pointer;background:none}
.color-text{flex:1;padding:8px 12px;font-size:13px;font-family:'DM Mono',monospace;border:1.5px solid #e2e8f0;border-radius:10px;color:#0f172a;background:#f8fafc}
.color-text:focus{outline:none;border-color:#6366f1;background:#fff}

/* Select */
.set-select{width:100%;padding:9px 14px;font-size:13.5px;font-family:'DM Sans',sans-serif;border:1.5px solid #e2e8f0;border-radius:10px;background:#f8fafc;color:#0f172a;appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24'%3E%3Cpath fill='%2394a3b8' d='M7 10l5 5 5-5z'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center}
.set-select:focus{outline:none;border-color:#6366f1;background-color:#fff}

/* Text input for CSS values */
.set-input{width:100%;padding:9px 12px;font-size:12.5px;font-family:'DM Mono',monospace;border:1.5px solid #e2e8f0;border-radius:10px;background:#f8fafc;color:#0f172a}
.set-input:focus{outline:none;border-color:#6366f1;background:#fff}

/* BG image picker */
.bg-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(160px,1fr));gap:10px}
.bg-opt{position:relative;border-radius:14px;overflow:hidden;cursor:pointer;border:3px solid transparent;transition:border-color .15s}
.bg-opt.selected{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.25)}
.bg-opt img{width:100%;height:90px;object-fit:cover;display:block}
.bg-opt-label{position:absolute;bottom:0;left:0;right:0;background:rgba(0,0,0,.55);color:#fff;font-size:11px;font-weight:700;padding:5px 8px;text-align:center}
.bg-opt input{position:absolute;inset:0;opacity:0;cursor:pointer}

/* BG type tabs */
.bg-tabs{display:flex;gap:8px;margin-bottom:16px}
.bg-tab{padding:8px 18px;border-radius:10px;border:1.5px solid #e2e8f0;background:#f8fafc;font-size:13px;font-weight:700;color:#475569;cursor:pointer;transition:all .15s;font-family:'DM Sans',sans-serif}
.bg-tab.active{background:#6366f1;border-color:#6366f1;color:#fff}
.bg-panel{display:none}
.bg-panel.active{display:block}

/* Upload area */
.upload-zone{border:2px dashed #cbd5e1;border-radius:14px;padding:28px;text-align:center;cursor:pointer;transition:all .15s;background:#f8fafc;position:relative}
.upload-zone:hover,.upload-zone.drag{border-color:#6366f1;background:rgba(99,102,241,.04)}
.upload-zone input{position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%}
.upload-zone-icon{font-size:28px;margin-bottom:8px}
.upload-zone-label{font-size:13.5px;font-weight:700;color:#475569}
.upload-zone-hint{font-size:11.5px;color:#94a3b8;margin-top:4px}
.upload-progress{display:none;margin-top:10px}
.upload-result{margin-top:10px;font-size:13px;font-weight:700;padding:8px 12px;border-radius:8px;display:none}
.upload-result.ok{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0}
.upload-result.err{background:#fef2f2;color:#dc2626;border:1px solid #fecaca}
.uploaded-preview{width:100%;height:80px;object-fit:cover;border-radius:10px;margin-top:8px;display:none}

/* Preview strip */
.preview-strip{
  border-radius:16px;overflow:hidden;height:120px;position:relative;margin-top:14px;
  display:flex;align-items:center;justify-content:center;
  background-size:cover;background-position:center;
  transition:all .3s;
}
.preview-card{
  background:var(--prev-card-bg,rgba(255,255,255,.28));
  border:1px solid var(--prev-card-border,rgba(15,23,42,.12));
  border-radius:16px;padding:14px 22px;text-align:center;
  backdrop-filter:blur(8px);
}
.preview-pin{font-size:28px;font-weight:900;letter-spacing:.1em;color:var(--prev-pin,#fff)}

/* Answer preview dots */
.ans-dots{display:flex;gap:8px;margin-top:10px;flex-wrap:wrap}
.ans-dot{width:36px;height:36px;border-radius:10px;display:grid;place-items:center;color:#fff;font-size:13px;font-weight:900}

/* Save button */
.btn-save{display:inline-flex;align-items:center;gap:8px;padding:12px 28px;font-size:15px;font-weight:800;font-family:'DM Sans',sans-serif;border-radius:12px;border:none;background:linear-gradient(135deg,#6366f1,#818cf8);color:#fff;cursor:pointer;box-shadow:0 4px 18px rgba(99,102,241,.35);transition:transform .12s,box-shadow .12s}
.btn-save:hover{transform:translateY(-1px);box-shadow:0 8px 24px rgba(99,102,241,.45)}
.btn-save:disabled{opacity:.6;cursor:default;transform:none}
.btn-reset{display:inline-flex;align-items:center;gap:6px;padding:12px 20px;font-size:14px;font-weight:700;font-family:'DM Sans',sans-serif;border-radius:12px;border:1.5px solid #e2e8f0;background:#fff;color:#475569;cursor:pointer;transition:all .15s}
.btn-reset:hover{border-color:#ef4444;color:#ef4444}

.save-msg{font-size:13px;font-weight:700;padding:8px 14px;border-radius:10px;display:none}
.save-msg.ok{background:#f0fdf4;color:#16a34a;border:1px solid #bbf7d0;display:inline-flex}
.save-msg.err{background:#fef2f2;color:#dc2626;border:1px solid #fecaca;display:inline-flex}
</style>

<div class="set-wrap">
  <div class="set-header">
    <div>
      <h1>🎨 Appearance Settings</h1>
      <p>Customize background, colors, and UI for display.php and play.php</p>
    </div>
  </div>

  <!-- Background Image -->
  <div class="set-card">
    <div class="set-card-head">
      <div class="set-card-icon" style="background:linear-gradient(135deg,#6366f1,#818cf8)">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
      </div>
      <div>
        <h2>Background Image</h2>
        <p>Shown on both display.php (audience screen) and play.php (player screen)</p>
      </div>
    </div>
    <!-- BG Type Tabs -->
    <div class="bg-tabs">
      <button type="button" class="bg-tab <?= ($S['bg_type']??'image')==='image'?'active':'' ?>" data-tab="image">🖼️ Background Image</button>
      <button type="button" class="bg-tab <?= ($S['bg_type']??'image')==='solid'?'active':'' ?>" data-tab="solid">🎨 Solid Color</button>
    </div>

    <!-- Image Panel -->
    <div class="bg-panel <?= ($S['bg_type']??'image')==='image'?'active':'' ?>" id="panelImage">
      <div class="bg-grid" id="bgGrid">
        <?php foreach ($bgImages as $path => $label): ?>
          <label class="bg-opt <?= $S['bg_image']===$path?'selected':'' ?>" data-val="<?= htmlspecialchars($path) ?>">
            <img src="<?= htmlspecialchars($path) ?>" alt="<?= htmlspecialchars($label) ?>">
            <div class="bg-opt-label"><?= htmlspecialchars($label) ?></div>
            <input type="radio" name="bg_image" value="<?= htmlspecialchars($path) ?>" <?= $S['bg_image']===$path?'checked':'' ?>>
          </label>
        <?php endforeach; ?>
      </div>

      <div style="margin-top:14px">
        <label class="set-label">Or custom URL / path</label>
        <input type="text" class="set-input" id="bg_image_custom" placeholder="/assets/images/my-bg.jpg or https://..." value="<?= !array_key_exists($S['bg_image'], $bgImages) ? htmlspecialchars($S['bg_image']) : '' ?>">
      </div>

      <div style="margin-top:14px">
        <label class="set-label" style="margin-bottom:8px">Or upload a new image</label>
        <div class="upload-zone" id="uploadZone">
          <input type="file" id="bgFileInput" accept="image/jpeg,image/png,image/webp,image/gif">
          <div class="upload-zone-icon">📁</div>
          <div class="upload-zone-label">Click to upload or drag & drop</div>
          <div class="upload-zone-hint">JPG, PNG, WebP, GIF — max 5MB</div>
        </div>
        <div class="upload-progress" id="uploadProgress">
          <div style="height:6px;background:#e2e8f0;border-radius:999px;overflow:hidden">
            <div id="uploadBar" style="height:100%;background:#6366f1;width:0%;transition:width .2s"></div>
          </div>
          <div style="font-size:12px;color:#6366f1;margin-top:4px;font-weight:700">Uploading…</div>
        </div>
        <div class="upload-result" id="uploadResult"></div>
        <img id="uploadedPreview" class="uploaded-preview" alt="Uploaded preview">
      </div>
    </div>

    <!-- Solid Color Panel -->
    <div class="bg-panel <?= ($S['bg_type']??'image')==='solid'?'active':'' ?>" id="panelSolid">
      <div class="set-label" style="margin-bottom:10px">Pick a solid background color</div>
      <div class="color-row" style="align-items:center;gap:14px">
        <div class="color-swatch" style="width:56px;height:56px;border-radius:14px;background:<?= htmlspecialchars($S['bg_solid_color']??'#1e1b4b') ?>">
          <input type="color" id="bg_solid_color_picker" value="<?= htmlspecialchars($S['bg_solid_color']??'#1e1b4b') ?>">
        </div>
        <input type="text" class="color-text" id="bg_solid_color_txt" value="<?= htmlspecialchars($S['bg_solid_color']??'#1e1b4b') ?>" style="max-width:180px">
        <div style="flex:1;min-width:0">
          <div style="font-size:12px;color:#94a3b8;font-weight:700">PRESETS</div>
          <div style="display:flex;gap:7px;margin-top:6px;flex-wrap:wrap" id="colorPresets">
            <?php
            $presets = ['#1e1b4b','#0f172a','#0c1445','#1a0533','#042f2e','#1c1917','#0a0a0a','#1e3a5f'];
            foreach ($presets as $p): ?>
              <div class="color-preset" data-color="<?= $p ?>" style="width:28px;height:28px;border-radius:8px;background:<?= $p ?>;cursor:pointer;border:2px solid transparent;transition:border-color .12s" title="<?= $p ?>"></div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <div class="set-hint" style="margin-top:10px">The overlay opacity setting below still applies on top of this color.</div>
    </div>

    <!-- Live preview -->
    <div class="preview-strip" id="bgPreview" style="background-image:linear-gradient(rgba(10,15,31,.15),rgba(10,15,31,.15)),url('<?= htmlspecialchars($S['bg_image']) ?>')">
      <div class="preview-card">
        <div class="preview-pin" id="prevPin">289456</div>
        <div style="font-size:11px;color:rgba(255,255,255,.7);font-weight:700;margin-top:4px">AUDIENCE DISPLAY PREVIEW</div>
      </div>
    </div>
  </div>

  <!-- Colors -->
  <div class="set-card">
    <div class="set-card-head">
      <div class="set-card-icon" style="background:linear-gradient(135deg,#ec4899,#f97316)">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2"><circle cx="13.5" cy="6.5" r="2.5"/><circle cx="19" cy="13" r="2.5"/><circle cx="6" cy="13" r="2.5"/><circle cx="13" cy="19" r="2.5"/><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z" opacity=".2" fill="currentColor"/></svg>
      </div>
      <div>
        <h2>Answer Colors (A / B / C / D)</h2>
        <p>Color of answer tiles on display.php and answer buttons on play.php</p>
      </div>
    </div>
    <div class="set-grid">
      <?php
      $ansFields = [
        'answer_a_color' => ['A', 'Answer A'],
        'answer_b_color' => ['B', 'Answer B'],
        'answer_c_color' => ['C', 'Answer C'],
        'answer_d_color' => ['D', 'Answer D'],
      ];
      foreach ($ansFields as $k => [$letter, $label]):
      ?>
      <div class="set-field">
        <div class="set-label"><?= $label ?></div>
        <div class="color-row">
          <div class="color-swatch" style="background:<?= htmlspecialchars($S[$k]) ?>">
            <input type="color" id="<?= $k ?>" value="<?= htmlspecialchars(preg_match('/^#[0-9a-f]{6}$/i',$S[$k])?$S[$k]:'#000000') ?>" data-key="<?= $k ?>">
          </div>
          <input type="text" class="color-text" id="<?= $k ?>_txt" value="<?= htmlspecialchars($S[$k]) ?>" data-key="<?= $k ?>">
        </div>
        <div class="ans-dots" id="dot_<?= $k ?>">
          <div class="ans-dot" style="background:<?= htmlspecialchars($S[$k]) ?>"><?= $letter ?></div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- UI Colors -->
  <div class="set-card">
    <div class="set-card-head">
      <div class="set-card-icon" style="background:linear-gradient(135deg,#0ea5e9,#6366f1)">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2"><rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
      </div>
      <div>
        <h2>Display Screen Colors</h2>
        <p>Affects audience display.php</p>
      </div>
    </div>
    <div class="set-grid">
      <?php
      $uiFields = [
        'lobby_pin_color' => 'Lobby PIN Number',
        'timer_color'     => 'Timer Text',
        'accent_color'    => 'Accent / Buttons',
      ];
      foreach ($uiFields as $k => $label):
      ?>
      <div class="set-field">
        <div class="set-label"><?= $label ?></div>
        <div class="color-row">
          <div class="color-swatch" style="background:<?= htmlspecialchars($S[$k]) ?>">
            <input type="color" id="<?= $k ?>" value="<?= htmlspecialchars(preg_match('/^#[0-9a-f]{6}$/i',$S[$k])?$S[$k]:'#6366f1') ?>" data-key="<?= $k ?>">
          </div>
          <input type="text" class="color-text" id="<?= $k ?>_txt" value="<?= htmlspecialchars($S[$k]) ?>" data-key="<?= $k ?>">
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <div style="margin-top:18px">
      <div class="set-label" style="margin-bottom:8px">Lobby QR Panel Background (CSS gradient or color)</div>
      <input type="text" class="set-input" id="lobby_bg_panel" value="<?= htmlspecialchars($S['lobby_bg_panel']) ?>" placeholder="linear-gradient(145deg,#1e1b4b,#312e81)">
      <div class="set-hint">Accepts any CSS background value e.g. <code>#1e1b4b</code> or <code>linear-gradient(...)</code></div>
    </div>

    <div style="margin-top:14px">
      <div class="set-label" style="margin-bottom:8px">Glass Card Background (rgba)</div>
      <input type="text" class="set-input" id="card_bg" value="<?= htmlspecialchars($S['card_bg']) ?>" placeholder="rgba(255,255,255,0.28)">
      <div class="set-hint">Controls the main glass card opacity on the audience screen</div>
    </div>

    <div style="margin-top:14px">
      <div class="set-label" style="margin-bottom:8px">Background Overlay (rgba)</div>
      <input type="text" class="set-input" id="bg_overlay" value="<?= htmlspecialchars($S['bg_overlay']) ?>" placeholder="rgba(10,15,31,0.15)">
      <div class="set-hint">Dark overlay on top of background image. Increase alpha to darken.</div>
    </div>
  </div>

  <!-- Play.php colors -->
  <div class="set-card">
    <div class="set-card-head">
      <div class="set-card-icon" style="background:linear-gradient(135deg,#22c55e,#0ea5e9)">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z"/><path d="M10 8l6 4-6 4V8z" fill="#fff"/></svg>
      </div>
      <div>
        <h2>Player Screen Colors</h2>
        <p>Affects play.php (player's phone/browser)</p>
      </div>
    </div>
    <div class="set-grid">
      <?php
      $playFields = [
        'play_btn_correct' => 'Correct Answer Flash',
        'play_btn_wrong'   => 'Wrong Answer Flash',
      ];
      foreach ($playFields as $k => $label):
      ?>
      <div class="set-field">
        <div class="set-label"><?= $label ?></div>
        <div class="color-row">
          <div class="color-swatch" style="background:<?= htmlspecialchars($S[$k]) ?>">
            <input type="color" id="<?= $k ?>" value="<?= htmlspecialchars(preg_match('/^#[0-9a-f]{6}$/i',$S[$k])?$S[$k]:'#22c55e') ?>" data-key="<?= $k ?>">
          </div>
          <input type="text" class="color-text" id="<?= $k ?>_txt" value="<?= htmlspecialchars($S[$k]) ?>" data-key="<?= $k ?>">
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div style="margin-top:14px">
      <div class="set-label" style="margin-bottom:8px">Player Card Background (rgba)</div>
      <input type="text" class="set-input" id="play_card_bg" value="<?= htmlspecialchars($S['play_card_bg']) ?>" placeholder="rgba(255,255,255,0.22)">
    </div>
  </div>

  <!-- Save bar -->
  <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;padding-bottom:32px">
    <button class="btn-save" id="saveBtn">
      <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
      Save All Settings
    </button>
    <button class="btn-reset" id="resetBtn">
      <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-3.5"/></svg>
      Reset to Defaults
    </button>
    <span class="save-msg" id="saveMsg"></span>
  </div>
</div>

<script>
// ── Color pickers sync ──
document.querySelectorAll('input[type=color][data-key]').forEach(picker => {
  const key = picker.dataset.key;
  const txt = document.getElementById(key + '_txt');
  const swatch = picker.closest('.color-swatch');
  const dot = document.querySelector(`#dot_${key} .ans-dot`);

  picker.addEventListener('input', () => {
    const v = picker.value;
    if (txt) { txt.value = v; }
    if (swatch) swatch.style.background = v;
    if (dot) dot.style.background = v;
    updatePreview();
  });

  if (txt) {
    txt.addEventListener('input', () => {
      const v = txt.value.trim();
      if (/^#[0-9a-f]{6}$/i.test(v)) {
        picker.value = v;
        if (swatch) swatch.style.background = v;
        if (dot) dot.style.background = v;
      }
      updatePreview();
    });
  }
});

// ── BG type tabs ──
let currentBgType = document.querySelector('.bg-tab.active')?.dataset.tab || 'image';
document.querySelectorAll('.bg-tab').forEach(tab => {
  tab.addEventListener('click', () => {
    document.querySelectorAll('.bg-tab').forEach(t => t.classList.remove('active'));
    document.querySelectorAll('.bg-panel').forEach(p => p.classList.remove('active'));
    tab.classList.add('active');
    document.getElementById('panel' + tab.dataset.tab.charAt(0).toUpperCase() + tab.dataset.tab.slice(1))?.classList.add('active');
    currentBgType = tab.dataset.tab;
    updatePreview();
  });
});

// ── BG image picker ──
document.querySelectorAll('.bg-opt').forEach(opt => {
  const radio = opt.querySelector('input[type=radio]');
  opt.addEventListener('click', () => {
    document.querySelectorAll('.bg-opt').forEach(o => o.classList.remove('selected'));
    opt.classList.add('selected');
    radio.checked = true;
    document.getElementById('bg_image_custom').value = '';
    updatePreview();
  });
});

document.getElementById('bg_image_custom').addEventListener('input', function() {
  if (this.value.trim()) {
    document.querySelectorAll('.bg-opt').forEach(o => { o.classList.remove('selected'); o.querySelector('input').checked = false; });
    updatePreview();
  }
});

// ── Solid color picker ──
const solidPicker = document.getElementById('bg_solid_color_picker');
const solidTxt    = document.getElementById('bg_solid_color_txt');
solidPicker?.addEventListener('input', () => {
  solidTxt.value = solidPicker.value;
  solidPicker.closest('.color-swatch').style.background = solidPicker.value;
  updatePreview();
});
solidTxt?.addEventListener('input', () => {
  const v = solidTxt.value.trim();
  if (/^#[0-9a-f]{6}$/i.test(v)) {
    solidPicker.value = v;
    solidPicker.closest('.color-swatch').style.background = v;
  }
  updatePreview();
});
document.querySelectorAll('.color-preset').forEach(dot => {
  dot.addEventListener('click', () => {
    const v = dot.dataset.color;
    if (solidPicker) solidPicker.value = v;
    if (solidTxt) solidTxt.value = v;
    solidPicker?.closest('.color-swatch') && (solidPicker.closest('.color-swatch').style.background = v);
    document.querySelectorAll('.color-preset').forEach(d => d.style.borderColor = 'transparent');
    dot.style.borderColor = '#6366f1';
    updatePreview();
  });
});

// ── File upload ──
const uploadZone = document.getElementById('uploadZone');
const fileInput  = document.getElementById('bgFileInput');
const uploadProgress = document.getElementById('uploadProgress');
const uploadResult   = document.getElementById('uploadResult');
const uploadedPreview = document.getElementById('uploadedPreview');

uploadZone?.addEventListener('dragover', e => { e.preventDefault(); uploadZone.classList.add('drag'); });
uploadZone?.addEventListener('dragleave', () => uploadZone.classList.remove('drag'));
uploadZone?.addEventListener('drop', e => {
  e.preventDefault(); uploadZone.classList.remove('drag');
  if (e.dataTransfer.files[0]) uploadFile(e.dataTransfer.files[0]);
});
fileInput?.addEventListener('change', () => { if (fileInput.files[0]) uploadFile(fileInput.files[0]); });

async function uploadFile(file) {
  if (file.size > 5 * 1024 * 1024) { showUploadResult('❌ File too large (max 5MB)', false); return; }
  uploadProgress.style.display = 'block';
  uploadResult.className = 'upload-result';
  uploadResult.style.display = 'none';
  uploadedPreview.style.display = 'none';
  document.getElementById('uploadBar').style.width = '30%';

  try {
    const fd = new FormData();
    fd.append('bg_file', file);
    document.getElementById('uploadBar').style.width = '60%';
    const r = await fetch('/api/upload_bg.php', { method: 'POST', body: fd });
    document.getElementById('uploadBar').style.width = '100%';
    const j = await r.json();
    setTimeout(() => { uploadProgress.style.display = 'none'; document.getElementById('uploadBar').style.width = '0%'; }, 400);

    if (j.ok) {
      showUploadResult('✅ Uploaded! ' + j.filename, true);
      // Auto-select this as the bg image
      document.querySelectorAll('.bg-opt').forEach(o => { o.classList.remove('selected'); o.querySelector('input').checked = false; });
      const customInput = document.getElementById('bg_image_custom');
      if (customInput) customInput.value = j.path;
      uploadedPreview.src = j.path;
      uploadedPreview.style.display = 'block';
      updatePreview();
    } else {
      showUploadResult('❌ ' + (j.error || 'Upload failed'), false);
    }
  } catch(e) {
    uploadProgress.style.display = 'none';
    showUploadResult('❌ Network error', false);
  }
}

function showUploadResult(msg, ok) {
  uploadResult.textContent = msg;
  uploadResult.className = 'upload-result ' + (ok ? 'ok' : 'err');
  uploadResult.style.display = 'block';
}

// ── Live preview update ──
function getBgValue() {
  if (currentBgType === 'solid') {
    return solidTxt?.value.trim() || '#1e1b4b';
  }
  const custom = document.getElementById('bg_image_custom').value.trim();
  if (custom) return `url('${custom}')`;
  const checked = document.querySelector('input[name=bg_image]:checked');
  return checked ? `url('${checked.value}')` : "url('/assets/images/bg_quiz4.jpg')";
}
function updatePreview() {
  const overlay = document.getElementById('bg_overlay')?.value || 'rgba(10,15,31,0.15)';
  const pin = document.getElementById('lobby_pin_color')?.value || '#ffffff';
  const preview = document.getElementById('bgPreview');
  const bgVal = getBgValue();

  if (preview) {
    if (currentBgType === 'solid') {
      preview.style.backgroundImage = `linear-gradient(${overlay},${overlay})`;
      preview.style.backgroundColor = bgVal;
    } else {
      preview.style.backgroundColor = '';
      preview.style.backgroundImage = `linear-gradient(${overlay},${overlay}),${bgVal}`;
    }
  }
  document.getElementById('prevPin').style.color = pin;
}

['bg_overlay','lobby_pin_color','card_bg','lobby_bg_panel'].forEach(id => {
  document.getElementById(id)?.addEventListener('input', updatePreview);
});

// ── Collect all values ──
function collectSettings() {
  const d = {};

  // bg type
  d.bg_type = currentBgType;
  d.bg_solid_color = solidTxt?.value.trim() || '#1e1b4b';

  // bg image
  const custom = document.getElementById('bg_image_custom').value.trim();
  const checked = document.querySelector('input[name=bg_image]:checked');
  d.bg_image = custom || (checked ? checked.value : '/assets/images/bg_quiz4.jpg');

  // text inputs
  ['bg_overlay','card_bg','card_border','lobby_bg_panel','play_card_bg'].forEach(id => {
    const el = document.getElementById(id);
    if (el) d[id] = el.value.trim();
  });

  // color pickers (use text value as it supports rgb/hex)
  ['accent_color','answer_a_color','answer_b_color','answer_c_color','answer_d_color',
   'timer_color','lobby_pin_color','play_btn_correct','play_btn_wrong'].forEach(key => {
    const txt = document.getElementById(key + '_txt');
    const picker = document.getElementById(key);
    d[key] = (txt && txt.value.trim()) || (picker && picker.value) || '';
  });

  return d;
}

// ── Save ──
document.getElementById('saveBtn').addEventListener('click', async () => {
  const btn = document.getElementById('saveBtn');
  const msg = document.getElementById('saveMsg');
  btn.disabled = true;
  btn.innerHTML = '⏳ Saving…';
  msg.className = 'save-msg';

  try {
    const fd = new FormData();
    const settings = collectSettings();
    for (const [k, v] of Object.entries(settings)) fd.append(k, v);

    const r = await fetch('/api/quiz_settings.php', { method: 'POST', body: fd });
    const j = await r.json();

    if (j.ok) {
      msg.textContent = `✅ Saved ${j.saved} settings! Changes will appear on display.php and play.php immediately.`;
      msg.className = 'save-msg ok';
    } else {
      msg.textContent = '❌ Save failed';
      msg.className = 'save-msg err';
    }
  } catch(e) {
    msg.textContent = '❌ Network error';
    msg.className = 'save-msg err';
  } finally {
    btn.disabled = false;
    btn.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg> Save All Settings';
    setTimeout(() => { msg.className = 'save-msg'; }, 4000);
  }
});

// ── Reset to defaults ──
document.getElementById('resetBtn').addEventListener('click', async () => {
  if (!confirm('Reset ALL appearance settings to defaults?')) return;
  const btn = document.getElementById('resetBtn');
  btn.disabled = true;
  try {
    await fetch('/api/quiz_settings.php', { method: 'POST', body: (() => {
      const fd = new FormData();
      const def = {
        bg_image:'/assets/images/bg_quiz4.jpg', bg_overlay:'rgba(10,15,31,0.15)',
        card_bg:'rgba(255,255,255,0.28)', card_border:'rgba(15,23,42,0.12)',
        accent_color:'#6366f1', answer_a_color:'#ef4444', answer_b_color:'#3b82f6',
        answer_c_color:'#f59e0b', answer_d_color:'#22c55e', timer_color:'#ffffff',
        lobby_pin_color:'#ffffff', lobby_bg_panel:'linear-gradient(145deg,#1e1b4b,#312e81)',
        play_card_bg:'rgba(255,255,255,0.22)', play_btn_correct:'#22c55e', play_btn_wrong:'#ef4444'
      };
      for (const [k,v] of Object.entries(def)) fd.append(k,v);
      return fd;
    })() });
    location.reload();
  } catch(e) {} finally { btn.disabled = false; }
});
</script>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>