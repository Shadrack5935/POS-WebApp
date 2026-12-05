<?php
require_once __DIR__ . '/includes/auth.php';
require_permission('view_products');
$user = current_user();
$sym = currency();
$action = $_GET['action'] ?? 'list';
$units = ['Piece','Pack','Box','Bottle','Sachet','Carton','Kg','Litre','Dozen'];
$errors = [];

// ── Add ──
if ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_permission('manage_products');
    $name = trim($_POST['name'] ?? ''); $brand = trim($_POST['brand'] ?? '');
    $category = trim($_POST['category'] ?? ''); $unit = trim($_POST['unit'] ?? '');
    $desc = trim($_POST['description'] ?? ''); $qty = $_POST['quantity'] ?? '';
    $buy = $_POST['buyingPrice'] ?? ''; $sell = $_POST['sellingPrice'] ?? '';
    $expiry = trim($_POST['expiryDate'] ?? ''); $reorder = (int)($_POST['reorderLevel'] ?? 5);

    if ($name === '') $errors[] = 'Product name is required.';
    if ($brand === '') $errors[] = 'Brand is required.';
    if (!ctype_digit((string)$qty)) $errors[] = 'Quantity must be a whole number.';
    if (!ctype_digit((string)$buy)) $errors[] = 'Buying price must be a whole number.';
    if (!ctype_digit((string)$sell)) $errors[] = 'Selling price must be a whole number.';
    if (!$errors) {
        $chk = $conn->prepare("SELECT COUNT(*) c FROM medicine WHERE LOWER(name)=LOWER(?)");
        $chk->bind_param('s', $name); $chk->execute();
        if ($chk->get_result()->fetch_assoc()['c'] > 0) $errors[] = "A product named \"$name\" already exists. Use Edit instead.";
        $chk->close();
    }
    if (!$errors) {
        $qty = (int)$qty; $buy = (int)$buy; $sell = (int)$sell;
        $stmt = $conn->prepare("INSERT INTO medicine
            (name,companyName,quantity,price,category,brand,description,unit,buyingPrice,sellingPrice,expiryDate,reorderLevel)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param('ssiissssiisi', $name,$brand,$qty,$sell,$category,$brand,$desc,$unit,$buy,$sell,$expiry,$reorder);
        $stmt->execute(); $stmt->close();
        log_activity($user['username'], 'ADD_PRODUCT', "Added: $name | Brand: $brand | Category: $category | Qty: $qty | Sell: $sym$sell");
        flash_set("Product \"$name\" added successfully.");
        header('Location: medicines.php'); exit;
    }
}

// ── Edit ──
if ($action === 'edit' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    require_permission('manage_products');
    $pk = (int)($_POST['medicine_pk'] ?? 0);
    $name = trim($_POST['name'] ?? ''); $brand = trim($_POST['brand'] ?? '');
    $category = trim($_POST['category'] ?? ''); $unit = trim($_POST['unit'] ?? '');
    $desc = trim($_POST['description'] ?? ''); $addQty = max(0, (int)($_POST['addQty'] ?? 0));
    $buy = (int)($_POST['buyingPrice'] ?? 0); $sell = (int)($_POST['sellingPrice'] ?? 0);
    $expiry = trim($_POST['expiryDate'] ?? ''); $reorder = (int)($_POST['reorderLevel'] ?? 5);

    if ($name === '' || $brand === '') {
        flash_set('Name and brand are required.', 'error');
        header("Location: medicines.php?action=edit&id=$pk"); exit;
    }
    $stmt = $conn->prepare("UPDATE medicine SET name=?,brand=?,companyName=?,category=?,unit=?,description=?,
        quantity=quantity+?, price=?, buyingPrice=?, sellingPrice=?, expiryDate=?, reorderLevel=? WHERE medicine_pk=?");
    $stmt->bind_param('ssssssiiiisii', $name,$brand,$brand,$category,$unit,$desc,$addQty,$sell,$buy,$sell,$expiry,$reorder,$pk);
    $stmt->execute(); $stmt->close();
    log_activity($user['username'], 'UPDATE_PRODUCT', "Updated: $name" . ($addQty ? " | +$addQty units" : ''));
    flash_set("Product \"$name\" updated successfully.");
    header('Location: medicines.php'); exit;
}

require __DIR__ . '/includes/header.php';
$categories = categories_for_current_shop();
foreach ($errors as $e) echo '<div class="alert alert-error">' . h($e) . '</div>';
$v = fn($k, $d = '') => h($_POST[$k] ?? $d);
?>

<?php if ($action === 'add' && can('manage_products')): ?>
  <div class="card">
    <h2>➕ Add Product</h2>
    <form method="post" action="medicines.php?action=add">
      <div class="form-grid">
        <div>
          <label>Product Name</label><input type="text" name="name" value="<?= $v('name') ?>" required>
          <label>Brand</label><input type="text" name="brand" value="<?= $v('brand') ?>" required>
          <label>Category</label>
          <select name="category"><?php foreach ($categories as $c): ?><option value="<?= h($c) ?>" <?= ($_POST['category'] ?? '') === $c ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?></select>
          <label>Unit</label>
          <select name="unit"><?php foreach ($units as $u): ?><option value="<?= h($u) ?>"><?= h($u) ?></option><?php endforeach; ?></select>
        </div>
        <div>
          <label>Quantity</label><input type="number" name="quantity" min="0" value="<?= $v('quantity') ?>" required>
          <label>Buying Price (<?= h($sym) ?>)</label><input type="number" name="buyingPrice" min="0" value="<?= $v('buyingPrice') ?>" required>
          <label>Selling Price (<?= h($sym) ?>)</label><input type="number" name="sellingPrice" min="0" value="<?= $v('sellingPrice') ?>" required>
          <label>Expiry Date (optional)</label><input type="date" name="expiryDate" value="<?= $v('expiryDate') ?>">
          <label>Reorder Level</label><input type="number" name="reorderLevel" value="<?= $v('reorderLevel', '5') ?>" min="0">
        </div>
      </div>
      <label>Description</label><textarea name="description" rows="2"><?= $v('description') ?></textarea>
      <div class="form-actions">
        <button class="btn btn-green" type="submit">Save Product</button>
        <a class="btn btn-red" href="medicines.php">Cancel</a>
      </div>
    </form>
  </div>

<?php elseif ($action === 'edit' && can('manage_products')):
    $pk = (int)($_GET['id'] ?? 0);
    $stmt = $conn->prepare("SELECT * FROM medicine WHERE medicine_pk=?");
    $stmt->bind_param('i', $pk); $stmt->execute();
    $p = $stmt->get_result()->fetch_assoc(); $stmt->close();
    if (!$p) { echo '<div class="alert alert-error">Product not found.</div>'; require __DIR__ . '/includes/footer.php'; exit; }
    $brand = $p['brand'] ?: $p['companyName'];
?>
  <div class="card">
    <h2>✏ Update Product — <?= h($p['name']) ?></h2>
    <form method="post" action="medicines.php?action=edit">
      <input type="hidden" name="medicine_pk" value="<?= (int)$p['medicine_pk'] ?>">
      <div class="form-grid">
        <div>
          <label>Product Name</label><input type="text" name="name" value="<?= h($p['name']) ?>" required>
          <label>Brand</label><input type="text" name="brand" value="<?= h($brand) ?>" required>
          <label>Category</label>
          <select name="category">
            <?php if ($p['category'] && !in_array($p['category'], $categories)): ?><option selected><?= h($p['category']) ?></option><?php endif; ?>
            <?php foreach ($categories as $c): ?><option value="<?= h($c) ?>" <?= $c === $p['category'] ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?>
          </select>
          <label>Unit</label>
          <select name="unit"><?php foreach ($units as $u): ?><option value="<?= h($u) ?>" <?= $u === $p['unit'] ? 'selected' : '' ?>><?= h($u) ?></option><?php endforeach; ?></select>
        </div>
        <div>
          <label>Current Stock: <strong><?= h($p['quantity']) ?></strong></label>
          <label>Add Units (0 = no change)</label><input type="number" name="addQty" value="0" min="0">
          <label>Buying Price (<?= h($sym) ?>)</label><input type="number" name="buyingPrice" value="<?= h($p['buyingPrice']) ?>" min="0" required>
          <label>Selling Price (<?= h($sym) ?>)</label><input type="number" name="sellingPrice" value="<?= h($p['sellingPrice'] ?: $p['price']) ?>" min="0" required>
          <label>Expiry Date</label><input type="date" name="expiryDate" value="<?= h($p['expiryDate']) ?>">
          <label>Reorder Level</label><input type="number" name="reorderLevel" value="<?= h($p['reorderLevel']) ?>" min="0">
        </div>
      </div>
      <label>Description</label><textarea name="description" rows="2"><?= h($p['description']) ?></textarea>
      <div class="form-actions">
        <button class="btn btn-green" type="submit">Save Changes</button>
        <a class="btn btn-red" href="medicines.php">Cancel</a>
      </div>
    </form>
  </div>

<?php else:
    $search = trim($_GET['q'] ?? '');
    $catFilter = $_GET['category'] ?? 'All';
    $sql = "SELECT medicine_pk, name, COALESCE(NULLIF(brand,''),companyName,'') brand, COALESCE(category,'General') category,
            COALESCE(unit,'Piece') unit, quantity, COALESCE(NULLIF(sellingPrice,0),price,0) sellingPrice,
            COALESCE(reorderLevel,5) reorderLevel, COALESCE(expiryDate,'') expiryDate FROM medicine WHERE 1=1";
    $params = []; $types = '';
    if ($search !== '') { $sql .= " AND (name LIKE ? OR brand LIKE ? OR companyName LIKE ?)"; $like = "%$search%"; $params = [$like,$like,$like]; $types = 'sss'; }
    if ($catFilter !== 'All') { $sql .= " AND category=?"; $params[] = $catFilter; $types .= 's'; }
    $sql .= " ORDER BY name";
    $stmt = $conn->prepare($sql);
    if ($params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $rows = $stmt->get_result();
?>
  <div class="card">
    <div class="flex-between">
      <h2>📦 Products</h2>
      <?php if (can('manage_products')): ?><a class="btn btn-green" href="medicines.php?action=add">➕ Add Product</a><?php endif; ?>
    </div>
    <form method="get" class="filter-bar">
      <div><label>Search</label><input type="text" name="q" value="<?= h($search) ?>" placeholder="Name or brand..."></div>
      <div><label>Category</label>
        <select name="category"><option value="All">All</option>
          <?php foreach ($categories as $c): ?><option value="<?= h($c) ?>" <?= $c === $catFilter ? 'selected' : '' ?>><?= h($c) ?></option><?php endforeach; ?>
        </select></div>
      <div><button class="btn" type="submit">Filter</button></div>
      <div><a class="btn btn-accent" href="medicines.php">Reset</a></div>
    </form>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Name</th><th>Brand</th><th>Category</th><th>Unit</th><th>Stock</th>
          <th><?= h($sym) ?> Sell Price</th><th>Reorder Lvl</th><th>Expiry</th><?php if (can('manage_products')): ?><th></th><?php endif; ?></tr></thead>
        <tbody>
        <?php if ($rows->num_rows === 0): ?>
          <tr><td colspan="9" class="muted">No products found.</td></tr>
        <?php else: while ($r = $rows->fetch_assoc()): ?>
          <tr>
            <td><?= h($r['name']) ?></td><td><?= h($r['brand']) ?></td><td><?= h($r['category']) ?></td><td><?= h($r['unit']) ?></td>
            <td><?= $r['quantity'] <= $r['reorderLevel'] ? '<span class="badge badge-red">' . h($r['quantity']) . '</span>' : h($r['quantity']) ?></td>
            <td><?= h($sym) ?> <?= number_format($r['sellingPrice']) ?></td>
            <td><?= h($r['reorderLevel']) ?></td><td><?= h($r['expiryDate']) ?></td>
            <?php if (can('manage_products')): ?><td><a class="btn btn-sm btn-blue" href="medicines.php?action=edit&id=<?= (int)$r['medicine_pk'] ?>">Edit</a></td><?php endif; ?>
          </tr>
        <?php endwhile; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
