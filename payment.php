<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('buyer');
$pageTitle = 'Payment';
$orderId = (int)($_GET['order'] ?? 0);

$st = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$st->execute([$orderId, $_SESSION['user_id']]);
$o = $st->fetch();
if (!$o) {
    set_flash('danger', 'Order not found.');
    redirect('buyer/orders.php');
}
if ($o['order_status'] !== 'pending' || $o['payment_status'] === 'paid') {
    redirect('buyer/order-details.php?id=' . $orderId);
}
require __DIR__ . '/../includes/header.php';
?>
<div class="container my-5">
  <div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <h4 class="text-center mb-1"><i class="bi bi-shield-lock"></i> Secure Payment</h4>
          <p class="text-center text-muted small">Order #<?= (int)$o['id'] ?></p>
          <div class="alert alert-info small py-2">Demo payment gateway. No real money and no card details are used or stored.</div>
          <?php if ($o['payment_status'] === 'failed'): ?>
            <div class="alert alert-danger py-2">Your last payment attempt failed. You can try again.</div>
          <?php endif; ?>
          <div class="text-center my-3">
            <div class="text-muted">Amount to pay</div>
            <div class="display-6 fw-bold"><?= format_price($o['total_amount']) ?></div>
          </div>
          <form method="post" action="payment-process.php">
            <?= csrf_field() ?>
            <input type="hidden" name="order_id" value="<?= (int)$o['id'] ?>">
            <div class="mb-3">
              <label class="form-label">Payment method</label>
              <select name="method" class="form-select">
                <option>UPI</option>
                <option>Card</option>
                <option>Net Banking</option>
              </select>
            </div>
            <button name="result" value="success" class="btn btn-success w-100 mb-2">Pay <?= format_price($o['total_amount']) ?></button>
            <button name="result" value="fail" class="btn btn-outline-danger w-100 mb-2">Simulate Failed Payment</button>
            <a href="orders.php" class="btn btn-link w-100">Pay later</a>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>