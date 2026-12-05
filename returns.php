<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$pageTitle = 'Process Return';
$pdo = getDB();
$user = currentUser();

$saleId = (int)($_GET['sale_id'] ?? 0);
$sale = null;
$lineItems = [];

if ($saleId) {
    $stmt = $pdo->prepare("SELECT * FROM sales WHERE sale_pk = ?");
    $stmt->execute([$saleId]);
    $sale = $stmt->fetch();

    if ($sale) {
        $itemsStmt = $pdo->prepare("SELECT * FROM sale_items WHERE sale_pk = ?");
        $itemsStmt->execute([$saleId]);
        $items = $itemsStmt->fetchAll();

        $returnedStmt = $pdo->prepare(
            "SELECT product_name, COALESCE(SUM(quantity),0) qty FROM returns WHERE sale_pk = ? GROUP BY product_name"
        );
        $returnedStmt->execute([$saleId]);
        $alreadyReturned = array_column($returnedStmt->fetchAll(), 'qty', 'product_name');

        foreach ($items as $it) {
            $returned = (int)($alreadyReturned[$it['product_name']] ?? 0);
            $it['already_returned'] = $returned;
            $it['returnable'] = max(0, $it['quantity'] - $returned);
            $lineItems[] = $it;
        }
    } else {
        flash('error', "Sale #$saleId not found.");
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="card" style="max-width:400px;">
  <form method="get">
    <label>Sale Number</label>
    <div class="form-row" style="align-items:flex-end;">
      <div><input type="number" name="sale_id" min="1" required value="<?= $saleId ?: '' ?>" placeholder="e.g. 42"></div>
      <div style="flex:0;"><button class="btn btn-primary">Find Sale</button></div>
    </div>
  </form>
  <p style="color:var(--text-muted);font-size:.85rem;margin-bottom:0;">
    Tip: the sale number is shown on every receipt and in Sales History.
  </p>
</div>

<?php if ($sale): ?>
<div class="card">
  <h3>Sale #<?= (int)$sale['sale_pk'] ?> &middot; <?= e($sale['sale_date']) ?></h3>
  <p style="color:var(--text-muted);">Total: <?= money($sale['total_paid']) ?> &middot; Served by: <?= e($sale['generated_by']) ?></p>

  <form method="post" action="actions/returns_process.php">
    <input type="hidden" name="sale_pk" value="<?= (int)$sale['sale_pk'] ?>">
    <div class="table-wrap">
    <table>
      <thead><tr><th>Product</th><th>Sold Qty</th><th>Already Returned</th><th>Return Qty</th></tr></thead>
      <tbody>
      <?php foreach ($lineItems as $i => $it): ?>
        <tr>
          <td><?= e($it['product_name']) ?>
            <input type="hidden" name="items[<?= $i ?>][product_name]" value="<?= e($it['product_name']) ?>">
            <input type="hidden" name="items[<?= $i ?>][unit_price]" value="<?= (int)$it['unit_price'] ?>">
          </td>
          <td><?= (int)$it['quantity'] ?></td>
          <td><?= (int)$it['already_returned'] ?></td>
          <td style="width:120px;">
            <input type="number" name="items[<?= $i ?>][qty]" min="0" max="<?= (int)$it['returnable'] ?>"
                   value="0" <?= $it['returnable'] <= 0 ? 'disabled' : '' ?>>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    </div>

    <label>Reason for Return</label>
    <input type="text" name="reason" placeholder="e.g. Wrong item, damaged, customer changed mind" required>

    <button class="btn btn-primary" style="margin-top:16px;">Process Return &amp; Restock</button>
  </form>
</div>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
