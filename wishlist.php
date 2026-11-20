<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('buyer');
$pageTitle = 'My Wishlist';

$st = $pdo->prepare("
    SELECT p.id, p.title, p.price, p.stock,
      (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS image
    FROM wishlist w
    JOIN products p ON p.id = w.product_id
    JOIN sellers s ON s.id = p.seller_id
    WHERE w.user_id = ? AND p.status = 'approved' AND s.approval_status = 'approved'
    ORDER BY w.created_at DESC
");
$st->execute([$_SESSION['user_id']]);
$items = $st->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="container my-4">
  <h3 class="mb-3">My Wishlist</h3>
  <?php if (!$items): ?>
    <div class="card border-0 shadow-sm p-5 text-center">
      <i class="bi bi-heart display-4 text-muted"></i>
      <p class="mt-2 mb-3 text-muted">Your wishlist is empty.</p>
      <a href="<?= BASE_URL ?>/products.php" class="btn btn-dark mx-auto">Browse Products</a>
    </div>
  <?php else: ?>
  <div class="row g-3">
    <?php foreach ($items as $p): ?>
      <div class="col-6 col-md-4 col-lg-3 wish-item">
        <div class="card product-card">
          <?php if ($p['image']): ?>
            <img class="product-img" src="<?= BASE_URL ?>/uploads/products/<?= e($p['image']) ?>" alt="">
          <?php else: ?><div class="product-img-placeholder"><i class="bi bi-image"></i></div><?php endif; ?>
          <div class="card-body">
            <h6 class="card-title text-truncate"><?= e($p['title']) ?></h6>
            <div class="price mb-2"><?= format_price($p['price']) ?></div>
            <div class="d-flex gap-2">
              <?php if ((int)$p['stock'] > 0): ?>
                <button class="btn btn-sm btn-dark flex-grow-1 js-add-cart" data-id="<?= (int)$p['id'] ?>">Add to Cart</button>
              <?php else: ?>
                <button class="btn btn-sm btn-secondary flex-grow-1" disabled>Out of stock</button>
              <?php endif; ?>
              <button class="btn btn-sm btn-outline-danger js-wishlist" data-id="<?= (int)$p['id'] ?>" data-remove-card="1"><i class="bi bi-heart-fill"></i></button>
            </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>