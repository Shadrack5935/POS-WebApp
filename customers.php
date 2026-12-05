<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$pageTitle = 'Customers';
$pdo = getDB();

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmt = $pdo->prepare("SELECT * FROM customers WHERE name LIKE ? OR phone LIKE ? ORDER BY balance_owed DESC, name");
    $like = "%$q%";
    $stmt->execute([$like, $like]);
} else {
    $stmt = $pdo->query("SELECT * FROM customers ORDER BY balance_owed DESC, name");
}
$customers = $stmt->fetchAll();
$totalOwed = array_sum(array_column($customers, 'balance_owed'));

include __DIR__ . '/includes/header.php';
?>

<div class="stat-grid">
  <div class="stat-card <?= $totalOwed > 0 ? 'warn' : '' ?>">
    <div class="label">Total Outstanding Credit</div>
    <div class="value"><?= money($totalOwed) ?></div>
  </div>
  <div class="stat-card">
    <div class="label">Total Customers</div>
    <div class="value"><?= count($customers) ?></div>
  </div>
</div>

<div class="card">
  <form method="get" class="form-row" style="align-items:flex-end;">
    <div><label>Search customers</label><input type="search" name="q" value="<?= e($q) ?>" placeholder="Name or phone"></div>
    <div style="flex:0;"><button class="btn btn-primary">Search</button></div>
    <div style="flex:0;"><a class="btn btn-outline" href="customers.php">Reset</a></div>
    <div style="flex:0;margin-left:auto;"><a class="btn btn-accent" href="customers_add.php">+ Add Customer</a></div>
  </form>
</div>

<div class="card">
  <div class="table-wrap">
  <table>
    <thead><tr><th>Name</th><th>Phone</th><th>Balance Owed</th><th></th></tr></thead>
    <tbody>
    <?php if (!$customers): ?><tr><td colspan="4">No customers yet.</td></tr><?php endif; ?>
    <?php foreach ($customers as $c): ?>
      <tr>
        <td><?= e($c['name']) ?></td>
        <td><?= e($c['phone']) ?></td>
        <td>
          <?php if ($c['balance_owed'] > 0): ?>
            <span class="badge badge-low"><?= money($c['balance_owed']) ?></span>
          <?php else: ?>
            <span class="badge badge-ok">Paid up</span>
          <?php endif; ?>
        </td>
        <td><a class="btn btn-sm btn-outline" href="customer_view.php?id=<?= (int)$c['customer_pk'] ?>">View</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
