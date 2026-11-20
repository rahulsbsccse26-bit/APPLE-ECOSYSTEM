<?php
require_once __DIR__ . '/includes/functions.php';
$id = (int)($_GET['id'] ?? 0);

$st = $pdo->prepare("
    SELECT p.*, c.name AS category, s.store_name
    FROM products p
    JOIN categories c ON c.id = p.category_id
    JOIN sellers s ON s.id = p.seller_id
    WHERE p.id = ? AND p.status = 'approved' AND s.approval_status = 'approved'
");
$st->execute([$id]);
$p = $st->fetch();
if (!$p) {
    set_flash('warning', 'That product is not available.');
    redirect('products.php');
}
$pageTitle = $p['title'];

$st = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, id ASC');
$st->execute([$id]);
$images = $st->fetchAll(PDO::FETCH_COLUMN);

$st = $pdo->prepare("SELECT r.rating, r.comment, r.created_at, u.name FROM reviews r JOIN users u ON u.id = r.user_id
                     WHERE r.product_id = ? AND r.status = 'visible' ORDER BY r.created_at DESC");
$st->execute([$id]);
$reviews = $st->fetchAll();
$avg = $reviews ? array_sum(array_column($reviews, 'rating')) / count($reviews) : 0;

$st = $pdo->prepare("
    SELECT p2.id, p2.title, p2.price,
      (SELECT image_path FROM product_images WHERE product_id = p2.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS image
    FROM products p2 JOIN sellers s ON s.id = p2.seller_id
    WHERE p2.category_id = ? AND p2.id <> ? AND p2.status = 'approved' AND s.approval_status = 'approved'
    ORDER BY p2.created_at DESC LIMIT 4
");
$st->execute([$p['category_id'], $id]);
$related = $st->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<div class="container my-4">
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb">
      <li class="breadcrumb-item"><a href="products.php">Products</a></li>
      <li class="breadcrumb-item"><a href="products.php?category=<?= (int)$p['category_id'] ?>"><?= e($p['category']) ?></a></li>
      <li class="breadcrumb-item active"><?= e($p['title']) ?></li>
    </ol>
  </nav>

  <div class="row g-4">
    <div class="col-md-6">
      <?php if ($images): ?>
        <div id="pimgs" class="carousel slide card border-0 shadow-sm overflow-hidden" data-bs-ride="false">
          <div class="carousel-inner">
            <?php foreach ($images as $i => $img): ?>
              <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                <img src="<?= BASE_URL ?>/uploads/products/<?= e($img) ?>" class="d-block w-100" style="height:420px;object-fit:contain;background:#fff" alt="">
              </div>
            <?php endforeach; ?>
          </div>
          <?php if (count($images) > 1): ?>
            <button class="carousel-control-prev" type="button" data-bs-target="#pimgs" data-bs-slide="prev"><span class="carousel-control-prev-icon bg-dark rounded-circle p-3"></span></button>
            <button class="carousel-control-next" type="button" data-bs-target="#pimgs" data-bs-slide="next"><span class="carousel-control-next-icon bg-dark rounded-circle p-3"></span></button>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <div class="product-img-placeholder rounded"><i class="bi bi-image"></i></div>
      <?php endif; ?>
    </div>

    <div class="col-md-6">
      <span class="badge bg-dark mb-2"><?= e($p['category']) ?></span>
      <h2><?= e($p['title']) ?></h2>
      <div class="mb-2">
        <?php for ($i = 1; $i <= 5; $i++): ?>
          <i class="bi <?= $avg >= $i ? 'bi-star-fill' : ($avg >= $i - 0.5 ? 'bi-star-half' : 'bi-star') ?> text-warning"></i>
        <?php endfor; ?>
        <span class="text-muted small">(<?= count($reviews) ?> review<?= count($reviews) === 1 ? '' : 's' ?>)</span>
      </div>
      <div class="price fs-3 mb-2"><?= format_price($p['price']) ?></div>
      <?php if ((int)$p['stock'] > 0): ?>
        <p class="text-success mb-1"><i class="bi bi-check-circle"></i> In stock (<?= (int)$p['stock'] ?> available)</p>
      <?php else: ?>
        <p class="text-danger mb-1"><i class="bi bi-x-circle"></i> Out of stock</p>
      <?php endif; ?>
      <p class="text-muted">Sold by <strong><?= e($p['store_name']) ?></strong>
  <?php if (!is_logged_in() || current_role() === 'buyer'): ?>
    <button class="btn btn-sm btn-outline-dark ms-2" data-bs-toggle="modal" data-bs-target="#contactModal"><i class="bi bi-chat-dots"></i> Contact seller</button>
  <?php endif; ?>
</p>
            <?php
      $canBuy = !is_logged_in() || current_role() === 'buyer';
      $wished = false;
      if (is_logged_in() && current_role() === 'buyer') {
          $w = $pdo->prepare('SELECT 1 FROM wishlist WHERE user_id = ? AND product_id = ?');
          $w->execute([$_SESSION['user_id'], $id]);
          $wished = (bool)$w->fetchColumn();
      }
      ?>
            <?php if ($canBuy): ?>
        <?php $colorList = parse_options($p['colors'] ?? ''); $storageList = parse_options($p['storage_options'] ?? ''); ?>
        <?php if ($storageList): ?>
          <div class="mt-3"><div class="fw-semibold mb-1">Storage</div>
            <?php foreach ($storageList as $i => $s): ?>
              <input type="radio" class="btn-check" name="storage" id="st<?= $i ?>" value="<?= e($s) ?>" <?= $i === 0 ? 'checked' : '' ?>>
              <label class="btn btn-outline-dark btn-sm me-1 mb-1" for="st<?= $i ?>"><?= e($s) ?></label>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <?php if ($colorList): ?>
          <div class="mt-2"><div class="fw-semibold mb-1">Colour</div>
            <?php foreach ($colorList as $i => $c): ?>
              <input type="radio" class="btn-check" name="color" id="co<?= $i ?>" value="<?= e($c) ?>" <?= $i === 0 ? 'checked' : '' ?>>
              <label class="btn btn-outline-dark btn-sm me-1 mb-1" for="co<?= $i ?>"><?= e($c) ?></label>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <div class="d-flex align-items-center gap-2 my-3">
          <?php if ((int)$p['stock'] > 0): ?>
            <input type="number" id="qty" value="1" min="1" max="<?= (int)$p['stock'] ?>" class="form-control" style="width:80px">
            <button class="btn btn-dark js-add-cart" data-id="<?= (int)$p['id'] ?>"><i class="bi bi-cart-plus"></i> Add to Cart</button>
          <?php endif; ?>
          <button class="btn btn-outline-danger js-wishlist" data-id="<?= (int)$p['id'] ?>" title="Wishlist">
            <i class="bi <?= $wished ? 'bi-heart-fill' : 'bi-heart' ?>"></i>
          </button>
        </div>
      <?php endif; ?>
      <h6>Description</h6>
      <p><?= nl2br(e($p['description'] ?: 'No description provided.')) ?></p>
    </div>
  </div>

  <?php
$canReview = false; $mine = null;
if (is_logged_in() && current_role() === 'buyer') {
    $c = $pdo->prepare("SELECT 1 FROM order_items oi JOIN orders o ON o.id = oi.order_id
                        WHERE o.user_id = ? AND oi.product_id = ? AND oi.item_status = 'delivered' LIMIT 1");
    $c->execute([$_SESSION['user_id'], $id]);
    $canReview = (bool)$c->fetchColumn();
    $m = $pdo->prepare('SELECT rating, comment FROM reviews WHERE user_id = ? AND product_id = ?');
    $m->execute([$_SESSION['user_id'], $id]);
    $mine = $m->fetch();
}
?>
<h5 class="mt-5">Customer Reviews</h5>
<?php if ($canReview): ?>
  <form method="post" action="<?= BASE_URL ?>/buyer/review-action.php" class="card border-0 shadow-sm p-3 mb-3">
    <?= csrf_field() ?>
    <input type="hidden" name="product_id" value="<?= (int)$id ?>">
    <div class="row g-2">
      <div class="col-md-3">
        <select name="rating" class="form-select">
          <?php for ($i = 5; $i >= 1; $i--): ?>
            <option value="<?= $i ?>" <?= ($mine['rating'] ?? 5) == $i ? 'selected' : '' ?>><?= $i ?> star<?= $i > 1 ? 's' : '' ?></option>
          <?php endfor; ?>
        </select>
      </div>
      <div class="col-md-7"><input type="text" name="comment" maxlength="1000" class="form-control" placeholder="Write your review" value="<?= e($mine['comment'] ?? '') ?>" required></div>
      <div class="col-md-2"><button class="btn btn-dark w-100"><?= $mine ? 'Update' : 'Submit' ?></button></div>
    </div>
  </form>
<?php elseif (is_logged_in() && current_role() === 'buyer'): ?>
  <p class="small text-muted">You can review this product after it has been delivered to you.</p>
<?php endif; ?>
  <?php if (!$reviews): ?>
    <p class="text-muted">No reviews yet.</p>
  <?php endif; ?>
  <?php foreach ($reviews as $r): ?>
    <div class="card border-0 shadow-sm mb-2"><div class="card-body py-2">
      <strong><?= e($r['name']) ?></strong>
      <span class="ms-2"><?php for ($i = 1; $i <= 5; $i++): ?><i class="bi <?= $r['rating'] >= $i ? 'bi-star-fill' : 'bi-star' ?> text-warning small"></i><?php endfor; ?></span>
      <div class="small text-muted"><?= e(date('d M Y', strtotime($r['created_at']))) ?></div>
      <div><?= nl2br(e($r['comment'])) ?></div>
    </div></div>
  <?php endforeach; ?>

  <?php if ($related): ?>
    <h5 class="mt-5 mb-3">You may also like</h5>
    <div class="row g-3">
      <?php foreach ($related as $rp): ?>
        <div class="col-6 col-md-3">
          <div class="card product-card">
            <?php if ($rp['image']): ?>
              <img class="product-img" src="<?= BASE_URL ?>/uploads/products/<?= e($rp['image']) ?>" alt="">
            <?php else: ?><div class="product-img-placeholder"><i class="bi bi-image"></i></div><?php endif; ?>
            <div class="card-body">
              <h6 class="card-title text-truncate"><?= e($rp['title']) ?></h6>
              <div class="price mb-2"><?= format_price($rp['price']) ?></div>
              <a href="product-details.php?id=<?= (int)$rp['id'] ?>" class="btn btn-sm btn-dark w-100">View Details</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<div class="modal fade" id="contactModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Message the seller</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><textarea id="msgText" class="form-control" rows="4" maxlength="1000" placeholder="Ask about this product..."></textarea></div>
    <div class="modal-footer"><button class="btn btn-dark" id="sendMsg">Send</button></div>
  </div></div>
</div>
<script>
document.getElementById('sendMsg').addEventListener('click', function () {
  const text = document.getElementById('msgText').value.trim();
  if (!text) { showToast('Please type a message.', 'danger'); return; }
  ajaxPost(BASE_URL + '/buyer/message-action.php', { product_id: <?= (int)$p['id'] ?>, message: text }).then(function (d) {
    if (d.login) { window.location = BASE_URL + '/auth/login.php'; return; }
    showToast(d.message, d.ok ? 'success' : 'danger');
    if (d.ok) {
      document.getElementById('msgText').value = '';
      bootstrap.Modal.getInstance(document.getElementById('contactModal')).hide();
    }
  });
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>