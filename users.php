<?php
require_once __DIR__ . '/includes/auth.php';
require_permission('view_users');
$user = current_user();
$action = $_GET['action'] ?? 'list';
$roles = ['Admin', 'Owner', 'Sales Person'];
$errors = [];

if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_permission('manage_users');
    $role = $_POST['role'] ?? ''; $name = trim($_POST['name'] ?? ''); $dob = trim($_POST['dob'] ?? '');
    $mobile = trim($_POST['mobile'] ?? ''); $email = trim($_POST['email'] ?? '');
    $uname = trim($_POST['username'] ?? ''); $pass = $_POST['password'] ?? ''; $addr = trim($_POST['address'] ?? '');

    if (!in_array($role, $roles, true)) $errors[] = 'Invalid role.';
    if (!$name || !$mobile || !$email || !$uname || !$pass || !$addr) $errors[] = 'All fields are required.';
    if (!preg_match('/^[0-9]{10}$/', $mobile)) $errors[] = 'Mobile must be 10 digits.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email.';
    if (!$errors) {
        $chk = $conn->prepare("SELECT COUNT(*) c FROM appuser WHERE userName=?");
        $chk->bind_param('s', $uname); $chk->execute();
        if ($chk->get_result()->fetch_assoc()['c'] > 0) $errors[] = 'That username is already taken.';
        $chk->close();
    }
    if (!$errors) {
        $hash = password_hash($pass, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO appuser(userRole,name,DOB,mobileNumber,email,userName,password,address) VALUES(?,?,?,?,?,?,?,?)");
        $stmt->bind_param('ssssssss', $role, $name, $dob, $mobile, $email, $uname, $hash, $addr);
        $stmt->execute(); $stmt->close();
        log_activity($user['username'], 'ADD_USER', "New user: $uname | Role: $role");
        flash_set("User \"$uname\" added successfully.");
        header('Location: users.php'); exit;
    }
}

if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_permission('manage_users');
    $pk = (int)($_POST['appuser_pk'] ?? 0); $role = $_POST['role'] ?? ''; $name = trim($_POST['name'] ?? '');
    $mobile = trim($_POST['mobile'] ?? ''); $email = trim($_POST['email'] ?? ''); $addr = trim($_POST['address'] ?? '');
    $newpass = $_POST['newpass'] ?? '';

    if (!in_array($role, $roles, true)) $errors[] = 'Invalid role.';
    if (!$name || !$mobile || !$email || !$addr) $errors[] = 'All fields except password are required.';
    if (!preg_match('/^[0-9]{10}$/', $mobile)) $errors[] = 'Mobile must be 10 digits.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email.';
    // never let the logged-in admin demote themselves out of Admin
    if ($pk === (int)$user['id'] && $role !== ROLE_ADMIN) $errors[] = "You can't change your own role.";

    if (!$errors) {
        $stmt = $conn->prepare("UPDATE appuser SET userRole=?,name=?,mobileNumber=?,email=?,address=? WHERE appuser_pk=?");
        $stmt->bind_param('sssssi', $role, $name, $mobile, $email, $addr, $pk);
        $stmt->execute(); $stmt->close();
        if ($newpass !== '') {
            $hash = password_hash($newpass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE appuser SET password=? WHERE appuser_pk=?");
            $stmt->bind_param('si', $hash, $pk); $stmt->execute(); $stmt->close();
        }
        log_activity($user['username'], 'UPDATE_USER', "Updated user id=$pk");
        flash_set('User updated successfully.');
        header('Location: users.php'); exit;
    }
    $action = 'edit'; $_GET['id'] = $pk;
}

require __DIR__ . '/includes/header.php';
foreach ($errors as $e) echo '<div class="alert alert-error">' . h($e) . '</div>';
$v = fn($k, $d = '') => h($_POST[$k] ?? $d);
?>
<?php if ($action === 'add' && can('manage_users')): ?>
  <div class="card">
    <h2>👤 Add User</h2>
    <form method="post" action="users.php?action=add">
      <div class="form-grid">
        <div>
          <label>Role</label><select name="role"><?php foreach ($roles as $r): ?><option value="<?= h($r) ?>" <?= ($_POST['role'] ?? '') === $r ? 'selected' : '' ?>><?= h($r) ?></option><?php endforeach; ?></select>
          <label>Full Name</label><input type="text" name="name" value="<?= $v('name') ?>" required>
          <label>Date of Birth</label><input type="text" name="dob" value="<?= $v('dob') ?>" placeholder="dd-MM-yyyy">
          <label>Mobile (10 digits)</label><input type="text" name="mobile" value="<?= $v('mobile') ?>" required>
        </div>
        <div>
          <label>Email</label><input type="email" name="email" value="<?= $v('email') ?>" required>
          <label>Username</label><input type="text" name="username" value="<?= $v('username') ?>" required>
          <label>Password</label><input type="password" name="password" required>
          <label>Address</label><input type="text" name="address" value="<?= $v('address') ?>" required>
        </div>
      </div>
      <div class="form-actions">
        <button class="btn btn-green" type="submit">Save User</button>
        <a class="btn btn-red" href="users.php">Cancel</a>
      </div>
    </form>
  </div>

<?php elseif ($action === 'edit' && can('manage_users')):
    $pk = (int)($_GET['id'] ?? 0);
    $stmt = $conn->prepare("SELECT * FROM appuser WHERE appuser_pk=?");
    $stmt->bind_param('i', $pk); $stmt->execute();
    $u = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$u) { echo '<div class="alert alert-error">User not found.</div>'; require __DIR__ . '/includes/footer.php'; exit; }
?>
  <div class="card">
    <h2>✏ Update User — <?= h($u['userName']) ?></h2>
    <form method="post" action="users.php?action=edit">
      <input type="hidden" name="appuser_pk" value="<?= (int)$u['appuser_pk'] ?>">
      <div class="form-grid">
        <div>
          <label>Role</label><select name="role"><?php foreach ($roles as $r): ?><option value="<?= h($r) ?>" <?= $r === $u['userRole'] ? 'selected' : '' ?>><?= h($r) ?></option><?php endforeach; ?></select>
          <label>Full Name</label><input type="text" name="name" value="<?= h($u['name']) ?>" required>
          <label>Mobile</label><input type="text" name="mobile" value="<?= h($u['mobileNumber']) ?>" required>
        </div>
        <div>
          <label>Email</label><input type="email" name="email" value="<?= h($u['email']) ?>" required>
          <label>Address</label><input type="text" name="address" value="<?= h($u['address']) ?>" required>
          <label>Reset Password (blank = keep current)</label><input type="password" name="newpass">
        </div>
      </div>
      <p class="muted">Username: <?= h($u['userName']) ?> (cannot be changed)</p>
      <div class="form-actions">
        <button class="btn btn-green" type="submit">Save Changes</button>
        <a class="btn btn-red" href="users.php">Cancel</a>
      </div>
    </form>
  </div>

<?php else:
    $rows = $conn->query("SELECT * FROM appuser ORDER BY name");
?>
  <div class="card">
    <div class="flex-between">
      <h2>👥 Users</h2>
      <?php if (can('manage_users')): ?><a class="btn btn-green" href="users.php?action=add">👤 Add User</a><?php endif; ?>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Name</th><th>Role</th><th>Username</th><th>Mobile</th><th>Email</th><?php if (can('manage_users')): ?><th></th><?php endif; ?></tr></thead>
        <tbody>
        <?php while ($r = $rows->fetch_assoc()): ?>
          <tr>
            <td><?= h($r['name']) ?></td><td><?= h($r['userRole']) ?></td><td><?= h($r['userName']) ?></td>
            <td><?= h($r['mobileNumber']) ?></td><td><?= h($r['email']) ?></td>
            <?php if (can('manage_users')): ?><td><a class="btn btn-sm btn-blue" href="users.php?action=edit&id=<?= (int)$r['appuser_pk'] ?>">Edit</a></td><?php endif; ?>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
