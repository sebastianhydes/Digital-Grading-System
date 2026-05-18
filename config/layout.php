<?php
require_once __DIR__ . '/functions.php';

function renderHeader(string $title, string $role = ''): void {
    $appName = APP_NAME;
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title} — {$appName}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=DM+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link href="/rmu-grading-system/assets/css/style.css" rel="stylesheet">
</head>
<body>
HTML;
}

function renderNav(string $role, string $activePage): void {
    $user    = currentUser();
    $initial = strtoupper(substr($user['name'], 0, 1));

    $roleLinks = match($role) {
        'student'  => [
            ['href' => '/rmu-grading-system/student/dashboard.php',    'icon' => 'bi-speedometer2',      'label' => 'Dashboard'],
            ['href' => '/rmu-grading-system/student/results.php',      'icon' => 'bi-clipboard-data',    'label' => 'My Results'],
            ['href' => '/rmu-grading-system/student/transcript.php',   'icon' => 'bi-file-earmark-text', 'label' => 'Transcript'],
        ],
        'lecturer' => [
            ['href' => '/rmu-grading-system/lecturer/dashboard.php',    'icon' => 'bi-speedometer2',  'label' => 'Dashboard'],
            ['href' => '/rmu-grading-system/lecturer/upload_grade.php', 'icon' => 'bi-upload',        'label' => 'Upload Grades'],
            ['href' => '/rmu-grading-system/lecturer/edit_grade.php',   'icon' => 'bi-pencil-square', 'label' => 'Edit Grades'],
            ['href' => '/rmu-grading-system/lecturer/view_grades.php',  'icon' => 'bi-table',         'label' => 'View Grades'],
        ],
        'admin'    => [
            ['href' => '/rmu-grading-system/admin/dashboard.php',        'icon' => 'bi-speedometer2',   'label' => 'Dashboard'],
            ['href' => '/rmu-grading-system/admin/approve_results.php',  'icon' => 'bi-check2-circle',  'label' => 'Approve Results'],
            ['href' => '/rmu-grading-system/admin/manage_users.php',     'icon' => 'bi-people',         'label' => 'Manage Users'],
            ['href' => '/rmu-grading-system/admin/manage_courses.php',   'icon' => 'bi-book',           'label' => 'Manage Courses'],
            ['href' => '/rmu-grading-system/admin/reports.php',          'icon' => 'bi-bar-chart-line', 'label' => 'Reports'],
        ],
        default => [],
    };

    // Profile link shown for all roles
    $profileLink = ['href' => '/rmu-grading-system/profile/index.php', 'icon' => 'bi-person-circle', 'label' => 'My Profile'];

    $roleLabel = ['student' => 'Student Portal', 'lecturer' => 'Lecturer Portal', 'admin' => 'Admin Portal'][$role] ?? '';
    $roleColor = ['student' => 'primary', 'lecturer' => 'warning', 'admin' => 'danger'][$role] ?? 'secondary';

    echo '<div class="rmu-wrapper">';

    // ── Sidebar ──
    echo '<aside class="rmu-sidebar">';
    echo '<div class="sidebar-brand"><i class="bi bi-anchor"></i><span>' . APP_NAME . '</span></div>';

    // User pill — clickable to profile
    echo '<a href="/rmu-grading-system/profile/index.php" class="sidebar-user" style="text-decoration:none;">';
    echo '<div class="user-avatar">' . $initial . '</div>';
    echo '<div class="user-info">';
    echo '<div class="user-name">' . sanitize($user['name']) . '</div>';
    echo '<span class="badge bg-' . $roleColor . ' rounded-pill user-role">' . $roleLabel . '</span>';
    echo '</div></a>';

    // Main nav links
    echo '<nav class="sidebar-nav">';
    echo '<div class="nav-section">MENU</div>';
    foreach ($roleLinks as $link) {
        $active = ($link['href'] === $activePage) ? ' active' : '';
        echo '<a href="' . $link['href'] . '" class="nav-link' . $active . '">'
           . '<i class="bi ' . $link['icon'] . '"></i> ' . $link['label'] . '</a>';
    }

    // Account section
    echo '<div class="nav-section" style="margin-top:.75rem;">ACCOUNT</div>';
    $profileActive = ($profileLink['href'] === $activePage) ? ' active' : '';
    echo '<a href="' . $profileLink['href'] . '" class="nav-link' . $profileActive . '">'
       . '<i class="bi ' . $profileLink['icon'] . '"></i> ' . $profileLink['label'] . '</a>';

    echo '</nav>';

    // Sign out
    echo '<div class="sidebar-footer">';
    echo '<a href="/rmu-grading-system/auth/logout.php" class="nav-link">'
       . '<i class="bi bi-box-arrow-left"></i> Sign Out</a>';
    echo '</div>';
    echo '</aside>';

    // ── Main content area ──
    echo '<main class="rmu-main">';
    echo '<div class="rmu-topbar">';
    echo '<span class="topbar-year"><i class="bi bi-calendar3"></i> ' . ACADEMIC_YEAR . ' &mdash; ' . CURRENT_SEMESTER . '</span>';
    // Quick profile link in topbar
    echo '<a href="/rmu-grading-system/profile/index.php" style="text-decoration:none;display:flex;align-items:center;gap:6px;font-size:12px;color:#6b7280;margin-left:1rem;">';
    echo '<div style="width:26px;height:26px;border-radius:50%;background:var(--rmu-navy);color:#fff;font-size:11px;font-weight:600;display:flex;align-items:center;justify-content:center;">' . $initial . '</div>';
    echo sanitize($user['name']);
    echo '</a>';
    echo '</div>';
    echo '<div class="rmu-content">';
}

function renderFooter(): void {
    echo '</div></main></div>';
    echo '<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>';
    echo '<script src="/rmu-grading-system/assets/js/main.js"></script>';
    echo '</body></html>';
}
