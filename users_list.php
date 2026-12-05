<?php
require_once __DIR__ . '/includes/functions.php';
requireRole(['admin']);
$pageTitle = 'Manage Users';

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmt = getDB()->prepare("SELECT * FROM users WHERE username LIKE ? OR name LIKE ? ORDER BY name");
    $like = "%$q%";
    $stmt->execute([$like, $like]);
} else {
    $stmt = getDB()->query("SELECT * FROM users ORDER BY name");
}
$users = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="card">
  <form method="get" class="form-row" style="align-items:flex-end;">
    <div><label>Search users</label><input type="search" name="q" value="<?= e($q) ?>"></div>
    <div style="flex:0;"><button class="btn btn-primary">Search</button></div>
    <div style="flex:0;"><a class="btn btn-outline" href="users_list.php">Reset</a></div>
    <div style="flex:0;margin-left:auto;"><a class="btn btn-accent" href="users_add.php">+ Add User</a></div>
  </form>
</div>

<div class="card">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Mobile</th><th>Email</th><th></th></tr></thead>
    <tbody>
    <?php if (!$users): ?><tr><td colspan="6">No users found.</td></tr><?php endif; ?>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><?= e($u['name']) ?></td>
        <td><?= e($u['username']) ?></td>
        <td><?= e($u['role']) ?></td>
        <td><?= e($u['mobile_number']) ?></td>
        <td><?= e($u['email']) ?></td>
        <td style="white-space:nowrap;">
          <a class="btn btn-sm btn-outline" href="users_edit.php?id=<?= (int)$u['user_pk'] ?>">Edit</a>
          <?php if ($u['user_pk'] != currentUser()['user_pk']): ?>
          <a class="btn btn-sm btn-danger" href="actions/users_delete.php?id=<?= (int)$u['user_pk'] ?>"
             onclick="return confirm('Delete this user?');">Delete</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
