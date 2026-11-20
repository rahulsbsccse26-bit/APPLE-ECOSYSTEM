<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

function json_out($ok, $msg, $extra = []) {
    echo json_encode(array_merge(['ok' => $ok, 'message' => $msg], $extra));
    exit;
}
function cart_summary($pdo, $uid) {
    $st = $pdo->prepare("SELECT COALESCE(SUM(c.quantity),0) AS cnt, COALESCE(SUM(c.quantity * p.price),0) AS total
                         FROM cart c JOIN products p ON p.id = c.product_id WHERE c.user_id = ?");
    $st->execute([$uid]);
    $r = $st->fetch();
    return ['cart_count' => (int)$r['cnt'], 'total' => format_price($r['total'])];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(false, 'Invalid request.');
if (!verify_csrf($_POST['csrf_token'] ?? '')) json_out(false, 'Invalid request. Please refresh the page.');
if (!is_logged_in()) json_out(false, 'Please login to continue.', ['login' => true]);
if (current_role() !== 'buyer') json_out(false, 'Only buyers can use the cart.');

$uid    = (int)$_SESSION['user_id'];
$action = $_POST['action'] ?? '';
$pid    = (int)($_POST['product_id'] ?? 0);

if ($action === 'remove') {
    $pdo->prepare('DELETE FROM cart WHERE user_id = ? AND product_id = ?')->execute([$uid, $pid]);
    json_out(true, 'Item removed.', cart_summary($pdo, $uid));
}

if (!in_array($action, ['add', 'update'], true)) json_out(false, 'Unknown action.');

$st = $pdo->prepare("SELECT p.price, p.stock, p.colors, p.storage_options FROM products p JOIN sellers s ON s.id = p.seller_id
                     WHERE p.id = ? AND p.status = 'approved' AND s.approval_status = 'approved'");
$st->execute([$pid]);
$p = $st->fetch();
if (!$p) json_out(false, 'This product is not available.');
$stock = (int)$p['stock'];
if ($stock < 1) json_out(false, 'Sorry, this product is out of stock.');

if ($action === 'add') {
    $qty = max(1, (int)($_POST['quantity'] ?? 1));

    // colour / storage: must be one of the seller's options (first option if none was sent)
    $colors   = parse_options($p['colors']);
    $storages = parse_options($p['storage_options']);
    $color    = trim($_POST['color'] ?? '');
    $storage  = trim($_POST['storage'] ?? '');
    if ($colors) {
        if ($color === '') $color = $colors[0];
        elseif (!in_array($color, $colors, true)) json_out(false, 'Please choose a valid colour.');
    } else { $color = ''; }
    if ($storages) {
        if ($storage === '') $storage = $storages[0];
        elseif (!in_array($storage, $storages, true)) json_out(false, 'Please choose a valid storage option.');
    } else { $storage = ''; }

    $st = $pdo->prepare('SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?');
    $st->execute([$uid, $pid]);
    $have = (int)$st->fetchColumn();
    $new = $have + $qty;
    if ($new > $stock) {
        json_out(false, 'Only ' . $stock . ' in stock.' . ($have ? ' You already have ' . $have . ' in your cart.' : ''));
    }
    $pdo->prepare('INSERT INTO cart (user_id, product_id, quantity, color, storage) VALUES (?, ?, ?, ?, ?)
                   ON DUPLICATE KEY UPDATE quantity = ?, color = ?, storage = ?')
        ->execute([$uid, $pid, $new, $color ?: null, $storage ?: null, $new, $color ?: null, $storage ?: null]);
    json_out(true, 'Added to cart!', cart_summary($pdo, $uid));
}

// update quantity
$qty = max(1, (int)($_POST['quantity'] ?? 1));
if ($qty > $stock) json_out(false, 'Only ' . $stock . ' in stock.');
$pdo->prepare('UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?')->execute([$qty, $uid, $pid]);
json_out(true, 'Cart updated.', array_merge(cart_summary($pdo, $uid), ['line_total' => format_price($p['price'] * $qty)]));