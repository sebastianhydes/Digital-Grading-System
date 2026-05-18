<?php
require_once __DIR__ . '/../config/layout.php';
requireLogin('student');
$user = currentUser();
$db   = getDB();

// All approved grades grouped by year/semester
$stmt = $db->prepare("
    SELECT g.score, g.grade, g.gpa_points, g.semester, g.academic_year,
           c.course_name, c.course_code, c.credit_hours
    FROM grades g
    JOIN courses c ON g.course_id = c.id
    WHERE g.student_id = :sid AND g.status = 'approved'
    ORDER BY g.academic_year ASC, g.semester ASC, c.course_name ASC
");
$stmt->execute([':sid' => $user['id']]);
$allGrades = $stmt->fetchAll();

// Group by academic_year + semester
$grouped = [];
$cumPoints  = 0.0;
$cumCredits = 0;
foreach ($allGrades as $g) {
    $key = $g['academic_year'] . '|||' . $g['semester'];
    $grouped[$key][] = $g;
    $cumPoints  += $g['gpa_points'] * $g['credit_hours'];
    $cumCredits += $g['credit_hours'];
}
$cumGPA = $cumCredits > 0 ? round($cumPoints / $cumCredits, 2) : 0.0;

// Student profile (join users table for extra info if stored)
$profileStmt = $db->prepare("SELECT name, email FROM users WHERE id = :id");
$profileStmt->execute([':id' => $user['id']]);
$profile = $profileStmt->fetch();

renderHeader('Transcript', 'student');
renderNav('student', BASE_URL . '/student/transcript.php');
?>
<div class="page-title">Academic Transcript</div>
<div class="page-sub">Unofficial — for official copy contact the Academic Registrar</div>

<!-- Header meta -->
<div class="row g-3 mb-3 align-items-start">
  <div class="col-md-8">
    <div class="transcript-meta">
      <div style="font-weight:600;font-size:15px;margin-bottom:.5rem">Regional Maritime University</div>
      <div style="font-size:12px;color:#6b7280;margin-bottom:.75rem">P.O. Box GP 1115, Accra, Ghana &nbsp;|&nbsp; www.rmu.edu.gh</div>
      <dl>
        <div><dt>Student Name</dt><dd><?= sanitize($profile['name'] ?? $user['name']) ?></dd></div>
        <div><dt>Email</dt><dd><?= sanitize($profile['email'] ?? '') ?></dd></div>
        <div><dt>Cumulative GPA</dt><dd class="text-success fw-bold"><?= number_format($cumGPA, 2) ?></dd></div>
        <div><dt>Total Credits</dt><dd><?= $cumCredits ?></dd></div>
        <div><dt>Printed</dt><dd><?= date('d M Y') ?></dd></div>
        <div><dt>Status</dt><dd><span class="badge bg-warning">Unofficial</span></dd></div>
      </dl>
    </div>
  </div>
  <div class="col-md-4 text-md-end">
    <button class="btn btn-outline-secondary btn-sm" onclick="window.print()">
      <i class="bi bi-printer me-1"></i> Print
    </button>
  </div>
</div>

<!-- Semester blocks -->
<?php if ($grouped): ?>
  <?php foreach ($grouped as $key => $rows): ?>
    <?php
      [$yr, $sem] = explode('|||', $key);
      $semPoints  = 0.0;
      $semCredits = 0;
      foreach ($rows as $r) { $semPoints += $r['gpa_points'] * $r['credit_hours']; $semCredits += $r['credit_hours']; }
      $semGPA = $semCredits > 0 ? round($semPoints / $semCredits, 2) : 0.0;
    ?>
    <div class="card mb-3">
      <div class="card-header">
        <span><?= sanitize($yr) ?> &mdash; <?= sanitize($sem) ?></span>
        <span class="text-success fw-bold">GPA: <?= number_format($semGPA, 2) ?></span>
      </div>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr><th>Course</th><th>Code</th><th>Credits</th><th>Score</th><th>Grade</th><th>GPA Pts</th><th>Quality Pts</th></tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $g): ?>
            <tr>
              <td><?= sanitize($g['course_name']) ?></td>
              <td><code><?= sanitize($g['course_code']) ?></code></td>
              <td><?= $g['credit_hours'] ?></td>
              <td><?= $g['score'] ?></td>
              <td><?= gradeBadge($g['grade']) ?></td>
              <td><?= number_format($g['gpa_points'], 1) ?></td>
              <td><?= number_format($g['gpa_points'] * $g['credit_hours'], 1) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr style="background:#f8fafc;font-weight:600;">
              <td colspan="2">Semester totals</td>
              <td><?= $semCredits ?></td><td>—</td><td>—</td><td>—</td>
              <td><?= number_format($semPoints, 1) ?></td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  <?php endforeach; ?>

  <!-- Cumulative row -->
  <div class="card border-success">
    <div class="card-header text-success fw-bold">
      Cumulative Academic Record
      <span>GPA: <?= number_format($cumGPA, 2) ?> / 4.00</span>
    </div>
    <div class="card-body p-3">
      <div class="row text-center g-3">
        <div class="col"><div style="font-size:24px;font-weight:700" class="text-success"><?= number_format($cumGPA, 2) ?></div><div class="text-muted" style="font-size:11px">CGPA</div></div>
        <div class="col"><div style="font-size:24px;font-weight:700"><?= $cumCredits ?></div><div class="text-muted" style="font-size:11px">Credits Earned</div></div>
        <div class="col"><div style="font-size:24px;font-weight:700"><?= count($allGrades) ?></div><div class="text-muted" style="font-size:11px">Courses</div></div>
        <div class="col"><div style="font-size:24px;font-weight:700"><?= number_format($cumPoints, 1) ?></div><div class="text-muted" style="font-size:11px">Quality Points</div></div>
      </div>
    </div>
  </div>

<?php else: ?>
  <div class="card"><div class="card-body">
    <div class="empty-state">
      <i class="bi bi-file-earmark-x"></i>
      <p>No approved grades on record yet.</p>
    </div>
  </div></div>
<?php endif; ?>
<?php renderFooter(); ?>
