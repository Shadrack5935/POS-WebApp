<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$user = currentUser();

$cart = json_decode($_POST['cart_json'] ?? '[]', true);
if (!is_array($cart) || count($cart) === 0) {
    flash('error', 'Cart is empty.');
    redirect('../sell.php');
}

$paymentMethod = in_array($_POST['payment_method'] ?? 'Cash', ['Cash','Mobile Money','Card','Credit'])
    ? $_POST['payment_method'] : 'Cash';
$customerPk = (int)($_POST['customer_pk'] ?? 0) ?: null;
$amountPaidInput = $_POST['amount_paid'] ?? null;

if ($paymentMethod === 'Credit' && !$customerPk) {
    flash('error', 'Please select a customer for a credit sale.');
    redirect('../sell.php');
}

$pdo = getDB();
$pdo->beginTransaction();

try {
    $total = 0;
    $validated = [];

    foreach ($cart as $item) {
        $pk = (int)$item['product_pk'];
        $qty = (int)$item['qty'];
        if ($qty <= 0) continue;

        $stmt = $pdo->prepare("SELECT name, quantity, selling_price, buying_price FROM products WHERE product_pk = ? FOR UPDATE");
        $stmt->execute([$pk]);
        $product = $stmt->fetch();

        if (!$product) throw new Exception("Product not found (ID $pk).");
        if ($product['quantity'] < $qty) throw new Exception("Not enough stock for \"{$product['name']}\". Available: {$product['quantity']}.");

        $lineTotal = $product['selling_price'] * $qty;
        $total += $lineTotal;
        $validated[] = [
            'product_pk' => $pk,
            'name' => $product['name'],
            'qty' => $qty,
            'unit_price' => $product['selling_price'],
            'cost_price' => $product['buying_price'], // snapshot cost at moment of sale
            'total_price' => $lineTotal,
        ];
    }

    if (!$validated) throw new Exception('No valid items to sell.');

    // Work out how much was actually paid now, and any balance left owing
    $amountPaid = ($amountPaidInput !== null && $amountPaidInput !== '') ? (int)$amountPaidInput : $total;
    if ($paymentMethod !== 'Credit') {
        $amountPaid = $total; // non-credit sales are always paid in full at checkout
    }
    $amountPaid = max(0, min($amountPaid, $total));
    $balanceDue = $total - $amountPaid;

    $saleDate = date('d-m-Y');
    $insSale = $pdo->prepare(
        "INSERT INTO sales (sale_date, total_paid, generated_by, customer_pk, payment_method, amount_paid, balance_due)
         VALUES (?,?,?,?,?,?,?)"
    );
    $insSale->execute([$saleDate, $total, $user['username'], $customerPk, $paymentMethod, $amountPaid, $balanceDue]);
    $salePk = $pdo->lastInsertId();

    $updStock = $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE product_pk = ?");
    $insItem = $pdo->prepare(
        "INSERT INTO sale_items (sale_pk, product_name, quantity, unit_price, cost_price, total_price, sold_by, sale_date)
         VALUES (?,?,?,?,?,?,?,?)"
    );

    foreach ($validated as $v) {
        $updStock->execute([$v['qty'], $v['product_pk']]);
        $insItem->execute([$salePk, $v['name'], $v['qty'], $v['unit_price'], $v['cost_price'], $v['total_price'], $user['username'], $saleDate]);
    }

    // If sold on credit with a balance owing, add it to the customer's tab
    if ($balanceDue > 0 && $customerPk) {
        $pdo->prepare("UPDATE customers SET balance_owed = balance_owed + ? WHERE customer_pk = ?")
            ->execute([$balanceDue, $customerPk]);
    }

    $pdo->commit();

    $logDetail = "Sale #$salePk completed. Total: " . money($total) . " | Items: " . count($validated) . " | Payment: $paymentMethod";
    if ($balanceDue > 0) $logDetail .= " | Balance owed: " . money($balanceDue);
    logActivity($user['username'], 'SELL', $logDetail);

    flash('success', "Sale completed! Total: " . money($total) . ($balanceDue > 0 ? " (Balance owed: " . money($balanceDue) . ")" : ""));
    redirect('../bill_view.php?id=' . $salePk);

} catch (Exception $ex) {
    $pdo->rollBack();
    flash('error', 'Sale failed: ' . $ex->getMessage());
    redirect('../sell.php');
}
