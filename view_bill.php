<?php
require_once __DIR__ . '/includes/auth.php';
require_permission('view_bills');
$id = (int)($_GET['id'] ?? 0);
$fresh = isset($_GET['fresh']);

$stmt = $conn->prepare("SELECT * FROM bill WHERE bill_pk = ?");
$stmt->bind_param('i', $id); $stmt->execute();
$bill = $stmt->get_result()->fetch_assoc(); $stmt->close();

if (!$bill) {
    require __DIR__ . '/includes/header.php';
    echo '<div class="alert alert-error">Bill not found.</div>';
    require __DIR__ . '/includes/footer.php'; exit;
}
$stmt = $conn->prepare("SELECT * FROM sale_items WHERE bill_pk = ?");
$stmt->bind_param('i', $id); $stmt->execute();
$items = $stmt->get_result();

$sym = currency();
$shopName = shop_get('shop_name', 'POS System');
$shopAddr = shop_get('shop_address', ''); $shopTel = shop_get('shop_tel', '');
require __DIR__ . '/includes/header.php';
?>
<?php if ($fresh): ?><div class="alert alert-success no-print">✅ Sale completed — Bill #<?= h($bill['bill_pk']) ?></div><?php endif; ?>
<div class="card" style="max-width:480px;margin:0 auto;">
  <div style="text-align:center;margin-bottom:14px;">
    <h2 style="margin-bottom:2px;"><?= h($shopName) ?></h2>
    <?php if ($shopAddr): ?><div class="muted"><?= h($shopAddr) ?></div><?php endif; ?>
    <?php if ($shopTel): ?><div class="muted">Tel: <?= h($shopTel) ?></div><?php endif; ?>
  </div>
  <hr>
  <p><strong>Bill No:</strong> #<?= h($bill['bill_pk']) ?><br>
     <strong>Date:</strong> <?= h($bill['billDate']) ?><br>
     <strong>Served By:</strong> <?= h($bill['generatedBy']) ?></p>
  <table>
    <thead><tr><th>Item</th><th>Qty</th><th>Unit</th><th>Total</th></tr></thead>
    <tbody>
    <?php while ($it = $items->fetch_assoc()): ?>
      <tr><td><?= h($it['product_name']) ?></td><td><?= h($it['quantity']) ?></td>
          <td><?= h($sym) ?> <?= number_format($it['unit_price']) ?></td>
          <td><?= h($sym) ?> <?= number_format($it['total_price']) ?></td></tr>
    <?php endwhile; ?>
    </tbody>
  </table>
  <hr>
  <div style="text-align:right;font-size:20px;font-weight:bold;">TOTAL: <?= h($sym) ?> <?= number_format($bill['totalPaid']) ?></div>
  <p class="muted" style="text-align:center;margin-top:18px;">Thank you for your patronage!</p>
  <div class="form-actions no-print" style="justify-content:center;margin-top:16px;">
    <button class="btn" onclick="window.print()">🖨 Print Receipt</button>
    <a class="btn btn-accent" href="bills.php">Back to Bills</a>
    <?php if (can('sell')): ?><a class="btn btn-green" href="sell.php">New Sale</a><?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
