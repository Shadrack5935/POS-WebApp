<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$user = current_user();
require __DIR__ . '/includes/header.php';

function tile($href, $emoji, $label, $color) {
    echo '<a class="tile" style="background:' . $color . '" href="' . h($href) . '">'
       . '<span class="emoji">' . $emoji . '</span><span>' . h($label) . '</span></a>';
}
?>
<?php if ($user['role'] === ROLE_OWNER): ?>
  <div class="card" style="background:#f0faf0;border-color:#b4dcb4;">
    ℹ️ <strong>Owner Dashboard</strong> — view-only access. To make changes to products, users or sales, ask your Admin.
  </div>
  <div class="section-label">📊 Business Intelligence — Reports &amp; Insights</div>
  <div class="tile-grid">
    <?php tile('sales_analytics.php','📊','Sales Analytics','#006450'); ?>
    <?php tile('system_logs.php','📋','System Logs','#006478'); ?>
    <?php tile('lowstock.php','⚠️','Low Stock Alerts','#a02828'); ?>
  </div>
  <div class="section-label">📦 Stock &amp; Sales — View Only</div>
  <div class="tile-grid">
    <?php tile('medicines.php','📦','View Products','var(--accent)'); ?>
    <?php tile('bills.php','🧾','View Bills','var(--btn-orange)'); ?>
    <?php tile('users.php','👥','View Staff','var(--btn-blue)'); ?>
  </div>
  <div class="section-label">⚙ Settings</div>
  <div class="tile-grid">
    <?php tile('shop_settings.php','⚙️','Shop Settings','#464682'); ?>
    <?php tile('profile.php','🪪','My Profile','#3c5a96'); ?>
  </div>

<?php elseif ($user['role'] === ROLE_ADMIN): ?>
  <div class="tile-grid">
    <?php tile('users.php?action=add','👤','Add User','var(--primary)'); ?>
    <?php tile('users.php','👥','View Users','var(--accent)'); ?>
    <?php tile('profile.php','🪪','My Profile','var(--btn-orange)'); ?>
    <?php tile('medicines.php?action=add','➕','Add Product','var(--primary)'); ?>
    <?php tile('medicines.php','📦','View Products','var(--accent)'); ?>
    <?php tile('sell.php','🛒','Sell Product','var(--btn-green)'); ?>
    <?php tile('bills.php','🧾','View Bills','var(--btn-orange)'); ?>
    <?php tile('lowstock.php','⚠️','Low Stock','#a02828'); ?>
    <?php tile('system_logs.php','📋','System Logs','#006478'); ?>
    <?php tile('sales_analytics.php','📊','Sales Analytics','#643c00'); ?>
    <?php tile('shop_settings.php','⚙️','Shop Settings','#464682'); ?>
    <?php tile('categories.php','🗂️','Categories','#3c6e50'); ?>
  </div>

<?php else: /* Sales Person */ ?>
  <div class="tile-grid">
    <?php tile('medicines.php?action=add','➕','Add Product','var(--primary)'); ?>
    <?php tile('medicines.php','📦','View Products','var(--accent)'); ?>
    <?php tile('sell.php','🛒','Sell Product','var(--btn-green)'); ?>
    <?php tile('bills.php','🧾','View Bills','var(--btn-orange)'); ?>
    <?php tile('lowstock.php','⚠️','Low Stock','#a02828'); ?>
    <?php tile('profile.php','🪪','My Profile','#3c5a96'); ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
