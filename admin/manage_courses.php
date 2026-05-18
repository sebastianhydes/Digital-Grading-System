<?php
require_once __DIR__ . '/../config/layout.php';
requireLogin('admin');
$db = getDB();

// Handle add course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add') {
    verifyCsrf();
    $name    = trim($_POST['course_name'] ?? '');
    $code    = strtoupper(trim($_POST['course_code'] ?? ''));
    $credits = (int)($_POST['credit_hours'] ?? 3);

    if (!$name || !$code || $credits < 1 || $credits > 6) {
        setFlash('error', 'All fields are required. Credits must be 1–6.');
    } else {
        try {
            $db->prepare("INSERT INTO courses (course_name, course_code, credit_hours) VALUES (:n,:c,:h)")
               ->execute([':n'=>$name, ':c'=>$code, ':h'=>$credits]);
            setFlash('success', "Course '{$code}' added successfully.");
        } catch (PDOException $e) {
            setFlash('error', 'Course code already exists.');
        }
    }
    redirect(BASE_URL . '/admin/manage_courses.php');
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verifyCsrf();
    $cid = (int)($_POST['course_id'] ?? 0);
    // Check if grades reference this course
    $cnt = $db->prepare("SELECT COUNT(*) FROM grades WHERE course_id=:id");
    $cnt->execute([':id'=>$cid]);
    if ($cnt->fetchColumn() > 0) {
        setFlash('error', 'Cannot delete — this course has grades on record.');
    } else {
        $db->prepare("DELETE FROM courses WHERE id=:id")->execute([':id'=>$cid]);
        setFlash('success', 'Course deleted.');
    }
    redirect(BASE_URL . '/admin/manage_courses.php');
}

$courses = $db->query("
    SELECT c.*, COUNT(g.id) as grade_count
    FROM courses c LEFT JOIN grades g ON g.course_id=c.id
    GROUP BY c.id ORDER BY c.course_code ASC
")->fetchAll();

renderHeader('Manage Courses', 'admin');
renderNav('admin', BASE_URL . '/admin/dashboard.php');
showFlash();
?>
<div class="page-title">Manage Courses</div>
<div class="page-sub">Add or remove courses available in the grading system</div>

<div class="row g-3">
  <div class="col-md-4">
    <div class="card">
      <div class="card-header">Add New Course</div>
      <div class="card-body p-3">
        <form method="POST">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <input type="hidden" name="action" value="add">
          <div class="mb-3">
            <label class="form-label">Course Name</label>
            <input type="text" name="course_name" class="form-control" placeholder="e.g. Marine Engineering" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Course Code</label>
            <input type="text" name="course_code" class="form-control" placeholder="e.g. MEN501" required style="text-transform:uppercase">
          </div>
          <div class="mb-4">
            <label class="form-label">Credit Hours</label>
            <select name="credit_hours" class="form-select">
              <option value="1">1</option>
              <option value="2">2</option>
              <option value="3" selected>3 (default)</option>
              <option value="4">4</option>
              <option value="6">6</option>
            </select>
          </div>
          <button type="submit" class="btn btn-rmu w-100">
            <i class="bi bi-plus-circle me-1"></i> Add Course
          </button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-8">
    <div class="card">
      <div class="card-header">All Courses (<?= count($courses) ?>)</div>
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Code</th><th>Course Name</th><th>Credits</th><th>Grades on file</th><th>Actions</th></tr></thead>
          <tbody>
            <?php if ($courses): foreach ($courses as $c): ?>
            <tr>
              <td><code><?= sanitize($c['course_code']) ?></code></td>
              <td><?= sanitize($c['course_name']) ?></td>
              <td><?= $c['credit_hours'] ?></td>
              <td><?= $c['grade_count'] > 0 ? '<span class="badge bg-primary">' . $c['grade_count'] . '</span>' : '<span class="text-muted">0</span>' ?></td>
              <td>
                <form method="POST" style="display:inline">
                  <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                  <input type="hidden" name="course_id" value="<?= $c['id'] ?>">
                  <input type="hidden" name="action" value="delete">
                  <button class="btn btn-sm btn-outline-danger"
                          data-confirm="Delete course <?= sanitize($c['course_code']) ?>? This cannot be undone.">
                    <i class="bi bi-trash"></i>
                  </button>
                </form>
              </td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="5"><div class="empty-state"><i class="bi bi-book"></i><p>No courses added yet.</p></div></td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php renderFooter(); ?>
