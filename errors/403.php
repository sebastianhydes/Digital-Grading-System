<?php
require_once __DIR__ . '/../config/functions.php';
http_response_code(403);
startSession();
$role = $_SESSION['role'] ?? '';
$backUrl = match($role) {
    'lecturer' => BASE_URL . '/lecturer/dashboard.php',
    'admin'    => BASE_URL . '/admin/dashboard.php',
    'student'  => BASE_URL . '/student/dashboard.php',
    default    => BASE_URL . '/auth/login.php',
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Access Denied — <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
<style>
  body { background:#f4f6fa; display:flex; align-items:center; justify-content:center; min-height:100vh; }
  .error-box { text-align:center; max-width:460px; padding:2rem; }
  .error-code { font-size:96px; font-weight:700; color:#fee2e2; line-height:1; }
  .error-icon { font-size:52px; color:#dc3545; margin-bottom:1rem; display:block; }
  .error-title { font-size:22px; font-weight:600; margin-bottom:.5rem; }
  .error-sub   { font-size:14px; color:#6b7280; margin-bottom:1.5rem; }
</style>
</head>
<body>
<div class="error-box">
  <div class="error-code">403</div>
  <i class="bi bi-shield-x error-icon"></i>
  <div class="error-title">Access Denied</div>
  <p class="error-sub">
    You do not have permission to access this page.
    If you believe this is a mistake, please contact the system administrator.
  </p>
  <a href="<?= $backUrl ?>" class="btn btn-rmu px-4">
    <i class="bi bi-house me-2"></i>Back to Dashboard
  </a>
  <a href="<?= BASE_URL ?>/auth/logout.php" class="btn btn-outline-danger ms-2 px-4">
    <i class="bi bi-box-arrow-left me-2"></i>Sign Out
  </a>
</div>
</body>
</html>
