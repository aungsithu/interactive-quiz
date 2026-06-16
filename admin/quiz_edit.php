<?php
require_once __DIR__ . '/../includes/admin_auth.php';
admin_require_login();
require_once __DIR__ . '/../includes/db.php';

$quiz_id = (int)($_GET['quiz_id'] ?? 0);
if($quiz_id<=0){ http_response_code(400); die('Missing quiz_id'); }
$qz = $conn->query("SELECT * FROM quizzes WHERE id=$quiz_id")->fetch_assoc();
if(!$qz){ http_response_code(404); die('Quiz not found'); }

$pageTitle = 'Edit Quiz';
include __DIR__ . '/../includes/admin_header.php';

// fetch questions + options
$qres = $conn->query("SELECT * FROM questions WHERE quiz_id=$quiz_id ORDER BY question_order");
$questions = [];
while($q = $qres->fetch_assoc()){
  $oid = (int)$q['id'];
  $ops = $conn->query("SELECT * FROM options WHERE question_id=$oid ORDER BY option_order")->fetch_all(MYSQLI_ASSOC);
  $q['options'] = $ops;
  $questions[] = $q;
}
?>
<a class="btn btn-link px-0 mb-2" href="quizzes.php">&larr; Back to list</a>

<div class="card card-soft p-3 mb-4">
  <div class="d-flex align-items-center justify-content-between">
    <h4 class="m-0">Quiz #<?= $quiz_id ?></h4>
  </div>
  <form id="titleForm" class="row gy-2 mt-2">
    <div class="col-lg-8">
      <label class="form-label">Title</label>
      <input type="text" class="form-control" name="title" value="<?= htmlspecialchars($qz['title']) ?>" required maxlength="255">
      <input type="hidden" name="quiz_id" value="<?= $quiz_id ?>">
    </div>
    <div class="col-lg-4 d-flex align-items-end justify-content-end">
      <button class="btn btn-primary">Save Title</button>
    </div>
  </form>
</div>

<?php foreach($questions as $q): ?>
<div class="card card-soft p-3 mb-3">
  <div class="d-flex justify-content-between align-items-start flex-wrap">
    <h5 class="m-0">Q<?= (int)$q['question_order'] ?>. <?= htmlspecialchars($q['question_text']) ?></h5>

    <!-- Editable time + points -->
    <div class="d-flex align-items-center gap-2 mt-2 mt-sm-0">
      <label class="small text-muted me-1">Time:</label>
      <input type="number" min="3" max="300" class="form-control form-control-sm"
             id="time_<?= (int)$q['id'] ?>" value="<?= (int)$q['time_limit_sec'] ?>"
             style="width:80px">

      <label class="small text-muted ms-2 me-1">Points:</label>
      <input type="number" min="0" step="10" class="form-control form-control-sm"
             id="pts_<?= (int)$q['id'] ?>" value="<?= (int)$q['points'] ?>"
             style="width:100px">

      <button type="button" class="btn btn-sm btn-outline-primary"
              onclick="saveMeta(<?= (int)$q['id'] ?>)">Save</button>
    </div>
  </div>

  <div class="mt-2">
    <?php foreach($q['options'] as $op): ?>
      <div class="d-flex align-items-center border rounded px-2 py-1 mb-2">
        <div class="form-check me-2">
          <input class="form-check-input mark-correct" type="radio"
                 name="correct_q<?= (int)$q['id'] ?>"
                 data-qid="<?= (int)$q['id'] ?>"
                 data-oid="<?= (int)$op['id'] ?>"
                 <?= $op['is_correct'] ? 'checked' : '' ?>>
        </div>
        <div class="flex-grow-1"><?= htmlspecialchars($op['option_text']) ?></div>
        <button class="btn btn-sm btn-outline-danger ms-2 del-option" data-oid="<?= (int)$op['id'] ?>">Delete</button>
      </div>
    <?php endforeach; ?>
  </div>

  <form class="row gy-2 mt-2 add-option">
    <div class="col-md-9">
      <input class="form-control" type="text" name="option_text" placeholder="Add option…" required maxlength="255">
      <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
    </div>
    <div class="col-md-3 d-grid">
      <button class="btn btn-outline-primary">Add Option</button>
    </div>
  </form>

  <div class="mt-3 text-end">
    <button class="btn btn-outline-danger del-question" data-qid="<?= (int)$q['id'] ?>">Delete Question</button>
  </div>
</div>
<?php endforeach; ?>

<div class="card card-soft p-3">
  <h5 class="mb-3">Add Question</h5>
  <form id="addQuestion" class="row gy-2">
    <div class="col-12">
      <label class="form-label">Question text</label>
      <input class="form-control" name="question_text" required>
    </div>
    <div class="col-md-4">
      <label class="form-label">Time limit (seconds)</label>
      <input class="form-control" name="time_limit_sec" type="number" min="5" value="15" required>
    </div>
    <div class="col-md-4">
      <label class="form-label">Points</label>
      <input class="form-control" name="points" type="number" min="100" step="50" value="1000" required>
    </div>
    <input type="hidden" name="quiz_id" value="<?= $quiz_id ?>">
    <div class="col-md-4 d-grid align-items-end">
      <button class="btn btn-primary">Add Question</button>
    </div>
  </form>
</div>

<script>
// save title
document.getElementById('titleForm').addEventListener('submit', async (e)=>{
  e.preventDefault();
  const r = await fetch('../api/quiz_update_title.php', {method:'POST', body:new FormData(e.target)});
  const j = await r.json(); if(j.ok) location.reload(); else alert(j.error||'Failed');
});

// add question
document.getElementById('addQuestion').addEventListener('submit', async (e)=>{
  e.preventDefault();
  const r = await fetch('../api/question_create.php', {method:'POST', body:new FormData(e.target)});
  const j = await r.json(); if(j.ok) location.reload(); else alert(j.error||'Failed');
});

// delete question
document.querySelectorAll('.del-question').forEach(b=>{
  b.addEventListener('click', async ()=>{
    if(!confirm('Delete this question?')) return;
    const fd=new FormData(); fd.append('question_id', b.dataset.qid);
    const r = await fetch('../api/question_delete.php', {method:'POST', body:fd});
    const j = await r.json(); if(j.ok) location.reload(); else alert(j.error||'Failed');
  });
});

// add option
document.querySelectorAll('.add-option').forEach(f=>{
  f.addEventListener('submit', async (e)=>{
    e.preventDefault();
    const r = await fetch('../api/option_create.php', {method:'POST', body:new FormData(f)});
    const j = await r.json(); if(j.ok) location.reload(); else alert(j.error||'Failed');
  });
});

// delete option
document.querySelectorAll('.del-option').forEach(b=>{
  b.addEventListener('click', async ()=>{
    if(!confirm('Delete this option?')) return;
    const fd=new FormData(); fd.append('option_id', b.dataset.oid);
    const r = await fetch('../api/option_delete.php', {method:'POST', body:fd});
    const j = await r.json(); if(j.ok) location.reload(); else alert(j.error||'Failed');
  });
});

// mark correct
document.querySelectorAll('.mark-correct').forEach(r=>{
  r.addEventListener('change', async ()=>{
    const fd = new FormData();
    fd.append('question_id', r.dataset.qid);
    fd.append('option_id', r.dataset.oid);
    const rr = await fetch('../api/option_mark_correct.php', {method:'POST', body:fd});
    const j = await rr.json(); if(!j.ok) alert(j.error||'Failed');
  });
});

// === Save Time & Points ===
async function saveMeta(qid){
  const t = document.getElementById('time_'+qid);
  const p = document.getElementById('pts_'+qid);
  const fd = new FormData();
  fd.append('question_id', qid);
  fd.append('time_limit_sec', t.value || 15);
  fd.append('points', p.value || 1000);

  try {
    const r = await fetch('../api/question_update_meta.php', { method:'POST', body:fd });
    const j = await r.json();
    if (j.ok) {
      const btn = event?.target;
      if (btn) {
        btn.classList.remove('btn-outline-primary');
        btn.classList.add('btn-success');
        btn.textContent = 'Saved';
        setTimeout(()=>{
          btn.classList.remove('btn-success');
          btn.classList.add('btn-outline-primary');
          btn.textContent = 'Save';
        }, 1000);
      } else alert('Saved');
    } else alert(j.error || 'Failed');
  } catch(e){ alert('Network error'); }
}
</script>

<?php include __DIR__ . '/../includes/admin_footer.php'; ?>