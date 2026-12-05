<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$pageTitle = 'Add Product';
$user = currentUser();

$errors = [];
$old = ['name'=>'','brand'=>'','category'=>'General','unit'=>'pcs','quantity'=>'','buying_price'=>'',
        'selling_price'=>'','expiry_date'=>'','reorder_level'=>'5','description'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = array_map('trim', $_POST);

    if ($old['name'] === '') $errors[] = 'Product name is required.';
    if ($old['brand'] === '') $errors[] = 'Brand is required.';
    if (!ctype_digit($old['quantity'])) $errors[] = 'Quantity must be a whole number.';
    if (!ctype_digit($old['buying_price'])) $errors[] = 'Buying price must be a number.';
    if (!ctype_digit($old['selling_price'])) $errors[] = 'Selling price must be a number.';
    if ($old['reorder_level'] === '') $old['reorder_level'] = '5';
    if (!ctype_digit($old['reorder_level'])) $errors[] = 'Reorder level must be a number.';

    if (!$errors) {
        $pdo = getDB();
        $chk = $pdo->prepare("SELECT COUNT(*) c FROM products WHERE LOWER(name)=LOWER(?)");
        $chk->execute([$old['name']]);
        if ($chk->fetch()['c'] > 0) {
            $errors[] = "A product named \"{$old['name']}\" already exists. Use Edit Product instead.";
        }
    }

    if (!$errors) {
        $expiry = $old['expiry_date'] !== '' ? $old['expiry_date'] : null;
        $stmt = getDB()->prepare(
            "INSERT INTO products (name, brand, category, unit, description, quantity, buying_price, selling_price, expiry_date, reorder_level)
             VALUES (?,?,?,?,?,?,?,?,?,?)"
        );
        $stmt->execute([
            $old['name'], $old['brand'], $old['category'], $old['unit'], $old['description'],
            $old['quantity'], $old['buying_price'], $old['selling_price'], $expiry, $old['reorder_level']
        ]);

        logActivity($user['username'], 'ADD_PRODUCT',
            "Added: {$old['name']} | Brand: {$old['brand']} | Category: {$old['category']} | Qty: {$old['quantity']} | Sell: " . money($old['selling_price']));

        flash('success', "Product \"{$old['name']}\" added successfully!");
        redirect('products_add.php');
    }
}

$categories = getCategories();
include __DIR__ . '/includes/header.php';
?>

<div class="card" style="max-width:720px;">
  <?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
  <?php endforeach; ?>

  <form method="post">
    <div class="form-row">
      <div>
        <label>Product Name *</label>
        <input type="text" name="name" required value="<?= e($old['name']) ?>">
      </div>
      <div>
        <label>Brand *</label>
        <input type="text" name="brand" required value="<?= e($old['brand']) ?>">
      </div>
    </div>

    <div class="form-row">
      <div>
        <label>Category</label>
        <select name="category">
          <?php foreach ($categories as $c): ?>
            <option <?= $old['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Unit</label>
        <select name="unit">
          <?php foreach (['pcs','kg','g','litre','ml','box','pack','dozen'] as $u): ?>
            <option <?= $old['unit'] === $u ? 'selected' : '' ?>><?= e($u) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-row">
      <div>
        <label>Quantity *</label>
        <input type="number" name="quantity" required min="0" value="<?= e($old['quantity']) ?>">
      </div>
      <div>
        <label>Reorder Level</label>
        <input type="number" name="reorder_level" min="0" value="<?= e($old['reorder_level']) ?>">
      </div>
    </div>

    <div class="form-row">
      <div>
        <label>Buying Price (<?= e(currencySymbol()) ?>) *</label>
        <input type="number" name="buying_price" required min="0" value="<?= e($old['buying_price']) ?>">
      </div>
      <div>
        <label>Selling Price (<?= e(currencySymbol()) ?>) *</label>
        <input type="number" name="selling_price" required min="0" value="<?= e($old['selling_price']) ?>">
      </div>
    </div>

    <div class="form-row">
      <div>
        <label>Expiry Date (optional)</label>
        <input type="date" name="expiry_date" value="<?= e($old['expiry_date']) ?>">
      </div>
    </div>

    <label>Description</label>
    <textarea name="description"><?= e($old['description']) ?></textarea>

    <button class="btn btn-primary" style="margin-top:20px;">Add Product</button>
  </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
