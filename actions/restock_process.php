<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$user = currentUser();
$pdo = getDB();

$productPk = (int)($_POST['product_pk'] ?? 0);
$qty = (int)($_POST['quantity_added'] ?? 0);
$costPrice = trim($_POST['cost_price'] ?? '');
$sellingPrice = trim($_POST['selling_price'] ?? '');
$supplier = trim($_POST['supplier'] ?? '');

if ($productPk <= 0 || $qty <= 0) {
    flash('error', 'Please select a product and enter a quantity greater than zero.');
    redirect('../restock.php');
}

$stmt = $pdo->prepare("SELECT name, buying_price, selling_price FROM products WHERE product_pk = ?");
$stmt->execute([$productPk]);
$product = $stmt->fetch();

if (!$product) {
    flash('error', 'Product not found.');
    redirect('../restock.php');
}

$pdo->beginTransaction();
try {
    $setParts = ['quantity = quantity + ?'];
    $params = [$qty];

    $usedCost = (int)$product['buying_price'];
    if ($costPrice !== '' && ctype_digit($costPrice)) {
        $setParts[] = 'buying_price = ?';
        $params[] = $costPrice;
        $usedCost = (int)$costPrice;
    }

    if ($sellingPrice !== '' && ctype_digit($sellingPrice)) {
        $setParts[] = 'selling_price = ?';
        $params[] = $sellingPrice;
    }

    $params[] = $productPk;
    $pdo->prepare("UPDATE products SET " . implode(', ', $setParts) . " WHERE product_pk = ?")
        ->execute($params);

    $pdo->prepare(
        "INSERT INTO stock_log (product_pk, product_name, quantity_added, supplier, cost_price, restock_date, done_by)
         VALUES (?,?,?,?,?,?,?)"
    )->execute([$productPk, $product['name'], $qty, $supplier ?: null, $usedCost, date('d-m-Y'), $user['username']]);

    $pdo->commit();

    $priceNote = '';
    if ($costPrice !== '' && ctype_digit($costPrice)) $priceNote .= " | New buying price: " . money($costPrice);
    if ($sellingPrice !== '' && ctype_digit($sellingPrice)) $priceNote .= " | New selling price: " . money($sellingPrice);

    logActivity($user['username'], 'RESTOCK', "Restocked {$product['name']} by +$qty" . ($supplier ? " from $supplier" : '') . $priceNote);
    flash('success', "Added $qty units to \"{$product['name']}\"." . ($priceNote ? ' Prices updated.' : ''));
} catch (Exception $ex) {
    $pdo->rollBack();
    flash('error', 'Restock failed: ' . $ex->getMessage());
}

redirect('../restock.php');
