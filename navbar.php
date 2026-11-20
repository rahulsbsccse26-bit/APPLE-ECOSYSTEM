<nav class="navbar navbar-expand-lg navbar-dark bg-black sticky-top shadow-sm">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="<?= BASE_URL ?>/index.php"><i class="bi bi-apple"></i> Apple Ecosystem</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <form class="d-flex mx-lg-3 my-2 my-lg-0 flex-grow-1" action="<?= BASE_URL ?>/search.php" method="get">
        <input class="form-control me-2" type="search" name="q" placeholder="Search products..." value="<?= e($_GET['q'] ?? '') ?>">
        <button class="btn btn-warning" type="submit"><i class="bi bi-search"></i></button>
      </form>
      <ul class="navbar-nav ms-auto align-items-lg-center">
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/index.php">Home</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/products.php">Products</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/about.php">About</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/contact.php">Contact</a></li>

        <?php if (is_logged_in()): ?>
          <?php if (current_role() === 'buyer'): ?>
            <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/buyer/wishlist.php"><i class="bi bi-heart"></i></a></li>
            <li class="nav-item">
              <a class="nav-link position-relative" href="<?= BASE_URL ?>/buyer/cart.php">
                <i class="bi bi-cart3"></i>
                <span id="cart-count" class="badge bg-danger rounded-pill"><?= cart_count($pdo) ?></span>
              </a>
            </li>
          <?php endif; ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
              <i class="bi bi-person-circle"></i> <?= e($_SESSION['name'] ?? 'Account') ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
              <li><a class="dropdown-item" href="<?= e(dashboard_url()) ?>">Dashboard</a></li>
              <?php if (current_role() === 'seller'): ?>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/seller/add-product.php">Add Product</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/seller/manage-products.php">My Products</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/seller/orders.php">Customer Orders</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/seller/earnings.php">Earnings</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/seller/profile.php">My Profile</a></li>
              <?php elseif (current_role() === 'admin'): ?>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/sellers.php">Manage Sellers</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/products.php">Manage Products</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/orders.php">Manage Orders</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/admin/payments.php">Payments</a></li>
              <?php elseif (current_role() === 'buyer'): ?>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/buyer/orders.php">My Orders</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/buyer/wishlist.php">Wishlist</a></li>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/buyer/profile.php">My Profile</a></li>
              <?php endif; ?>
              <?php if (in_array(current_role(), ['buyer', 'seller'], true)): ?>
                <li><a class="dropdown-item" href="<?= BASE_URL ?>/messages.php">Messages
                  <?php $um = unread_messages($pdo); if ($um): ?><span class="badge bg-danger"><?= $um ?></span><?php endif; ?></a></li>
              <?php endif; ?>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="<?= BASE_URL ?>/auth/logout.php">Logout</a></li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= BASE_URL ?>/auth/login.php">Login</a></li>
          <li class="nav-item"><a class="btn btn-warning ms-lg-2" href="<?= BASE_URL ?>/auth/register.php">Register</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>