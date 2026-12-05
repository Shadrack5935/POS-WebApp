<?php
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter username and password.';
    } else {
        $stmt = getDB()->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->execute([$username]);
        $row = $stmt->fetch();

        // Support both hashed passwords and legacy plain-text (for migrated data)
        $valid = $row && (password_verify($password, $row['password']) || $row['password'] === $password);

        if ($valid) {
            $_SESSION['user_pk']  = $row['user_pk'];
            $_SESSION['username'] = $row['username'];
            $_SESSION['role']     = $row['role'];
            $_SESSION['name']     = $row['name'];
            logActivity($username, 'LOGIN', 'Successful login. Role: ' . $row['role']);
            redirect('index.php');
        } else {
            logActivity($username, 'FAILED_LOGIN', 'Failed login attempt for: ' . $username);
            $error = 'Incorrect username or password.';
        }
    }
}

$shopName = shopConfig('shop_name', APP_NAME);
$shopType = shopConfig('shop_type', '');
$tagline  = shopConfig('shop_tagline', '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login · <?= e($shopName) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="login-wrap">
  <div class="login-brand">
    <h1><?= e($shopName) ?></h1>
    <?php if ($shopType): ?><p><?= e($shopType) ?></p><?php endif; ?>
    <?php if ($tagline): ?><p><em><?= e($tagline) ?></em></p><?php endif; ?>
  </div>
  <div class="login-form-wrap">
    <form method="post">
      <h2>Sign In</h2>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <label>Username</label>
      <input type="text" name="username" required autofocus value="<?= e($_POST['username'] ?? '') ?>">
      <label>Password</label>
      <input type="password" name="password" required>
      <button class="btn btn-primary btn-block" style="margin-top:22px;">Login</button>
      <p style="text-align:center;color:#6b7280;font-size:.8rem;margin-top:16px;">
        Default admin login: <b>admin</b> / <b>admin123</b>
      </p>
    </form>
  </div>
</div>
</body>
</html>
