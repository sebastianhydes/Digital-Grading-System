<?php
require_once __DIR__ . '/config/functions.php';
startSession();
if (isLoggedIn()) {
    $dest = match($_SESSION['role']) {
        'lecturer' => BASE_URL . '/lecturer/dashboard.php',
        'admin'    => BASE_URL . '/admin/dashboard.php',
        default    => BASE_URL . '/student/dashboard.php',
    };
    redirect($dest);
}
redirect(BASE_URL . '/auth/login.php');
