<?php
require_once __DIR__ . '/../config/functions.php';
startSession();

// Already logged in — redirect to role dashboard
if (isLoggedIn()) {
    $dest = match($_SESSION['role']) {
        'lecturer' => BASE_URL . '/lecturer/dashboard.php',
        'admin'    => BASE_URL . '/admin/dashboard.php',
        default    => BASE_URL . '/student/dashboard.php',
    };
    redirect($dest);
}

$error   = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['role']      = $user['role'];

            $dest = match($user['role']) {
                'lecturer' => BASE_URL . '/lecturer/dashboard.php',
                'admin'    => BASE_URL . '/admin/dashboard.php',
                default    => BASE_URL . '/student/dashboard.php',
            };
            redirect($dest);
        } else {
            $error = 'Incorrect email or password.';
        }
    }
}

// Pick up flash message from register redirect
$flash = getFlash();
if ($flash && $flash['type'] === 'success') $success = $flash['msg'];
if ($flash && $flash['type'] === 'error')   $error   = $flash['msg'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — <?= APP_NAME ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
<style>
  /* Auth tabs */
  .auth-tabs { display:flex; border-bottom:1px solid #e8ecf0; margin-bottom:1.25rem; }
  .auth-tab  {
    flex:1; padding:.65rem; text-align:center; font-size:13px; font-weight:500;
    color:#6b7280; cursor:pointer; border-bottom:2px solid transparent;
    transition:all .15s;
  }
  .auth-tab.active { color:var(--rmu-navy); border-bottom-color:var(--rmu-navy); }
  .auth-tab:hover  { color:var(--rmu-navy); }

  /* Role selector cards */
  .role-grid { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; margin-bottom:1rem; }
  .role-card {
    border:1.5px solid #e8ecf0; border-radius:10px; padding:.65rem .4rem;
    text-align:center; cursor:pointer; transition:all .15s; background:#fff;
  }
  .role-card:hover  { border-color:#9baec8; background:#f8fafc; }
  .role-card.active { border-color:var(--rmu-navy); background:#eef2fa; }
  .role-card i      { font-size:22px; display:block; margin-bottom:4px; color:#6b7280; }
  .role-card.active i { color:var(--rmu-navy); }
  .role-card span   { font-size:11px; color:#6b7280; font-weight:500; }
  .role-card.active span { color:var(--rmu-navy); }

  /* Password strength bar */
  .strength-bar { height:4px; border-radius:2px; background:#e8ecf0; margin-top:6px; overflow:hidden; }
  .strength-fill { height:100%; border-radius:2px; width:0; transition:width .3s, background .3s; }

  /* Toggle password eye */
  .pw-wrap { position:relative; }
  .pw-wrap .pw-toggle {
    position:absolute; right:10px; top:50%; transform:translateY(-50%);
    background:none; border:none; color:#9ca3af; cursor:pointer; font-size:16px; padding:0;
  }
  .pw-wrap input { padding-right:36px; }

  .divider { display:flex; align-items:center; gap:.75rem; margin:1rem 0; color:#9ca3af; font-size:11px; }
  .divider::before,.divider::after { content:''; flex:1; height:1px; background:#e8ecf0; }
</style>
</head>
<body>
<div class="login-page" style="min-height:100vh;align-items:flex-start;padding:2rem 1rem;">

  <div style="width:100%;max-width:460px;margin:0 auto;">

    <!-- Brand header -->
    <div class="text-center mb-4">
      <div style="width:56px;height:56px;background:var(--rmu-gold);border-radius:14px;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;">
        <i class="bi bi-anchor" style="font-size:28px;color:#fff;"></i>
      </div>
      <h1 style="font-size:18px;font-weight:700;color:#fff;margin:0"><?= APP_NAME ?></h1>
      <p style="font-size:12px;color:rgba(255,255,255,.65);margin:2px 0 0">Regional Maritime University, Accra</p>
    </div>

    <!-- Card -->
    <div class="login-card" style="border-radius:16px;overflow:hidden;box-shadow:0 20px 60px rgba(0,0,0,.3);">

      <!-- Tabs -->
      <div class="auth-tabs" id="auth-tabs">
        <div class="auth-tab active" onclick="switchTab('login')"  id="tab-login">
          <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
        </div>
        <div class="auth-tab" onclick="switchTab('register')" id="tab-register">
          <i class="bi bi-person-plus me-1"></i> Create Account
        </div>
      </div>

      <!-- ══════════ LOGIN PANEL ══════════ -->
      <div id="panel-login" class="login-body" style="padding:1.25rem 1.5rem 1.5rem;">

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

        <?php if (isset($_GET['error']) && $_GET['error'] === 'unauthorized'): ?>
          <div class="alert alert-warning auto-dismiss mb-3" style="font-size:13px;">
            Access denied. Please log in with the correct account type.
          </div>
        <?php endif; ?>

        <?php if (isset($_GET['registered'])): ?>
          <div class="alert alert-success auto-dismiss mb-3" style="font-size:13px;">
            <i class="bi bi-check-circle me-1"></i>
            Account created! You can now sign in below.
          </div>
        <?php endif; ?>

        <form method="POST" action="" novalidate>
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

          <div class="mb-3">
            <label class="form-label" for="email">Email Address</label>
            <input type="email" id="email" name="email" class="form-control"
                   placeholder="yourname@rmu.edu.gh"
                   value="<?= sanitize($_POST['email'] ?? '') ?>" required autofocus>
          </div>

          <div class="mb-1">
            <label class="form-label" for="password">Password</label>
            <div class="pw-wrap">
              <input type="password" id="password" name="password" class="form-control"
                     placeholder="••••••••" required>
              <button type="button" class="pw-toggle" onclick="togglePw('password','eye-login')">
                <i class="bi bi-eye" id="eye-login"></i>
              </button>
            </div>
          </div>

          <div class="text-end mb-3">
            <a href="<?= BASE_URL ?>/auth/forgot_password.php" style="font-size:12px;color:#6b7280;">
              Forgot password?
            </a>
          </div>

          <button type="submit" class="btn btn-rmu w-100 py-2" style="font-size:14px;">
            <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
          </button>
        </form>

        <div class="divider">OR</div>

        <p class="text-center" style="font-size:13px;color:#6b7280;margin:0;">
          New to RMU Portal?
          <a href="#" onclick="switchTab('register');return false;" style="color:var(--rmu-navy);font-weight:500;">
            Create an account
          </a>
        </p>
      </div>

      <!-- ══════════ REGISTER PANEL ══════════ -->
      <div id="panel-register" class="login-body" style="padding:1.25rem 1.5rem 1.5rem;display:none;">

        <p style="font-size:13px;color:#6b7280;margin-bottom:1rem;">
          Fill in your details to create your RMU portal account.
        </p>

        <form method="POST" action="<?= BASE_URL ?>/auth/register_self.php" novalidate id="reg-form">
          <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">

          <!-- Role selector -->
          <div class="mb-3">
            <label class="form-label">I am a</label>
            <div class="role-grid">
              <div class="role-card active" onclick="selectRole('student', this)">
                <i class="bi bi-mortarboard"></i>
                <span>Student</span>
              </div>
              <div class="role-card" onclick="selectRole('lecturer', this)">
                <i class="bi bi-chalkboard-teacher"></i>
                <span>Lecturer</span>
              </div>
            </div>
            <input type="hidden" name="role" id="reg-role" value="student">
          </div>

          <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control"
                   placeholder="e.g. Kwame Asante" required>
          </div>

          <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control"
                   placeholder="yourname@rmu.edu.gh" required>
            <div class="form-text">Use your official RMU email address.</div>
          </div>

          <!-- Student-only field -->
          <div class="mb-3" id="index-field">
            <label class="form-label">Student Index Number</label>
            <input type="text" name="student_index" class="form-control"
                   placeholder="e.g. RMU/2022/0041">
            <div class="form-text">Find this on your admission letter.</div>
          </div>

          <div class="mb-3">
            <label class="form-label">Password</label>
            <div class="pw-wrap">
              <input type="password" name="password" id="reg-pw" class="form-control"
                     placeholder="Min. 8 characters" required oninput="checkStrength(this.value)">
              <button type="button" class="pw-toggle" onclick="togglePw('reg-pw','eye-reg')">
                <i class="bi bi-eye" id="eye-reg"></i>
              </button>
            </div>
            <div class="strength-bar"><div class="strength-fill" id="strength-fill"></div></div>
            <div class="form-text" id="strength-label">Enter a password</div>
          </div>

          <div class="mb-4">
            <label class="form-label">Confirm Password</label>
            <div class="pw-wrap">
              <input type="password" name="confirm_password" id="reg-pw2" class="form-control"
                     placeholder="Re-enter password" required oninput="checkMatch()">
              <button type="button" class="pw-toggle" onclick="togglePw('reg-pw2','eye-reg2')">
                <i class="bi bi-eye" id="eye-reg2"></i>
              </button>
            </div>
            <div class="form-text" id="match-label"></div>
          </div>

          <button type="submit" class="btn btn-rmu w-100 py-2" style="font-size:14px;">
            <i class="bi bi-person-check me-1"></i> Create Account
          </button>
        </form>

        <div class="divider">OR</div>

        <p class="text-center" style="font-size:13px;color:#6b7280;margin:0;">
          Already have an account?
          <a href="#" onclick="switchTab('login');return false;" style="color:var(--rmu-navy);font-weight:500;">
            Sign in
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
<script>
// ── Tab switching ────────────────────────────────────────────
function switchTab(tab) {
    const loginPanel = document.getElementById('panel-login');
    const regPanel   = document.getElementById('panel-register');
    const tabLogin   = document.getElementById('tab-login');
    const tabReg     = document.getElementById('tab-register');

    if (tab === 'login') {
        loginPanel.style.display = 'block';
        regPanel.style.display   = 'none';
        tabLogin.classList.add('active');
        tabReg.classList.remove('active');
    } else {
        loginPanel.style.display = 'none';
        regPanel.style.display   = 'block';
        tabReg.classList.add('active');
        tabLogin.classList.remove('active');
    }
}

// Open register tab automatically if URL says so
<?php if (isset($_GET['tab']) && $_GET['tab'] === 'register'): ?>
switchTab('register');
<?php endif; ?>

// ── Role selector ────────────────────────────────────────────
function selectRole(role, el) {
    document.querySelectorAll('.role-card').forEach(c => c.classList.remove('active'));
    el.classList.add('active');
    document.getElementById('reg-role').value = role;

    // Show/hide student index field
    const indexField = document.getElementById('index-field');
    indexField.style.display = (role === 'student') ? 'block' : 'none';
}

// ── Password strength checker ─────────────────────────────────
function checkStrength(val) {
    const fill  = document.getElementById('strength-fill');
    const label = document.getElementById('strength-label');
    let score = 0;
    if (val.length >= 8)          score++;
    if (/[A-Z]/.test(val))        score++;
    if (/[0-9]/.test(val))        score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const map = {
        0: { w:'0%',   bg:'#e8ecf0', txt:'Enter a password' },
        1: { w:'25%',  bg:'#dc3545', txt:'Weak' },
        2: { w:'50%',  bg:'#ffc107', txt:'Fair' },
        3: { w:'75%',  bg:'#0d6efd', txt:'Good' },
        4: { w:'100%', bg:'#198754', txt:'Strong ✓' },
    };
    fill.style.width      = map[score].w;
    fill.style.background = map[score].bg;
    label.textContent     = map[score].txt;
    label.style.color     = map[score].bg;
    checkMatch();
}

// ── Password match checker ────────────────────────────────────
function checkMatch() {
    const p1  = document.getElementById('reg-pw').value;
    const p2  = document.getElementById('reg-pw2').value;
    const lbl = document.getElementById('match-label');
    if (!p2) { lbl.textContent = ''; return; }
    if (p1 === p2) {
        lbl.textContent = '✓ Passwords match';
        lbl.style.color = '#198754';
    } else {
        lbl.textContent = '✗ Passwords do not match';
        lbl.style.color = '#dc3545';
    }
}

// ── Toggle password visibility ────────────────────────────────
function togglePw(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon  = document.getElementById(iconId);
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'bi bi-eye-slash';
    } else {
        input.type = 'password';
        icon.className = 'bi bi-eye';
    }
}

// ── Client-side register form validation ──────────────────────
document.getElementById('reg-form').addEventListener('submit', function(e) {
    const pw1 = document.getElementById('reg-pw').value;
    const pw2 = document.getElementById('reg-pw2').value;
    if (pw1.length < 8) {
        e.preventDefault();
        alert('Password must be at least 8 characters.');
        return;
    }
    if (pw1 !== pw2) {
        e.preventDefault();
        alert('Passwords do not match. Please re-enter.');
        return;
    }
});
</script>
</body>
</html>
