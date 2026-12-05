<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$pageTitle = 'My Profile';
$user = currentUser();
$pdo = getDB();

$stmt = $pdo->prepare("SELECT * FROM users WHERE user_pk = ?");
$stmt->execute([$user['user_pk']]);
$me = $stmt->fetch();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = array_map('trim', $_POST);
    if ($data['name'] === '') $errors[] = 'Name is required.';

    if (!$errors) {
        $upd = $pdo->prepare("UPDATE users SET name=?, mobile_number=?, email=?, address=? WHERE user_pk=?");
        $upd->execute([$data['name'], $data['mobile_number'], $data['email'], $data['address'], $user['user_pk']]);

        if (!empty($_POST['new_password'])) {
            $hash = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
            $pdo->prepare("UPDATE users SET password=? WHERE user_pk=?")->execute([$hash, $user['user_pk']]);
        }

        $_SESSION['name'] = $data['name'];
        flash('success', 'Profile updated successfully.');
        redirect('profile.php');
    }
    $me = array_merge($me, $data);
}

include __DIR__ . '/includes/header.php';
?>

<div class="card" style="max-width:520px;">
  <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post">
    <label>Full Name</label>
    <input type="text" name="name" required value="<?= e($me['name']) ?>">
    <label>Username</label>
    <input type="text" value="<?= e($me['username']) ?>" disabled>
    <label>Role</label>
    <input type="text" value="<?= e($me['role']) ?>" disabled>
    <label>Mobile Number</label>
    <input type="text" name="mobile_number" value="<?= e($me['mobile_number']) ?>">
    <label>Email</label>
    <input type="email" name="email" value="<?= e($me['email']) ?>">
    <label>Address</label>
    <input type="text" name="address" value="<?= e($me['address']) ?>">
    <label>New Password (leave blank to keep current)</label>
    <input type="password" name="new_password">
    <button class="btn btn-primary" style="margin-top:20px;">Save Changes</button>
  </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
