<?php
require_once __DIR__ . '/auth.php';

// ---------------------------------------------------------------
// Activity logging (formerly ActivityLogger.java)
// ---------------------------------------------------------------
function logActivity($username, $actionType, $details) {
    $pdo = getDB();
    $stmt = $pdo->prepare(
        "INSERT INTO activity_logs (username, action_type, details, log_date, log_time)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([$username, $actionType, $details, date('d-m-Y'), date('H:i:s')]);
}

// ---------------------------------------------------------------
// Shop configuration (formerly ShopConfig.java)
// ---------------------------------------------------------------
function shopConfig($key, $default = '') {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        $stmt = getDB()->query("SELECT config_key, config_value FROM shop_config");
        foreach ($stmt->fetchAll() as $row) {
            $cache[$row['config_key']] = $row['config_value'];
        }
    }
    return $cache[$key] ?? $default;
}

function setShopConfig($key, $value) {
    $stmt = getDB()->prepare(
        "INSERT INTO shop_config (config_key, config_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE config_value = VALUES(config_value)"
    );
    $stmt->execute([$key, $value]);
}

function currencySymbol() {
    return shopConfig('currency_symbol', 'GHS');
}

function money($amount) {
    return currencySymbol() . ' ' . number_format((float)$amount, 2);
}

// ---------------------------------------------------------------
// Flash messages (session-based, one-time display)
// ---------------------------------------------------------------
function flash($key, $message = null) {
    if ($message !== null) {
        $_SESSION['flash'][$key] = $message;
        return;
    }
    if (!empty($_SESSION['flash'][$key])) {
        $msg = $_SESSION['flash'][$key];
        unset($_SESSION['flash'][$key]);
        return $msg;
    }
    return null;
}

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect($path) {
    header('Location: ' . $path);
    exit;
}

// List of product categories, DB-driven (formerly CategoryManager.java)
function getCategories() {
    $stmt = getDB()->query("SELECT name FROM categories ORDER BY name");
    return array_column($stmt->fetchAll(), 'name');
}
