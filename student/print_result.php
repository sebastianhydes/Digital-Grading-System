<?php
/**
 * Print-friendly result slip for a student — no sidebar layout.
 * Access: student only, their own results.
 */
require_once __DIR__ . '/../config/functions.php';
requireLogin('student');
$user = currentUser();
$db   = getDB();

$semester    = $_GET['semester']      ?? CURRENT_SEMESTER;
$academicYr  = $_GET['academic_year'] ?? ACADEMIC_YEAR;

$stmt = $db->prepare("
    SELECT g.score, g.grade, g.gpa_points, g.semester, g.academic_year,
           c.course_name, c.course_code, c.credit_hours
    FROM grades g
    JOIN courses c ON g.course_id = c.id
    WHERE g.student_id = :sid AND g.status = 'approved'
      AND g.semester = :sem AND g.academic_year = :yr
    ORDER BY c.course_name ASC
");
$stmt->execute([':sid' => $user['id'], ':sem' => $semester, ':yr' => $academicYr]);
$grades = $stmt->fetchAll();

$totalPoints  = 0.0;
$totalCredits = 0;
foreach ($grades as $g) {
    $totalPoints  += $g['gpa_points'] * $g['credit_hours'];
    $totalCredits += $g['credit_hours'];
}
$gpa = $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0.0;

$profileStmt = $db->prepare("SELECT name, email FROM users WHERE id = :id");
$profileStmt->execute([':id' => $user['id']]);
$profile = $profileStmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Result Slip — <?= sanitize($profile['name']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Times New Roman', serif; font-size: 13px; padding: 2rem; }
        .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 1rem; margin-bottom: 1.5rem; }
        .header h1 { font-size: 18px; font-weight: bold; }
        .header h2 { font-size: 14px; font-weight: normal; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { border: 1px solid #333; padding: 6px 10px; }
        th { background: #eee; font-weight: bold; text-align: center; }
        td { text-align: center; }
        td:nth-child(1) { text-align: left; }
        .summary { margin-top: 1.5rem; font-weight: bold; }
        .footer { margin-top: 3rem; display: flex; justify-content: space-between; }
        .sig-line { border-top: 1px solid #000; width: 180px; text-align: center; padding-top: 4px; font-size: 11px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="no-print" style="margin-bottom:1rem">
    <button onclick="window.print()" class="btn btn-sm btn-dark">🖨 Print</button>
    <a href="results.php" class="btn btn-sm btn-outline-secondary ms-2">← Back</a>
</div>

<div class="header">
    <h1>REGIONAL MARITIME UNIVERSITY</h1>
    <h2>P.O. Box GP 1115, Accra, Ghana | www.rmu.edu.gh</h2>
    <h2 style="margin-top:.5rem;font-weight:bold">OFFICIAL RESULT SLIP</h2>
</div>

<table style="border:none;margin-bottom:1rem">
    <tr style="border:none"><td style="border:none;padding:2px"><strong>Student Name:</strong></td><td style="border:none;padding:2px"><?= sanitize($profile['name']) ?></td><td style="border:none;padding:2px"><strong>Academic Year:</strong></td><td style="border:none;padding:2px"><?= sanitize($academicYr) ?></td></tr>
    <tr style="border:none"><td style="border:none;padding:2px"><strong>Email:</strong></td><td style="border:none;padding:2px"><?= sanitize($profile['email']) ?></td><td style="border:none;padding:2px"><strong>Semester:</strong></td><td style="border:none;padding:2px"><?= sanitize($semester) ?></td></tr>
    <tr style="border:none"><td style="border:none;padding:2px"><strong>Print Date:</strong></td><td style="border:none;padding:2px"><?= date('d F Y') ?></td><td style="border:none;padding:2px"><strong>Status:</strong></td><td style="border:none;padding:2px">UNOFFICIAL</td></tr>
</table>

<table>
    <thead>
        <tr><th>#</th><th>Course Name</th><th>Code</th><th>Credit Hours</th><th>Score</th><th>Grade</th><th>GPA Points</th><th>Quality Points</th></tr>
    </thead>
    <tbody>
        <?php if ($grades): ?>
        <?php foreach ($grades as $i => $g): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td style="text-align:left"><?= sanitize($g['course_name']) ?></td>
            <td><?= sanitize($g['course_code']) ?></td>
            <td><?= $g['credit_hours'] ?></td>
            <td><?= $g['score'] ?></td>
            <td><strong><?= $g['grade'] ?></strong></td>
            <td><?= number_format($g['gpa_points'], 1) ?></td>
            <td><?= number_format($g['gpa_points'] * $g['credit_hours'], 1) ?></td>
        </tr>
        <?php endforeach; ?>
        <tr>
            <td colspan="3"><strong>TOTALS</strong></td>
            <td><strong><?= $totalCredits ?></strong></td>
            <td>—</td><td>—</td><td>—</td>
            <td><strong><?= number_format($totalPoints, 1) ?></strong></td>
        </tr>
        <?php else: ?>
        <tr><td colspan="8" style="text-align:center;padding:1rem">No approved results for this semester.</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<div class="summary">
    Semester GPA: <?= number_format($gpa, 2) ?> / 4.00 &nbsp;&nbsp;|&nbsp;&nbsp;
    Total Credit Hours: <?= $totalCredits ?> &nbsp;&nbsp;|&nbsp;&nbsp;
    Total Quality Points: <?= number_format($totalPoints, 1) ?>
</div>

<div class="footer">
    <div class="sig-line">Student Signature</div>
    <div class="sig-line">Academic Registrar</div>
    <div class="sig-line">Date</div>
</div>
</body>
</html>
