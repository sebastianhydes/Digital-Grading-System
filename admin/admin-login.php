<?php
require_once __DIR__ . '/../config/functions.php';
startSession();

// Already logged in — redirect to dashboard
if (isLoggedIn()) {
    if ($_SESSION['role'] === 'admin') {
        redirect(BASE_URL . '/admin/dashboard.php');
    }
    redirect(BASE_URL . '/index.php');
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email    = trim($_POST['email']    ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!$email || !$password) {
        $error = 'Please enter your email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Invalid email format.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id, name, email, password, role FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        // Only admin role can log in through this page
        if ($user && $user['role'] === 'admin' && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role']      = $user['role'];
            redirect(BASE_URL . '/admin/dashboard.php');
        } else {
            // Generic error to prevent role enumeration
            $error = 'Invalid admin credentials. This page is for administrators only.';
        }
    }
}

// Pick up flash message
$flash = getFlash();
if ($flash && $flash['type'] === 'success') $success = $flash['msg'];
if ($flash && $flash['type'] === 'error')   $error   = $flash['msg'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
<style>
  .pw-wrap { position:relative; }
  .pw-wrap .pw-toggle {
    position:absolute; right:10px; top:50%; transform:translateY(-50%);
    background:none; border:none; color:#9ca3af; cursor:pointer; font-size:16px; padding:0;
  }
  .pw-wrap input { padding-right:36px; }

  .admin-badge {
    display:inline-block; background:#d32f2f; color:white; padding:4px 12px;
    border-radius:6px; font-size:11px; font-weight:600; margin:0 0 16px; letter-spacing:.5px;
  }

  .divider { display:flex; align-items:center; gap:.75rem; margin:1rem 0; color:#9ca3af; font-size:11px; }
  .divider::before,.divider::after { content:''; flex:1; height:1px; background:#e8ecf0; }
</style>
</head>
<body>
<div class="login-page" style="min-height:100vh;align-items:flex-start;padding:2rem 1rem;">

  <div style="width:100%;max-width:460px;margin:0 auto;">

    <!-- Brand header -->
    <div class="text-center mb-4">
      <div style="width:56px;height:56px;background:#d32f2f;border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
        <i class="bi bi-shield-lock" style="font-size:28px;color:#fff;"></i>
      </div>
      <h1 style="font-size:18px;font-weight:700;color:#fff;margin:0"><?= APP_NAME ?></h1>
      <p style="font-size:12px;color:rgba(255,255,255,.65);margin:2px 0 0">Administrator Portal</p>
    </div>

    <!-- Card -->
    <div class="login-card" style="border-radius:16px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.3);">

      <!-- Admin login panel -->
      <div class="login-body" style="padding:1.5rem;">

        <div class="admin-badge">
          <i class="bi bi-shield-check me-1"></i> ADMIN ONLY
        </div>

        <p style="font-size:13px;color:#6b7280;margin-bottom:1.25rem;">
          This portal is restricted to system administrators only. Unauthorized access attempts are logged.
        </p>

        <?php if ($error): ?>
          <div class="alert alert-danger alert-dismissible fade show auto-dismiss mb-3" role="alert" style="font-size:13px;">
            <i class="bi bi-exclamation-circle me-1"></i><?= sanitize($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
        <?php endif; ?>

        <?php if ($success): ?>
          <div class="alert alert-success auto-dismiss mb-3" style="font-size:13px;">
            <i class="bi bi-check-circle me-1"></i><?= sanitize($success) ?>
          </div>
        <?php endif; ?>

        <form method="POST" action="" novalidate>
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

          <div class="mb-3">
            <label class="form-label" for="email">Admin Email Address</label>
            <input type="email" id="email" name="email" class="form-control"
                   placeholder="admin@rmu.edu.gh"
                   value="<?= sanitize($_POST['email'] ?? '') ?>" required autofocus>
          </div>

          <div class="mb-4">
            <label class="form-label" for="password">Password</label>
            <div class="pw-wrap">
              <input type="password" id="password" name="password" class="form-control"
                     placeholder="••••••••" required>
              <button type="button" class="pw-toggle" onclick="togglePw('password','eye-admin')">
                <i class="bi bi-eye" id="eye-admin"></i>
              </button>
            </div>
          </div>

          <button type="submit" class="btn btn-danger w-100 py-2" style="font-size:14px;">
            <i class="bi bi-shield-lock me-1"></i> Admin Sign In
          </button>
        </form>

        <div class="divider">OR</div>

        <p class="text-center" style="font-size:13px;color:#6b7280;margin:0;">
          Not an admin?
          <a href="<?= BASE_URL ?>/auth/login.php" style="color:var(--rmu-navy);font-weight:500;">
            Return to main login
          </a>
        </p>

      </div>

    </div><!-- /card -->

    <p class="text-center mt-3" style="font-size:11px;color:rgba(255,255,255,.45);">
      &copy; <?= date('Y') ?> Regional Maritime University &mdash; All rights reserved
    </p>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
