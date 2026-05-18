<?php
require_once __DIR__ . '/../config/layout.php';
requireLogin('admin');
$db = getDB();

$lecturerId = (int)($_GET['id'] ?? 0);
if (!$lecturerId) {
    redirect(BASE_URL . '/admin/manage_users.php');
}

// Get lecturer info
$stmt = $db->prepare("
    SELECT u.id, u.name, u.email, u.role, u.created_at,
           COUNT(DISTINCT g.course_id) AS total_courses,
           COUNT(DISTINCT g.id) AS total_grades_uploaded,
           SUM(CASE WHEN g.status='pending' THEN 1 ELSE 0 END) AS pending_count,
           SUM(CASE WHEN g.status='approved' THEN 1 ELSE 0 END) AS approved_count,
           SUM(CASE WHEN g.status='rejected' THEN 1 ELSE 0 END) AS rejected_count
    FROM users u
    LEFT JOIN grades g ON u.id = g.uploaded_by
    WHERE u.id = :id AND u.role = 'lecturer'
    GROUP BY u.id
");
$stmt->execute([':id' => $lecturerId]);
$lecturers = $stmt->fetchAll();

if (!$lecturers) {
    setFlash('error', 'Lecturer not found.');
    redirect(BASE_URL . '/admin/manage_users.php');
}
$lecturer = $lecturers[0];

// Get courses taught by lecturer
$stmt = $db->prepare("
    SELECT DISTINCT c.id, c.course_name, c.course_code, 
           COUNT(DISTINCT g.student_id) AS students_taught,
           ROUND(AVG(g.score), 2) AS avg_score
    FROM courses c
    INNER JOIN grades g ON c.id = g.course_id
    WHERE g.uploaded_by = :id
    GROUP BY c.id, c.course_name, c.course_code
    ORDER BY c.course_code ASC
");
$stmt->execute([':id' => $lecturerId]);
$coursesTaught = $stmt->fetchAll();

// Get recent grade uploads
$recentGrades = $db->prepare("
    SELECT g.id, g.student_id, u.name AS student_name, c.course_code, g.score, 
           g.grade, g.status, g.created_at
    FROM grades g
    INNER JOIN users u ON g.student_id = u.id
    INNER JOIN courses c ON g.course_id = c.id
    WHERE g.uploaded_by = :id
    ORDER BY g.created_at DESC
    LIMIT 10
");
$recentGrades->execute([':id' => $lecturerId]);
$recentGrades = $recentGrades->fetchAll();

renderHeader('Lecturer Profile', 'admin');
renderNav('admin', BASE_URL . '/admin/manage_users.php?role=lecturer');
?>

<div class="page-title">Lecturer Profile</div>
<div class="page-sub">Detailed information about <?= sanitize($lecturer['name']) ?></div>

<!-- Profile Overview -->
<div class="row">
    <div class="col-md-8">
        <div class="card mb-3">
            <div class="card-header">
                <h5 class="mb-0"><?= sanitize($lecturer['name']) ?></h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Email:</strong><br><?= sanitize($lecturer['email']) ?></p>
                        <p><strong>Role:</strong><br><span class="badge bg-warning"><?= ucfirst($lecturer['role']) ?></span></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Joined:</strong><br><?= date('d M Y', strtotime($lecturer['created_at'])) ?></p>
                        <p><strong>Member for:</strong><br><?= floor((time() - strtotime($lecturer['created_at'])) / (60 * 60 * 24)) ?> days</p>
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
                        <h3 style="color:#2563eb"><?= $lecturer['total_courses'] ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body p-3">
                        <h6 style="color:#6b7280">Grades Uploaded</h6>
                        <h3 style="color:#059669"><?= $lecturer['total_grades_uploaded'] ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body p-3">
                        <h6 style="color:#6b7280">Pending</h6>
                        <h3 style="color:#f59e0b"><?= $lecturer['pending_count'] ?></h3>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card text-center">
                    <div class="card-body p-3">
                        <h6 style="color:#6b7280">Approved</h6>
                        <h3 style="color:#10b981"><?= $lecturer['approved_count'] ?></h3>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sidebar Stats -->
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">Grade Status Summary</div>
            <div class="card-body">
                <div class="mb-3">
                    <p class="text-muted mb-1">Pending</p>
                    <div class="progress">
                        <div class="progress-bar bg-warning" style="width: <?= ($lecturer['total_grades_uploaded'] ? ($lecturer['pending_count'] / $lecturer['total_grades_uploaded']) * 100 : 0) ?>%"></div>
                    </div>
                    <small class="text-muted"><?= $lecturer['pending_count'] ?> / <?= $lecturer['total_grades_uploaded'] ?></small>
                </div>
                <div class="mb-3">
                    <p class="text-muted mb-1">Approved</p>
                    <div class="progress">
                        <div class="progress-bar bg-success" style="width: <?= ($lecturer['total_grades_uploaded'] ? ($lecturer['approved_count'] / $lecturer['total_grades_uploaded']) * 100 : 0) ?>%"></div>
                    </div>
                    <small class="text-muted"><?= $lecturer['approved_count'] ?> / <?= $lecturer['total_grades_uploaded'] ?></small>
                </div>
                <div>
                    <p class="text-muted mb-1">Rejected</p>
                    <div class="progress">
                        <div class="progress-bar bg-danger" style="width: <?= ($lecturer['total_grades_uploaded'] ? ($lecturer['rejected_count'] / $lecturer['total_grades_uploaded']) * 100 : 0) ?>%"></div>
                    </div>
                    <small class="text-muted"><?= $lecturer['rejected_count'] ?> / <?= $lecturer['total_grades_uploaded'] ?></small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Courses Taught -->
<?php if ($coursesTaught): ?>
<div class="card mb-3">
    <div class="card-header">Courses Taught (<?= count($coursesTaught) ?>)</div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Course Code</th><th>Course Name</th><th>Students</th><th>Avg Score</th></tr></thead>
            <tbody>
                <?php foreach ($coursesTaught as $course): ?>
                <tr>
                    <td style="font-weight:500"><?= sanitize($course['course_code']) ?></td>
                    <td><?= sanitize($course['course_name']) ?></td>
                    <td><span class="badge bg-primary"><?= $course['students_taught'] ?></span></td>
                    <td><?= $course['avg_score'] ? round($course['avg_score'], 1) : '—' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Recent Uploads -->
<?php if ($recentGrades): ?>
<div class="card">
    <div class="card-header">Recent Grade Uploads</div>
    <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Student</th><th>Course</th><th>Score</th><th>Grade</th><th>Status</th><th>Date</th></tr></thead>
            <tbody>
                <?php foreach ($recentGrades as $grade): 
                    $statusColor = match($grade['status']) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    };
                ?>
                <tr>
                    <td><?= sanitize($grade['student_name']) ?></td>
                    <td><?= sanitize($grade['course_code']) ?></td>
                    <td><?= $grade['score'] ?></td>
                    <td><strong><?= $grade['grade'] ?></strong></td>
                    <td><span class="badge bg-<?= $statusColor ?>"><?= ucfirst($grade['status']) ?></span></td>
                    <td style="font-size:12px;color:#6b7280"><?= date('d M Y', strtotime($grade['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="mt-4">
    <a href="<?= BASE_URL ?>/admin/manage_users.php?role=lecturer" class="btn btn-secondary">Back to Lecturers</a>
</div>

<?php renderFooter(); ?>
