<?php
require_once __DIR__ . '/db.php';

// ── Session helpers ──────────────────────────────────────────────────────────
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function isLoggedIn(): bool {
    startSession();
    return isset($_SESSION['user_id']);
}

function requireLogin(string $role = ''): void {
    startSession();
    if (!isLoggedIn()) {
        redirect(BASE_URL . '/auth/login.php');
    }
    if ($role && $_SESSION['role'] !== $role) {
        redirect(BASE_URL . '/auth/login.php?error=unauthorized');
    }
}

function currentUser(): array {
    startSession();
    return [
        'id'   => $_SESSION['user_id']   ?? 0,
        'name' => $_SESSION['user_name'] ?? '',
        'role' => $_SESSION['role']      ?? '',
    ];
}

function redirect(string $url): never {
    header("Location: $url");
    exit;
}

// ── Grading logic ────────────────────────────────────────────────────────────
function scoreToGrade(int|float $score): string {
    return match(true) {
        $score >= 80 => 'A',
        $score >= 70 => 'B',
        $score >= 60 => 'C',
        $score >= 50 => 'D',
        default      => 'F',
    };
}

function gradeToPoints(string $grade): float {
    return match($grade) {
        'A'     => 4.0,
        'B'     => 3.0,
        'C'     => 2.0,
        'D'     => 1.0,
        default => 0.0,
    };
}

function calculateGPA(int $studentId, string $semester = '', string $academicYear = ''): float {
    $db = getDB();
    $sql = "SELECT g.score, g.grade, c.credit_hours
            FROM grades g
            JOIN courses c ON g.course_id = c.id
            WHERE g.student_id = :sid AND g.status = 'approved'";
    $params = [':sid' => $studentId];
    if ($semester) {
        $sql .= " AND g.semester = :sem";
        $params[':sem'] = $semester;
    }
    if ($academicYear) {
        $sql .= " AND g.academic_year = :yr";
        $params[':yr'] = $academicYear;
    }
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $totalPoints = 0.0;
    $totalCredits = 0;
    foreach ($rows as $row) {
        $pts = gradeToPoints($row['grade']);
        $totalPoints  += $pts * $row['credit_hours'];
        $totalCredits += $row['credit_hours'];
    }
    return $totalCredits > 0 ? round($totalPoints / $totalCredits, 2) : 0.0;
}

// ── Security helpers ─────────────────────────────────────────────────────────
function sanitize(string $val): string {
    return htmlspecialchars(trim($val), ENT_QUOTES, 'UTF-8');
}

function validateScore(mixed $score): bool {
    return is_numeric($score) && $score >= 0 && $score <= 100;
}

function csrfToken(): string {
    startSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(): void {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        die('Invalid CSRF token.');
    }
}

// ── Flash messages ───────────────────────────────────────────────────────────
function setFlash(string $type, string $msg): void {
    startSession();
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): array {
    startSession();
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function showFlash(): void {
    $f = getFlash();
    if (!$f) return;
    $cls = match($f['type']) {
        'success' => 'alert-success',
        'error'   => 'alert-danger',
        'warning' => 'alert-warning',
        default   => 'alert-info',
    };
    echo '<div class="alert ' . $cls . ' alert-dismissible fade show" role="alert">'
       . sanitize($f['msg'])
       . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

// ── Badge helpers ─────────────────────────────────────────────────────────────
function gradeBadge(string $grade): string {
    $cls = match($grade) {
        'A'     => 'success',
        'B'     => 'primary',
        'C'     => 'warning',
        'D'     => 'secondary',
        'F'     => 'danger',
        default => 'light',
    };
    return '<span class="badge bg-' . $cls . '">' . $grade . '</span>';
}

function statusBadge(string $status): string {
    $cls = match($status) {
        'approved' => 'success',
        'pending'  => 'warning',
        'rejected' => 'danger',
        default    => 'secondary',
    };
    return '<span class="badge bg-' . $cls . '">' . ucfirst($status) . '</span>';
}
