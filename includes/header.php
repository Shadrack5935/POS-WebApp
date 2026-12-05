<?php
// Expects $pageTitle to be set by the including page.
require_once __DIR__ . '/functions.php';
requireLogin();
$user = currentUser();
$shopName = shopConfig('shop_name', APP_NAME);
$currentFile = basename($_SERVER['SCRIPT_NAME']);

function navLink($file, $label, $icon, $currentFile) {
    $active = $currentFile === $file ? 'active' : '';
    echo "<a class=\"$active\" href=\"$file\">$icon $label</a>";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'Dashboard') ?> · <?= e($shopName) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar" id="sidebar">
    <div class="brand"><?= e($shopName) ?><small><?= e(shopConfig('shop_type', 'Retail')) ?></small></div>
    <nav>
      <?php navLink('index.php', 'Dashboard', '🏠', $currentFile); ?>

      <div class="section-label">Inventory</div>
      <?php navLink('products_list.php', 'View Products', '📦', $currentFile); ?>
      <?php navLink('products_add.php', 'Add Product', '➕', $currentFile); ?>
      <?php navLink('restock.php', 'Restock', '📥', $currentFile); ?>
      <?php navLink('low_stock.php', 'Low Stock', '⚠️', $currentFile); ?>
      <?php navLink('expiring_soon.php', 'Expiring Soon', '⏳', $currentFile); ?>
      <?php navLink('categories.php', 'Categories', '🏷️', $currentFile); ?>

      <div class="section-label">Sales</div>
      <?php navLink('sell.php', 'Sell Product', '🛒', $currentFile); ?>
      <?php navLink('sales_list.php', 'Sales History', '🧾', $currentFile); ?>
      <?php navLink('returns.php', 'Process Return', '↩️', $currentFile); ?>
      <?php navLink('returns_list.php', 'Returns History', '📋', $currentFile); ?>
      <?php navLink('customers.php', 'Customers & Credit', '🧍', $currentFile); ?>

      <?php if (strtolower($user['role']) !== 'staff'): ?>
      <?php navLink('analytics.php', 'Analytics', '📊', $currentFile); ?>
      <div class="section-label">Administration</div>
      <?php navLink('users_list.php', 'Manage Users', '👥', $currentFile); ?>
      <?php navLink('system_logs.php', 'Activity Logs', '📜', $currentFile); ?>
      <?php navLink('shop_settings.php', 'Shop Settings', '⚙️', $currentFile); ?>
      <?php endif; ?>

      <div class="section-label">Account</div>
      <?php navLink('profile.php', 'My Profile', '🙍', $currentFile); ?>
      <a href="logout.php">🚪 Logout</a>
    </nav>
  </aside>

  <div class="main">
    <div class="topbar">
      <div style="display:flex;align-items:center;gap:12px;">
        <button class="menu-toggle" onclick="document.getElementById('sidebar').classList.toggle('open')">☰</button>
        <div class="page-title"><?= e($pageTitle ?? '') ?></div>
      </div>
      <div class="user-chip">
        <span><?= e($user['name']) ?></span>
        <span class="role-badge"><?= e($user['role']) ?></span>
      </div>
    </div>
    <div class="content">
<?php
foreach (['success', 'error', 'info'] as $type) {
    if ($msg = flash($type)) {
        echo '<div class="alert alert-' . $type . '">' . e($msg) . '</div>';
    }
}
