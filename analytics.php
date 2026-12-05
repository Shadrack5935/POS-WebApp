<?php
require_once __DIR__ . '/includes/functions.php';
requireRole(['admin']);
$pageTitle = 'Sales Analytics';
$pdo = getDB();

// ---------------------------------------------------------------
// 1. Work out the date range from the period filter
// ---------------------------------------------------------------
$period = $_GET['period'] ?? 'month';
$customFrom = $_GET['from'] ?? '';
$customTo = $_GET['to'] ?? '';

$today = new DateTime();
switch ($period) {
    case 'today':
        $start = (clone $today);
        $end = (clone $today);
        break;
    case 'week':
        $start = (clone $today)->modify('monday this week');
        $end = (clone $today);
        break;
    case 'year':
        $start = new DateTime($today->format('Y') . '-01-01');
        $end = (clone $today);
        break;
    case 'custom':
        $start = $customFrom ? new DateTime($customFrom) : (clone $today)->modify('-30 days');
        $end = $customTo ? new DateTime($customTo) : (clone $today);
        break;
    case 'month':
    default:
        $period = 'month';
        $start = new DateTime($today->format('Y-m') . '-01');
        $end = (clone $today);
        break;
}
$startSql = $start->format('Y-m-d');
$endSql = $end->format('Y-m-d');
$daySpan = (int)$start->diff($end)->days + 1;

// ---------------------------------------------------------------
// 2. Revenue, Cost of Goods Sold & Profit for the period
//    (cost is approximated using each product's CURRENT buying
//     price, since the historic cost at time of sale isn't stored)
// ---------------------------------------------------------------
$sql = "SELECT COALESCE(SUM(si.total_price),0) AS revenue,
               COALESCE(SUM(si.quantity * si.cost_price),0) AS cost,
               COALESCE(SUM(si.quantity),0) AS units_sold
        FROM sale_items si
        WHERE STR_TO_DATE(si.sale_date,'%d-%m-%Y') BETWEEN STR_TO_DATE(?, '%Y-%m-%d') AND STR_TO_DATE(?, '%Y-%m-%d')";
$stmt = $pdo->prepare($sql);
$stmt->execute([$startSql, $endSql]);
$totals = $stmt->fetch();
$revenue = (float)$totals['revenue'];
$cost = (float)$totals['cost'];
$profit = $revenue - $cost;
$margin = $revenue > 0 ? ($profit / $revenue) * 100 : 0;

$txStmt = $pdo->prepare(
    "SELECT COUNT(*) c, COALESCE(AVG(total_paid),0) avg_sale FROM sales
     WHERE STR_TO_DATE(sale_date,'%d-%m-%Y') BETWEEN STR_TO_DATE(?, '%Y-%m-%d') AND STR_TO_DATE(?, '%Y-%m-%d')"
);
$txStmt->execute([$startSql, $endSql]);
$txInfo = $txStmt->fetch();

// Refunds in the period (reduces effective revenue & profit)
$refundStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(refund_amount),0) refunded, COALESCE(SUM(quantity),0) units_returned
     FROM returns
     WHERE STR_TO_DATE(return_date,'%d-%m-%Y') BETWEEN STR_TO_DATE(?, '%Y-%m-%d') AND STR_TO_DATE(?, '%Y-%m-%d')"
);
$refundStmt->execute([$startSql, $endSql]);
$refundInfo = $refundStmt->fetch();
$totalRefunded = (float)$refundInfo['refunded'];

$netRevenue = $revenue - $totalRefunded;
$netProfit = $profit - $totalRefunded; // conservative: treat refunded amount as pure profit loss
$netMargin = $netRevenue > 0 ? ($netProfit / $netRevenue) * 100 : 0;

// Outstanding credit extended during this period
$creditStmt = $pdo->prepare(
    "SELECT COALESCE(SUM(balance_due),0) outstanding FROM sales
     WHERE STR_TO_DATE(sale_date,'%d-%m-%Y') BETWEEN STR_TO_DATE(?, '%Y-%m-%d') AND STR_TO_DATE(?, '%Y-%m-%d')"
);
$creditStmt->execute([$startSql, $endSql]);
$creditInfo = $creditStmt->fetch();

// ---------------------------------------------------------------
// 3. Revenue trend — grouped by day (short ranges) or by month (long ranges)
// ---------------------------------------------------------------
if ($daySpan <= 31) {
    $groupExpr = "si.sale_date";
    $labelExpr = "si.sale_date";
} else {
    $groupExpr = "DATE_FORMAT(STR_TO_DATE(si.sale_date,'%d-%m-%Y'), '%Y-%m')";
    $labelExpr = $groupExpr;
}
$trendStmt = $pdo->prepare(
    "SELECT $labelExpr AS label, SUM(si.total_price) AS revenue,
            STR_TO_DATE(si.sale_date,'%d-%m-%Y') AS d
     FROM sale_items si
     WHERE STR_TO_DATE(si.sale_date,'%d-%m-%Y') BETWEEN STR_TO_DATE(?, '%Y-%m-%d') AND STR_TO_DATE(?, '%Y-%m-%d')
     GROUP BY $groupExpr
     ORDER BY MIN(STR_TO_DATE(si.sale_date,'%d-%m-%Y')) ASC"
);
$trendStmt->execute([$startSql, $endSql]);
$trend = $trendStmt->fetchAll();
$maxRevenue = 0;
foreach ($trend as $t) $maxRevenue = max($maxRevenue, (float)$t['revenue']);

// ---------------------------------------------------------------
// 4. Best-selling & least-selling products in the period
// ---------------------------------------------------------------
$bestStmt = $pdo->prepare(
    "SELECT product_name, SUM(quantity) qty_sold, SUM(total_price) revenue
     FROM sale_items
     WHERE STR_TO_DATE(sale_date,'%d-%m-%Y') BETWEEN STR_TO_DATE(?, '%Y-%m-%d') AND STR_TO_DATE(?, '%Y-%m-%d')
     GROUP BY product_name ORDER BY qty_sold DESC LIMIT 10"
);
$bestStmt->execute([$startSql, $endSql]);
$bestSellers = $bestStmt->fetchAll();
$maxQty = $bestSellers ? (int)$bestSellers[0]['qty_sold'] : 1;

$worstStmt = $pdo->prepare(
    "SELECT product_name, SUM(quantity) qty_sold, SUM(total_price) revenue
     FROM sale_items
     WHERE STR_TO_DATE(sale_date,'%d-%m-%Y') BETWEEN STR_TO_DATE(?, '%Y-%m-%d') AND STR_TO_DATE(?, '%Y-%m-%d')
     GROUP BY product_name ORDER BY qty_sold ASC LIMIT 10"
);
$worstStmt->execute([$startSql, $endSql]);
$worstSellers = $worstStmt->fetchAll();

// Products with ZERO sales in the period (dead stock — good for decision making)
$deadStmt = $pdo->prepare(
    "SELECT p.name, p.quantity, p.category
     FROM products p
     LEFT JOIN (
        SELECT product_name FROM sale_items
        WHERE STR_TO_DATE(sale_date,'%d-%m-%Y') BETWEEN STR_TO_DATE(?, '%Y-%m-%d') AND STR_TO_DATE(?, '%Y-%m-%d')
        GROUP BY product_name
     ) s ON s.product_name = p.name
     WHERE s.product_name IS NULL
     ORDER BY p.quantity DESC LIMIT 15"
);
$deadStmt->execute([$startSql, $endSql]);
$deadStock = $deadStmt->fetchAll();

// ---------------------------------------------------------------
// 5. Staff performance in the period
// ---------------------------------------------------------------
$staffStmt = $pdo->prepare(
    "SELECT si.sold_by,
            COUNT(DISTINCT si.sale_pk) tx_count,
            SUM(si.total_price) revenue,
            SUM(si.quantity * si.cost_price) cost
     FROM sale_items si
     WHERE STR_TO_DATE(si.sale_date,'%d-%m-%Y') BETWEEN STR_TO_DATE(?, '%Y-%m-%d') AND STR_TO_DATE(?, '%Y-%m-%d')
     GROUP BY si.sold_by ORDER BY revenue DESC"
);
$staffStmt->execute([$startSql, $endSql]);
$staffPerf = $staffStmt->fetchAll();

// ---------------------------------------------------------------
// 6. Stock health flags (negative stock = data problem worth checking)
// ---------------------------------------------------------------
$negativeStock = $pdo->query("SELECT name, quantity FROM products WHERE quantity < 0")->fetchAll();

// Customers with the largest outstanding balances (all-time, not period-limited)
$topDebtors = $pdo->query(
    "SELECT name, phone, balance_owed FROM customers WHERE balance_owed > 0 ORDER BY balance_owed DESC LIMIT 10"
)->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<div class="card">
  <form method="get" class="form-row" style="align-items:flex-end;">
    <div>
      <label>Period</label>
      <select name="period" onchange="this.form.submit()">
        <option value="today" <?= $period==='today'?'selected':'' ?>>Today</option>
        <option value="week" <?= $period==='week'?'selected':'' ?>>This Week</option>
        <option value="month" <?= $period==='month'?'selected':'' ?>>This Month</option>
        <option value="year" <?= $period==='year'?'selected':'' ?>>This Year</option>
        <option value="custom" <?= $period==='custom'?'selected':'' ?>>Custom Range</option>
      </select>
    </div>
    <?php if ($period === 'custom'): ?>
    <div><label>From</label><input type="date" name="from" value="<?= e($customFrom ?: $startSql) ?>"></div>
    <div><label>To</label><input type="date" name="to" value="<?= e($customTo ?: $endSql) ?>"></div>
    <div style="flex:0;"><button class="btn btn-primary">Apply</button></div>
    <?php endif; ?>
  </form>
  <p style="color:var(--text-muted);margin-bottom:0;margin-top:10px;">
    Showing <?= e($start->format('d M Y')) ?> &rarr; <?= e($end->format('d M Y')) ?>
  </p>
</div>

<div class="stat-grid">
  <div class="stat-card">
    <div class="label">Revenue (gross)</div>
    <div class="value"><?= money($revenue) ?></div>
  </div>
  <div class="stat-card">
    <div class="label">Cost of Goods Sold</div>
    <div class="value"><?= money($cost) ?></div>
  </div>
  <div class="stat-card <?= $totalRefunded > 0 ? 'warn' : '' ?>">
    <div class="label">Refunds</div>
    <div class="value"><?= money($totalRefunded) ?></div>
  </div>
  <div class="stat-card <?= $netProfit < 0 ? 'danger' : '' ?>">
    <div class="label">Net Profit (after refunds)</div>
    <div class="value"><?= money($netProfit) ?></div>
  </div>
  <div class="stat-card">
    <div class="label">Net Profit Margin</div>
    <div class="value"><?= number_format($netMargin, 1) ?>%</div>
  </div>
  <div class="stat-card">
    <div class="label">Transactions</div>
    <div class="value"><?= (int)$txInfo['c'] ?></div>
  </div>
  <div class="stat-card">
    <div class="label">Avg Sale Value</div>
    <div class="value"><?= money($txInfo['avg_sale']) ?></div>
  </div>
  <div class="stat-card <?= $creditInfo['outstanding'] > 0 ? 'warn' : '' ?>">
    <div class="label">New Credit Extended</div>
    <div class="value"><?= money($creditInfo['outstanding']) ?></div>
  </div>
</div>

<div class="card">
  <h3>Revenue Trend</h3>
  <?php if (!$trend): ?>
    <p style="color:var(--text-muted);">No sales recorded in this period yet.</p>
  <?php else: ?>
    <div style="display:flex;align-items:flex-end;gap:8px;height:180px;overflow-x:auto;padding-top:10px;">
      <?php foreach ($trend as $t):
        $h = $maxRevenue > 0 ? max(4, round(((float)$t['revenue'] / $maxRevenue) * 150)) : 4;
        $label = $daySpan <= 31 ? substr($t['label'], 0, 5) : date('M Y', strtotime($t['label'] . '-01'));
      ?>
        <div style="flex:0 0 auto;text-align:center;min-width:34px;">
          <div title="<?= e(money($t['revenue'])) ?>"
               style="height:<?= $h ?>px;width:26px;background:var(--primary);border-radius:4px 4px 0 0;margin:0 auto;"></div>
          <div style="font-size:.68rem;color:var(--text-muted);margin-top:4px;white-space:nowrap;"><?= e($label) ?></div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<div class="form-row">
  <div class="card" style="flex:1;min-width:320px;">
    <h3>🔥 Best-Selling Products</h3>
    <div class="table-wrap">
    <table>
      <thead><tr><th>Product</th><th>Qty Sold</th><th>Revenue</th><th></th></tr></thead>
      <tbody>
      <?php if (!$bestSellers): ?><tr><td colspan="4">No sales data yet.</td></tr><?php endif; ?>
      <?php foreach ($bestSellers as $b): $w = round(((int)$b['qty_sold'] / max(1,$maxQty)) * 100); ?>
        <tr>
          <td><?= e($b['product_name']) ?></td>
          <td><?= (int)$b['qty_sold'] ?></td>
          <td><?= money($b['revenue']) ?></td>
          <td style="width:100px;"><div style="background:var(--accent);height:8px;border-radius:4px;width:<?= $w ?>%;"></div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>

  <div class="card" style="flex:1;min-width:320px;">
    <h3>🐌 Slow-Moving Products</h3>
    <p style="color:var(--text-muted);font-size:.85rem;margin-top:-8px;">Sold, but the least in this period — consider a promotion or discount.</p>
    <div class="table-wrap">
    <table>
      <thead><tr><th>Product</th><th>Qty Sold</th><th>Revenue</th></tr></thead>
      <tbody>
      <?php if (!$worstSellers): ?><tr><td colspan="3">No sales data yet.</td></tr><?php endif; ?>
      <?php foreach ($worstSellers as $w): ?>
        <tr>
          <td><?= e($w['product_name']) ?></td>
          <td><?= (int)$w['qty_sold'] ?></td>
          <td><?= money($w['revenue']) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>
  </div>
</div>

<div class="card">
  <h3>💤 Not Sold At All In This Period (Dead Stock)</h3>
  <p style="color:var(--text-muted);font-size:.85rem;margin-top:-8px;">
    These products didn't sell a single unit in the selected range but still have stock tied up — good candidates to discount, bundle, or stop reordering.
  </p>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Product</th><th>Category</th><th>Stock on Hand</th></tr></thead>
    <tbody>
    <?php if (!$deadStock): ?><tr><td colspan="3">Every product sold at least once in this period. 🎉</td></tr><?php endif; ?>
    <?php foreach ($deadStock as $d): ?>
      <tr>
        <td><?= e($d['name']) ?></td>
        <td><?= e($d['category']) ?></td>
        <td><?= (int)$d['quantity'] ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<div class="card">
  <h3>👥 Staff Performance</h3>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Staff</th><th>Transactions</th><th>Revenue</th><th>Profit Generated</th></tr></thead>
    <tbody>
    <?php if (!$staffPerf): ?><tr><td colspan="4">No sales data yet.</td></tr><?php endif; ?>
    <?php foreach ($staffPerf as $s): $p = (float)$s['revenue'] - (float)$s['cost']; ?>
      <tr>
        <td><?= e($s['sold_by']) ?></td>
        <td><?= (int)$s['tx_count'] ?></td>
        <td><?= money($s['revenue']) ?></td>
        <td><?= money($p) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<div class="card">
  <h3>💳 Customers Owing the Most</h3>
  <p style="color:var(--text-muted);font-size:.85rem;margin-top:-8px;">All-time outstanding balances — good for deciding who to follow up with for repayment.</p>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Customer</th><th>Phone</th><th>Balance Owed</th><th></th></tr></thead>
    <tbody>
    <?php if (!$topDebtors): ?><tr><td colspan="4">No outstanding customer balances. 🎉</td></tr><?php endif; ?>
    <?php foreach ($topDebtors as $d): ?>
      <tr>
        <td><?= e($d['name']) ?></td>
        <td><?= e($d['phone']) ?></td>
        <td><span class="badge badge-low"><?= money($d['balance_owed']) ?></span></td>
        <td><a class="btn btn-sm btn-outline" href="customers.php?q=<?= urlencode($d['name']) ?>">View</a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>

<?php if ($negativeStock): ?>
<div class="card">
  <h3>⚠️ Stock Data Warnings</h3>
  <p style="color:var(--text-muted);font-size:.85rem;margin-top:-8px;">
    These products show negative stock — usually means a sale was recorded without enough matching stock added, or a manual adjustment issue. Worth double-checking.
  </p>
  <div class="table-wrap">
  <table>
    <thead><tr><th>Product</th><th>Recorded Quantity</th></tr></thead>
    <tbody>
    <?php foreach ($negativeStock as $n): ?>
      <tr><td><?= e($n['name']) ?></td><td class="badge badge-low"><?= (int)$n['quantity'] ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
