<?php
require_once __DIR__ . '/../includes/functions.php';
$seller = require_approved_seller($pdo);
$pageTitle = 'Earnings';
$sid = $seller['id'];

$st = $pdo->prepare("SELECT COALESCE(SUM(price * quantity),0) AS amt, COUNT(*) AS n FROM order_items WHERE seller_id = ? AND item_status = 'delivered'");
$st->execute([$sid]);
$done = $st->fetch();

$st = $pdo->prepare("SELECT COALESCE(SUM(oi.price * oi.quantity),0) FROM order_items oi JOIN orders o ON o.id = oi.order_id
                     WHERE oi.seller_id = ? AND oi.item_status IN ('confirmed','shipped') AND o.payment_status = 'paid'");
$st->execute([$sid]);
$pending = $st->fetchColumn();

$st = $pdo->prepare("SELECT DATE_FORMAT(o.created_at, '%b %Y') AS month, DATE_FORMAT(o.created_at, '%Y-%m') AS ym,
                            SUM(oi.price * oi.quantity) AS amt, COUNT(*) AS n
                     FROM order_items oi JOIN orders o ON o.id = oi.order_id
                     WHERE oi.seller_id = ? AND oi.item_status = 'delivered'
                     GROUP BY ym, month ORDER BY ym DESC LIMIT 6");
$st->execute([$sid]);
$months = $st->fetchAll();

$st = $pdo->prepare("SELECT oi.order_id, oi.quantity, oi.price, o.created_at, p.title
                     FROM order_items oi JOIN orders o ON o.id = oi.order_id JOIN products p ON p.id = oi.product_id
                     WHERE oi.seller_id = ? AND oi.item_status = 'delivered' ORDER BY o.created_at DESC LIMIT 20");
$st->execute([$sid]);
$history = $st->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="container my-4">
  <h3>Earnings &amp; Sales</h3>
  <div class="row g-3 mt-1">
    <div class="col-md-4"><div class="card p-3 text-center shadow-sm border-0"><h3><?= format_price($done['amt']) ?></h3><span class="text-muted">Total earned (delivered)</span></div></div>
    <div class="col-md-4"><div class="card p-3 text-center shadow-sm border-0"><h3><?= format_price($pending) ?></h3><span class="text-muted">Pending (confirmed / shipped)</span></div></div>
    <div class="col-md-4"><div class="card p-3 text-center shadow-sm border-0"><h3><?= (int)$done['n'] ?></h3><span class="text-muted">Items sold</span></div></div>
  </div>

  <div class="row g-3 mt-2">
    <div class="col-lg-5">
      <div class="card border-0 shadow-sm p-3">
        <h6>Monthly sales</h6>
        <table class="table table-sm mb-0">
          <thead><tr><th>Month</th><th>Items</th><th>Amount</th></tr></thead>
          <tbody>
          <?php if (!$months): ?><tr><td colspan="3" class="text-muted">No sales yet.</td></tr><?php endif; ?>
          <?php foreach ($months as $m): ?>
            <tr><td><?= e($m['month']) ?></td><td><?= (int)$m['n'] ?></td><td><?= format_price($m['amt']) ?></td></tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm p-3">
        <h6>Sales history (latest 20)</h6>
        <div class="table-responsive">
          <table class="table table-sm mb-0">
            <thead><tr><th>Order</th><th>Product</th><th>Qty</th><th>Amount</th><th>Date</th></tr></thead>
            <tbody>
            <?php if (!$history): ?><tr><td colspan="5" class="text-muted">No delivered orders yet.</td></tr><?php endif; ?>
            <?php foreach ($history as $h): ?>
              <tr>
                <td>#<?= (int)$h['order_id'] ?></td><td><?= e($h['title']) ?></td><td><?= (int)$h['quantity'] ?></td>
                <td><?= format_price($h['price'] * $h['quantity']) ?></td><td><?= e(date('d M Y', strtotime($h['created_at']))) ?></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>