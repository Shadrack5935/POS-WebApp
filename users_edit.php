<?php
require_once __DIR__ . '/includes/functions.php';
requireRole(['admin']);
$pageTitle = 'Update User';
$user = currentUser();
$pdo = getDB();

$id = (int)($_GET['id'] ?? $_POST['user_pk'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_pk = ?");
$stmt->execute([$id]);
$target = $stmt->fetch();
if (!$target) { flash('error', 'User not found.'); redirect('users_list.php'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = array_map('trim', $_POST);
    if ($data['name'] === '') $errors[] = 'Name is required.';

    if (!$errors) {
        $upd = $pdo->prepare(
            "UPDATE users SET role=?, name=?, mobile_number=?, email=?, address=? WHERE user_pk=?"
        );
        $upd->execute([$data['role'], $data['name'], $data['mobile_number'], $data['email'], $data['address'], $id]);

        if (!empty($_POST['new_password'])) {
            $hash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password=? WHERE user_pk=?")->execute([$hash, $id]);
        }

        logActivity($user['username'], 'UPDATE_USER', "Updated user: {$target['username']} (ID $id)");
        flash('success', 'User updated successfully.');
        redirect('users_list.php');
    }
    $target = array_merge($target, $data);
}

include __DIR__ . '/includes/header.php';
?>

<div class="card" style="max-width:600px;">
  <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post">
    <input type="hidden" name="user_pk" value="<?= (int)$target['user_pk'] ?>">
    <div class="form-row">
      <div><label>Full Name *</label><input type="text" name="name" required value="<?= e($target['name']) ?>"></div>
      <div>
        <label>Role</label>
        <select name="role">
          <?php foreach (['Owner','Admin','Staff'] as $r): ?>
            <option <?= $target['role'] === $r ? 'selected' : '' ?>><?= $r ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="form-row">
      <div><label>Mobile Number</label><input type="text" name="mobile_number" value="<?= e($target['mobile_number']) ?>"></div>
      <div><label>Email</label><input type="email" name="email" value="<?= e($target['email']) ?>"></div>
    </div>
    <label>Address</label>
    <input type="text" name="address" value="<?= e($target['address']) ?>">

    <label>Username</label>
    <input type="text" value="<?= e($target['username']) ?>" disabled>

    <label>New Password (leave blank to keep current)</label>
    <input type="password" name="new_password">

    <button class="btn btn-primary" style="margin-top:20px;">Save Changes</button>
    <a class="btn btn-outline" style="margin-top:20px;" href="users_list.php">Cancel</a>
  </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
