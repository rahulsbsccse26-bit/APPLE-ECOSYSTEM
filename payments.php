<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
$pageTitle = 'Payments';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Invalid request.');
    } else {
        $res = admin_cancel_refund($pdo, (int)($_POST['order_id'] ?? 0));
        set_flash($res === 'refunded' ? 'success' : 'danger', $res === 'refunded' ? 'Payment refunded and order cancelled.' : 'This payment cannot be refunded.');
    }
    redirect('admin/payments.php');
}

$payments = $pdo->query("
    SELECT pay.*, o.order_status, u.name AS buyer
    FROM payments pay JOIN orders o ON o.id = pay.order_id JOIN users u ON u.id = o.user_id
    ORDER BY pay.created_at DESC
")->fetchAll();
$collected = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'success'")->fetchColumn();
$refunded  = (float)$pdo->query("SELECT COALESCE(SUM(amount),0) FROM payments WHERE status = 'refunded'")->fetchColumn();

require __DIR__ . '/../includes/header.php';
?>
<div class="container my-4">
  <h3>Payments</h3>
  <div class="row g-3 mb-3">
    <div class="col-md-6"><div class="card p-3 text-center shadow-sm border-0"><h4><?= format_price($collected) ?></h4><span class="text-muted">Collected (successful)</span></div></div>
    <div class="col-md-6"><div class="card p-3 text-center shadow-sm border-0"><h4><?= format_price($refunded) ?></h4><span class="text-muted">Refunded</span></div></div>
  </div>
  <div class="card border-0 shadow-sm">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Order</th><th>Buyer</th><th>Amount</th><th>Method</th><th>Transaction</th><th>Status</th><th>Date</th><th>Action</th></tr></thead>
        <tbody>
        <?php if (!$payments): ?><tr><td colspan="8" class="text-center text-muted py-4">No payments yet.</td></tr><?php endif; ?>
        <?php foreach ($payments as $p): ?>
          <tr>
            <td>#<?= (int)$p['order_id'] ?></td>
            <td><?= e($p['buyer']) ?></td>
            <td><?= format_price($p['amount']) ?></td>
            <td><?= e($p['method']) ?></td>
            <td class="small"><?= e($p['transaction_id'] ?: '-') ?></td>
            <td><span class="badge bg-<?= badge_class($p['status']) ?>"><?= e($p['status']) ?></span></td>
            <td class="small"><?= e(date('d M Y', strtotime($p['created_at']))) ?></td>
            <td>
              <?php if ($p['status'] === 'success' && $p['order_status'] !== 'delivered'): ?>
                <form method="post" onsubmit="return confirm('Refund this payment and cancel the order?');">
                  <?= csrf_field() ?>
                  <input type="hidden" name="order_id" value="<?= (int)$p['order_id'] ?>">
                  <button class="btn btn-sm btn-outline-danger">Refund</button>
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