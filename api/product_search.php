<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');
if ($q === '') {
    $stmt = getDB()->query("SELECT product_pk, name, brand, quantity, selling_price FROM products ORDER BY name LIMIT 50");
} else {
    $stmt = getDB()->prepare("SELECT product_pk, name, brand, quantity, selling_price FROM products WHERE name LIKE ? ORDER BY name LIMIT 50");
    $stmt->execute(["%$q%"]);
}
echo json_encode($stmt->fetchAll());
