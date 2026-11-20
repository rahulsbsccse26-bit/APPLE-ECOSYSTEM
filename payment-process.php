<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('buyer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('danger', 'Invalid request.');
    redirect('buyer/orders.php');
}
$uid     = (int)$_SESSION['user_id'];
$orderId = (int)($_POST['order_id'] ?? 0);
$result  = ($_POST['result'] ?? '') === 'success' ? 'success' : 'fail';
$method  = in_array($_POST['method'] ?? '', ['UPI', 'Card', 'Net Banking'], true) ? $_POST['method'] : 'UPI';

try {
    $pdo->beginTransaction();
    $st = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ? FOR UPDATE');
    $st->execute([$orderId, $uid]);
    $o = $st->fetch();
    if (!$o || $o['order_status'] !== 'pending' || $o['payment_status'] === 'paid') {
        $pdo->rollBack();
        set_flash('warning', 'This order cannot be paid.');
        redirect('buyer/orders.php');
    }

    if ($result === 'fail') {
        $pdo->prepare("UPDATE payments SET status='failed', method=? WHERE order_id=?")->execute([$method, $orderId]);
        $pdo->prepare("UPDATE orders SET payment_status='failed' WHERE id=?")->execute([$orderId]);
        notify($pdo, $uid, 'Payment failed', 'Payment for order #' . $orderId . ' failed. You can try again from My Orders.');
        $pdo->commit();
        set_flash('danger', 'Payment failed. Please try again.');
        redirect('buyer/payment.php?order=' . $orderId);
    }

    // success: re-check stock on the server, then reduce it
    $st = $pdo->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = ?');
    $st->execute([$orderId]);
    $lines = $st->fetchAll();

    $short = false;
    $lock = $pdo->prepare('SELECT stock FROM products WHERE id = ? FOR UPDATE');
    foreach ($lines as $l) {
        $lock->execute([$l['product_id']]);
        if ((int)$lock->fetchColumn() < (int)$l['quantity']) { $short = true; break; }
    }
    if ($short) {
        $pdo->prepare("UPDATE payments SET status='failed', method=? WHERE order_id=?")->execute([$method, $orderId]);
        $pdo->prepare("UPDATE orders SET order_status='cancelled', payment_status='failed' WHERE id=?")->execute([$orderId]);
        $pdo->prepare("UPDATE order_items SET item_status='cancelled' WHERE order_id=?")->execute([$orderId]);
        $pdo->commit();
        set_flash('danger', 'Sorry, an item went out of stock. The order was cancelled and you were not charged.');
        redirect('buyer/orders.php');
    }

    $dec = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
    $del = $pdo->prepare('DELETE FROM cart WHERE user_id = ? AND product_id = ?');
    foreach ($lines as $l) {
        $dec->execute([$l['quantity'], $l['product_id']]);
        $del->execute([$uid, $l['product_id']]);
    }
    $txn = 'TXN' . strtoupper(bin2hex(random_bytes(6)));
    $gw  = 'GW' . strtoupper(bin2hex(random_bytes(5)));
    $pdo->prepare("UPDATE payments SET status='success', method=?, transaction_id=?, gateway_order_id=? WHERE order_id=?")
        ->execute([$method, $txn, $gw, $orderId]);
    $pdo->prepare("UPDATE orders SET order_status='confirmed', payment_status='paid' WHERE id=?")->execute([$orderId]);
    $pdo->prepare("UPDATE order_items SET item_status='confirmed' WHERE order_id=?")->execute([$orderId]);

    notify($pdo, $uid, 'Order confirmed', 'Your order #' . $orderId . ' is confirmed. Payment received.');
    $st = $pdo->prepare('SELECT DISTINCT s.user_id FROM order_items oi JOIN sellers s ON s.id = oi.seller_id WHERE oi.order_id = ?');
    $st->execute([$orderId]);
    foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $sellerUser) {
        notify($pdo, $sellerUser, 'New order', 'You received a new order #' . $orderId . '.');
    }
    $pdo->commit();
    set_flash('success', 'Payment successful! Your order is confirmed.');
    redirect('buyer/order-details.php?id=' . $orderId);
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('danger', 'Something went wrong while processing the payment.');
    redirect('buyer/orders.php');
}