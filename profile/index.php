<?php
require_once __DIR__ . '/../config/layout.php';
requireLogin();
$user = currentUser();
$db   = getDB();

// Fetch full user record
$stmt = $db->prepare("SELECT id, name, email, role, created_at FROM users WHERE id = :id");
$stmt->execute([':id' => $user['id']]);
$profile = $stmt->fetch();

$errors  = [];
$success = '';

// ── Handle profile update ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    verifyCsrf();

    $newName  = trim($_POST['name']  ?? '');
    $newEmail = trim($_POST['email'] ?? '');

    if (strlen($newName) < 3) {
        $errors[] = 'Full name must be at least 3 characters.';
    }
    if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }

    // Check email not taken by another user
    if (!$errors && $newEmail !== $profile['email']) {
        $check = $db->prepare("SELECT id FROM users WHERE email = :email AND id != :id");
        $check->execute([':email' => $newEmail, ':id' => $user['id']]);
        if ($check->fetch()) {
            $errors[] = 'That email address is already used by another account.';
        }
    }

    if (!$errors) {
        $db->prepare("UPDATE users SET name = :name, email = :email WHERE id = :id")
           ->execute([':name' => $newName, ':email' => $newEmail, ':id' => $user['id']]);

        // Update session name
        $_SESSION['user_name'] = $newName;
        $profile['name']  = $newName;
        $profile['email'] = $newEmail;
        $user['name']     = $newName;

        $success = 'Profile updated successfully.';
    }
}

// ── Handle password change ────────────────────────────────────
$pwErrors  = [];
$pwSuccess = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    verifyCsrf();

    $currentPw = $_POST['current_password'] ?? '';
    $newPw     = $_POST['new_password']     ?? '';
    $confirmPw = $_POST['confirm_password'] ?? '';

    // Verify current password
    $pwStmt = $db->prepare("SELECT password FROM users WHERE id = :id");
    $pwStmt->execute([':id' => $user['id']]);
    $stored = $pwStmt->fetchColumn();

    if (!password_verify($currentPw, $stored)) {
        $pwErrors[] = 'Current password is incorrect.';
    }
    if (strlen($newPw) < 8) {
        $pwErrors[] = 'New password must be at least 8 characters.';
    }
    if ($newPw !== $confirmPw) {
        $pwErrors[] = 'New passwords do not match.';
    }
    if ($currentPw === $newPw) {
        $pwErrors[] = 'New password must be different from your current password.';
    }

    if (!$pwErrors) {
        $hash = password_hash($newPw, PASSWORD_BCRYPT, ['cost' => 12]);
        $db->prepare("UPDATE users SET password = :pw WHERE id = :id")
           ->execute([':pw' => $hash, ':id' => $user['id']]);
        $pwSuccess = 'Password changed successfully.';
    }
}

// Stat counts based on role
$stats = [];
if ($profile['role'] === 'student') {
    $approved = $db->prepare("SELECT COUNT(*) FROM grades WHERE student_id=:id AND status='approved'");
    $approved->execute([':id' => $user['id']]);
    $pending = $db->prepare("SELECT COUNT(*) FROM grades WHERE student_id=:id AND status='pending'");
    $pending->execute([':id' => $user['id']]);
    $stats = [
        'Approved Results' => $approved->fetchColumn(),
        'Pending Results'  => $pending->fetchColumn(),
        'Current GPA'      => number_format(calculateGPA($user['id'], CURRENT_SEMESTER, ACADEMIC_YEAR), 2),
    ];
} elseif ($profile['role'] === 'lecturer') {
    $uploaded = $db->prepare("SELECT COUNT(*) FROM grades WHERE uploaded_by=:id");
    $uploaded->execute([':id' => $user['id']]);
    $pendingApproval = $db->prepare("SELECT COUNT(*) FROM grades WHERE uploaded_by=:id AND status='pending'");
    $pendingApproval->execute([':id' => $user['id']]);
    $stats = [
        'Grades Uploaded' => $uploaded->fetchColumn(),
        'Pending Approval'=> $pendingApproval->fetchColumn(),
    ];
} elseif ($profile['role'] === 'admin') {
    $totalUsers  = $db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalGrades = $db->query("SELECT COUNT(*) FROM grades")->fetchColumn();
    $stats = [
        'Total Users'  => $totalUsers,
        'Total Grades' => $totalGrades,
    ];
}

$roleDest = match($profile['role']) {
    'lecturer' => BASE_URL . '/lecturer/dashboard.php',
    'admin'    => BASE_URL . '/admin/dashboard.php',
    default    => BASE_URL . '/student/dashboard.php',
};

renderHeader('My Profile', $profile['role']);
renderNav($profile['role'], '');
?>

<div class="page-title">My Profile</div>
<div class="page-sub">Manage your account details and password</div>

<div class="row g-3">

  <!-- ── Left: Avatar + stats ── -->
  <div class="col-md-4">

    <!-- Avatar card -->
    <div class="card mb-3 text-center" style="padding:1.5rem 1rem;">
      <div style="width:80px;height:80px;border-radius:50%;background:var(--rmu-navy);color:#fff;
                  font-size:32px;font-weight:700;display:flex;align-items:center;
                  justify-content:center;margin:0 auto 1rem;">
        <?= strtoupper(substr($profile['name'], 0, 1)) ?>
      </div>
      <h5 style="font-size:16px;font-weight:600;margin:0"><?= sanitize($profile['name']) ?></h5>
      <p style="font-size:12px;color:#6b7280;margin:2px 0 6px"><?= sanitize($profile['email']) ?></p>
      <?php
        $roleColor = match($profile['role']) {
            'student'  => 'primary',
            'lecturer' => 'warning',
            'admin'    => 'danger',
            default    => 'secondary'
        };
      ?>
      <span class="badge bg-<?= $roleColor ?>">
        <?= ucfirst($profile['role']) ?>
      </span>
      <hr style="margin:1rem 0">
      <p style="font-size:11px;color:#9ca3af;margin:0">
        <i class="bi bi-calendar3 me-1"></i>
        Member since <?= date('F Y', strtotime($profile['created_at'])) ?>
      </p>
    </div>

    <!-- Stats card -->
    <?php if ($stats): ?>
    <div class="card">
      <div class="card-header">Account Summary</div>
      <div class="card-body p-0">
        <?php foreach ($stats as $label => $val): ?>
        <div style="display:flex;justify-content:space-between;align-items:center;
                    padding:.65rem 1rem;border-bottom:1px solid #f1f5f9;">
          <span style="font-size:13px;color:#6b7280"><?= $label ?></span>
          <strong style="font-size:14px"><?= $val ?></strong>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

  </div>

  <!-- ── Right: Forms ── -->
  <div class="col-md-8">

    <!-- Edit profile form -->
    <div class="card mb-3">
      <div class="card-header">
        <i class="bi bi-person-gear me-1"></i> Edit Profile
      </div>
      <div class="card-body p-3">

        <?php if ($errors): ?>
          <div class="alert alert-danger" style="font-size:13px;">
            <?php foreach ($errors as $e): ?>
              <div><i class="bi bi-exclamation-circle me-1"></i><?= sanitize($e) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if ($success): ?>
          <div class="alert alert-success auto-dismiss" style="font-size:13px;">
            <i class="bi bi-check-circle me-1"></i><?= sanitize($success) ?>
          </div>
        <?php endif; ?>

        <form method="POST" novalidate>
          <input type="hidden" name="csrf_token"      value="<?= csrfToken() ?>">
          <input type="hidden" name="update_profile"  value="1">

          <div class="row g-3 mb-3">
            <div class="col-md-6">
              <label class="form-label">Full Name</label>
              <input type="text" name="name" class="form-control"
                     value="<?= sanitize($profile['name']) ?>" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Email Address</label>
              <input type="email" name="email" class="form-control"
                     value="<?= sanitize($profile['email']) ?>" required>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">Role</label>
            <input type="text" class="form-control"
                   value="<?= ucfirst($profile['role']) ?>" disabled
                   style="background:#f8fafc;color:#6b7280;">
            <div class="form-text">Role cannot be changed. Contact an admin if needed.</div>
          </div>

          <button type="submit" class="btn btn-rmu">
            <i class="bi bi-save me-1"></i> Save Changes
          </button>
          <a href="<?= $roleDest ?>" class="btn btn-outline-secondary ms-2">Cancel</a>
        </form>
      </div>
    </div>

    <!-- Change password form -->
    <div class="card">
      <div class="card-header">
        <i class="bi bi-shield-lock me-1"></i> Change Password
      </div>
      <div class="card-body p-3">

        <?php if ($pwErrors): ?>
          <div class="alert alert-danger" style="font-size:13px;">
            <?php foreach ($pwErrors as $e): ?>
              <div><i class="bi bi-exclamation-circle me-1"></i><?= sanitize($e) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <?php if ($pwSuccess): ?>
          <div class="alert alert-success auto-dismiss" style="font-size:13px;">
            <i class="bi bi-check-circle me-1"></i><?= sanitize($pwSuccess) ?>
          </div>
        <?php endif; ?>

        <form method="POST" novalidate>
          <input type="hidden" name="csrf_token"       value="<?= csrfToken() ?>">
          <input type="hidden" name="change_password"  value="1">

          <div class="mb-3">
            <label class="form-label">Current Password</label>
            <div class="input-group">
              <input type="password" name="current_password" id="pw-current"
                     class="form-control" placeholder="Enter your current password" required>
              <button class="btn btn-outline-secondary" type="button"
                      onclick="toggleField('pw-current', 'eye-current')">
                <i class="bi bi-eye" id="eye-current"></i>
              </button>
            </div>
          </div>

          <div class="mb-3">
            <label class="form-label">New Password</label>
            <div class="input-group">
              <input type="password" name="new_password" id="pw-new"
                     class="form-control" placeholder="Minimum 8 characters"
                     required oninput="checkPwStrength(this.value)">
              <button class="btn btn-outline-secondary" type="button"
                      onclick="toggleField('pw-new', 'eye-new')">
                <i class="bi bi-eye" id="eye-new"></i>
              </button>
            </div>
            <div class="strength-bar mt-1">
              <div class="strength-fill" id="pw-strength-fill"></div>
            </div>
            <div class="form-text" id="pw-strength-label">Enter a new password</div>
          </div>

          <div class="mb-4">
            <label class="form-label">Confirm New Password</label>
            <div class="input-group">
              <input type="password" name="confirm_password" id="pw-confirm"
                     class="form-control" placeholder="Re-enter new password"
                     required oninput="checkPwMatch()">
              <button class="btn btn-outline-secondary" type="button"
                      onclick="toggleField('pw-confirm', 'eye-confirm')">
                <i class="bi bi-eye" id="eye-confirm"></i>
              </button>
            </div>
            <div class="form-text" id="pw-match-label"></div>
          </div>

          <button type="submit" class="btn btn-warning"
                  data-confirm="Are you sure you want to change your password?">
            <i class="bi bi-shield-check me-1"></i> Update Password
          </button>
        </form>
      </div>
    </div>

  </div>
</div>

<style>
.strength-bar  { height:4px;border-radius:2px;background:#e8ecf0;overflow:hidden; }
.strength-fill { height:100%;border-radius:2px;width:0;transition:width .3s,background .3s; }
</style>

<script>
function toggleField(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    input.type  = input.type === 'password' ? 'text' : 'password';
    icon.className = input.type === 'text' ? 'bi bi-eye-slash' : 'bi bi-eye';
}

function checkPwStrength(val) {
    const fill  = document.getElementById('pw-strength-fill');
    const label = document.getElementById('pw-strength-label');
    let score = 0;
    if (val.length >= 8)          score++;
    if (/[A-Z]/.test(val))        score++;
    if (/[0-9]/.test(val))        score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;
    const map = {
        0: { w:'0%',   bg:'#e8ecf0', txt:'Enter a new password' },
        1: { w:'25%',  bg:'#dc3545', txt:'Weak' },
        2: { w:'50%',  bg:'#ffc107', txt:'Fair' },
        3: { w:'75%',  bg:'#0d6efd', txt:'Good' },
        4: { w:'100%', bg:'#198754', txt:'Strong ✓' },
    };
    fill.style.width      = map[score].w;
    fill.style.background = map[score].bg;
    label.textContent     = map[score].txt;
    label.style.color     = map[score].bg;
}

function checkPwMatch() {
    const p1  = document.getElementById('pw-new').value;
    const p2  = document.getElementById('pw-confirm').value;
    const lbl = document.getElementById('pw-match-label');
    if (!p2) { lbl.textContent = ''; return; }
    if (p1 === p2) {
        lbl.textContent = '✓ Passwords match';
        lbl.style.color = '#198754';
    } else {
        lbl.textContent = '✗ Passwords do not match';
        lbl.style.color = '#dc3545';
    }
}
</script>

<?php renderFooter(); ?>
