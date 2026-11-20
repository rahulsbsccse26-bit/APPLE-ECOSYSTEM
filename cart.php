<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('buyer');
$pageTitle = 'My Cart';

$st = $pdo->prepare("
    SELECT c.product_id, c.quantity, p.title, p.price, p.stock,
      (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS image
    FROM cart c
    JOIN products p ON p.id = c.product_id
    JOIN sellers s ON s.id = p.seller_id
    WHERE c.user_id = ? AND p.status = 'approved' AND s.approval_status = 'approved'
    ORDER BY c.created_at DESC
");
$st->execute([$_SESSION['user_id']]);
$items = $st->fetchAll();
$total = 0;
foreach ($items as $it) $total += $it['price'] * $it['quantity'];

require __DIR__ . '/../includes/header.php';
?>
<div class="container my-4">
  <h3 class="mb-3">My Cart</h3>

  <?php if (!$items): ?>
    <div class="card border-0 shadow-sm p-5 text-center">
      <i class="bi bi-cart-x display-4 text-muted"></i>
      <p class="mt-2 mb-3 text-muted">Your cart is empty.</p>
      <a href="<?= BASE_URL ?>/products.php" class="btn btn-dark mx-auto">Browse Products</a>
    </div>
  <?php else: ?>
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card border-0 shadow-sm">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Product</th><th>Price</th><th style="width:110px">Qty</th><th>Total</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($items as $it): ?>
              <tr data-id="<?= (int)$it['product_id'] ?>">
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <?php if ($it['image']): ?>
                      <img src="<?= BASE_URL ?>/uploads/products/<?= e($it['image']) ?>" width="60" height="60" class="rounded" style="object-fit:cover" alt="">
                    <?php else: ?><i class="bi bi-image fs-2 text-muted"></i><?php endif; ?>
                    class="text-dark fw-semibold"><?= e($it['title']) ?></a>
                    <?php if ($it['color'] || $it['storage']): ?><div class="small text-muted"><?= e(implode(' · ', array_filter([$it['color'], $it['storage']]))) ?></div><?php endif; ?>
                  </div>
                  <?php if ((int)$it['quantity'] > (int)$it['stock']): ?>
                    <div class="small text-danger mt-1">Only <?= (int)$it['stock'] ?> left in stock. Please reduce the quantity.</div>
                  <?php endif; ?>
                </td>
                <td><?= format_price($it['price']) ?></td>
                <td>
                  <input type="number" class="form-control form-control-sm qty-input" min="1" max="<?= (int)$it['stock'] ?>"
                         value="<?= (int)$it['quantity'] ?>" data-prev="<?= (int)$it['quantity'] ?>" data-id="<?= (int)$it['product_id'] ?>">
                </td>
                <td class="fw-semibold line-total"><?= format_price($it['price'] * $it['quantity']) ?></td>
                <td><button class="btn btn-sm btn-outline-danger remove-btn" data-id="<?= (int)$it['product_id'] ?>"><i class="bi bi-trash"></i></button></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="card border-0 shadow-sm p-3">
        <h5>Order Summary</h5>
        <div class="d-flex justify-content-between my-2"><span>Total</span><strong id="cart-total"><?= format_price($total) ?></strong></div>
        <a href="checkout.php" class="btn btn-dark w-100">Proceed to Checkout</a>
      </div>
    </div>
  </div>
  <?php endif; ?>
</div>

<script>
document.querySelectorAll('.qty-input').forEach(function (inp) {
  inp.addEventListener('change', function () {
    const row = inp.closest('tr');
    ajaxPost(BASE_URL + '/buyer/cart-action.php', { action: 'update', product_id: inp.dataset.id, quantity: inp.value })
      .then(function (d) {
        if (!d.ok) { showToast(d.message, 'danger'); inp.value = inp.dataset.prev; return; }
        inp.dataset.prev = inp.value;
        row.querySelector('.line-total').textContent = d.line_total;
        document.getElementById('cart-total').textContent = d.total;
        setCartBadge(d.cart_count);
      });
  });
});
document.querySelectorAll('.remove-btn').forEach(function (btn) {
  btn.addEventListener('click', function () {
    ajaxPost(BASE_URL + '/buyer/cart-action.php', { action: 'remove', product_id: btn.dataset.id })
      .then(function (d) {
        if (!d.ok) { showToast(d.message, 'danger'); return; }
        btn.closest('tr').remove();
        setCartBadge(d.cart_count);
        if (!document.querySelector('.qty-input')) location.reload();
        else document.getElementById('cart-total').textContent = d.total;
      });
  });
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>