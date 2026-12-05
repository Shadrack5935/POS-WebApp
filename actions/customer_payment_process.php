<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$user = currentUser();
$pdo = getDB();

$customerPk = (int)($_POST['customer_pk'] ?? 0);
$amount = (int)($_POST['amount'] ?? 0);
$notes = trim($_POST['notes'] ?? '');

$stmt = $pdo->prepare("SELECT * FROM customers WHERE customer_pk = ?");
$stmt->execute([$customerPk]);
$customer = $stmt->fetch();

if (!$customer) {
    flash('error', 'Customer not found.');
    redirect('../customers.php');
}

if ($amount <= 0 || $amount > $customer['balance_owed']) {
    flash('error', 'Enter a valid amount, no more than the outstanding balance.');
    redirect('../customer_view.php?id=' . $customerPk);
}

$pdo->beginTransaction();
try {
    $pdo->prepare("UPDATE customers SET balance_owed = balance_owed - ? WHERE customer_pk = ?")
        ->execute([$amount, $customerPk]);

    $pdo->prepare(
        "INSERT INTO customer_payments (customer_pk, amount, payment_date, received_by, notes)
         VALUES (?,?,?,?,?)"
    )->execute([$customerPk, $amount, date('d-m-Y'), $user['username'], $notes]);

    $pdo->commit();

    logActivity($user['username'], 'CUSTOMER_PAYMENT', "Received " . money($amount) . " from {$customer['name']}");
    flash('success', "Payment of " . money($amount) . " recorded for {$customer['name']}.");
} catch (Exception $ex) {
    $pdo->rollBack();
    flash('error', 'Payment failed: ' . $ex->getMessage());
}

redirect('../customer_view.php?id=' . $customerPk);
