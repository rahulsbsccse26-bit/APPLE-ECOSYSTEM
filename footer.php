</main>
<footer class="bg-black text-light pt-4 pb-3 mt-5">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-4">
        <h5><i class="bi bi-apple"></i> Apple Ecosystem</h5>
        <p class="small text-secondary">Your marketplace for iPhone, iPad, Mac, Apple Watch, AirPods and accessories.</p>
      </div>
      <div class="col-md-4">
        <h6>Quick Links</h6>
        <ul class="list-unstyled small">
          <li><a class="footer-link" href="<?= BASE_URL ?>/products.php">Products</a></li>
          <li><a class="footer-link" href="<?= BASE_URL ?>/about.php">About Us</a></li>
          <li><a class="footer-link" href="<?= BASE_URL ?>/contact.php">Contact</a></li>
        </ul>
      </div>
      <div class="col-md-4">
        <h6>Sell with us</h6>
        <p class="small text-secondary">Register as a seller and start listing your Apple products.</p>
        <a href="<?= BASE_URL ?>/auth/register.php" class="btn btn-sm btn-light">Become a seller</a>
      </div>
    </div>
    <hr class="border-secondary">
    <p class="text-center small text-secondary mb-0">&copy; <?= date('Y') ?> Apple Ecosystem. College project.</p>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.auto-dismiss').forEach(function (el) {
    setTimeout(function () { bootstrap.Alert.getOrCreateInstance(el).close(); }, 4000);
  });
});

function ajaxPost(url, data) {
  const token = document.querySelector('meta[name="csrf-token"]').content;
  const body = new URLSearchParams(data);
  body.append('csrf_token', token);
  return fetch(url, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: body })
    .then(function (r) { return r.json(); });
}

function showToast(message, type) {
  let box = document.getElementById('toast-box');
  if (!box) {
    box = document.createElement('div');
    box.id = 'toast-box';
    box.className = 'toast-container position-fixed top-0 end-0 p-3';
    box.style.zIndex = 2000;
    document.body.appendChild(box);
  }
  const el = document.createElement('div');
  el.className = 'toast align-items-center text-bg-' + (type || 'dark') + ' border-0';
  el.setAttribute('role', 'alert');
  el.innerHTML = '<div class="d-flex"><div class="toast-body"></div>' +
    '<button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>';
  el.querySelector('.toast-body').textContent = message;
  box.appendChild(el);
  new bootstrap.Toast(el, { delay: 3000 }).show();
  el.addEventListener('hidden.bs.toast', function () { el.remove(); });
}

function setCartBadge(n) {
  const b = document.getElementById('cart-count');
  if (b) b.textContent = n;
}

document.addEventListener('click', function (e) {
  const add = e.target.closest('.js-add-cart');
  if (add) {
    e.preventDefault();
    const qtyEl = document.getElementById('qty');
        const colorEl = document.querySelector('input[name="color"]:checked');
    const storageEl = document.querySelector('input[name="storage"]:checked');
    ajaxPost(BASE_URL + '/buyer/cart-action.php', {
      action: 'add', product_id: add.dataset.id, quantity: qtyEl ? qtyEl.value : 1,
      color: colorEl ? colorEl.value : '', storage: storageEl ? storageEl.value : ''
    }).then(function (d) {
      if (d.login) { window.location = BASE_URL + '/auth/login.php'; return; }
      showToast(d.message, d.ok ? 'success' : 'danger');
      if (d.ok) setCartBadge(d.cart_count);
    }).catch(function () { showToast('Something went wrong.', 'danger'); });
    return;
  }

  const wl = e.target.closest('.js-wishlist');
  if (wl) {
    e.preventDefault();
    ajaxPost(BASE_URL + '/buyer/wishlist-action.php', { product_id: wl.dataset.id }).then(function (d) {
      if (d.login) { window.location = BASE_URL + '/auth/login.php'; return; }
      showToast(d.message, d.ok ? 'success' : 'danger');
      if (!d.ok) return;
      const icon = wl.querySelector('i');
      if (icon) icon.className = d.wished ? 'bi bi-heart-fill' : 'bi bi-heart';
      if (wl.dataset.removeCard && !d.wished) {
        const card = wl.closest('.wish-item');
        if (card) card.remove();
        if (!document.querySelector('.wish-item')) location.reload();
      }
    }).catch(function () { showToast('Something went wrong.', 'danger'); });
  }
});
</script>
</body>
</html>