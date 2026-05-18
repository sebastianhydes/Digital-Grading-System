<?php
require_once __DIR__ . '/../config/layout.php';
requireLogin('admin');
$db = getDB();

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    verifyCsrf();
    $delId = (int)($_POST['user_id'] ?? 0);
    if ($delId && $delId !== (int)(currentUser()['id'])) {
        $db->prepare("DELETE FROM users WHERE id=:id")->execute([':id'=>$delId]);
        setFlash('success', 'User deleted successfully.');
    }
    redirect(BASE_URL . '/admin/manage_users.php');
}

$filterRole  = $_GET['role']   ?? '';
$search      = trim($_GET['q'] ?? '');
$sql  = "SELECT id, name, email, role, created_at FROM users WHERE 1=1";
$params = [];
if ($filterRole) { $sql .= " AND role=:role"; $params[':role']=$filterRole; }
if ($search)     { $sql .= " AND (name LIKE :q OR email LIKE :q)"; $params[':q']="%$search%"; }
$sql .= " ORDER BY role ASC, name ASC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

renderHeader('Manage Users', 'admin');
renderNav('admin', BASE_URL . '/admin/manage_users.php');
showFlash();
?>
<div class="page-title">Manage Users</div>
<div class="page-sub">View, search and manage all system accounts</div>

<div class="card mb-3">
  <div class="card-body p-3">
    <form class="row g-2 align-items-end" method="GET">
      <div class="col">
        <label class="form-label mb-1">Search</label>
        <input type="text" name="q" class="form-control form-control-sm" placeholder="Name or email..." value="<?= sanitize($search) ?>">
      </div>
      <div class="col-auto">
        <label class="form-label mb-1">Role</label>
        <select name="role" class="form-select form-select-sm">
          <option value="">All roles</option>
          <option value="student"  <?= $filterRole==='student' ?'selected':''?>>Student</option>
          <option value="lecturer" <?= $filterRole==='lecturer'?'selected':''?>>Lecturer</option>
          <option value="admin"    <?= $filterRole==='admin'   ?'selected':''?>>Admin</option>
        </select>
      </div>
      <div class="col-auto">
        <button class="btn btn-sm btn-rmu">Search</button>
        <a href="?" class="btn btn-sm btn-outline-secondary ms-1">Clear</a>
      </div>
      <div class="col-auto">
        <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-sm btn-success">
          <i class="bi bi-person-plus me-1"></i> Add User
        </a>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">Users (<?= count($users) ?>)</div>
  <div class="table-responsive">
    <table class="table">
      <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Registered</th><th>Actions</th></tr></thead>
      <tbody>
        <?php if ($users): foreach ($users as $u): ?>
        <?php
          $roleColor = match($u['role']) {
            'student'  => 'primary',
            'lecturer' => 'warning',
            'admin'    => 'danger',
            default    => 'secondary',
          };
        ?>
        <tr>
          <td style="font-weight:500"><?= sanitize($u['name']) ?></td>
          <td style="font-size:12px;color:#6b7280"><?= sanitize($u['email']) ?></td>
          <td><span class="badge bg-<?= $roleColor ?>"><?= ucfirst($u['role']) ?></span></td>
          <td style="font-size:12px;color:#6b7280"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
          <td>
            <?php 
              $viewProfileUrl = '';
              if ($u['role'] === 'lecturer') {
                $viewProfileUrl = BASE_URL . '/admin/view_lecturer_profile.php?id=' . $u['id'];
              } elseif ($u['role'] === 'student') {
                $viewProfileUrl = BASE_URL . '/admin/view_student_profile.php?id=' . $u['id'];
              }
            ?>
            <?php if ($viewProfileUrl): ?>
            <a href="<?= $viewProfileUrl ?>" class="btn btn-sm btn-outline-primary me-1">
              <i class="bi bi-eye"></i>
            </a>
            <?php endif; ?>
            <?php if ($u['id'] !== currentUser()['id']): ?>
            <form method="POST" style="display:inline">
              <input type="hidden" name="csrf_token" value="<?= csrfToken() ?>">
              <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
              <input type="hidden" name="action" value="delete">
              <button class="btn btn-sm btn-outline-danger"
                      data-confirm="Delete user <?= sanitize($u['name']) ?>? This cannot be undone.">
                <i class="bi bi-trash"></i>
              </button>
            </form>
            <?php else: ?>
              <span style="font-size:11px;color:#9ca3af">You</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; else: ?>
        <tr><td colspan="5">
          <div class="empty-state"><i class="bi bi-people"></i><p>No users found.</p></div>
        </td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php renderFooter(); ?>
