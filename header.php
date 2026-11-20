<?php require_once __DIR__ . '/functions.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="color-scheme" content="light">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <title><?= e($pageTitle ?? 'Home') ?> | Apple Ecosystem</title>
  <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🍎</text></svg>">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <style>
    body { background: #f5f5f7; color: #1d1d1f; }
    a { text-decoration: none; }
    .footer-link { color: #adb5bd; }
    .footer-link:hover { color: #fff; }
    .hero { background: linear-gradient(135deg, #000000, #3a3a3c); color: #fff; padding: 80px 0; border-radius: 0 0 24px 24px; }
    .hero .btn-warning { background: #fff; border-color: #fff; color: #000; }
    .category-card { background: #fff; border-radius: 14px; padding: 20px 10px; text-align: center; color: #1d1d1f; display: block;
      box-shadow: 0 1px 4px rgba(0,0,0,.08); transition: transform .2s, box-shadow .2s; }
    .category-card:hover { transform: translateY(-4px); box-shadow: 0 6px 14px rgba(0,0,0,.12); color: #000; }
    .category-card i { font-size: 2rem; display: block; margin-bottom: 8px; }
    .product-card { border: 0; border-radius: 14px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,.08);
      transition: transform .2s, box-shadow .2s; height: 100%; }
    .product-card:hover { transform: translateY(-4px); box-shadow: 0 8px 18px rgba(0,0,0,.14); }
    .product-img { height: 200px; object-fit: cover; width: 100%; background: #e9ecef; }
    .product-img-placeholder { height: 200px; background: #e9ecef; display: flex; align-items: center; justify-content: center; font-size: 3rem; color: #adb5bd; }
    .price { color: #000; font-weight: 700; font-size: 1.15rem; }
  </style>
  <script>window.BASE_URL = "<?= BASE_URL ?>";</script>
</head>
<body class="d-flex flex-column min-vh-100">
<?php require __DIR__ . '/navbar.php'; ?>
<main class="flex-grow-1">
<?php if ($flash = get_flash()): ?>
  <div class="container mt-3">
    <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show auto-dismiss">
      <?= e($flash['message']) ?>
      <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
  </div>
<?php endif; ?>