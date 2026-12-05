<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$pageTitle = 'Customer Details';
$pdo = getDB();
$user = currentUser();

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM customers WHERE customer_pk = ?");
$stmt->execute([$id]);
$customer = $stmt->fetch();
if (!$customer) { flash('error', 'Customer not found.'); redirect('customers.php'); }

$salesStmt = $pdo->prepare("SELECT * FROM sales WHERE customer_pk = ? ORDER BY sale_pk DESC");
$salesStmt->execute([$id]);
$sales = $salesStmt->fetchAll();

$paymentsStmt = $pdo->prepare("SELECT * FROM customer_payments WHERE customer_pk = ? ORDER BY payment_pk DESC");
$paymentsStmt->execute([$id]);
$payments = $paymentsStmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="stat-grid">
  <div class="stat-card <?= $customer['balance_owed'] > 0 ? 'warn' : '' ?>">
    <div class="label">Current Balance Owed</div>
    <div class="value"><?= money($customer['balance_owed']) ?></div>
  </div>
  <div class="stat-card">
    <div class="label">Phone</div>
    <div class="value" style="font-size:1.1rem;"><?= e($customer['phone'] ?: '—') ?></div>
  </div>
</div>

<h2 style="margin-bottom:4px;"><?= e($customer['name']) ?></h2>
<p style="color:var(--text-muted);margin-top:0;"><?= e($customer['address']) ?></p>

<?php if ($customer['balance_owed'] > 0): ?>
<div class="card" style="max-width:480px;">
  <h3>Record a Payment</h3>
  <form method="post" action="actions/customer_payment_process.php">
    <input type="hidden" name="customer_pk" value="<?= (int)$customer['customer_pk'] ?>">
    <label>Amount Received (<?= e(currencySymbol()) ?>) *</label>
    <input type="number" name="amount" min="1" max="<?= (int)$customer['balance_owed'] ?>" required>
    <label>Notes (optional)</label>
    <input type="text" name="notes" placeholder="e.g. Part payment for last week's goods">
    <button class="btn btn-primary" style="margin-top:16px;">Record Payment</button>
  </form>
</div>
<?php endif; ?>

<div class="card">
  <h3>Sales on Credit</h3>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Sale #</th><th>Date</th><th>Total</th><th>Paid</th><th>Balance</th></tr></thead>
    <tbody>
    <?php $creditSales = array_filter($sales, fn($s) => $s['payment_method'] === 'Credit'); ?>
    <?php if (!$creditSales): ?><tr><td colspan="5">No credit sales for this customer.</td></tr><?php endif; ?>
    <?php foreach ($creditSales as $s): ?>
      <tr>
        <td><a href="bill_view.php?id=<?= (int)$s['sale_pk'] ?>">#<?= (int)$s['sale_pk'] ?></a></td>
        <td><?= e($s['sale_date']) ?></td>
        <td><?= money($s['total_paid']) ?></td>
        <td><?= money($s['amount_paid']) ?></td>
        <td><?= money($s['balance_due']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<div class="card">
  <h3>Payment History</h3>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Date</th><th>Amount</th><th>Received By</th><th>Notes</th></tr></thead>
    <tbody>
    <?php if (!$payments): ?><tr><td colspan="4">No payments recorded yet.</td></tr><?php endif; ?>
    <?php foreach ($payments as $p): ?>
      <tr>
        <td><?= e($p['payment_date']) ?></td>
        <td><?= money($p['amount']) ?></td>
        <td><?= e($p['received_by']) ?></td>
        <td><?= e($p['notes']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
