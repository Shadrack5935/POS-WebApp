<?php
require_once __DIR__ . '/includes/functions.php';
requireRole(['admin']);
$pageTitle = 'Shop Settings';
$user = currentUser();

$fields = ['shop_name','shop_type','shop_address','shop_tel','shop_email','shop_tagline','currency_symbol'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($fields as $f) {
        setShopConfig($f, trim($_POST[$f] ?? ''));
    }
    logActivity($user['username'], 'UPDATE_SETTINGS', 'Updated shop settings.');
    flash('success', 'Shop settings updated.');
    redirect('shop_settings.php');
}

$values = [];
foreach ($fields as $f) $values[$f] = shopConfig($f, '');

include __DIR__ . '/includes/header.php';
?>

<div class="card" style="max-width:600px;">
  <form method="post">
    <label>Shop Name</label>
    <input type="text" name="shop_name" value="<?= e($values['shop_name']) ?>">

    <label>Shop Type</label>
    <select name="shop_type">
      <?php foreach (['Retail (General)','Pharmacy','Grocery / Supermarket','Electronics','Hardware','Clothing / Fashion','Restaurant / Food','Other'] as $t): ?>
        <option <?= $values['shop_type'] === $t ? 'selected' : '' ?>><?= $t ?></option>
      <?php endforeach; ?>
    </select>

    <label>Tagline</label>
    <input type="text" name="shop_tagline" value="<?= e($values['shop_tagline']) ?>">

    <div class="form-row">
      <div><label>Phone</label><input type="text" name="shop_tel" value="<?= e($values['shop_tel']) ?>"></div>
      <div><label>Email</label><input type="email" name="shop_email" value="<?= e($values['shop_email']) ?>"></div>
    </div>

    <label>Address</label>
    <input type="text" name="shop_address" value="<?= e($values['shop_address']) ?>">

    <label>Currency Symbol</label>
    <input type="text" name="currency_symbol" value="<?= e($values['currency_symbol']) ?>" placeholder="e.g. GHS, $, £">

    <button class="btn btn-primary" style="margin-top:20px;">Save Settings</button>
  </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
