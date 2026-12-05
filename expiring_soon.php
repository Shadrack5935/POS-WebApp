<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$pageTitle = 'Expiring Soon';
$pdo = getDB();

$days = (int)($_GET['days'] ?? 30);
if ($days <= 0) $days = 30;

$expired = $pdo->query(
    "SELECT * FROM products WHERE expiry_date IS NOT NULL AND expiry_date < CURDATE() ORDER BY expiry_date ASC"
)->fetchAll();

$stmt = $pdo->prepare(
    "SELECT * FROM products
     WHERE expiry_date IS NOT NULL AND expiry_date >= CURDATE() AND expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
     ORDER BY expiry_date ASC"
);
$stmt->execute([$days]);
$expiringSoon = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="card">
  <form method="get" class="form-row" style="align-items:flex-end;">
    <div>
      <label>Show products expiring within</label>
      <select name="days" onchange="this.form.submit()">
        <?php foreach ([7,14,30,60,90] as $d): ?>
          <option value="<?= $d ?>" <?= $days === $d ? 'selected' : '' ?>><?= $d ?> days</option>
        <?php endforeach; ?>
      </select>
    </div>
  </form>
</div>

<div class="card">
  <h3>⛔ Already Expired</h3>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Product</th><th>Category</th><th>Stock on Hand</th><th>Expired On</th></tr></thead>
    <tbody>
    <?php if (!$expired): ?><tr><td colspan="4">No expired products in stock. 🎉</td></tr><?php endif; ?>
    <?php foreach ($expired as $p): ?>
      <tr>
        <td><?= e($p['name']) ?></td>
        <td><?= e($p['category']) ?></td>
        <td><?= (int)$p['quantity'] ?></td>
        <td><span class="badge badge-low"><?= e(date('d M Y', strtotime($p['expiry_date']))) ?></span></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<div class="card">
  <h3>⚠️ Expiring Within <?= (int)$days ?> Days</h3>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Product</th><th>Category</th><th>Stock on Hand</th><th>Expiry Date</th></tr></thead>
    <tbody>
    <?php if (!$expiringSoon): ?><tr><td colspan="4">Nothing expiring in this window.</td></tr><?php endif; ?>
    <?php foreach ($expiringSoon as $p): ?>
      <tr>
        <td><?= e($p['name']) ?></td>
        <td><?= e($p['category']) ?></td>
        <td><?= (int)$p['quantity'] ?></td>
        <td><?= e(date('d M Y', strtotime($p['expiry_date']))) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
