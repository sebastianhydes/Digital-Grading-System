<?php
require_once __DIR__ . '/../config/layout.php';
requireLogin('admin');
$db = getDB();

$studentId = (int)($_GET['id'] ?? 0);
if (!$studentId) {
    redirect(BASE_URL . '/admin/manage_users.php');
}

// Get student info
$stmt = $db->prepare("
    SELECT u.id, u.name, u.email, u.role, u.created_at,
           COUNT(DISTINCT g.course_id) AS total_courses,
           COUNT(DISTINCT g.id) AS total_grades,
           SUM(CASE WHEN g.status='pending' THEN 1 ELSE 0 END) AS pending_count,
           SUM(CASE WHEN g.status='approved' THEN 1 ELSE 0 END) AS approved_count,
           SUM(CASE WHEN g.status='rejected' THEN 1 ELSE 0 END) AS rejected_count,
           ROUND(AVG(CASE WHEN g.status='approved' THEN g.gpa_points END), 2) AS overall_gpa
    FROM users u
    LEFT JOIN grades g ON u.id = g.student_id
    WHERE u.id = :id AND u.role = 'student'
    GROUP BY u.id
");
$stmt->execute([':id' => $studentId]);
$students = $stmt->fetchAll();

if (!$students) {
    setFlash('error', 'Student not found.');
    redirect(BASE_URL . '/admin/manage_users.php');
}
$student = $students[0];

// Get courses and grades by semester
$stmt = $db->prepare("
    SELECT g.semester, g.academic_year,
           c.course_code, c.course_name, g.score, g.grade, 
           g.gpa_points, g.status, g.created_at,
           u.name AS lecturer_name
    FROM grades g
    INNER JOIN courses c ON g.course_id = c.id
    INNER JOIN users u ON g.uploaded_by = u.id
    WHERE g.student_id = :id
    ORDER BY g.academic_year DESC, g.semester DESC, c.course_code ASC
");
$stmt->execute([':id' => $studentId]);
$allGrades = $stmt->fetchAll();

// Group by semester
$gradesBySemester = [];
foreach ($allGrades as $grade) {
    $key = $grade['academic_year'] . ' - ' . $grade['semester'];
    if (!isset($gradesBySemester[$key])) {
        $gradesBySemester[$key] = [];
    }
    $gradesBySemester[$key][] = $grade;
}

// Calculate semester GPA
$semesterStats = [];
foreach ($gradesBySemester as $semester => $grades) {
    $approvedGrades = array_filter($grades, fn($g) => $g['status'] === 'approved');
    if ($approvedGrades) {
        $semesterGPA = array_sum(array_column($approvedGrades, 'gpa_points')) / count($approvedGrades);
        $semesterStats[$semester] = [
            'gpa' => round($semesterGPA, 2),
            'count' => count($approvedGrades),
            'pending' => count($grades) - count($approvedGrades)
        ];
    }
}

renderHeader('Student Profile', 'admin');
renderNav('admin', BASE_URL . '/admin/manage_users.php?role=student');
?>

<div class="page-title">Student Profile</div>
<div class="page-sub">Detailed information and grades for <?= sanitize($student['name']) ?></div>

<!-- Profile Overview -->
<div class="row">
    <div class="col-md-8">
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><?= sanitize($student['name']) ?></h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Email:</strong><br><?= sanitize($student['email']) ?></p>
                        <p><strong>Role:</strong><br><span class="badge bg-primary"><?= ucfirst($student['role']) ?></span></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Enrolled:</strong><br><?= date('d M Y', strtotime($student['created_at'])) ?></p>
                        <p><strong>Member for:</strong><br><?= floor((time() - strtotime($student['created_at'])) / (60 * 60 * 24)) ?> days</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics -->
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body p-3">
                        <h6 style="color:#6b7280">Total Courses</h6>
                        <h3 style="color:#2563eb"><?= $student['total_courses'] ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body p-3">
                        <h6 style="color:#6b7280">Total Grades</h6>
                        <h3 style="color:#059669"><?= $student['total_grades'] ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body p-3">
                        <h6 style="color:#6b7280">Approved</h6>
                        <h3 style="color:#10b981"><?= $student['approved_count'] ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body p-3">
                        <h6 style="color:#6b7280">Pending</h6>
                        <h3 style="color:#f59e0b"><?= $student['pending_count'] ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar Stats -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">Academic Summary</div>
            <div class="card-body">
                <div class="mb-3">
                    <p class="text-muted mb-1">Overall GPA</p>
                    <h3 style="color:#059669"><?= $student['overall_gpa'] ? $student['overall_gpa'] : '—' ?></h3>
                </div>
                <hr>
                <p class="text-muted mb-2"><strong>Grade Status</strong></p>
                <div class="mb-2">
                    <small class="text-muted">Approved: <?= $student['approved_count'] ?></small>
                    <div class="progress" style="height: 6px;">
                        <div class="progress-bar bg-success" style="width: <?= ($student['total_grades'] ? ($student['approved_count'] / $student['total_grades']) * 100 : 0) ?>%"></div>
                    </div>
                </div>
                <div class="mb-2">
                    <small class="text-muted">Pending: <?= $student['pending_count'] ?></small>
                    <div class="progress" style="height: 6px;">
                        <div class="progress-bar bg-warning" style="width: <?= ($student['total_grades'] ? ($student['pending_count'] / $student['total_grades']) * 100 : 0) ?>%"></div>
                    </div>
                </div>
                <div>
                    <small class="text-muted">Rejected: <?= $student['rejected_count'] ?></small>
                    <div class="progress" style="height: 6px;">
                        <div class="progress-bar bg-danger" style="width: <?= ($student['total_grades'] ? ($student['rejected_count'] / $student['total_grades']) * 100 : 0) ?>%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Grades by Semester -->
<?php foreach ($gradesBySemester as $semester => $grades): 
    $stats = $semesterStats[$semester] ?? null;
?>
<div class="card mb-3">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><?= $semester ?></span>
        <?php if ($stats): ?>
        <span style="font-size:14px">
            <strong>GPA: <span style="color:#059669"><?= $stats['gpa'] ?></span></strong> 
            | Approved: <span style="color:#10b981"><?= $stats['count'] ?></span>
            <?php if ($stats['pending'] > 0): ?>
                | Pending: <span style="color:#f59e0b"><?= $stats['pending'] ?></span>
            <?php endif; ?>
        </span>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Course Code</th><th>Course Name</th><th>Lecturer</th><th>Score</th><th>Grade</th><th>GPA Points</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($grades as $grade):
                    $statusColor = match($grade['status']) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    };
                ?>
                <tr>
                    <td style="font-weight:500"><?= sanitize($grade['course_code']) ?></td>
                    <td><?= sanitize($grade['course_name']) ?></td>
                    <td><?= sanitize($grade['lecturer_name']) ?></td>
                    <td><?= $grade['score'] ?></td>
                    <td><strong><?= $grade['grade'] ?></strong></td>
                    <td><?= $grade['gpa_points'] ?></td>
                    <td><span class="badge bg-<?= $statusColor ?>"><?= ucfirst($grade['status']) ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endforeach; ?>

<?php if (!$allGrades): ?>
<div class="alert alert-info">No grades recorded yet for this student.</div>
<?php endif; ?>

<div class="mt-4">
    <a href="<?= BASE_URL ?>/admin/manage_users.php?role=student" class="btn btn-secondary">Back to Students</a>
</div>

<?php renderFooter(); ?>
