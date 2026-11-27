<?php
/**
 * Smart Student Career & Internship Management System
 * Database Connection Setup (PDO)
 * Default XAMPP Configuration: Host=localhost, User=root, Pass=empty, DB=career_portal
 */

if (!defined('DB_HOST')) define('DB_HOST', 'localhost');
if (!defined('DB_USER')) define('DB_USER', 'root');
if (!defined('DB_PASS')) define('DB_PASS', '');
if (!defined('DB_NAME')) define('DB_NAME', 'career_portal');

$db_error = null;
$pdo = null;

try {
    // Attempt PDO Connection
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Try auto-creating database if missing
    try {
        $dsn_no_db = "mysql:host=" . DB_HOST . ";charset=utf8mb4";
        $pdo_init = new PDO($dsn_no_db, DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        
        $pdo_init->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo_init->exec("USE `" . DB_NAME . "`");
        
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        
        $query = $pdo->query("SHOW TABLES LIKE 'users'");
        if ($query->rowCount() == 0) {
            $sql_file = __DIR__ . '/../database.sql';
            if (file_exists($sql_file)) {
                $sql = file_get_contents($sql_file);
                $pdo->exec($sql);
            }
        }
    } catch (PDOException $e_inner) {
        $db_error = "Database Connection Failed: Please ensure MySQL is running in XAMPP and database 'career_portal' is imported.";
    }
}

/**
 * Returns active PDO instance
 */
if (!function_exists('getDBConnection')) {
    function getDBConnection() {
        global $pdo, $db_error;
        if (!$pdo && $db_error) {
            die('
            <div style="font-family: system-ui, -apple-system, sans-serif; background: #fff1f2; border: 1px solid #fecdd3; color: #9f1239; padding: 25px; margin: 50px auto; max-width: 600px; border-radius: 12px; box-shadow: 0 10px 15px -3px rgba(0,0,0,0.1);">
                <h3 style="margin-top:0; color: #be123c;">⚠️ Database Connection Notice</h3>
                <p style="margin-bottom: 15px;">Could not connect to MySQL database <strong>career_portal</strong>.</p>
                <hr style="border: 0; border-top: 1px solid #fecdd3; margin: 15px 0;">
                <p><strong>Quick Fix Instructions:</strong></p>
                <ol style="padding-left: 20px; line-height: 1.6;">
                    <li>Open <strong>XAMPP Control Panel</strong> and start <strong>Apache</strong> and <strong>MySQL</strong>.</li>
                    <li>Go to <a href="http://localhost/phpmyadmin" target="_blank" style="color:#be123c; font-weight:bold;">http://localhost/phpmyadmin</a></li>
                    <li>Create a database named <code>career_portal</code>.</li>
                    <li>Import the <code>database.sql</code> file provided in this project root.</li>
                </ol>
            </div>');
        }
        return $pdo;
    }
}
