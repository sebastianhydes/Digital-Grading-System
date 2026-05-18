<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'rmu_grading');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');
define('APP_NAME', 'RMU Digital Grading System');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/rmu-grading-system');
define('ACADEMIC_YEAR', '2024/2025');
define('CURRENT_SEMESTER', 'Semester 1');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:2rem;color:#c0392b;"><h2>Database Connection Error</h2><p>Could not connect to MySQL. Check your XAMPP/WAMP and config/db.php.</p><small>' . htmlspecialchars($e->getMessage()) . '</small></div>');
        }
    }
    return $pdo;
}
