<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('buyer');
$pageTitle = 'Order Details';
$uid = (int)$_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

function load_order($pdo, $id, $uid) {
    $st = $pdo->prepare("SELECT o.*, a.full_name, a.phone, a.address_line, a.city, a.state, a.pincode
                         FROM orders o JOIN addresses a ON a.id = o.address_id WHERE o.id = ? AND o.user_id = ?");
    $st->execute([$id, $uid]);
    return $st->fetch();
}
// can cancel only before anything is shipped
function can_cancel($pdo, $o) {
    if (!in_array($o['order_status'], ['pending', 'confirmed'], true)) return false;
    $st = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE order_id = ? AND item_status NOT IN ('pending','confirmed')");
    $st->execute([$o['id']]);
    return (int)$st->fetchColumn() === 0;
}

$o = load_order($pdo, $id, $uid);
if (!$o) {
    set_flash('danger', 'Order not found.');
    redirect('buyer/orders.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Invalid request.');
        redirect('buyer/order-details.php?id=' . $id);
    }
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? FOR UPDATE');
        $st->execute([$id, $uid]);
        $locked = $st->fetch();
        if (!$locked || !can_cancel($pdo, $locked)) {
            $pdo->rollBack();
            set_flash('danger', 'This order can no longer be cancelled.');
            redirect('buyer/order-details.php?id=' . $id);
        }
        $refund = $locked['payment_status'] === 'paid';
        if ($refund) {
            $st = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
            $st->execute([$id]);
            $back = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            foreach ($st->fetchAll() as $l) $back->execute([$l['quantity'], $l['product_id']]);
            $pdo->prepare("UPDATE payments SET status='refunded' WHERE order_id = ?")->execute([$id]);
            $pdo->prepare("UPDATE orders SET payment_status='refunded' WHERE id = ?")->execute([$id]);
        }
        $pdo->prepare("UPDATE orders SET order_status='cancelled' WHERE id = ?")->execute([$id]);
        $pdo->prepare("UPDATE order_items SET item_status='cancelled' WHERE order_id = ?")->execute([$id]);

        notify($pdo, $uid, 'Order cancelled', 'Your order #' . $id . ' was cancelled.' . ($refund ? ' Your payment has been refunded.' : ''));
        $st = $pdo->prepare('SELECT DISTINCT s.user_id FROM order_items oi JOIN sellers s ON s.id = oi.seller_id WHERE oi.order_id = ?');
        $st->execute([$id]);
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $su) notify($pdo, $su, 'Order cancelled', 'Order #' . $id . ' was cancelled by the buyer.');
        $pdo->commit();
        set_flash('success', 'Order cancelled.' . ($refund ? ' Your payment has been refunded.' : ''));
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        set_flash('danger', 'Could not cancel the order.');
    }
    redirect('buyer/order-details.php?id=' . $id);
}

$st = $pdo->prepare("
    SELECT oi.quantity, oi.price, oi.item_status, oi.product_id, p.title, s.store_name,
      (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS image
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    JOIN sellers s ON s.id = oi.seller_id
    WHERE oi.order_id = ?
");
$st->execute([$id]);
$lines = $st->fetchAll();

$st = $pdo->prepare('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1');
$st->execute([$id]);
$pay = $st->fetch();

$cancellable = can_cancel($pdo, $o);
$steps = ['Placed', 'Confirmed', 'Shipped', 'Delivered'];
$idx = ['pending' => 0, 'confirmed' => 1, 'shipped' => 2, 'delivered' => 3][$o['order_status']] ?? -1;

require __DIR__ . '/../includes/header.php';
?>
<div class="container my-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="mb-0">Order #<?= (int)$o['id'] ?></h3>
    <a href="orders.php" class="btn btn-sm btn-outline-secondary">Back to orders</a>
  </div>

  <div class="card border-0 shadow-sm p-4 mb-3">
    <?php if ($o['order_status'] === 'cancelled'): ?>
      <div class="alert alert-danger mb-0">This order was cancelled.<?= $o['payment_status'] === 'refunded' ? ' Your payment has been refunded.' : '' ?></div>
    <?php else: ?>
      <div class="d-flex justify-content-between text-center">
        <?php foreach ($steps as $i => $label): ?>
          <div class="flex-fill">
            <div class="rounded-circle mx-auto d-flex align-items-center justify-content-center <?= $i <= $idx ? 'bg-success text-white' : 'bg-light text-muted border' ?>" style="width:42px;height:42px">
              <i class="bi <?= $i <= $idx ? 'bi-check-lg' : 'bi-circle' ?>"></i>
            </div>
            <div class="small mt-1 <?= $i <= $idx ? 'fw-semibold' : 'text-muted' ?>"><?= $label ?></div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="row g-3">
    <div class="col-lg-8">
      <div class="card border-0 shadow-sm">
        <div class="table-responsive">
          <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Product</th><th>Price</th><th>Qty</th><th>Total</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($lines as $l): ?>
              <tr>
                <td>
                  <div class="d-flex align-items-center gap-2">
                    <?php if ($l['image']): ?>
                      <img src="<?= BASE_URL ?>/uploads/products/<?= e($l['image']) ?>" width="50" height="50" class="rounded" style="object-fit:cover" alt="">
                    <?php else: ?><i class="bi bi-image fs-3 text-muted"></i><?php endif; ?>
                    <div>
                      <a href="<?= BASE_URL ?>/product-details.php?id=<?= (int)$l['product_id'] ?>" class="text-dark fw-semibold"><?= e($l['title']) ?></a>
                      <div class="small text-muted">Sold by <?= e($l['store_name']) ?></div>
                      <?php if ($l['color'] || $l['storage']): ?><div class="small"><?= e(implode(' · ', array_filter([$l['color'], $l['storage']]))) ?></div><?php endif; ?>
                    </div>
                  </div>
                </td>
                <td><?= format_price($l['price']) ?></td>
                <td><?= (int)$l['quantity'] ?></td>
                <td><?= format_price($l['price'] * $l['quantity']) ?></td>
                <td><span class="badge bg-<?= badge_class($l['item_status']) ?>"><?= e($l['item_status']) ?></span></td>
              </tr>
            <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card border-0 shadow-sm p-3 mb-3">
        <h6>Delivery address</h6>
        <div class="small">
          <strong><?= e($o['full_name']) ?></strong> (<?= e($o['phone']) ?>)<br>
          <?= e($o['address_line']) ?>, <?= e($o['city']) ?>, <?= e($o['state']) ?> - <?= e($o['pincode']) ?>
        </div>
      </div>
      <div class="card border-0 shadow-sm p-3">
        <h6>Payment</h6>
        <div class="small">
          Total: <strong><?= format_price($o['total_amount']) ?></strong><br>
          Status: <span class="badge bg-<?= badge_class($o['payment_status']) ?>"><?= e($o['payment_status']) ?></span><br>
          <?php if ($pay && $pay['transaction_id']): ?>Method: <?= e($pay['method']) ?><br>Transaction: <?= e($pay['transaction_id']) ?><br><?php endif; ?>
          Placed on: <?= e(date('d M Y, h:i A', strtotime($o['created_at']))) ?>
        </div>
        <?php if ($o['order_status'] === 'pending' && $o['payment_status'] !== 'paid'): ?>
          <a href="payment.php?order=<?= (int)$o['id'] ?>" class="btn btn-success w-100 mt-3">Pay now</a>
        <?php endif; ?>
        <?php if ($cancellable): ?>
          <form method="post" class="mt-3" onsubmit="return confirm('Cancel this order?');">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
            <button name="action" value="cancel" class="btn btn-outline-danger w-100">Cancel Order</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>