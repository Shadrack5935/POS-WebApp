<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$pageTitle = 'View Products';

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmt = getDB()->prepare("SELECT * FROM products WHERE name LIKE ? OR brand LIKE ? OR category LIKE ? ORDER BY name");
    $like = "%$q%";
    $stmt->execute([$like, $like, $like]);
} else {
    $stmt = getDB()->query("SELECT * FROM products ORDER BY name");
}
$products = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="card">
  <form method="get" class="form-row" style="align-items:flex-end;">
    <div>
      <label>Search products</label>
      <input type="search" name="q" placeholder="Search by name, brand or category" value="<?= e($q) ?>">
    </div>
    <div style="flex:0;">
      <button class="btn btn-primary">Search</button>
    </div>
    <div style="flex:0;">
      <a class="btn btn-outline" href="products_list.php">Reset</a>
    </div>
  </form>
</div>

<div class="card">
  <div class="table-wrap">
  <table>
    <thead>
      <tr>
        <th>Name</th><th>Brand</th><th>Category</th><th>Unit</th>
        <th>Qty</th><th>Buying Price</th><th>Selling Price</th><th>Expiry</th><th>Status</th><th></th>
      </tr>
    </thead>
    <tbody>
    <?php if (!$products): ?>
      <tr><td colspan="10">No products found.</td></tr>
    <?php endif; ?>
    <?php foreach ($products as $p): $low = $p['quantity'] <= $p['reorder_level']; ?>
      <tr>
        <td><?= e($p['name']) ?></td>
        <td><?= e($p['brand']) ?></td>
        <td><?= e($p['category']) ?></td>
        <td><?= e($p['unit']) ?></td>
        <td><?= (int)$p['quantity'] ?></td>
        <td><?= money($p['buying_price']) ?></td>
        <td><?= money($p['selling_price']) ?></td>
        <td><?= $p['expiry_date'] ? e(date('d M Y', strtotime($p['expiry_date']))) : '—' ?></td>
        <td><span class="badge <?= $low ? 'badge-low' : 'badge-ok' ?>"><?= $low ? 'Low Stock' : 'OK' ?></span></td>
        <td style="white-space:nowrap;">
          <a class="btn btn-sm btn-outline" href="products_edit.php?id=<?= (int)$p['product_pk'] ?>">Edit</a>
          <?php if (strtolower(currentUser()['role']) !== 'staff'): ?>
          <a class="btn btn-sm btn-danger" href="actions/products_delete.php?id=<?= (int)$p['product_pk'] ?>"
             onclick="return confirm('Delete this product?');">Delete</a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
