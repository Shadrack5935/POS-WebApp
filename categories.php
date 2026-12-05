<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$pageTitle = 'Product Categories';
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    requireRole(['admin']);
    $name = trim($_POST['name'] ?? '');
    if ($name !== '') {
        $chk = $pdo->prepare("SELECT COUNT(*) c FROM categories WHERE LOWER(name)=LOWER(?)");
        $chk->execute([$name]);
        if ($chk->fetch()['c'] > 0) {
            flash('error', "Category \"$name\" already exists.");
        } else {
            $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$name]);
            flash('success', "Category \"$name\" added.");
        }
    }
    redirect('categories.php');
}

if (isset($_GET['delete'])) {
    requireRole(['admin']);
    $pdo->prepare("DELETE FROM categories WHERE category_pk = ?")->execute([(int)$_GET['delete']]);
    flash('success', 'Category removed.');
    redirect('categories.php');
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$isAdmin = strtolower(currentUser()['role']) !== 'staff';
include __DIR__ . '/includes/header.php';
?>

<?php if ($isAdmin): ?>
<div class="card" style="max-width:500px;">
  <h3>Add Category</h3>
  <form method="post" class="form-row" style="align-items:flex-end;">
    <input type="hidden" name="add_category" value="1">
    <div><label>Category Name</label><input type="text" name="name" required></div>
    <div style="flex:0;"><button class="btn btn-primary">Add</button></div>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <div class="table-wrap">
  <table>
    <thead><tr><th>#</th><th>Category Name</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($categories as $i => $c): ?>
      <tr>
        <td><?= $i + 1 ?></td>
        <td><?= e($c['name']) ?></td>
        <td>
          <?php if ($isAdmin): ?>
          <a class="btn btn-sm btn-danger" href="categories.php?delete=<?= (int)$c['category_pk'] ?>"
             onclick="return confirm('Delete this category?');">Delete</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
