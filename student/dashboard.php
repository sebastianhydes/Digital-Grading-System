<?php
require_once __DIR__ . '/../config/layout.php';
requireLogin('student');
$user = currentUser();
$db   = getDB();

// Fetch approved results for this student
$stmt = $db->prepare("
    SELECT g.score, g.grade, g.gpa_points, g.semester, g.academic_year,
           c.course_name, c.course_code, c.credit_hours
    FROM grades g
    JOIN courses c ON g.course_id = c.id
    WHERE g.student_id = :sid AND g.status = 'approved'
    ORDER BY g.created_at DESC
    LIMIT 5
");
$stmt->execute([':sid' => $user['id']]);
$recentGrades = $stmt->fetchAll();

// Summary counts
$totalStmt = $db->prepare("SELECT COUNT(*) as total FROM grades WHERE student_id = :sid");
$totalStmt->execute([':sid' => $user['id']]);
$totalGrades = $totalStmt->fetch()['total'];

$pendingStmt = $db->prepare("SELECT COUNT(*) as cnt FROM grades WHERE student_id = :sid AND status = 'pending'");
$pendingStmt->execute([':sid' => $user['id']]);
$pendingCount = $pendingStmt->fetch()['cnt'];

$approvedStmt = $db->prepare("SELECT COUNT(*) as cnt FROM grades WHERE student_id = :sid AND status = 'approved'");
$approvedStmt->execute([':sid' => $user['id']]);
$approvedCount = $approvedStmt->fetch()['cnt'];

$currentGPA = calculateGPA($user['id'], CURRENT_SEMESTER, ACADEMIC_YEAR);

renderHeader('Dashboard', 'student');
renderNav('student', BASE_URL . '/student/dashboard.php');
showFlash();
?>
<div class="page-title">Welcome, <?= sanitize(explode(' ', $user['name'])[0]) ?> 👋</div>
<div class="page-sub"><?= ACADEMIC_YEAR ?> — <?= CURRENT_SEMESTER ?></div>

<!-- Stats -->
<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon bg-success bg-opacity-10">
        <i class="bi bi-graph-up text-success"></i>
      </div>
      <div class="stat-val text-success"><?= number_format($currentGPA, 2) ?></div>
      <div class="stat-label">Current GPA</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon bg-primary bg-opacity-10">
        <i class="bi bi-check2-circle text-primary"></i>
      </div>
      <div class="stat-val"><?= $approvedCount ?></div>
      <div class="stat-label">Results Ready</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon bg-warning bg-opacity-10">
        <i class="bi bi-hourglass-split text-warning"></i>
      </div>
      <div class="stat-val text-warning"><?= $pendingCount ?></div>
      <div class="stat-label">Pending Results</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon bg-info bg-opacity-10">
        <i class="bi bi-book text-info"></i>
      </div>
      <div class="stat-val"><?= $totalGrades ?></div>
      <div class="stat-label">Total Courses</div>
    </div>
  </div>
</div>

<!-- Recent Results -->
<div class="card">
  <div class="card-header">
    Recent Results
    <a href="<?= BASE_URL ?>/student/results.php" class="btn btn-sm btn-outline-secondary">View All</a>
  </div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Course</th><th>Code</th><th>Score</th><th>Grade</th><th>GPA Pts</th><th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($recentGrades): ?>
          <?php foreach ($recentGrades as $g): ?>
          <tr>
            <td><?= sanitize($g['course_name']) ?></td>
            <td><code><?= sanitize($g['course_code']) ?></code></td>
            <td><?= $g['score'] ?></td>
            <td><?= gradeBadge($g['grade']) ?></td>
            <td><?= number_format($g['gpa_points'], 1) ?></td>
            <td><?= statusBadge('approved') ?></td>
          </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr><td colspan="6">
            <div class="empty-state">
              <i class="bi bi-clipboard-x"></i>
              <p>No approved results available yet.<br>Check back after your lecturer uploads grades.</p>
            </div>
          </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php renderFooter(); ?>
