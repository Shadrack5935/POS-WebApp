<?php
require_once __DIR__ . '/includes/functions.php';
requireRole(['admin']);
$pageTitle = 'Add User';
$user = currentUser();

$errors = [];
$old = ['role'=>'Staff','name'=>'','dob'=>'','mobile_number'=>'','email'=>'','username'=>'','address'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = array_map('trim', $_POST);
    $password = $_POST['password'] ?? '';

    if ($old['name'] === '') $errors[] = 'Name is required.';
    if ($old['username'] === '') $errors[] = 'Username is required.';
    if ($password === '') $errors[] = 'Password is required.';

    if (!$errors) {
        $chk = getDB()->prepare("SELECT COUNT(*) c FROM users WHERE username = ?");
        $chk->execute([$old['username']]);
        if ($chk->fetch()['c'] > 0) $errors[] = 'That username is already taken.';
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = getDB()->prepare(
            "INSERT INTO users (role, name, dob, mobile_number, email, username, password, address)
             VALUES (?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([$old['role'], $old['name'], $old['dob'], $old['mobile_number'], $old['email'], $old['username'], $hash, $old['address']]);
        logActivity($user['username'], 'ADD_USER', "Added user: {$old['username']} ({$old['role']})");
        flash('success', "User \"{$old['username']}\" created.");
        redirect('users_list.php');
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="card" style="max-width:600px;">
  <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post">
    <div class="form-row">
      <div>
        <label>Full Name *</label>
        <input type="text" name="name" required value="<?= e($old['name']) ?>">
      </div>
      <div>
        <label>Role *</label>
        <select name="role">
          <?php foreach (['Owner','Admin','Staff'] as $r): ?>
            <option <?= $old['role'] === $r ? 'selected' : '' ?>><?= $r ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div><label>Date of Birth</label><input type="text" name="dob" placeholder="dd-mm-yyyy" value="<?= e($old['dob']) ?>"></div>
      <div><label>Mobile Number</label><input type="text" name="mobile_number" value="<?= e($old['mobile_number']) ?>"></div>
    </div>
    <div class="form-row">
      <div><label>Email</label><input type="email" name="email" value="<?= e($old['email']) ?>"></div>
      <div><label>Address</label><input type="text" name="address" value="<?= e($old['address']) ?>"></div>
    </div>
    <div class="form-row">
      <div><label>Username *</label><input type="text" name="username" required value="<?= e($old['username']) ?>"></div>
      <div><label>Password *</label><input type="password" name="password" required></div>
    </div>
    <button class="btn btn-primary" style="margin-top:20px;">Create User</button>
  </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
