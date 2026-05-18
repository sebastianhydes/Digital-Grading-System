<?php
require_once __DIR__ . '/../config/layout.php';
requireLogin('lecturer');
$user = currentUser();
$db   = getDB();

$filterStatus = $_GET['status'] ?? '';
$filterCourse = $_GET['course'] ?? '';

$sql = "
    SELECT g.id, g.score, g.grade, g.gpa_points, g.status, g.semester, g.academic_year, g.created_at,
           c.course_name, c.course_code,
           u.name AS student_name
    FROM grades g
    JOIN courses c ON g.course_id = c.id
    JOIN users   u ON g.student_id = u.id
    WHERE g.uploaded_by = :uid
";
$params = [':uid' => $user['id']];
if ($filterStatus) { $sql .= " AND g.status = :status";      $params[':status'] = $filterStatus; }
if ($filterCourse) { $sql .= " AND c.course_code = :course"; $params[':course'] = $filterCourse; }
$sql .= " ORDER BY g.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$grades = $stmt->fetchAll();

$courses = $db->prepare("SELECT DISTINCT c.course_name, c.course_code FROM grades g JOIN courses c ON g.course_id=c.id WHERE g.uploaded_by=:uid");
$courses->execute([':uid' => $user['id']]);
$courseList = $courses->fetchAll();

renderHeader('View Grades', 'lecturer');
renderNav('lecturer', BASE_URL . '/lecturer/view_grades.php');
showFlash();
?>
<div class="page-title">My Uploaded Grades</div>
<div class="page-sub">All grades you have submitted</div>

<!-- Filters -->
<div class="card mb-3">
  <div class="card-body p-3">
    <form class="row g-2 align-items-end" method="GET">
      <div class="col-auto">
        <label class="form-label mb-1">Status</label>
        <select name="status" class="form-select form-select-sm">
          <option value="">All statuses</option>
          <option value="pending"  <?= $filterStatus==='pending'  ?'selected':'' ?>>Pending</option>
          <option value="approved" <?= $filterStatus==='approved' ?'selected':'' ?>>Approved</option>
          <option value="rejected" <?= $filterStatus==='rejected' ?'selected':'' ?>>Rejected</option>
        </select>
      </div>
      <div class="col-auto">
        <label class="form-label mb-1">Course</label>
        <select name="course" class="form-select form-select-sm">
          <option value="">All courses</option>
          <?php foreach ($courseList as $c): ?>
            <option value="<?= sanitize($c['course_code']) ?>" <?= $filterCourse===$c['course_code']?'selected':'' ?>>
              <?= sanitize($c['course_code']) ?> — <?= sanitize($c['course_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-auto">
        <button class="btn btn-sm btn-rmu">Filter</button>
        <a href="?" class="btn btn-sm btn-outline-secondary ms-1">Clear</a>
      </div>
      <div class="col text-end">
        <a href="<?= BASE_URL ?>/lecturer/upload_grade.php" class="btn btn-sm btn-rmu">
          <i class="bi bi-plus-lg me-1"></i> Upload Grade
        </a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    Grades (<?= count($grades) ?> records)
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr><th>Student</th><th>Course</th><th>Score</th><th>Grade</th><th>GPA Pts</th><th>Status</th><th>Semester</th><th>Date</th><th>Actions</th></tr>
      </thead>
      <tbody>
        <?php if ($grades): foreach ($grades as $g): ?>
        <tr>
          <td><?= sanitize($g['student_name']) ?></td>
          <td><code><?= sanitize($g['course_code']) ?></code></td>
          <td><?= $g['score'] ?></td>
          <td><?= gradeBadge($g['grade']) ?></td>
          <td><?= number_format($g['gpa_points'], 1) ?></td>
          <td><?= statusBadge($g['status']) ?></td>
          <td><?= sanitize($g['semester']) ?></td>
          <td style="font-size:11px;color:#6b7280"><?= date('d M Y', strtotime($g['created_at'])) ?></td>
          <td>
            <?php if ($g['status'] !== 'approved'): ?>
              <a href="<?= BASE_URL ?>/lecturer/edit_grade.php?id=<?= $g['id'] ?>" class="btn btn-sm btn-outline-warning">
                <i class="bi bi-pencil"></i>
              </a>
            <?php else: ?>
              <span class="text-muted" style="font-size:11px">Locked</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="9">
          <div class="empty-state">
            <i class="bi bi-inbox"></i>
            <p>No grades found. <a href="<?= BASE_URL ?>/lecturer/upload_grade.php">Upload one now.</a></p>
          </div>
        </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php renderFooter(); ?>
