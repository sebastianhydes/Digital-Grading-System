<?php
require_once __DIR__ . '/../config/functions.php';
startSession();

$message = '';
$msgType = '';
$submitted = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = trim($_POST['email'] ?? '');

    if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
        $msgType = 'danger';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id, name FROM users WHERE email = :email LIMIT 1");
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        // Always show success message (security best practice — don't reveal if email exists)
        $submitted = true;
        $message   = "If an account with <strong>" . sanitize($email) . "</strong> exists, a password reset link has been sent. Please check your inbox.";
        $msgType   = 'success';

        // In a real system you would:
        // 1. Generate a secure token: $token = bin2hex(random_bytes(32));
        // 2. Store it in a password_resets table with expiry
        // 3. Send an email via PHPMailer with the reset link
        // For now we log a placeholder audit entry
        if ($user) {
            $db->prepare("INSERT INTO audit_logs (action, performed_by, target_id, details, ip_address)
                          VALUES ('PASSWORD_RESET_REQUESTED', :uid, :uid, :detail, :ip)")
               ->execute([
                   ':uid'    => $user['id'],
                   ':detail' => json_encode(['email' => $email]),
                   ':ip'     => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
               ]);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Forgot Password — <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="login-page">
  <div style="width:100%;max-width:420px;margin:0 auto;padding:1rem;">

    <div class="text-center mb-4">
      <div style="width:56px;height:56px;background:var(--rmu-gold);border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
        <i class="bi bi-key" style="font-size:26px;color:#fff;"></i>
      </div>
      <h1 style="font-size:18px;font-weight:700;color:#fff;margin:0">Forgot Password</h1>
      <p style="font-size:12px;color:rgba(255,255,255,.65);margin:2px 0 0"><?= APP_NAME ?></p>
    </div>

    <div style="background:#fff;border-radius:16px;padding:1.75rem;box-shadow:0 20px 60px rgba(0,0,0,.3);">

      <?php if ($message): ?>
        <div class="alert alert-<?= $msgType ?>" style="font-size:13px;">
          <?= $msgType === 'success' ? '<i class="bi bi-envelope-check me-1"></i>' : '<i class="bi bi-exclamation-circle me-1"></i>' ?>
          <?= $message ?>
        </div>
      <?php endif; ?>

      <?php if (!$submitted): ?>
        <p style="font-size:13px;color:#6b7280;margin-bottom:1.25rem;">
          Enter your registered email address and we'll send you a link to reset your password.
        </p>
        <form method="POST" action="">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
          <div class="mb-4">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control"
                   placeholder="yourname@rmu.edu.gh" required autofocus>
          </div>
          <button type="submit" class="btn btn-rmu w-100 py-2">
            <i class="bi bi-send me-1"></i> Send Reset Link
          </button>
        </form>
      <?php else: ?>
        <p style="font-size:13px;color:#6b7280;text-align:center;margin-top:.5rem;">
          Didn't receive the email? Check your spam folder or contact the ICT helpdesk.
        </p>
      <?php endif; ?>

      <div style="text-align:center;margin-top:1.25rem;font-size:13px;">
        <a href="<?= BASE_URL ?>/auth/login.php" style="color:var(--rmu-navy);font-weight:500;">
          <i class="bi bi-arrow-left me-1"></i> Back to Sign In
        </a>
      </div>
    </div>

    <p class="text-center mt-3" style="font-size:11px;color:rgba(255,255,255,.4);">
      &copy; <?= date('Y') ?> Regional Maritime University
    </p>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
