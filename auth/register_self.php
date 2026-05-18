<?php
/**
 * Self-registration handler — works with basic 3-table setup
 * (users, courses, grades only — no student_profiles required)
 */
require_once __DIR__ . '/../config/functions.php';
startSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/auth/login.php');
}

verifyCsrf();

$name            = trim($_POST['name']             ?? '');
$email           = trim($_POST['email']            ?? '');
$password        = trim($_POST['password']         ?? '');
$confirmPassword = trim($_POST['confirm_password'] ?? '');
$role            = trim($_POST['role']             ?? 'student');

$allowedRoles = ['student', 'lecturer', 'admin'];
$errors = [];

// ── Validation ────────────────────────────────────────────────
if (!$name || strlen($name) < 3) {
    $errors[] = 'Full name must be at least 3 characters.';
}
if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please enter a valid email address.';
}
if (!in_array($role, $allowedRoles)) {
    $errors[] = 'Invalid role selected.';
}
if (strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters.';
}
if ($password !== $confirmPassword) {
    $errors[] = 'Passwords do not match.';
}

if ($errors) {
    setFlash('error', implode(' | ', $errors));
    redirect(BASE_URL . '/auth/login.php?tab=register');
}

// ── Check email not already taken ─────────────────────────────
$db = getDB();
$emailCheck = $db->prepare("SELECT id FROM users WHERE email = :email LIMIT 1");
$emailCheck->execute([':email' => $email]);
if ($emailCheck->fetch()) {
    setFlash('error', 'An account with this email already exists. Please sign in.');
    redirect(BASE_URL . '/auth/login.php?tab=register');
}

// ── Insert into users table only ──────────────────────────────
$hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

try {
    $stmt = $db->prepare("
        INSERT INTO users (name, email, password, role)
        VALUES (:name, :email, :pw, :role)
    ");
    $stmt->execute([
        ':name'  => $name,
        ':email' => $email,
        ':pw'    => $hash,
        ':role'  => $role,
    ]);
    $newUserId = (int)$db->lastInsertId();

} catch (PDOException $e) {
    setFlash('error', 'Registration failed. Please try again.');
    redirect(BASE_URL . '/auth/login.php?tab=register');
}

// ── Auto-login ────────────────────────────────────────────────
session_regenerate_id(true);
$_SESSION['user_id']   = $newUserId;
$_SESSION['user_name'] = $name;
$_SESSION['role']      = $role;

setFlash('success', "Welcome, {$name}! Your account has been created successfully.");

$dest = match($role) {
    'lecturer' => BASE_URL . '/lecturer/dashboard.php',
    'admin'    => BASE_URL . '/admin/dashboard.php',
    default    => BASE_URL . '/student/dashboard.php',
};
redirect($dest);