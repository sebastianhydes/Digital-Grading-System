<?php
require_once __DIR__ . '/../config/layout.php';
requireLogin('lecturer');
$user = currentUser();
$db   = getDB();

$totalStmt = $db->prepare("SELECT COUNT(*) as cnt FROM grades WHERE uploaded_by = :uid");
$totalStmt->execute([':uid' => $user['id']]);
$total = $totalStmt->fetch()['cnt'];

$pendingStmt = $db->prepare("SELECT COUNT(*) as cnt FROM grades WHERE uploaded_by = :uid AND status = 'pending'");
$pendingStmt->execute([':uid' => $user['id']]);
$pending = $pendingStmt->fetch()['cnt'];

$approvedStmt = $db->prepare("SELECT COUNT(*) as cnt FROM grades WHERE uploaded_by = :uid AND status = 'approved'");
$approvedStmt->execute([':uid' => $user['id']]);
$approved = $approvedStmt->fetch()['cnt'];

// Recent uploads
$recentStmt = $db->prepare("
    SELECT g.score, g.grade, g.status, g.created_at, g.semester, g.academic_year,
           c.course_name, c.course_code,
           u.name AS student_name
    FROM grades g
    JOIN courses c ON g.course_id = c.id
    JOIN users   u ON g.student_id = u.id
    WHERE g.uploaded_by = :uid
    ORDER BY g.created_at DESC
    LIMIT 8
");
$recentStmt->execute([':uid' => $user['id']]);
$recent = $recentStmt->fetchAll();

// My courses
$coursesStmt = $db->prepare("
    SELECT c.course_name, c.course_code,
           COUNT(g.id) as uploaded,
           SUM(g.status='pending') as pending,
           SUM(g.status='approved') as approved
    FROM grades g
    JOIN courses c ON g.course_id = c.id
    WHERE g.uploaded_by = :uid
    GROUP BY c.id
");
$coursesStmt->execute([':uid' => $user['id']]);
$courses = $coursesStmt->fetchAll();

renderHeader('Lecturer Dashboard', 'lecturer');
renderNav('lecturer', BASE_URL . '/lecturer/dashboard.php');
showFlash();
?>
<div class="page-title">Lecturer Dashboard</div>
<div class="page-sub"><?= sanitize($user['name']) ?> &mdash; <?= ACADEMIC_YEAR ?></div>

<div class="row g-3 mb-4">
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon bg-primary bg-opacity-10"><i class="bi bi-upload text-primary"></i></div>
      <div class="stat-val"><?= $total ?></div>
      <div class="stat-label">Total Uploaded</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon bg-warning bg-opacity-10"><i class="bi bi-hourglass text-warning"></i></div>
      <div class="stat-val text-warning"><?= $pending ?></div>
      <div class="stat-label">Pending Approval</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon bg-success bg-opacity-10"><i class="bi bi-check-circle text-success"></i></div>
      <div class="stat-val text-success"><?= $approved ?></div>
      <div class="stat-label">Approved</div>
    </div>
  </div>
  <div class="col-6 col-md-3">
    <div class="stat-card">
      <div class="stat-icon bg-info bg-opacity-10"><i class="bi bi-book text-info"></i></div>
      <div class="stat-val"><?= count($courses) ?></div>
      <div class="stat-label">Courses</div>
    </div>
  </div>
</div>

<div class="row g-3">
  <div class="col-md-8">
    <div class="card">
      <div class="card-header">
        Recent Uploads
        <a href="<?= BASE_URL ?>/lecturer/upload_grade.php" class="btn btn-sm btn-rmu">
          <i class="bi bi-plus-lg me-1"></i> Upload Grade
        </a>
      </div>
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Student</th><th>Course</th><th>Score</th><th>Grade</th><th>Status</th><th>Date</th></tr></thead>
          <tbody>
            <?php if ($recent): foreach ($recent as $g): ?>
            <tr>
              <td><?= sanitize($g['student_name']) ?></td>
              <td><?= sanitize($g['course_code']) ?></td>
              <td><?= $g['score'] ?></td>
              <td><?= gradeBadge($g['grade']) ?></td>
              <td><?= statusBadge($g['status']) ?></td>
              <td style="font-size:11px;color:#6b7280"><?= date('d M Y', strtotime($g['created_at'])) ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="6"><div class="empty-state"><i class="bi bi-upload"></i><p>No grades uploaded yet.</p></div></td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card">
      <div class="card-header">My Courses</div>
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Course</th><th>Uploaded</th><th>Pending</th></tr></thead>
          <tbody>
            <?php if ($courses): foreach ($courses as $c): ?>
            <tr>
              <td><div style="font-weight:500;font-size:12px"><?= sanitize($c['course_name']) ?></div><code style="font-size:10px"><?= sanitize($c['course_code']) ?></code></td>
              <td><?= $c['uploaded'] ?></td>
              <td><?= $c['pending'] > 0 ? '<span class="badge bg-warning">' . $c['pending'] . '</span>' : '<span class="badge bg-success">0</span>' ?></td>
            </tr>
            <?php endforeach; else: ?>
            <tr><td colspan="3" class="text-center text-muted" style="font-size:12px;padding:1rem">No courses yet</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php renderFooter(); ?>
