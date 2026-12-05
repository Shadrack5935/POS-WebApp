<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$user = currentUser();
$pdo = getDB();

$salePk = (int)($_POST['sale_pk'] ?? 0);
$reason = trim($_POST['reason'] ?? '');
$items = $_POST['items'] ?? [];

if (!$salePk || !$items) {
    flash('error', 'Invalid return request.');
    redirect('../returns.php');
}
if ($reason === '') {
    flash('error', 'Please provide a reason for the return.');
    redirect('../returns.php?sale_id=' . $salePk);
}

$pdo->beginTransaction();
try {
    $totalRefund = 0;
    $processedAny = false;

    foreach ($items as $item) {
        $qty = (int)($item['qty'] ?? 0);
        if ($qty <= 0) continue;

        $productName = trim($item['product_name'] ?? '');
        $unitPrice = (int)($item['unit_price'] ?? 0);
        $refundAmount = $qty * $unitPrice;
        $totalRefund += $refundAmount;
        $processedAny = true;

        // Restock the product if it still exists in the catalog
        $prodStmt = $pdo->prepare("SELECT product_pk FROM products WHERE name = ?");
        $prodStmt->execute([$productName]);
        $product = $prodStmt->fetch();
        $productPk = $product['product_pk'] ?? null;
        if ($productPk) {
            $pdo->prepare("UPDATE products SET quantity = quantity + ? WHERE product_pk = ?")
                ->execute([$qty, $productPk]);
        }

        $pdo->prepare(
            "INSERT INTO returns (sale_pk, product_name, quantity, refund_amount, reason, processed_by, return_date)
             VALUES (?,?,?,?,?,?,?)"
        )->execute([$salePk, $productName, $qty, $refundAmount, $reason, $user['username'], date('d-m-Y')]);
    }

    if (!$processedAny) throw new Exception('Enter a quantity greater than zero for at least one item.');

    $pdo->commit();
    logActivity($user['username'], 'RETURN', "Return processed for Sale #$salePk. Refund: " . money($totalRefund) . " | Reason: $reason");
    flash('success', "Return processed. Refunded " . money($totalRefund) . " and restocked items.");
} catch (Exception $ex) {
    $pdo->rollBack();
    flash('error', 'Return failed: ' . $ex->getMessage());
}

redirect('../returns.php?sale_id=' . $salePk);
