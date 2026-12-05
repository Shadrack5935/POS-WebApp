<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$pageTitle = 'Update Product';
$user = currentUser();
$pdo = getDB();

$id = (int)($_GET['id'] ?? $_POST['product_pk'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM products WHERE product_pk = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) {
    flash('error', 'Product not found.');
    redirect('products_list.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = array_map('trim', $_POST);

    if ($data['name'] === '') $errors[] = 'Product name is required.';
    if (!ctype_digit($data['quantity'])) $errors[] = 'Quantity must be a whole number.';
    if (!ctype_digit($data['buying_price'])) $errors[] = 'Buying price must be a number.';
    if (!ctype_digit($data['selling_price'])) $errors[] = 'Selling price must be a number.';
    if (!ctype_digit($data['reorder_level'])) $errors[] = 'Reorder level must be a number.';

    if (!$errors) {
        $expiry = $data['expiry_date'] !== '' ? $data['expiry_date'] : null;
        $upd = $pdo->prepare(
            "UPDATE products SET name=?, brand=?, category=?, unit=?, description=?,
             quantity=?, buying_price=?, selling_price=?, expiry_date=?, reorder_level=?
             WHERE product_pk=?"
        );
        $upd->execute([
            $data['name'], $data['brand'], $data['category'], $data['unit'], $data['description'],
            $data['quantity'], $data['buying_price'], $data['selling_price'], $expiry,
            $data['reorder_level'], $id
        ]);

        logActivity($user['username'], 'UPDATE_PRODUCT', "Updated product: {$data['name']} (ID $id)");
        flash('success', 'Product updated successfully.');
        redirect('products_list.php');
    }
    $product = $data;
    $product['product_pk'] = $id;
}

$categories = getCategories();
include __DIR__ . '/includes/header.php';
?>

<div class="card" style="max-width:720px;">
  <?php foreach ($errors as $err): ?>
    <div class="alert alert-error"><?= e($err) ?></div>
  <?php endforeach; ?>

  <form method="post">
    <input type="hidden" name="product_pk" value="<?= (int)$product['product_pk'] ?>">
    <div class="form-row">
      <div>
        <label>Product Name *</label>
        <input type="text" name="name" required value="<?= e($product['name']) ?>">
      </div>
      <div>
        <label>Brand</label>
        <input type="text" name="brand" value="<?= e($product['brand']) ?>">
      </div>
    </div>

    <div class="form-row">
      <div>
        <label>Category</label>
        <select name="category">
          <?php foreach ($categories as $c): ?>
            <option <?= $product['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label>Unit</label>
        <select name="unit">
          <?php foreach (['pcs','kg','g','litre','ml','box','pack','dozen'] as $u): ?>
            <option <?= $product['unit'] === $u ? 'selected' : '' ?>><?= e($u) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-row">
      <div>
        <label>Quantity * <small style="font-weight:400;color:var(--text-muted);">(use <a href="restock.php?id=<?= (int)$product['product_pk'] ?>">Restock</a> to add new stock)</small></label>
        <input type="number" name="quantity" required min="0" value="<?= e($product['quantity']) ?>">
      </div>
      <div>
        <label>Reorder Level</label>
        <input type="number" name="reorder_level" min="0" value="<?= e($product['reorder_level']) ?>">
      </div>
    </div>

    <div class="form-row">
      <div>
        <label>Buying Price (<?= e(currencySymbol()) ?>) *</label>
        <input type="number" name="buying_price" required min="0" value="<?= e($product['buying_price']) ?>">
      </div>
      <div>
        <label>Selling Price (<?= e(currencySymbol()) ?>) *</label>
        <input type="number" name="selling_price" required min="0" value="<?= e($product['selling_price']) ?>">
      </div>
    </div>

    <div class="form-row">
      <div>
        <label>Expiry Date (optional)</label>
        <input type="date" name="expiry_date" value="<?= e($product['expiry_date']) ?>">
      </div>
    </div>

    <label>Description</label>
    <textarea name="description"><?= e($product['description']) ?></textarea>

    <button class="btn btn-primary" style="margin-top:20px;">Save Changes</button>
    <a class="btn btn-outline" style="margin-top:20px;" href="products_list.php">Cancel</a>
  </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
