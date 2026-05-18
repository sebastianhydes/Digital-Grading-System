<?php
/**
 * Sidebar navigation — role-aware.
 * Include after requireLogin() so $_SESSION['role'] is set.
 * Variables expected: $activePage (current file path for active-link highlighting)
 */
if (!defined('BASE_URL')) require_once __DIR__ . '/../config/functions.php';

$__user = currentUser();
$__role = $__user['role'];
$__initial = strtoupper(substr($__user['name'], 0, 1));

$__navLinks = [
    'student' => [
        ['href' => BASE_URL . '/student/dashboard.php',  'icon' => 'bi-speedometer2',       'label' => 'Dashboard'],
        ['href' => BASE_URL . '/student/results.php',    'icon' => 'bi-clipboard-data',      'label' => 'My Results'],
        ['href' => BASE_URL . '/student/transcript.php', 'icon' => 'bi-file-earmark-text',   'label' => 'Transcript'],
    ],
    'lecturer' => [
        ['href' => BASE_URL . '/lecturer/dashboard.php',    'icon' => 'bi-speedometer2',     'label' => 'Dashboard'],
        ['href' => BASE_URL . '/lecturer/upload_grade.php', 'icon' => 'bi-upload',           'label' => 'Upload Grades'],
        ['href' => BASE_URL . '/lecturer/edit_grade.php',   'icon' => 'bi-pencil-square',    'label' => 'Edit Grades'],
        ['href' => BASE_URL . '/lecturer/view_grades.php',  'icon' => 'bi-table',            'label' => 'View Grades'],
    ],
    'admin' => [
        ['href' => BASE_URL . '/admin/dashboard.php',       'icon' => 'bi-speedometer2',     'label' => 'Dashboard'],
        ['href' => BASE_URL . '/admin/approve_results.php', 'icon' => 'bi-check2-circle',    'label' => 'Approve Results'],
        ['href' => BASE_URL . '/admin/manage_users.php',    'icon' => 'bi-people',           'label' => 'Manage Users'],
        ['href' => BASE_URL . '/auth/register.php',         'icon' => 'bi-person-plus',      'label' => 'Register User'],
        ['href' => BASE_URL . '/admin/reports.php',         'icon' => 'bi-bar-chart-line',   'label' => 'Reports'],
    ],
];

$__roleColors = ['student' => 'primary', 'lecturer' => 'warning', 'admin' => 'danger'];
$__roleLabels = ['student' => 'Student Portal', 'lecturer' => 'Lecturer Portal', 'admin' => 'Admin Portal'];
$__roleColor  = $__roleColors[$__role] ?? 'secondary';
$__roleLabel  = $__roleLabels[$__role] ?? ucfirst($__role);
$__links      = $__navLinks[$__role] ?? [];
?>
<aside class="rmu-sidebar" id="rmu-sidebar">
  <div class="sidebar-brand">
    <i class="bi bi-anchor"></i>
    <span><?= APP_NAME ?></span>
  </div>
  <div class="sidebar-user">
    <div class="user-avatar"><?= $__initial ?></div>
    <div class="user-info">
      <div class="user-name"><?= sanitize($__user['name']) ?></div>
      <span class="badge bg-<?= $__roleColor ?> rounded-pill user-role"><?= $__roleLabel ?></span>
    </div>
  </div>
  <nav class="sidebar-nav">
    <?php foreach ($__links as $__link):
      $__active = (($activePage ?? '') === $__link['href']) ? ' active' : '';
    ?>
    <a href="<?= $__link['href'] ?>" class="nav-link<?= $__active ?>">
      <i class="bi <?= $__link['icon'] ?>"></i> <?= $__link['label'] ?>
    </a>
    <?php endforeach; ?>
  </nav>
  <div class="sidebar-footer">
    <a href="<?= BASE_URL ?>/auth/logout.php" class="nav-link">
      <i class="bi bi-box-arrow-left"></i> Sign Out
    </a>
  </div>
</aside>
