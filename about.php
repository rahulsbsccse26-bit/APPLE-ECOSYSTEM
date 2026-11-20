<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'About Us';

$stats = [
    'Products'  => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE status='approved'")->fetchColumn(),
    'Sellers'   => (int)$pdo->query("SELECT COUNT(*) FROM sellers WHERE approval_status='approved'")->fetchColumn(),
    'Buyers'    => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='buyer'")->fetchColumn(),
    'Orders'    => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE payment_status IN ('paid','refunded')")->fetchColumn(),
];

require __DIR__ . '/includes/header.php';
?>
<section class="hero text-center" style="padding:60px 0;">
  <div class="container">
    <h1 class="display-5 fw-bold"><i class="bi bi-apple"></i> About Apple Ecosystem</h1>
    <p class="lead mb-0">A trusted online marketplace where people buy and sell Apple products.</p>
  </div>
</section>

<div class="container my-5">

  <div class="row g-4 align-items-center">
    <div class="col-lg-7">
      <h3>Who we are</h3>
      <p>Apple Ecosystem is a multi-vendor marketplace dedicated only to Apple products: iPhone, iPad, Mac, Apple Watch, AirPods and accessories. Sellers list their products, buyers browse and order them online, and an admin keeps the marketplace safe by approving sellers and listings.</p>
      <p>This website is a college project developed as part of the <strong>BSc Computer Science</strong> course.</p>
    </div>
    <div class="col-lg-5">
      <div class="row g-3 text-center">
        <?php foreach ($stats as $label => $num): ?>
          <div class="col-6">
            <div class="card border-0 shadow-sm p-3">
              <h2 class="mb-0"><?= $num ?></h2>
              <span class="text-muted"><?= e($label) ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <h3 class="mt-5 mb-3">How it works</h3>
  <div class="row g-3">
    <div class="col-md-4">
      <div class="card border-0 shadow-sm h-100 p-3 text-center">
        <i class="bi bi-person-plus fs-1"></i>
        <h5 class="mt-2">1. Register</h5>
        <p class="text-muted mb-0">Create a free account as a buyer or as a seller. Sellers are verified by the admin.</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card border-0 shadow-sm h-100 p-3 text-center">
        <i class="bi bi-cart-check fs-1"></i>
        <h5 class="mt-2">2. Shop or Sell</h5>
        <p class="text-muted mb-0">Buyers add products to the cart or wishlist. Sellers upload products with photos and prices.</p>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card border-0 shadow-sm h-100 p-3 text-center">
        <i class="bi bi-truck fs-1"></i>
        <h5 class="mt-2">3. Pay and Track</h5>
        <p class="text-muted mb-0">Pay online, track your order from confirmed to delivered, and review what you bought.</p>
      </div>
    </div>
  </div>

  <h3 class="mt-5 mb-3">Why choose us</h3>
  <div class="row g-3">
    <?php
    $features = [
        ['bi-patch-check', 'Verified sellers', 'Every seller and every listing is approved by the admin.'],
        ['bi-shield-lock', 'Secure payments', 'Payments are verified on the server and no card details are stored.'],
        ['bi-arrow-counterclockwise', 'Easy cancellation', 'Cancel an eligible order and get an automatic refund.'],
        ['bi-chat-dots', 'Talk to sellers', 'Ask questions about a product directly from its page.'],
        ['bi-star', 'Real reviews', 'Only buyers who received a product can rate and review it.'],
        ['bi-phone', 'Works on every screen', 'A responsive design for mobile, tablet and desktop.'],
    ];
    foreach ($features as $f): ?>
      <div class="col-md-6 col-lg-4">
        <div class="card border-0 shadow-sm h-100 p-3">
          <div class="d-flex gap-3">
            <i class="bi <?= $f[0] ?> fs-3"></i>
            <div><h6 class="mb-1"><?= e($f[1]) ?></h6><p class="text-muted small mb-0"><?= e($f[2]) ?></p></div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <h3 class="mt-5 mb-3">Built with</h3>
  <div class="d-flex flex-wrap gap-2">
    <?php foreach (['HTML5', 'CSS3', 'JavaScript', 'Bootstrap 5', 'PHP', 'MySQL', 'XAMPP'] as $t): ?>
      <span class="badge bg-dark fs-6 fw-normal"><?= e($t) ?></span>
    <?php endforeach; ?>
  </div>

  <div class="card border-0 shadow-sm p-4 mt-5 text-center">
    <h5>Ready to get started?</h5>
    <div>
      <a href="products.php" class="btn btn-dark me-2">Browse Products</a>
      <a href="contact.php" class="btn btn-outline-dark">Contact Us</a>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>