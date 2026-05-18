<?php
require_once __DIR__ . '/../config/layout.php';
requireLogin('admin');
$user = currentUser();
$db   = getDB();
$totalStudents  = $db->query("SELECT COUNT(*) FROM users WHERE role='student'")->fetchColumn();
$totalLecturers = $db->query("SELECT COUNT(*) FROM users WHERE role='lecturer'")->fetchColumn();
$pending  = $db->query("SELECT COUNT(*) FROM grades WHERE status='pending'")->fetchColumn();
$approved = $db->query("SELECT COUNT(*) FROM grades WHERE status='approved'")->fetchColumn();
$rejected = $db->query("SELECT COUNT(*) FROM grades WHERE status='rejected'")->fetchColumn();
$totalGrades = $db->query("SELECT COUNT(*) FROM grades")->fetchColumn();
$recentStmt = $db->query("
    SELECT g.score,g.grade,g.status,g.created_at,c.course_name,c.course_code,
           u.name AS student_name,l.name AS lecturer_name
    FROM grades g JOIN courses c ON g.course_id=c.id JOIN users u ON g.student_id=u.id
    JOIN users l ON g.uploaded_by=l.id ORDER BY g.created_at DESC LIMIT 6
");
$recent = $recentStmt->fetchAll();
renderHeader('Admin Dashboard','admin');
renderNav('admin', BASE_URL.'/admin/dashboard.php');
showFlash();
?>
<div class="page-title">Admin Dashboard</div>
<div class="page-sub">System overview — <?=ACADEMIC_YEAR?></div>
<div class="row g-3 mb-4">
  <div class="col-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-primary bg-opacity-10"><i class="bi bi-people text-primary"></i></div><div class="stat-val"><?=number_format($totalStudents)?></div><div class="stat-label">Students</div></div></div>
  <div class="col-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-info bg-opacity-10"><i class="bi bi-chalkboard text-info"></i></div><div class="stat-val"><?=$totalLecturers?></div><div class="stat-label">Lecturers</div></div></div>
  <div class="col-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-warning bg-opacity-10"><i class="bi bi-hourglass text-warning"></i></div><div class="stat-val text-warning"><?=$pending?></div><div class="stat-label">Pending</div></div></div>
  <div class="col-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-success bg-opacity-10"><i class="bi bi-check2 text-success"></i></div><div class="stat-val text-success"><?=$approved?></div><div class="stat-label">Approved</div></div></div>
  <div class="col-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-danger bg-opacity-10"><i class="bi bi-x-circle text-danger"></i></div><div class="stat-val text-danger"><?=$rejected?></div><div class="stat-label">Rejected</div></div></div>
  <div class="col-6 col-md-2"><div class="stat-card"><div class="stat-icon bg-secondary bg-opacity-10"><i class="bi bi-table text-secondary"></i></div><div class="stat-val"><?=$totalGrades?></div><div class="stat-label">Total Grades</div></div></div>
</div>
<div class="row g-3">
  <div class="col-md-8">
    <div class="card">
      <div class="card-header">Recent Grade Activity <a href="<?=BASE_URL?>/admin/approve_results.php" class="btn btn-sm btn-rmu">Review Pending</a></div>
      <div class="table-responsive"><table class="table">
        <thead><tr><th>Student</th><th>Course</th><th>Score</th><th>Grade</th><th>Lecturer</th><th>Status</th></tr></thead>
        <tbody><?php if($recent):foreach($recent as $g):?>
          <tr><td><?=sanitize($g['student_name'])?></td><td><?=sanitize($g['course_code'])?></td><td><?=$g['score']?></td><td><?=gradeBadge($g['grade'])?></td><td><?=sanitize($g['lecturer_name'])?></td><td><?=statusBadge($g['status'])?></td></tr>
        <?php endforeach;else:?><tr><td colspan="6"><div class="empty-state"><i class="bi bi-inbox"></i><p>No activity yet.</p></div></td></tr><?php endif;?>
        </tbody>
      </table></div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card"><div class="card-header">Quick Actions</div><div class="card-body p-3"><div class="d-grid gap-2">
      <a href="<?=BASE_URL?>/admin/approve_results.php" class="btn btn-warning"><i class="bi bi-check2-circle me-2"></i>Approve Results (<?=$pending?> pending)</a>
      <a href="<?=BASE_URL?>/admin/manage_users.php" class="btn btn-outline-secondary"><i class="bi bi-people me-2"></i>Manage Users</a>
      <a href="<?=BASE_URL?>/auth/register.php" class="btn btn-outline-secondary"><i class="bi bi-person-plus me-2"></i>Register User</a>
      <a href="<?=BASE_URL?>/admin/reports.php" class="btn btn-outline-secondary"><i class="bi bi-bar-chart-line me-2"></i>View Reports</a>
    </div></div></div>
  </div>
</div>
<?php renderFooter(); ?>
