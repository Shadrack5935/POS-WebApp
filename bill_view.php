<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$pageTitle = 'Receipt';
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM sales WHERE sale_pk = ?");
$stmt->execute([$id]);
$sale = $stmt->fetch();
if (!$sale) {
    flash('error', 'Sale not found.');
    redirect('sales_list.php');
}

$itemsStmt = $pdo->prepare("SELECT * FROM sale_items WHERE sale_pk = ?");
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<style>
@media print {
  .sidebar, .topbar, .no-print { display: none !important; }
  .main { margin-left: 0 !important; }
}
</style>

<div class="card" style="max-width:520px;">
  <div style="text-align:center;">
    <h2 style="margin-bottom:0;"><?= e(shopConfig('shop_name', APP_NAME)) ?></h2>
    <?php if ($addr = shopConfig('shop_address')): ?><p style="margin:2px;color:var(--text-muted);"><?= e($addr) ?></p><?php endif; ?>
    <?php if ($tel = shopConfig('shop_tel')): ?><p style="margin:2px;color:var(--text-muted);">Tel: <?= e($tel) ?></p><?php endif; ?>
    <hr>
    <p>Receipt #<?= (int)$sale['sale_pk'] ?> &middot; <?= e($sale['sale_date']) ?></p>
  </div>

  <table>
    <thead><tr><th>Item</th><th>Qty</th><th>Unit Price</th><th>Total</th></tr></thead>
    <tbody>
    <?php foreach ($items as $it): ?>
      <tr>
        <td><?= e($it['product_name']) ?></td>
        <td><?= (int)$it['quantity'] ?></td>
        <td><?= money($it['unit_price']) ?></td>
        <td><?= money($it['total_price']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>

  <div class="cart-total">Total Paid: <?= money($sale['total_paid']) ?></div>
  <p style="text-align:center;color:var(--text-muted);margin-top:6px;">
    Payment Method: <strong><?= e($sale['payment_method'] ?? 'Cash') ?></strong>
  </p>
  <?php if (($sale['balance_due'] ?? 0) > 0): ?>
    <p style="text-align:center;color:var(--danger);font-weight:600;">
      Amount Paid: <?= money($sale['amount_paid']) ?> &middot; Balance Owed: <?= money($sale['balance_due']) ?>
    </p>
  <?php endif; ?>
  <p style="text-align:center;color:var(--text-muted);margin-top:14px;">Served by: <?= e($sale['generated_by']) ?></p>
  <p style="text-align:center;color:var(--text-muted);">Thank you for your purchase!</p>

  <div class="no-print" style="text-align:center;margin-top:18px;">
    <button class="btn btn-primary" onclick="window.print()">Print Receipt</button>
    <a class="btn btn-outline" href="sales_list.php">Back</a>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
