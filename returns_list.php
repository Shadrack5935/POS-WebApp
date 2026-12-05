<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$pageTitle = 'Returns History';
$pdo = getDB();

$returns = $pdo->query("SELECT * FROM returns ORDER BY return_pk DESC LIMIT 200")->fetchAll();
$totalRefunded = array_sum(array_column($returns, 'refund_amount'));

include __DIR__ . '/includes/header.php';
?>

<div class="stat-grid">
  <div class="stat-card">
    <div class="label">Total Refunded (all time, shown below)</div>
    <div class="value"><?= money($totalRefunded) ?></div>
  </div>
  <div class="stat-card">
    <div class="label">Return Transactions</div>
    <div class="value"><?= count($returns) ?></div>
  </div>
</div>

<div class="card">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Date</th><th>Sale #</th><th>Product</th><th>Qty</th><th>Refund</th><th>Reason</th><th>Processed By</th></tr></thead>
    <tbody>
    <?php if (!$returns): ?><tr><td colspan="7">No returns recorded yet.</td></tr><?php endif; ?>
    <?php foreach ($returns as $r): ?>
      <tr>
        <td><?= e($r['return_date']) ?></td>
        <td><a href="bill_view.php?id=<?= (int)$r['sale_pk'] ?>">#<?= (int)$r['sale_pk'] ?></a></td>
        <td><?= e($r['product_name']) ?></td>
        <td><?= (int)$r['quantity'] ?></td>
        <td><?= money($r['refund_amount']) ?></td>
        <td><?= e($r['reason']) ?></td>
        <td><?= e($r['processed_by']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
