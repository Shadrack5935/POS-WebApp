<?php
require_once __DIR__ . '/includes/auth.php';
require_permission('view_lowstock');
$threshold = max(0, (int)($_GET['threshold'] ?? 10));

$stmt = $conn->prepare("SELECT name, quantity FROM medicine WHERE quantity <= ? ORDER BY quantity ASC, name");
$stmt->bind_param('i', $threshold); $stmt->execute();
$rows = $stmt->get_result();

require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <h2>⚠️ Low Stock Alerts</h2>
  <form method="get" class="filter-bar">
    <div><label>Alert when quantity ≤</label><input type="number" name="threshold" value="<?= h($threshold) ?>" min="0" style="width:100px;"></div>
    <div><button class="btn" type="submit">Refresh</button></div>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Product</th><th>Quantity</th><th>Status</th></tr></thead>
      <tbody>
      <?php if ($rows->num_rows === 0): ?>
        <tr><td colspan="3" class="muted">Nothing is running low. 🎉</td></tr>
      <?php else: while ($r = $rows->fetch_assoc()):
        $out = $r['quantity'] <= 0; ?>
        <tr><td><?= h($r['name']) ?></td><td><?= h($r['quantity']) ?></td>
            <td><span class="badge <?= $out ? 'badge-red' : 'badge-orange' ?>"><?= $out ? 'OUT OF STOCK' : 'LOW' ?></span></td></tr>
      <?php endwhile; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
