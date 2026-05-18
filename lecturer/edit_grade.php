<?php
require_once __DIR__ . '/../config/layout.php';
requireLogin('lecturer');
$user = currentUser();
$db   = getDB();

$gradeId = (int)($_GET['id'] ?? 0);
$grade = null;

if ($gradeId) {
    $stmt = $db->prepare("
        SELECT g.*, c.course_name, c.course_code, u.name AS student_name
        FROM grades g
        JOIN courses c ON g.course_id = c.id
        JOIN users   u ON g.student_id = u.id
        WHERE g.id = :id AND g.uploaded_by = :uid
    ");
    $stmt->execute([':id' => $gradeId, ':uid' => $user['id']]);
    $grade = $stmt->fetch();
    if (!$grade) {
        setFlash('error', 'Grade not found or you do not have permission to edit it.');
        redirect(BASE_URL . '/lecturer/view_grades.php');
    }
    if ($grade['status'] === 'approved') {
        setFlash('error', 'Approved grades cannot be edited. Contact the admin.');
        redirect(BASE_URL . '/lecturer/view_grades.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_id'])) {
    verifyCsrf();
    $editId  = (int)$_POST['grade_id'];
    $score   = trim($_POST['score'] ?? '');

    // Re-fetch to verify ownership
    $ownerStmt = $db->prepare("SELECT id, status FROM grades WHERE id=:id AND uploaded_by=:uid");
    $ownerStmt->execute([':id'=>$editId, ':uid'=>$user['id']]);
    $owned = $ownerStmt->fetch();

    if (!$owned) {
        setFlash('error', 'Grade not found or permission denied.');
        redirect(BASE_URL . '/lecturer/view_grades.php');
    }
    if ($owned['status'] === 'approved') {
        setFlash('error', 'Approved grades cannot be edited.');
        redirect(BASE_URL . '/lecturer/view_grades.php');
    }
    if (!validateScore($score)) {
        setFlash('error', 'Score must be between 0 and 100.');
        redirect(BASE_URL . '/lecturer/edit_grade.php?id=' . $editId);
    }

    $score = (float)$score;
    $newGrade = scoreToGrade($score);
    $newPts   = gradeToPoints($newGrade);

    $updStmt = $db->prepare("
        UPDATE grades SET score=:score, grade=:grade, gpa_points=:pts, status='pending' WHERE id=:id
    ");
    $updStmt->execute([':score'=>$score, ':grade'=>$newGrade, ':pts'=>$newPts, ':id'=>$editId]);
    setFlash('success', "Grade updated to {$newGrade} ({$score}) and reset to Pending.");
    redirect(BASE_URL . '/lecturer/view_grades.php');
}

renderHeader('Edit Grade', 'lecturer');
renderNav('lecturer', BASE_URL . '/lecturer/edit_grade.php');
showFlash();
?>
<div class="page-title">Edit Grade</div>
<div class="page-sub">Only pending grades can be edited</div>

<?php if ($grade): ?>
<div class="row"><div class="col-md-5">
  <div class="card">
    <div class="card-header">Editing — <?= sanitize($grade['student_name']) ?></div>
    <div class="card-body p-3">
      <div class="mb-3 p-2 rounded" style="background:#f8fafc;font-size:13px">
        <strong><?= sanitize($grade['course_name']) ?></strong> (<?= sanitize($grade['course_code']) ?>)<br>
        <span class="text-muted"><?= sanitize($grade['semester']) ?> / <?= sanitize($grade['academic_year']) ?></span>
      </div>
      <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="grade_id" value="<?= $grade['id'] ?>">
        <div class="mb-3">
          <label class="form-label">Score (0 – 100)</label>
          <input type="number" id="score" name="score" class="form-control"
                 min="0" max="100" step="0.5"
                 value="<?= $grade['score'] ?>" required>
          <div id="grade-preview-box" class="grade-preview-box" style="display:none">
            <span id="preview-grade" class="gp-grade">—</span>
            <div><div id="preview-pts" class="gp-pts">—</div><div class="gp-pts">Auto-calculated</div></div>
          </div>
        </div>
        <div class="mb-3 text-muted" style="font-size:12px">
          Current: <?= gradeBadge($grade['grade']) ?> (<?= $grade['score'] ?>) — <?= statusBadge($grade['status']) ?>
        </div>
        <button type="submit" class="btn btn-warning"
                data-confirm="Update this grade? It will be reset to Pending for re-approval.">
          <i class="bi bi-pencil me-1"></i> Save Changes
        </button>
        <a href="<?= BASE_URL ?>/lecturer/view_grades.php" class="btn btn-outline-secondary ms-2">Cancel</a>
      </form>
    </div>
  </div>
</div></div>

<?php else: ?>
<div class="card"><div class="card-body">
  <div class="empty-state">
    <i class="bi bi-pencil-square"></i>
    <p>Select a grade from <a href="<?= BASE_URL ?>/lecturer/view_grades.php">View Grades</a> to edit it.</p>
  </div>
</div></div>
<?php endif; ?>
<?php renderFooter(); ?>
