<?php
require_once __DIR__ . '/../config/layout.php';
requireLogin('admin');
$db = getDB();

// Handle approve / reject POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $gradeId = (int)($_POST['grade_id'] ?? 0);
    $action  = $_POST['action'] ?? '';

    if ($gradeId && in_array($action, ['approve', 'reject'])) {
        $newStatus = ($action === 'approve') ? 'approved' : 'rejected';
        $stmt = $db->prepare("UPDATE grades SET status=:status WHERE id=:id");
        $stmt->execute([':status' => $newStatus, ':id' => $gradeId]);
        setFlash('success', "Grade #$gradeId has been {$newStatus}.");
    }
    redirect(BASE_URL . '/admin/approve_results.php');
}

// Filters
$filterStatus = $_GET['status'] ?? 'pending';
$filterCourse = $_GET['course'] ?? '';

$sql = "
    SELECT g.id, g.score, g.grade, g.gpa_points, g.status, g.semester, g.academic_year, g.created_at,
           c.course_name, c.course_code, c.credit_hours,
           u.name AS student_name, u.email AS student_email,
           l.name AS lecturer_name
    FROM grades g
    JOIN courses c ON g.course_id = c.id
    JOIN users   u ON g.student_id = u.id
    JOIN users   l ON g.uploaded_by = l.id
    WHERE 1=1
";
$params = [];
if ($filterStatus) { $sql .= " AND g.status = :status"; $params[':status'] = $filterStatus; }
if ($filterCourse) { $sql .= " AND c.course_code = :course"; $params[':course'] = $filterCourse; }
$sql .= " ORDER BY g.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$grades = $stmt->fetchAll();

$courseList = $db->query("SELECT DISTINCT c.course_name, c.course_code FROM grades g JOIN courses c ON g.course_id=c.id")->fetchAll();

renderHeader('Approve Results', 'admin');
renderNav('admin', BASE_URL . '/admin/approve_results.php');
showFlash();
?>
<div class="page-title">Approve Results</div>
<div class="page-sub">Review and approve or reject grade submissions</div>

<!-- Filters -->
<div class="card mb-3">
  <div class="card-body p-3">
    <form class="row g-2 align-items-end" method="GET">
      <div class="col-auto">
        <label class="form-label mb-1">Status</label>
        <select name="status" class="form-select form-select-sm">
          <option value="">All</option>
          <option value="pending"  <?= $filterStatus==='pending'  ?'selected':''?>>Pending</option>
          <option value="approved" <?= $filterStatus==='approved' ?'selected':''?>>Approved</option>
          <option value="rejected" <?= $filterStatus==='rejected' ?'selected':''?>>Rejected</option>
        </select>
      </div>
      <div class="col-auto">
        <label class="form-label mb-1">Course</label>
        <select name="course" class="form-select form-select-sm">
          <option value="">All courses</option>
          <?php foreach ($courseList as $c): ?>
            <option value="<?= sanitize($c['course_code']) ?>" <?= $filterCourse===$c['course_code']?'selected':''?>>
              <?= sanitize($c['course_code']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <button class="btn btn-sm btn-rmu">Filter</button>
        <a href="?" class="btn btn-sm btn-outline-secondary ms-1">Clear</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    Results (<?= count($grades) ?> records)
    <?php if ($filterStatus === 'pending' && count($grades) > 0): ?>
      <form method="POST" action="" style="display:inline" id="bulk-form">
        <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
        <input type="hidden" name="bulk" value="1">
        <button type="button" class="btn btn-sm btn-success" onclick="bulkAction('approve')">
          <i class="bi bi-check2-all me-1"></i> Approve All
        </button>
      </form>
    <?php endif; ?>
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr><th>#</th><th>Student</th><th>Course</th><th>Score</th><th>Grade</th><th>GPA</th><th>Lecturer</th><th>Semester</th><th>Status</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if ($grades): foreach ($grades as $i => $g): ?>
        <tr>
          <td style="color:#9ca3af;font-size:11px"><?= $g['id'] ?></td>
          <td>
            <div style="font-weight:500;font-size:13px"><?= sanitize($g['student_name']) ?></div>
            <div style="font-size:11px;color:#6b7280"><?= sanitize($g['student_email']) ?></div>
          </td>
          <td>
            <div style="font-size:12px;font-weight:500"><?= sanitize($g['course_name']) ?></div>
            <code style="font-size:11px"><?= sanitize($g['course_code']) ?></code>
          </td>
          <td><?= $g['score'] ?></td>
          <td><?= gradeBadge($g['grade']) ?></td>
          <td><?= number_format($g['gpa_points'], 1) ?></td>
          <td style="font-size:12px"><?= sanitize($g['lecturer_name']) ?></td>
          <td style="font-size:12px"><?= sanitize($g['semester']) ?><br><span style="color:#9ca3af"><?= sanitize($g['academic_year']) ?></span></td>
          <td><?= statusBadge($g['status']) ?></td>
          <td>
            <?php if ($g['status'] === 'pending'): ?>
            <div class="d-flex gap-1">
              <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="grade_id" value="<?= $g['id'] ?>">
                <input type="hidden" name="action" value="approve">
                <button class="btn btn-sm btn-success" data-confirm="Approve this grade? It will become visible to the student.">
                  <i class="bi bi-check"></i>
                </button>
              </form>
              <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
                <input type="hidden" name="grade_id" value="<?= $g['id'] ?>">
                <input type="hidden" name="action" value="reject">
                <button class="btn btn-sm btn-danger" data-confirm="Reject this grade? The lecturer will need to re-submit.">
                  <i class="bi bi-x"></i>
                </button>
              </form>
            </div>
            <?php else: ?>
              <span class="text-muted" style="font-size:11px">—</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="10">
          <div class="empty-state">
            <i class="bi bi-check2-all"></i>
            <p>No results found for the selected filter.</p>
          </div>
        </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php renderFooter(); ?>
