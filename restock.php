<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$pageTitle = 'Restock Product';
$pdo = getDB();

$preselectId = (int)($_GET['id'] ?? 0);
$products = $pdo->query("SELECT product_pk, name, quantity, buying_price FROM products ORDER BY name")->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="card" style="max-width:600px;">
  <p style="color:var(--text-muted);margin-top:-6px;">
    Use this when new stock arrives for a product you already sell. This adds to the existing
    quantity and keeps a history of restocks — it won't create a duplicate product.
  </p>
  <form method="post" action="actions/restock_process.php">
    <label>Product *</label>
    <select name="product_pk" required>
      <option value="">Select a product...</option>
      <?php foreach ($products as $p): ?>
        <option value="<?= (int)$p['product_pk'] ?>" data-cost="<?= (int)$p['buying_price'] ?>"
          <?= $preselectId === (int)$p['product_pk'] ? 'selected' : '' ?>>
          <?= e($p['name']) ?> (current stock: <?= (int)$p['quantity'] ?>)
        </option>
      <?php endforeach; ?>
    </select>

    <label>Quantity to Add *</label>
    <input type="number" name="quantity_added" min="1" required>

    <div class="form-row">
      <div>
        <label>New Buying Price (<?= e(currencySymbol()) ?>) — optional</label>
        <input type="number" name="cost_price" min="0" placeholder="Leave blank to keep current price">
      </div>
      <div>
        <label>New Selling Price (<?= e(currencySymbol()) ?>) — optional</label>
        <input type="number" name="selling_price" min="0" placeholder="Leave blank to keep current price">
      </div>
    </div>

    <label>Supplier (optional)</label>
    <input type="text" name="supplier" placeholder="e.g. ABC Distributors">

    <button class="btn btn-primary" style="margin-top:20px;">Add Stock</button>
  </form>
</div>

<div class="card">
  <h3>Recent Restocks</h3>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Date</th><th>Product</th><th>Qty Added</th><th>Supplier</th><th>Done By</th></tr></thead>
    <tbody>
    <?php
    $recent = $pdo->query("SELECT * FROM stock_log ORDER BY stock_log_pk DESC LIMIT 15")->fetchAll();
    if (!$recent): ?>
      <tr><td colspan="5">No restocks recorded yet.</td></tr>
    <?php endif; ?>
    <?php foreach ($recent as $r): ?>
      <tr>
        <td><?= e($r['restock_date']) ?></td>
        <td><?= e($r['product_name']) ?></td>
        <td>+<?= (int)$r['quantity_added'] ?></td>
        <td><?= e($r['supplier'] ?: '—') ?></td>
        <td><?= e($r['done_by']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
