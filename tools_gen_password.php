<?php
/**
 * DEVELOPMENT TOOL — Password Hash Generator
 * Delete this file from production!
 * Usage: visit http://localhost/rmu-grading-system/tools_gen_password.php
 */
$passwords = ['Admin@1234', 'Lecturer@1234', 'Student@1234'];
echo '<pre style="font-family:monospace;padding:2rem">';
echo "RMU Password Hash Generator\n";
echo str_repeat('─', 50) . "\n\n";
foreach ($passwords as $pw) {
    $hash = password_hash($pw, PASSWORD_BCRYPT, ['cost' => 12]);
    echo "Password : $pw\n";
    echo "Hash     : $hash\n\n";
}
echo '</pre>';
