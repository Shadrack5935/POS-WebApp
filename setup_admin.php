<?php
/**
 * ONE-TIME SETUP. Visit this page once after importing database_setup.sql.
 * It creates (or resets) the default Admin login with a hash made by your PHP.
 * DELETE THIS FILE afterwards - anyone could use it to reset the admin password.
 */
require_once __DIR__ . '/config/db.php';

$username = 'admin';
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

$check = $conn->prepare("SELECT appuser_pk FROM appuser WHERE userName = ?");
$check->bind_param('s', $username);
$check->execute();
$exists = $check->get_result()->fetch_assoc();
$check->close();

if ($exists) {
    $stmt = $conn->prepare("UPDATE appuser SET password = ? WHERE userName = ?");
    $stmt->bind_param('ss', $hash, $username);
    $stmt->execute();
    $msg = "Admin account password reset.";
} else {
    $stmt = $conn->prepare("INSERT INTO appuser (userRole,name,DOB,mobileNumber,email,userName,password,address)
        VALUES ('Admin','System Administrator','','','admin@example.com',?,?,'')");
    $stmt->bind_param('ss', $username, $hash);
    $stmt->execute();
    $msg = "Admin account created.";
}
$stmt->close();
?>
<!DOCTYPE html>
<html><head><meta charset="UTF-8"><title>Admin Setup</title>
<style>body{font-family:Arial,sans-serif;max-width:520px;margin:60px auto;background:#f5fcfc;padding:24px;border:1px solid #b4dcdc;border-radius:8px;}
code{background:#eafefe;padding:2px 6px;border-radius:4px;}</style></head>
<body>
<h2>✅ <?= htmlspecialchars($msg) ?></h2>
<p>Username: <code>admin</code><br>Password: <code>admin123</code></p>
<p><strong>Log in, change this password from My Profile, then delete <code>setup_admin.php</code> from the server.</strong></p>
<p><a href="index.php">Go to Login →</a></p>
</body></html>
