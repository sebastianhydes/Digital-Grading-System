<?php
require_once __DIR__ . '/../config/layout.php';
requireLogin('student');
$user = currentUser();
$db   = getDB();

// Filter by semester/year
$filterSem = $_GET['semester'] ?? '';
$filterYear = $_GET['year'] ?? '';

$sql = "SELECT g.score, g.grade, g.gpa_points, g.semester, g.academic_year,
               c.course_name, c.course_code, c.credit_hours
        FROM grades g
        JOIN courses c ON g.course_id = c.id
        WHERE g.student_id = :sid AND g.status = 'approved'";
$params = [':sid' => $user['id']];
if ($filterSem)  { $sql .= " AND g.semester = :sem";       $params[':sem'] = $filterSem; }
if ($filterYear) { $sql .= " AND g.academic_year = :yr";   $params[':yr']  = $filterYear; }
$sql .= " ORDER BY g.academic_year DESC, g.semester ASC, c.course_name ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$grades = $stmt->fetchAll();

// Compute GPA
$totalPoints  = 0.0;
$totalCredits = 0;
foreach ($grades as $g) {
    $totalPoints  += $g['gpa_points'] * $g['credit_hours'];
    $totalCredits += $g['credit_hours'];
}
$gpa = $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0.0;
$ringDash = round(($gpa / 4.0) * 189, 1); // circumference = 2π×30 ≈ 188.5

renderHeader('My Results', 'student');
renderNav('student', BASE_URL . '/student/results.php');
?>
<div class="page-title">My Results</div>
<div class="page-sub">Showing approved results only</div>

<!-- GPA Summary + Filters -->
<div class="row g-3 mb-4 align-items-center">
  <div class="col-auto">
    <div class="gpa-ring-wrap">
      <svg width="90" height="90" viewBox="0 0 90 90">
        <circle cx="45" cy="45" r="30" fill="none" stroke="#e8ecf0" stroke-width="8"/>
        <circle cx="45" cy="45" r="30" fill="none" stroke="#198754" stroke-width="8"
                stroke-dasharray="<?= $ringDash ?> 189"
                stroke-linecap="round"/>
      </svg>
      <div class="gpa-ring-center">
        <span class="gpa-val text-success"><?= number_format($gpa, 2) ?></span>
        <span class="gpa-lbl">GPA</span>
      </div>
    </div>
  </div>
  <div class="col">
    <div style="font-size:15px;font-weight:600"><?= sanitize($user['name']) ?></div>
    <div class="text-muted" style="font-size:12px">
      <?= $totalCredits ?> credit hours &nbsp;|&nbsp; <?= count($grades) ?> courses
    </div>
  </div>
  <div class="col-auto">
    <form class="row g-2" method="GET">
      <div class="col-auto">
        <select name="semester" class="form-select form-select-sm">
          <option value="">All semesters</option>
          <option value="Semester 1" <?= $filterSem==='Semester 1'?'selected':'' ?>>Semester 1</option>
          <option value="Semester 2" <?= $filterSem==='Semester 2'?'selected':'' ?>>Semester 2</option>
        </select>
      </div>
      <div class="col-auto">
        <input type="text" name="year" class="form-control form-control-sm" placeholder="e.g. 2024/2025"
               value="<?= sanitize($filterYear) ?>">
      </div>
      <div class="col-auto">
        <button class="btn btn-sm btn-rmu">Filter</button>
        <a href="?" class="btn btn-sm btn-outline-secondary ms-1">Clear</a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">Result Sheet <a href="print_result.php?semester=<?= urlencode($filterSem ?: CURRENT_SEMESTER) ?>&academic_year=<?= urlencode($filterYear ?: ACADEMIC_YEAR) ?>" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="bi bi-printer me-1"></i>Print Slip</a></div>
  <div class="table-responsive">
    <table class="table">
      <thead>
        <tr>
          <th>Course</th><th>Code</th><th>Credits</th><th>Score</th>
          <th>Grade</th><th>GPA Pts</th><th>Quality Pts</th><th>Year</th><th>Semester</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($grades): ?>
          <?php foreach ($grades as $g): ?>
          <tr>
            <td><?= sanitize($g['course_name']) ?></td>
            <td><code><?= sanitize($g['course_code']) ?></code></td>
            <td><?= $g['credit_hours'] ?></td>
            <td><?= $g['score'] ?></td>
            <td><?= gradeBadge($g['grade']) ?></td>
            <td><?= number_format($g['gpa_points'], 1) ?></td>
            <td><?= number_format($g['gpa_points'] * $g['credit_hours'], 1) ?></td>
            <td><?= sanitize($g['academic_year']) ?></td>
            <td><?= sanitize($g['semester']) ?></td>
          </tr>
          <?php endforeach; ?>
          <tr style="background:#f8fafc;font-weight:600;">
            <td colspan="2">Totals / GPA</td>
            <td><?= $totalCredits ?></td>
            <td>—</td><td>—</td><td>—</td>
            <td><?= number_format($totalPoints, 1) ?></td>
            <td colspan="2" class="text-success">GPA: <?= number_format($gpa, 2) ?></td>
          </tr>
        <?php else: ?>
          <tr><td colspan="9">
            <div class="empty-state">
              <i class="bi bi-clipboard-x"></i>
              <p>No approved results found for the selected filter.</p>
            </div>
          </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php renderFooter(); ?>
<?php /* print link already in results page card-header — appended via view_grades */ ?>
