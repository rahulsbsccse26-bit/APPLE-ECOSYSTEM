<?php
require_once __DIR__ . '/../includes/functions.php';
$seller = require_approved_seller($pdo);
$pageTitle = 'My Products';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Invalid request.');
        redirect('seller/manage-products.php');
    }
    $id = (int)($_POST['product_id'] ?? 0);
    $st = $pdo->prepare('SELECT id FROM products WHERE id = ? AND seller_id = ?');
    $st->execute([$id, $seller['id']]);
    if ($st->fetch()) {
        $im = $pdo->prepare('SELECT image_path FROM product_images WHERE product_id = ?');
        $im->execute([$id]);
        $files = $im->fetchAll(PDO::FETCH_COLUMN);
        try {
            $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
            foreach ($files as $f) @unlink(__DIR__ . '/../uploads/products/' . $f);
            set_flash('success', 'Product deleted.');
        } catch (PDOException $ex) {
            set_flash('danger', 'This product already has orders and cannot be deleted. Set its stock to 0 instead.');
        }
    }
    redirect('seller/manage-products.php');
}

$st = $pdo->prepare("
    SELECT p.id, p.title, p.price, p.stock, p.status, c.name AS category,
      (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS image
    FROM products p JOIN categories c ON c.id = p.category_id
    WHERE p.seller_id = ? ORDER BY p.created_at DESC
");
$st->execute([$seller['id']]);
$products = $st->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="container my-4">
  <div class="d-flex justify-content-between align-items-center">
    <h3 class="mb-0">My Products</h3>
    <a href="add-product.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add Product</a>
  </div>
  <div class="card border-0 shadow-sm mt-3">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr><th>Image</th><th>Title</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php if (!$products): ?><tr><td colspan="7" class="text-center text-muted py-4">You have not added any products yet.</td></tr><?php endif; ?>
        <?php foreach ($products as $p): ?>
          <tr>
            <td>
              <?php if ($p['image']): ?>
                <img src="<?= BASE_URL ?>/uploads/products/<?= e($p['image']) ?>" width="50" height="50" class="rounded" style="object-fit:cover" alt="">
              <?php else: ?><i class="bi bi-image text-muted fs-3"></i><?php endif; ?>
            </td>
            <td><?= e($p['title']) ?></td>
            <td><?= e($p['category']) ?></td>
            <td><?= format_price($p['price']) ?></td>
            <td><?= (int)$p['stock'] ?></td>
            <td><span class="badge bg-<?= badge_class($p['status']) ?>"><?= e($p['status']) ?></span></td>
            <td>
              <a href="edit-product.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-primary">Edit</a>
              <form method="post" class="d-inline" onsubmit="return confirm('Delete this product?');">
                <?= csrf_field() ?>
                <input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
                <button class="btn btn-sm btn-outline-danger">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>