<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('seller');
$pageTitle = 'Seller Dashboard';
$uid = (int)$_SESSION['user_id'];

$val = function ($sql, $params = []) use ($pdo) {
    $s = $pdo->prepare($sql);
    $s->execute($params);
    return $s->fetchColumn();
};

$st = $pdo->prepare('SELECT id, store_name, approval_status FROM sellers WHERE user_id = ?');
$st->execute([$uid]);
$seller = $st->fetch();
$approved = $seller && $seller['approval_status'] === 'approved';

$stats = []; $recent = []; $low = [];
if ($approved) {
    $sid = (int)$seller['id'];
    $stats = [
        'Products'           => $val('SELECT COUNT(*) FROM products WHERE seller_id = ?', [$sid]),
        'Awaiting approval'  => $val("SELECT COUNT(*) FROM products WHERE seller_id = ? AND status = 'pending'", [$sid]),
        'Orders to ship'     => $val("SELECT COUNT(*) FROM order_items oi JOIN orders o ON o.id = oi.order_id
                                      WHERE oi.seller_id = ? AND oi.item_status IN ('confirmed','shipped') AND o.payment_status = 'paid'", [$sid]),
        'Earned (delivered)' => format_price($val("SELECT COALESCE(SUM(price * quantity),0) FROM order_items WHERE seller_id = ? AND item_status = 'delivered'", [$sid])),
    ];
    $st = $pdo->prepare("SELECT oi.order_id, oi.quantity, oi.item_status, p.title, o.created_at
                         FROM order_items oi JOIN orders o ON o.id = oi.order_id JOIN products p ON p.id = oi.product_id
                         WHERE oi.seller_id = ? AND o.payment_status IN ('paid','refunded')
                         ORDER BY o.created_at DESC, oi.id DESC LIMIT 5");
    $st->execute([$sid]);
    $recent = $st->fetchAll();

    $st = $pdo->prepare("SELECT id, title, stock FROM products WHERE seller_id = ? AND status = 'approved' AND stock <= 3 ORDER BY stock ASC LIMIT 5");
    $st->execute([$sid]);
    $low = $st->fetchAll();
}

$st = $pdo->prepare('SELECT title, message, is_read FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5');
$st->execute([$uid]);
$notes = $st->fetchAll();
$pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$uid]);

require __DIR__ . '/../includes/header.php';
?>
<div class="container my-4">
  <h3>Welcome, <?= e($_SESSION['name']) ?> 🏪</h3>
  <p class="text-muted">Store: <strong><?= e($seller['store_name'] ?? '') ?></strong></p>

  <?php if (($seller['approval_status'] ?? '') === 'pending'): ?>
    <div class="alert alert-warning">Your seller account is waiting for admin approval. You can edit your <a href="profile.php">profile</a> in the meantime.</div>
  <?php elseif (($seller['approval_status'] ?? '') === 'rejected'): ?>
    <div class="alert alert-danger">Your seller account was rejected by the admin. Please contact support.</div>
  <?php endif; ?>

  <?php if ($approved): ?>
    <div class="row g-3">
      <?php foreach ($stats as $label => $v): ?>
        <div class="col-6 col-md-3"><div class="card p-3 text-center shadow-sm border-0"><h3><?= e($v) ?></h3><span class="text-muted"><?= e($label) ?></span></div></div>
      <?php endforeach; ?>
    </div>

    <div class="d-flex flex-wrap gap-2 my-3">
      <a href="add-product.php" class="btn btn-dark">+ Add Product</a>
      <a href="manage-products.php" class="btn btn-outline-dark">My Products</a>
      <a href="orders.php" class="btn btn-outline-dark">Customer Orders</a>
      <a href="earnings.php" class="btn btn-outline-dark">Earnings</a>
      <a href="<?= BASE_URL ?>/messages.php" class="btn btn-outline-dark">Messages</a>
      <a href="profile.php" class="btn btn-outline-dark">My Profile</a>
    </div>

    <div class="row g-3">
      <div class="col-lg-7">
        <div class="card border-0 shadow-sm p-3">
          <h6>Recent orders</h6>
          <?php if (!$recent): ?><p class="text-muted small mb-0">No orders yet.</p><?php endif; ?>
          <?php foreach ($recent as $r): ?>
            <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
              <span>#<?= (int)$r['order_id'] ?> · <?= e($r['title']) ?> × <?= (int)$r['quantity'] ?></span>
              <span class="badge bg-<?= badge_class($r['item_status']) ?>"><?= e($r['item_status']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="card border-0 shadow-sm p-3 mt-3">
          <h6>Low stock (3 or fewer left)</h6>
          <?php if (!$low): ?><p class="text-muted small mb-0">All your products are well stocked.</p><?php endif; ?>
          <?php foreach ($low as $l): ?>
            <div class="d-flex justify-content-between align-items-center border-bottom py-2 small">
              <span><?= e($l['title']) ?></span>
              <span><span class="badge bg-danger"><?= (int)$l['stock'] ?> left</span>
                <a href="edit-product.php?id=<?= (int)$l['id'] ?>" class="ms-2">Update</a></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="card border-0 shadow-sm p-3">
          <h6>Notifications</h6>
          <?php if (!$notes): ?><p class="text-muted small mb-0">Nothing new.</p><?php endif; ?>
          <?php foreach ($notes as $n): ?>
            <div class="border-bottom py-2 small <?= $n['is_read'] ? 'text-muted' : '' ?>">
              <strong><?= e($n['title']) ?></strong><br><?= e($n['message']) ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>