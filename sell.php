<?php
require_once __DIR__ . '/includes/functions.php';
requireLogin();
$pageTitle = 'Sell Product';
$currency = currencySymbol();
$customers = getDB()->query("SELECT customer_pk, name, phone FROM customers ORDER BY name")->fetchAll();
include __DIR__ . '/includes/header.php';
?>

<div class="pos-grid">
  <div class="card">
    <label>Search Product</label>
    <input type="search" id="productSearch" placeholder="Type product name..." autocomplete="off">
    <div class="table-wrap" style="margin-top:14px;">
      <table>
        <thead><tr><th>Name</th><th>Brand</th><th>Stock</th><th>Price</th><th></th></tr></thead>
        <tbody id="productResults"></tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h3>Cart</h3>
    <div id="cartItems"><p style="color:var(--text-muted);">No items added yet.</p></div>
    <div class="cart-total">Total: <span id="cartTotal"><?= e($currency) ?> 0.00</span></div>

    <form id="checkoutForm" method="post" action="actions/sell_process.php" style="margin-top:16px;">
      <input type="hidden" name="cart_json" id="cartJsonInput">

      <label>Payment Method</label>
      <select name="payment_method" id="paymentMethod">
        <option value="Cash">Cash</option>
        <option value="Mobile Money">Mobile Money</option>
        <option value="Card">Card</option>
        <option value="Credit">Credit (customer owes)</option>
      </select>

      <div id="creditFields" style="display:none;">
        <label>Customer *</label>
        <select name="customer_pk" id="customerSelect">
          <option value="">Select a customer...</option>
          <?php foreach ($customers as $c): ?>
            <option value="<?= (int)$c['customer_pk'] ?>"><?= e($c['name']) ?><?= $c['phone'] ? ' — ' . e($c['phone']) : '' ?></option>
          <?php endforeach; ?>
        </select>
        <p style="font-size:.78rem;margin:4px 0 0;"><a href="customers_add.php">+ Add a new customer</a></p>

        <label>Amount Paid Now (<?= e($currency) ?>)</label>
        <input type="number" name="amount_paid" id="amountPaid" min="0" value="0">
      </div>

      <button type="submit" class="btn btn-primary btn-block" id="checkoutBtn" disabled style="margin-top:16px;">Complete Sale</button>
    </form>
  </div>
</div>

<script>
let cart = []; // {product_pk, name, price, stock, qty}

async function searchProducts(q) {
  const res = await fetch('api/product_search.php?q=' + encodeURIComponent(q));
  const data = await res.json();
  renderResults(data);
}

function renderResults(items) {
  const tbody = document.getElementById('productResults');
  tbody.innerHTML = '';
  items.forEach(p => {
    const tr = document.createElement('tr');
    tr.innerHTML = `<td>${escapeHtml(p.name)}</td><td>${escapeHtml(p.brand||'')}</td>
      <td>${p.quantity}</td><td><?= e($currency) ?> ${Number(p.selling_price).toFixed(2)}</td>
      <td><button type="button" class="btn btn-sm btn-accent" ${p.quantity <= 0 ? 'disabled' : ''}
          onclick='addToCart(${JSON.stringify(p)})'>Add</button></td>`;
    tbody.appendChild(tr);
  });
}

function escapeHtml(s) {
  const d = document.createElement('div');
  d.innerText = s;
  return d.innerHTML;
}

function addToCart(p) {
  const existing = cart.find(c => c.product_pk === p.product_pk);
  if (existing) {
    if (existing.qty < p.quantity) existing.qty++;
  } else {
    cart.push({ product_pk: p.product_pk, name: p.name, price: parseFloat(p.selling_price), stock: p.quantity, qty: 1 });
  }
  renderCart();
}

function changeQty(pk, delta) {
  const item = cart.find(c => c.product_pk === pk);
  if (!item) return;
  item.qty += delta;
  if (item.qty <= 0) cart = cart.filter(c => c.product_pk !== pk);
  else if (item.qty > item.stock) item.qty = item.stock;
  renderCart();
}

function renderCart() {
  const container = document.getElementById('cartItems');
  const btn = document.getElementById('checkoutBtn');
  if (cart.length === 0) {
    container.innerHTML = '<p style="color:var(--text-muted);">No items added yet.</p>';
    btn.disabled = true;
  } else {
    container.innerHTML = cart.map(c => `
      <div class="cart-item">
        <div>${escapeHtml(c.name)}<br><small style="color:var(--text-muted);"><?= e($currency) ?> ${c.price.toFixed(2)} each</small></div>
        <div style="display:flex;align-items:center;gap:6px;">
          <button type="button" class="btn btn-sm btn-outline" onclick="changeQty(${c.product_pk},-1)">-</button>
          <span>${c.qty}</span>
          <button type="button" class="btn btn-sm btn-outline" onclick="changeQty(${c.product_pk},1)">+</button>
        </div>
      </div>`).join('');
    btn.disabled = false;
  }
  const total = cart.reduce((s, c) => s + c.price * c.qty, 0);
  document.getElementById('cartTotal').innerText = '<?= e($currency) ?> ' + total.toFixed(2);
  const paymentMethod = document.getElementById('paymentMethod').value;
  if (paymentMethod !== 'Credit') {
    document.getElementById('amountPaid').value = total.toFixed(0);
  }
}

document.getElementById('paymentMethod').addEventListener('change', function() {
  const isCredit = this.value === 'Credit';
  document.getElementById('creditFields').style.display = isCredit ? 'block' : 'none';
  document.getElementById('customerSelect').required = isCredit;
  if (!isCredit) {
    const total = cart.reduce((s, c) => s + c.price * c.qty, 0);
    document.getElementById('amountPaid').value = total.toFixed(0);
  } else {
    document.getElementById('amountPaid').value = 0;
  }
});

document.getElementById('productSearch').addEventListener('input', e => searchProducts(e.target.value));
document.getElementById('checkoutForm').addEventListener('submit', e => {
  if (cart.length === 0) { e.preventDefault(); return; }
  if (document.getElementById('paymentMethod').value === 'Credit' && !document.getElementById('customerSelect').value) {
    e.preventDefault();
    alert('Please select a customer for a credit sale.');
    return;
  }
  document.getElementById('cartJsonInput').value = JSON.stringify(cart);
});

searchProducts('');
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
