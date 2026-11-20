<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Home';

$categories = $pdo->query("SELECT id, name FROM categories WHERE status='active' ORDER BY id")->fetchAll();

$products = $pdo->query("
    SELECT p.id, p.title, p.price,
      (SELECT image_path FROM product_images WHERE product_id = p.id
       ORDER BY is_primary DESC, id ASC LIMIT 1) AS image
    FROM products p
    JOIN sellers s ON s.id = p.seller_id
    WHERE p.status = 'approved' AND s.approval_status = 'approved'
    ORDER BY p.created_at DESC LIMIT 8
")->fetchAll();

$icons = ['iPhone' => 'bi-phone', 'iPad' => 'bi-tablet', 'Mac' => 'bi-laptop',
          'Apple Watch' => 'bi-smartwatch', 'AirPods & Audio' => 'bi-earbuds', 'Accessories' => 'bi-usb-plug'];

require __DIR__ . '/includes/header.php';
?>
<section class="hero text-center">
  <div class="container">
    <h1 class="display-4 fw-bold"><i class="bi bi-apple"></i> Apple Ecosystem</h1>
    <p class="lead">Buy and sell iPhones, iPads, Macs, Watches and more.</p>
    <a href="products.php" class="btn btn-warning btn-lg me-2">Shop Now</a>
    <a href="auth/register.php" class="btn btn-outline-light btn-lg">Start Selling</a>
  </div>
</section>

<div class="container mt-5">
  <h4 class="mb-3">Shop by Category</h4>
  <div class="row g-3">
    <?php foreach ($categories as $c): ?>
      <div class="col-6 col-md-4 col-lg-2">
        <a class="category-card" href="products.php?category=<?= (int)$c['id'] ?>">
          <i class="bi <?= e($icons[$c['name']] ?? 'bi-apple') ?>"></i><?= e($c['name']) ?>
        </a>
      </div>
    <?php endforeach; ?>
  </div>

  <h4 class="mt-5 mb-3">Latest Products</h4>
  <div class="row g-3">
    <?php if (!$products): ?>
      <p class="text-muted">No products yet. Sellers can add products after admin approval.</p>
    <?php endif; ?>
    <?php foreach ($products as $p): ?>
      <div class="col-6 col-md-4 col-lg-3">
        <div class="card product-card">
          <?php if ($p['image']): ?>
            <img class="product-img" src="<?= BASE_URL ?>/uploads/products/<?= e($p['image']) ?>" alt="<?= e($p['title']) ?>">
          <?php else: ?>
            <div class="product-img-placeholder"><i class="bi bi-image"></i></div>
          <?php endif; ?>
          <div class="card-body">
            <h6 class="card-title text-truncate"><?= e($p['title']) ?></h6>
            <div class="price mb-2"><?= format_price($p['price']) ?></div>
            <a href="product-details.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-dark w-100">View Details</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>