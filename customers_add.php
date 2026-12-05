<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$pageTitle = 'Add Customer';
$user = currentUser();

$errors = [];
$old = ['name' => '', 'phone' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = array_map('trim', $_POST);
    if ($old['name'] === '') $errors[] = 'Customer name is required.';

    if (!$errors) {
        $stmt = getDB()->prepare("INSERT INTO customers (name, phone, address) VALUES (?,?,?)");
        $stmt->execute([$old['name'], $old['phone'], $old['address']]);
        logActivity($user['username'], 'ADD_CUSTOMER', "Added customer: {$old['name']}");
        flash('success', "Customer \"{$old['name']}\" added.");
        redirect('customers.php');
    }
}

include __DIR__ . '/includes/header.php';
?>

<div class="card" style="max-width:520px;">
  <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post">
    <label>Full Name *</label>
    <input type="text" name="name" required value="<?= e($old['name']) ?>">
    <label>Phone Number</label>
    <input type="text" name="phone" value="<?= e($old['phone']) ?>">
    <label>Address</label>
    <input type="text" name="address" value="<?= e($old['address']) ?>">
    <button class="btn btn-primary" style="margin-top:20px;">Add Customer</button>
  </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
