<?php
require_once __DIR__ . '/includes/auth.php';
require_permission('view_analytics');
$sym = currency();

$period = $_GET['period'] ?? 'ALL';
$periods = ['ALL'=>'All Time','TODAY'=>'Today','WEEK'=>'This Week','MONTH'=>'This Month','YEAR'=>'This Year'];
if (!isset($periods[$period])) $period = 'ALL';

// Fixed SQL fragments only (no user input is concatenated)
function period_sql($col, $period) {
    $d = "STR_TO_DATE($col,'%d-%m-%Y')";
    switch ($period) {
        case 'TODAY': return " AND $d = CURDATE()";
        case 'WEEK':  return " AND YEARWEEK($d,1) = YEARWEEK(CURDATE(),1)";
        case 'MONTH': return " AND MONTH($d)=MONTH(CURDATE()) AND YEAR($d)=YEAR(CURDATE())";
        case 'YEAR':  return " AND YEAR($d)=YEAR(CURDATE())";
        default:      return '';
    }
}
$fb = period_sql('billDate', $period);
$fi = period_sql('sale_date', $period);

$summary = $conn->query("SELECT COUNT(*) tx_count, COALESCE(SUM(totalPaid),0) revenue, COALESCE(AVG(totalPaid),0) avg_sale FROM bill WHERE 1=1 $fb")->fetch_assoc();
$topProducts = $conn->query("SELECT product_name, SUM(quantity) total_qty, SUM(total_price) total_rev FROM sale_items WHERE 1=1 $fi GROUP BY product_name ORDER BY total_qty DESC LIMIT 15");
$grandQty = (int)$conn->query("SELECT COALESCE(SUM(quantity),0) g FROM sale_items WHERE 1=1 $fi")->fetch_assoc()['g'] ?: 1;
$staff = $conn->query("SELECT sold_by, COUNT(DISTINCT bill_pk) tx_count, SUM(quantity) units, SUM(total_price) revenue FROM sale_items WHERE 1=1 $fi GROUP BY sold_by ORDER BY revenue DESC");

require __DIR__ . '/includes/header.php';
?>
<div class="card">
  <div class="flex-between">
    <h2>📊 Sales Analytics</h2>
    <form method="get"><select name="period" onchange="this.form.submit()" style="margin:0;">
      <?php foreach ($periods as $k => $label): ?><option value="<?= $k ?>" <?= $k === $period ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?>
    </select></form>
  </div>
  <div class="stat-grid" style="margin-top:16px;">
    <div class="stat-box"><div class="num"><?= h($sym) ?> <?= number_format($summary['revenue']) ?></div><div class="lbl">Total Revenue</div></div>
    <div class="stat-box"><div class="num"><?= h($summary['tx_count']) ?></div><div class="lbl">Transactions</div></div>
    <div class="stat-box"><div class="num"><?= h($sym) ?> <?= number_format($summary['avg_sale']) ?></div><div class="lbl">Avg. Sale</div></div>
  </div>
</div>
<div class="card">
  <h2>🔥 Top-Selling Products</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>Rank</th><th>Product</th><th>Units Sold</th><th>Revenue (<?= h($sym) ?>)</th><th>% of Units</th></tr></thead>
    <tbody>
    <?php if ($topProducts->num_rows === 0): ?><tr><td colspan="5" class="muted">No sales in this period.</td></tr>
    <?php else: $rank = 1; while ($p = $topProducts->fetch_assoc()): ?>
      <tr><td><?= $rank === 1 ? '🏆 1' : $rank ?></td><td><?= h($p['product_name']) ?></td><td><?= h($p['total_qty']) ?></td>
          <td><?= h($sym) ?> <?= number_format($p['total_rev']) ?></td><td><?= round($p['total_qty'] / $grandQty * 100, 1) ?>%</td></tr>
    <?php $rank++; endwhile; endif; ?>
    </tbody></table></div>
</div>
<div class="card">
  <h2>👥 Staff Performance</h2>
  <div class="table-wrap"><table>
    <thead><tr><th>Staff</th><th>Transactions</th><th>Units Sold</th><th>Revenue (<?= h($sym) ?>)</th></tr></thead>
    <tbody>
    <?php if ($staff->num_rows === 0): ?><tr><td colspan="4" class="muted">No sales in this period.</td></tr>
    <?php else: while ($s = $staff->fetch_assoc()): ?>
      <tr><td><?= h($s['sold_by']) ?></td><td><?= h($s['tx_count']) ?></td><td><?= h($s['units']) ?></td><td><?= h($sym) ?> <?= number_format($s['revenue']) ?></td></tr>
    <?php endwhile; endif; ?>
    </tbody></table></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
