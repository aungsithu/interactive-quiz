<?php
// top of the file, before any HTML
require_once __DIR__ . '/../includes/admin_auth.php';
admin_require_login();
$pageTitle = 'Quizzes';
require_once __DIR__ . '/../includes/db.php';
include __DIR__ . '/../includes/admin_header.php';
// fetch quizzes + question count
$res = $conn->query("
  SELECT q.id, q.title, q.created_at,
         (SELECT COUNT(*) FROM questions WHERE quiz_id=q.id) AS qcount
  FROM quizzes q ORDER BY q.id DESC
");
$rows = $res->fetch_all(MYSQLI_ASSOC);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h3 class="m-0">Quizzes</h3>
  <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newQuizModal">New Quiz</button>
</div>
<div class="card card-soft p-3">
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr><th>ID</th><th>Title</th><th>Questions</th><th>Created</th><th class="text-end">Actions</th></tr>
      </thead>
      <tbody>
      <?php foreach($rows as $r): ?>
        <tr>
          <td><?= (int)$r['id'] ?></td>
          <td><?= htmlspecialchars($r['title']) ?></td>
          <td><?= (int)$r['qcount'] ?></td>
          <td><?= htmlspecialchars($r['created_at']) ?></td>
          <td class="text-end">
            <a class="btn btn-sm btn-outline-primary" href="quiz_edit.php?quiz_id=<?= (int)$r['id'] ?>">Edit</a>
            <button class="btn btn-sm btn-outline-danger" data-del="<?= (int)$r['id'] ?>">Delete</button>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if(!$rows): ?>
        <tr><td colspan="5" class="text-center text-muted">No quizzes yet.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<!-- New Quiz Modal -->
<div class="modal fade" id="newQuizModal" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" id="newQuizForm">
      <div class="modal-header"><h5 class="modal-title">Create Quiz</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <label class="form-label">Title</label>
        <input type="text" name="title" class="form-control" required maxlength="255">
      </div>
      <div class="modal-footer">
        <button class="btn btn-primary">Create</button>
      </div>
    </form>
  </div>
</div>
<script>
// create quiz
document.getElementById('newQuizForm').addEventListener('submit', async (e)=>{
  e.preventDefault();
  const r = await fetch('../api/quiz_create.php', {method:'POST', body:new FormData(e.target)});
  const j = await r.json();
  if(j.ok) location.reload(); else alert(j.error||'Failed');
});
// delete quiz
document.querySelectorAll('[data-del]').forEach(btn=>{
  btn.addEventListener('click', async ()=>{
    if(!confirm('Delete this quiz? This cannot be undone.')) return;
    const fd = new FormData(); fd.append('quiz_id', btn.dataset.del);
    const r = await fetch('../api/quiz_delete.php', {method:'POST', body:fd});
    const j = await r.json();
    if(j.ok) location.reload(); else alert(j.error||'Failed');
  });
});
</script>
<?php include __DIR__ . '/../includes/admin_footer.php'; ?>