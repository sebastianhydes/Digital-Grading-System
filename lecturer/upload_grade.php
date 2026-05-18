<?php
require_once __DIR__ . '/../config/layout.php';
requireLogin('lecturer');
$user = currentUser();
$db   = getDB();

$error = '';
$success = '';

// Fetch courses for dropdown
$coursesStmt = $db->query("SELECT id, course_name, course_code, credit_hours FROM courses ORDER BY course_name ASC");
$courses = $coursesStmt->fetchAll();

// Fetch students for dropdown
$studentsStmt = $db->query("SELECT id, name, email FROM users WHERE role = 'student' ORDER BY name ASC");
$students = $studentsStmt->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $studentId   = (int)($_POST['student_id'] ?? 0);
    $courseId    = (int)($_POST['course_id']  ?? 0);
    $score       = trim($_POST['score']       ?? '');
    $semester    = trim($_POST['semester']    ?? '');
    $academicYr  = trim($_POST['academic_year'] ?? ACADEMIC_YEAR);

    if (!$studentId || !$courseId || $score === '' || !$semester) {
        $error = 'All fields are required.';
    } elseif (!validateScore($score)) {
        $error = 'Score must be a number between 0 and 100.';
    } else {
        $score = (float)$score;
        $grade = scoreToGrade($score);
        $pts   = gradeToPoints($grade);

        // Check for duplicate
        $dupCheck = $db->prepare("
            SELECT id FROM grades
            WHERE student_id=:sid AND course_id=:cid AND semester=:sem AND academic_year=:yr
        ");
        $dupCheck->execute([':sid'=>$studentId,':cid'=>$courseId,':sem'=>$semester,':yr'=>$academicYr]);

        if ($dupCheck->fetch()) {
            $error = 'A grade for this student in this course/semester already exists. Use Edit Grades to update it.';
        } else {
            $insertStmt = $db->prepare("
                INSERT INTO grades (student_id, course_id, score, grade, gpa_points, status, semester, academic_year, uploaded_by)
                VALUES (:sid, :cid, :score, :grade, :pts, 'pending', :sem, :yr, :uid)
            ");
            $insertStmt->execute([
                ':sid'   => $studentId,
                ':cid'   => $courseId,
                ':score' => $score,
                ':grade' => $grade,
                ':pts'   => $pts,
                ':sem'   => $semester,
                ':yr'    => $academicYr,
                ':uid'   => $user['id'],
            ]);
            setFlash('success', "Grade uploaded: {$grade} ({$score}) — saved as Pending for admin approval.");
            redirect(BASE_URL . '/lecturer/upload_grade.php');
        }
    }
}

renderHeader('Upload Grade', 'lecturer');
renderNav('lecturer', BASE_URL . '/lecturer/upload_grade.php');
showFlash();
?>
<div class="page-title">Upload Student Grade</div>
<div class="page-sub">Grades are saved as Pending until approved by the admin</div>

<div class="row g-3">
  <div class="col-md-6">
    <div class="card">
      <div class="card-header">Grade Entry Form</div>
      <div class="card-body p-3">
        <?php if ($error): echo '<div class="alert alert-danger auto-dismiss">' . sanitize($error) . '</div>'; endif; ?>
        <form method="POST" action="" novalidate>
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <div class="mb-3">
            <label class="form-label">Student</label>
            <select name="student_id" class="form-select" required>
              <option value="">— Select student —</option>
              <?php foreach ($students as $s): ?>
                <option value="<?= $s['id'] ?>" <?= (($_POST['student_id'] ?? '') == $s['id']) ? 'selected' : '' ?>>
                  <?= sanitize($s['name']) ?> (<?= sanitize($s['email']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Course</label>
            <select name="course_id" class="form-select" required>
              <option value="">— Select course —</option>
              <?php foreach ($courses as $c): ?>
                <option value="<?= $c['id'] ?>" <?= (($_POST['course_id'] ?? '') == $c['id']) ? 'selected' : '' ?>>
                  <?= sanitize($c['course_name']) ?> (<?= sanitize($c['course_code']) ?>) — <?= $c['credit_hours'] ?> cr.
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="mb-3">
            <label class="form-label">Score (0 – 100)</label>
            <input type="number" id="score" name="score" class="form-control"
                   min="0" max="100" step="0.5" placeholder="e.g. 78"
                   value="<?= sanitize($_POST['score'] ?? '') ?>" required>
            <!-- Live grade preview (JS-powered) -->
            <div id="grade-preview-box" class="grade-preview-box" style="display:none">
              <span id="preview-grade" class="gp-grade">—</span>
              <div>
                <div id="preview-pts" class="gp-pts">—</div>
                <div class="gp-pts">Auto-calculated</div>
              </div>
            </div>
          </div>
          <div class="row g-2 mb-4">
            <div class="col">
              <label class="form-label">Semester</label>
              <select name="semester" class="form-select" required>
                <option value="">— Select —</option>
                <option value="Semester 1" <?= (($_POST['semester'] ?? '') === 'Semester 1') ? 'selected' : '' ?>>Semester 1</option>
                <option value="Semester 2" <?= (($_POST['semester'] ?? '') === 'Semester 2') ? 'selected' : '' ?>>Semester 2</option>
              </select>
            </div>
            <div class="col">
              <label class="form-label">Academic Year</label>
              <input type="text" name="academic_year" class="form-control"
                     value="<?= sanitize($_POST['academic_year'] ?? ACADEMIC_YEAR) ?>"
                     placeholder="e.g. 2024/2025" required>
            </div>
          </div>
          <button type="submit" class="btn btn-rmu">
            <i class="bi bi-upload me-1"></i> Submit Grade
          </button>
          <a href="<?= BASE_URL ?>/lecturer/view_grades.php" class="btn btn-outline-secondary ms-2">View All Grades</a>
        </form>
      </div>
    </div>
  </div>

  <!-- Grading scale reference -->
  <div class="col-md-4">
    <div class="card">
      <div class="card-header">Grading Scale Reference</div>
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>Score</th><th>Grade</th><th>GPA Points</th></tr></thead>
          <tbody>
            <tr><td>80 – 100</td><td><?= gradeBadge('A') ?></td><td>4.0</td></tr>
            <tr><td>70 – 79</td><td><?= gradeBadge('B') ?></td><td>3.0</td></tr>
            <tr><td>60 – 69</td><td><?= gradeBadge('C') ?></td><td>2.0</td></tr>
            <tr><td>50 – 59</td><td><?= gradeBadge('D') ?></td><td>1.0</td></tr>
            <tr><td>0 – 49</td><td><?= gradeBadge('F') ?></td><td>0.0</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
<?php renderFooter(); ?>
