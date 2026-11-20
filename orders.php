<?php
require_once __DIR__ . '/../includes/functions.php';
$seller = require_approved_seller($pdo);
$pageTitle = 'Customer Orders';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Invalid request.');
        redirect('seller/orders.php');
    }
    $itemId = (int)($_POST['item_id'] ?? 0);
    $to = $_POST['status'] ?? '';
    $st = $pdo->prepare("SELECT oi.id, oi.order_id, oi.item_status, o.user_id AS buyer_id
                         FROM order_items oi JOIN orders o ON o.id = oi.order_id
                         WHERE oi.id = ? AND oi.seller_id = ? AND o.payment_status = 'paid'");
    $st->execute([$itemId, $seller['id']]);
    $row = $st->fetch();
    $next = ['confirmed' => 'shipped', 'shipped' => 'delivered'];
    if ($row && ($next[$row['item_status']] ?? null) === $to) {
        $pdo->prepare('UPDATE order_items SET item_status = ? WHERE id = ?')->execute([$to, $itemId]);
        sync_order_status($pdo, $row['order_id']);
        notify($pdo, $row['buyer_id'], 'Order update', 'An item in your order #' . $row['order_id'] . ' is now ' . $to . '.');
        set_flash('success', 'Marked as ' . $to . '.');
    } else {
        set_flash('danger', 'That status change is not allowed.');
    }
    redirect('seller/orders.php' . (!empty($_GET['status']) ? '?status=' . urlencode($_GET['status']) : ''));
}

$filter = $_GET['status'] ?? 'all';
if (!in_array($filter, ['all', 'confirmed', 'shipped', 'delivered', 'cancelled'], true)) $filter = 'all';

$sql = "SELECT oi.id, oi.order_id, oi.quantity, oi.price, oi.item_status, oi.color, oi.storage, o.created_at, o.user_id AS buyer_id,
               p.title, a.full_name, a.phone, a.address_line, a.city, a.state, a.pincode
        FROM order_items oi
        JOIN orders o ON o.id = oi.order_id
        JOIN products p ON p.id = oi.product_id
        JOIN addresses a ON a.id = o.address_id
        WHERE oi.seller_id = ? AND o.payment_status IN ('paid','refunded')";
$params = [$seller['id']];
if ($filter !== 'all') { $sql .= ' AND oi.item_status = ?'; $params[] = $filter; }
$sql .= ' ORDER BY o.created_at DESC, oi.id DESC';
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="container my-4">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="mb-0">Customer Orders</h3>
    <div class="btn-group btn-group-sm">
      <?php foreach (['all', 'confirmed', 'shipped', 'delivered', 'cancelled'] as $f): ?>
        <a href="?status=<?= $f ?>" class="btn btn-outline-dark <?= $filter === $f ? 'active' : '' ?>"><?= ucfirst($f) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="card border-0 shadow-sm">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Order</th><th>Product</th><th>Qty</th><th>Amount</th><th>Ship to</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-4">No orders here yet.</td></tr><?php endif; ?>
        <?php foreach ($rows as $r): ?>
          <tr>
            <td>#<?= (int)$r['order_id'] ?><div class="small text-muted"><?= e(date('d M Y', strtotime($r['created_at']))) ?></div></td>
            <td><?= e($r['title']) ?><?php if ($r['color'] || $r['storage']): ?><div class="small text-muted"><?= e(implode(' · ', array_filter([$r['color'], $r['storage']]))) ?></div><?php endif; ?></td>
            <td><?= (int)$r['quantity'] ?></td>
            <td><?= format_price($r['price'] * $r['quantity']) ?></td>
            <td class="small">
              <strong><?= e($r['full_name']) ?></strong> (<?= e($r['phone']) ?>)<br>
              <?= e($r['address_line']) ?>, <?= e($r['city']) ?>, <?= e($r['state']) ?> - <?= e($r['pincode']) ?><br>
              <a href="<?= BASE_URL ?>/messages.php?with=<?= (int)$r['buyer_id'] ?>">Message buyer</a>
            </td>
            <td><span class="badge bg-<?= badge_class($r['item_status']) ?>"><?= e($r['item_status']) ?></span></td>
            <td>
              <?php if (in_array($r['item_status'], ['confirmed', 'shipped'], true)): ?>
                <form method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="item_id" value="<?= (int)$r['id'] ?>">
                  <?php if ($r['item_status'] === 'confirmed'): ?>
                    <button name="status" value="shipped" class="btn btn-sm btn-primary">Mark shipped</button>
                  <?php else: ?>
                    <button name="status" value="delivered" class="btn btn-sm btn-success">Mark delivered</button>
                  <?php endif; ?>
                </form>
              <?php else: ?>-<?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>