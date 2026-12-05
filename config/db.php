<?php
/**
 * Database connection. Edit these four values to match your MySQL setup.
 * Other computers on the shop network reach the app through the server's
 * IP address in the browser; this setting is only for PHP -> MySQL.
 */
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'pharmacy');

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("Database connection failed: " . htmlspecialchars($conn->connect_error) .
        "<br>Check config/db.php, make sure MySQL is running and database_setup.sql has been imported.");
}
$conn->set_charset('utf8mb4');
