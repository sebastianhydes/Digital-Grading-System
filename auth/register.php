<?php
require_once __DIR__ . '/../config/functions.php';
requireLogin('admin');

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name     = trim($_POST['name']     ?? '');
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');
    $role     = trim($_POST['role']     ?? '');

    // Only allow student and lecturer registration (admin is single-use, cannot be created)
    $allowed_roles = ['student', 'lecturer'];

    if (!$name || !$email || !$password || !$role) {
        $error = 'All fields are required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($role === 'admin') {
        $error = 'Admin accounts cannot be created. The system allows only one admin account.';
    } elseif (!in_array($role, $allowed_roles)) {
        $error = 'Invalid role selected.';
    } else {
        $db = getDB();
        $check = $db->prepare("SELECT id FROM users WHERE email = :email");
        $check->execute([':email' => $email]);
        if ($check->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare("INSERT INTO users (name, email, password, role) VALUES (:name, :email, :pw, :role)");
            $stmt->execute([':name' => $name, ':email' => $email, ':pw' => $hash, ':role' => $role]);
            $success = "User '{$name}' registered successfully as {$role}.";
        }
    }
}

require_once __DIR__ . '/../config/layout.php';
renderHeader('Register User', 'admin');
renderNav('admin', BASE_URL . '/admin/manage_users.php');
?>
<div class="page-title">Register New User</div>
<div class="page-sub">Create a student or lecturer account</div>

<div class="row">
  <div class="col-md-6">
    <div class="card">
      <div class="card-header">User Details</div>
      <div class="card-body p-3">
        <?php if ($error):   echo '<div class="alert alert-danger auto-dismiss">'   . sanitize($error)   . '</div>'; endif; ?>
        <?php if ($success): echo '<div class="alert alert-success auto-dismiss">' . sanitize($success) . '</div>'; endif; ?>
        <form method="POST" action="">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control" placeholder="e.g. Kwame Asante"
                   value="<?= sanitize($_POST['name'] ?? '') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control" placeholder="name@rmu.edu.gh"
                   value="<?= sanitize($_POST['email'] ?? '') ?>" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" placeholder="Minimum 8 characters" required>
            <div class="form-text">Minimum 8 characters.</div>
          </div>
          <div class="mb-4">
            <label class="form-label">Role</label>
            <select name="role" class="form-select" required>
              <option value="">— Select role —</option>
              <option value="student"  <?= (($_POST['role'] ?? '') === 'student')  ? 'selected' : '' ?>>Student</option>
              <option value="lecturer" <?= (($_POST['role'] ?? '') === 'lecturer') ? 'selected' : '' ?>>Lecturer</option>
            </select>
            <div class="form-text" style="color:#6b7280">Admin accounts are restricted to single use and cannot be created.</div>
          </div>
          <button type="submit" class="btn btn-rmu">
            <i class="bi bi-person-plus me-1"></i> Register User
          </button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php renderFooter(); ?>
