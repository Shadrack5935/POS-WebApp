<?php
require_once __DIR__ . '/../includes/functions.php';
requireRole(['admin']);
$user = currentUser();

$id = (int)($_GET['id'] ?? 0);
$stmt = getDB()->prepare("SELECT name FROM products WHERE product_pk = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if ($product) {
    $del = getDB()->prepare("DELETE FROM products WHERE product_pk = ?");
    $del->execute([$id]);
    logActivity($user['username'], 'DELETE_PRODUCT', "Deleted product: {$product['name']} (ID $id)");
    flash('success', "Product \"{$product['name']}\" deleted.");
} else {
    flash('error', 'Product not found.');
}

redirect('../products_list.php');
