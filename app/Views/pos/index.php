<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="card"><div class="card-header"><input id="posSearch" class="form-control" placeholder="Search name, generic name or barcode" autofocus></div>
      <div class="table-responsive pos-products" style="max-height:65vh"><table class="table table-hover align-middle mb-0"><thead><tr><th>Product</th><th>Stock</th><th>Price</th><th></th></tr></thead><tbody id="posRows">
      <?php foreach ($products as $p): ?>
      <tr data-id="<?= $p['id'] ?>" data-name="<?= esc($p['name']) ?>" data-price="<?= esc($p['selling_price']) ?>" data-stock="<?= (int) $p['stock'] ?>" data-unit="<?= esc($p['unit']) ?>"><td><strong><?= esc($p['name']) ?></strong><?php if ($p['generic_name']): ?><div class="small text-body-secondary"><?= esc($p['generic_name']) ?></div><?php endif ?></td><td><?= (int) $p['stock'] ?> <?= esc($p['unit']) ?></td><td><?= esc(money($p['selling_price'])) ?></td><td><button type="button" class="btn btn-sm btn-brand pos-add"><i class="bi bi-plus-lg"></i></button></td></tr>
      <?php endforeach ?>
      </tbody></table></div>
    </div>
  </div>
  <div class="col-lg-5">
    <div class="card sticky-lg-top"><div class="card-header d-flex justify-content-between"><strong>Cart</strong><button id="clearCart" type="button" class="btn btn-sm btn-outline-secondary">Clear</button></div>
      <div id="cartRows" class="list-group list-group-flush" style="min-height:120px"></div>
      <div class="card-body">
        <div class="d-flex justify-content-between fs-5 mb-3"><span>Total</span><strong id="cartTotal">KES 0.00</strong></div>
        <input type="hidden" id="csrf" name="<?= csrf_token() ?>" value="<?= csrf_hash() ?>">
        <div class="row g-2">
          <div class="col-6"><label class="form-label">Payment</label><select id="paymentMethod" class="form-select"><option value="cash">Cash</option><option value="mpesa">M-Pesa</option><option value="card">Card</option><option value="credit">Credit</option></select></div>
          <div class="col-6"><label class="form-label">Discount</label><input id="discount" type="number" min="0" step=".01" value="0" class="form-control"></div>
          <div class="col-6 amount-cash"><label class="form-label">Amount tendered</label><input id="tendered" type="number" min="0" step=".01" class="form-control"></div>
          <div class="col-6"><label class="form-label">Payment reference</label><input id="paymentRef" class="form-control"></div>
          <div class="col-6 credit-only d-none"><label class="form-label">Customer name</label><input id="customerName" class="form-control"></div>
          <div class="col-6 credit-only d-none"><label class="form-label">Customer phone</label><input id="customerPhone" class="form-control"></div>
        </div>
        <button id="checkout" type="button" class="btn btn-brand w-100 mt-3" disabled>Complete sale</button>
      </div>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/native.js') ?>"></script>
<script>
(function () {
  const cart = new Map();
  const rows = document.getElementById('posRows');
  const cartRows = document.getElementById('cartRows');
  const checkout = document.getElementById('checkout');
  const search = document.getElementById('posSearch');

  function cents(value) { return Math.round(Number(value || 0) * 100); }
  function money(value) { return 'KES ' + (value / 100).toLocaleString('en-KE', {minimumFractionDigits:2, maximumFractionDigits:2}); }

  function render() {
    cartRows.innerHTML = '';
    let subtotal = 0;
    cart.forEach((item, id) => {
      subtotal += cents(item.price) * item.qty;
      const el = document.createElement('div');
      el.className = 'list-group-item';
      el.innerHTML = '<div class="d-flex justify-content-between"><strong></strong><button type="button" class="btn-close cart-remove" aria-label="Remove"></button></div><div class="d-flex justify-content-between align-items-center mt-2"><small class="text-body-secondary cart-unit"></small><div class="btn-group btn-group-sm"><button type="button" class="btn btn-outline-secondary cart-minus">-</button><span class="btn btn-light disabled cart-qty"></span><button type="button" class="btn btn-outline-secondary cart-plus">+</button></div><strong class="cart-line"></strong></div>';
      el.querySelector('strong').textContent = item.name;
      el.querySelector('.cart-unit').textContent = item.unit;
      el.querySelector('.cart-qty').textContent = item.qty;
      el.querySelector('.cart-line').textContent = money(cents(item.price) * item.qty);
      el.querySelector('.cart-remove').onclick = () => { cart.delete(id); render(); };
      el.querySelector('.cart-minus').onclick = () => { item.qty--; if (item.qty < 1) cart.delete(id); render(); };
      el.querySelector('.cart-plus').onclick = () => { if (item.qty < item.stock) item.qty++; render(); };
      cartRows.appendChild(el);
    });
    const discount = cents(document.getElementById('discount').value);
    const total = Math.max(0, subtotal - discount);
    document.getElementById('cartTotal').textContent = money(total);
    checkout.disabled = cart.size === 0;
  }

  document.querySelectorAll('.pos-add').forEach(button => button.addEventListener('click', () => {
    const tr = button.closest('tr');
    const id = tr.dataset.id;
    const item = cart.get(id);
    if (item) {
      if (item.qty < item.stock) item.qty++;
    } else {
      cart.set(id, {name:tr.dataset.name, price:tr.dataset.price, stock:Number(tr.dataset.stock), unit:tr.dataset.unit, qty:1});
    }
    render();
  }));

  document.getElementById('clearCart').onclick = () => { cart.clear(); render(); };
  document.getElementById('discount').oninput = render;
  document.getElementById('paymentMethod').onchange = function () {
    document.querySelector('.amount-cash').classList.toggle('d-none', this.value !== 'cash');
    document.querySelectorAll('.credit-only').forEach(el => el.classList.toggle('d-none', this.value !== 'credit'));
  };

  let searchTimer;
  search.addEventListener('input', () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(async () => {
      const res = await fetch('<?= site_url('pos/search') ?>?q=' + encodeURIComponent(search.value), {headers:{'Accept':'application/json'}});
      const data = await res.json();
      rows.innerHTML = '';
      data.forEach(p => {
        const tr = document.createElement('tr');
        tr.dataset.id = p.id; tr.dataset.name = p.name; tr.dataset.price = p.selling_price; tr.dataset.stock = p.stock; tr.dataset.unit = p.unit;
        tr.innerHTML = '<td><strong></strong></td><td></td><td></td><td><button type="button" class="btn btn-sm btn-brand pos-add"><i class="bi bi-plus-lg"></i></button></td>';
        tr.children[0].querySelector('strong').textContent = p.name;
        tr.children[1].textContent = p.stock + ' ' + p.unit;
        tr.children[2].textContent = 'KES ' + Number(p.selling_price).toFixed(2);
        tr.querySelector('.pos-add').onclick = () => {
          const item = cart.get(String(p.id));
          if (item) { if (item.qty < p.stock) item.qty++; } else cart.set(String(p.id), {name:p.name,price:p.selling_price,stock:p.stock,unit:p.unit,qty:1});
          render();
        };
        rows.appendChild(tr);
      });
    }, 180);
  });

  checkout.addEventListener('click', async () => {
    checkout.disabled = true;
    const items = [...cart.entries()].map(([product_id, item]) => ({product_id:Number(product_id), qty:item.qty}));
    const form = new FormData();
    form.append('items', JSON.stringify(items));
    form.append('payment_method', document.getElementById('paymentMethod').value);
    form.append('payment_ref', document.getElementById('paymentRef').value);
    form.append('amount_tendered', document.getElementById('tendered').value);
    form.append('discount', document.getElementById('discount').value);
    form.append('customer_name', document.getElementById('customerName').value);
    form.append('customer_phone', document.getElementById('customerPhone').value);
    form.append('<?= csrf_token() ?>', document.getElementById('csrf').value);
    const res = await fetch('<?= site_url('pos/checkout') ?>', {method:'POST',body:form,headers:{'Accept':'application/json'}});
    const data = await res.json();
    if (!res.ok) { alert(data.error || 'Could not complete sale'); checkout.disabled=false; return; }
    window.location.href = data.pos_url;
  });
  render();
})();
</script>
<?= $this->endSection() ?>
