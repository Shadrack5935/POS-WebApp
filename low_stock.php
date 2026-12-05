<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$pageTitle = 'Low Stock Products';

$products = getDB()->query(
    "SELECT name, quantity, reorder_level FROM products WHERE quantity <= reorder_level ORDER BY quantity ASC"
)->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="card">
  <p style="color:var(--text-muted);">Products at or below their reorder level. Consider restocking these soon.</p>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Product Name</th><th>Current Qty</th><th>Reorder Level</th></tr></thead>
    <tbody>
    <?php if (!$products): ?>
      <tr><td colspan="3">All products are sufficiently stocked. 🎉</td></tr>
    <?php endif; ?>
    <?php foreach ($products as $p): ?>
      <tr>
        <td><?= e($p['name']) ?></td>
        <td><span class="badge badge-low"><?= (int)$p['quantity'] ?></span></td>
        <td><?= (int)$p['reorder_level'] ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
