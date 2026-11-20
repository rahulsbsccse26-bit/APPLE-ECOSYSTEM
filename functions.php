<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/',
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_start();
}

// XSS protection: always wrap output with e()
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// CSRF
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}
function verify_csrf($token) {
    return !empty($_SESSION['csrf_token']) && is_string($token)
        && hash_equals($_SESSION['csrf_token'], $token);
}

// Redirect + flash messages
function redirect($path) {
    header('Location: ' . BASE_URL . '/' . ltrim($path, '/'));
    exit;
}
function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// Auth helpers
function is_logged_in() {
    return !empty($_SESSION['user_id']);
}
function current_role() {
    return $_SESSION['role'] ?? null;
}
function dashboard_url() {
    $role = current_role();
    if ($role === 'admin')  return BASE_URL . '/admin/dashboard.php';
    if ($role === 'seller') return BASE_URL . '/seller/dashboard.php';
    if ($role === 'buyer')  return BASE_URL . '/buyer/dashboard.php';
    return BASE_URL . '/auth/login.php';
}
function require_login() {
    if (!is_logged_in()) {
        set_flash('warning', 'Please login first.');
        redirect('auth/login.php');
    }
}
// Usage: require_role('seller')  or  require_role(['buyer','seller'])
function require_role($roles) {
    require_login();
    $roles = (array)$roles;
    if (!in_array(current_role(), $roles, true)) {
        set_flash('danger', 'You do not have permission to access that page.');
        header('Location: ' . dashboard_url());
        exit;
    }
}

// Misc
function format_price($amount) {
    return '₹' . number_format((float)$amount, 2);
}
function cart_count($pdo) {
    if (!is_logged_in() || current_role() !== 'buyer') return 0;
    $st = $pdo->prepare('SELECT COALESCE(SUM(quantity),0) FROM cart WHERE user_id = ?');
    $st->execute([$_SESSION['user_id']]);
    return (int)$st->fetchColumn();
}

// ---------- Product / upload helpers ----------
function badge_class($status) {
    return [
        'pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger',
        'confirmed' => 'info', 'shipped' => 'primary', 'delivered' => 'success', 'cancelled' => 'danger',
        'paid' => 'success', 'success' => 'success', 'failed' => 'danger', 'refunded' => 'secondary'
    ][$status] ?? 'secondary';
}
function notify($pdo, $userId, $title, $message) {
    $pdo->prepare('INSERT INTO notifications (user_id, title, message) VALUES (?, ?, ?)')
        ->execute([$userId, $title, $message]);
}

// Seller must be logged in AND approved. Returns the seller row.
function require_approved_seller($pdo) {
    require_role('seller');
    $st = $pdo->prepare('SELECT * FROM sellers WHERE user_id = ?');
    $st->execute([$_SESSION['user_id']]);
    $s = $st->fetch();
    if (!$s || $s['approval_status'] !== 'approved') {
        set_flash('warning', 'Your seller account must be approved by the admin first.');
        redirect('seller/dashboard.php');
    }
    return $s;
}

// Turns $_FILES['images'] (multiple) into a simple list
function normalize_files($f) {
    $out = [];
    if (!isset($f['name']) || !is_array($f['name'])) return $out;
    foreach ($f['name'] as $i => $n) {
        if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
        $out[] = ['name' => $n, 'tmp_name' => $f['tmp_name'][$i], 'size' => $f['size'][$i], 'error' => $f['error'][$i]];
    }
    return $out;
}

// Validates + saves one image. Returns [filename, error]
function save_product_image($file) {
    if ($file['error'] !== UPLOAD_ERR_OK) return [null, 'Image upload failed.'];
    if ($file['size'] > 2 * 1024 * 1024) return [null, 'Each image must be under 2 MB.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) return [null, 'Only JPG, PNG or WEBP images are allowed.'];
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/../uploads/products/' . $name)) {
        return [null, 'Could not save the image.'];
    }
    return [$name, null];
}
// ---------- Orders / messages helpers ----------
// Updates the main order status from the status of its items
function sync_order_status($pdo, $orderId) {
    $st = $pdo->prepare("SELECT item_status FROM order_items WHERE order_id = ? AND item_status <> 'cancelled'");
    $st->execute([$orderId]);
    $s = $st->fetchAll(PDO::FETCH_COLUMN);
    if (!$s) return;
    if (count(array_unique($s)) === 1 && $s[0] === 'delivered') $new = 'delivered';
    elseif (in_array('shipped', $s, true) || in_array('delivered', $s, true)) $new = 'shipped';
    else $new = 'confirmed';
    $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ? AND order_status IN ('confirmed','shipped','delivered')")
        ->execute([$new, $orderId]);
}

// Admin: cancel an order and refund it if it was paid. Returns 'refunded', 'cancelled' or false.
function admin_cancel_refund($pdo, $orderId) {
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT * FROM orders WHERE id = ? FOR UPDATE');
        $st->execute([$orderId]);
        $o = $st->fetch();
        $st = $pdo->prepare("SELECT COUNT(*) FROM order_items WHERE order_id = ? AND item_status = 'delivered'");
        $st->execute([$orderId]);
        if (!$o || in_array($o['order_status'], ['cancelled', 'delivered'], true) || (int)$st->fetchColumn() > 0) {
            $pdo->rollBack();
            return false;
        }
        $refund = $o['payment_status'] === 'paid';
        if ($refund) {
            $st = $pdo->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ? AND item_status <> 'cancelled'");
            $st->execute([$orderId]);
            $back = $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?');
            foreach ($st->fetchAll() as $l) $back->execute([$l['quantity'], $l['product_id']]);
            $pdo->prepare("UPDATE payments SET status = 'refunded' WHERE order_id = ?")->execute([$orderId]);
            $pdo->prepare("UPDATE orders SET payment_status = 'refunded' WHERE id = ?")->execute([$orderId]);
        }
        $pdo->prepare("UPDATE orders SET order_status = 'cancelled' WHERE id = ?")->execute([$orderId]);
        $pdo->prepare("UPDATE order_items SET item_status = 'cancelled' WHERE order_id = ?")->execute([$orderId]);

        notify($pdo, $o['user_id'], 'Order cancelled', 'Your order #' . $orderId . ' was cancelled by the admin.' . ($refund ? ' Your payment has been refunded.' : ''));
        $st = $pdo->prepare('SELECT DISTINCT s.user_id FROM order_items oi JOIN sellers s ON s.id = oi.seller_id WHERE oi.order_id = ?');
        $st->execute([$orderId]);
        foreach ($st->fetchAll(PDO::FETCH_COLUMN) as $su) notify($pdo, $su, 'Order cancelled', 'Order #' . $orderId . ' was cancelled by the admin.');
        $pdo->commit();
        return $refund ? 'refunded' : 'cancelled';
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return false;
    }
}

function unread_messages($pdo) {
    if (!is_logged_in()) return 0;
    $st = $pdo->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0');
    $st->execute([$_SESSION['user_id']]);
    return (int)$st->fetchColumn();
}

// "Black, White, Blue" -> ['Black','White','Blue']
function parse_options($str) {
    $out = [];
    foreach (explode(',', (string)$str) as $v) {
        $v = trim($v);
        if ($v !== '' && strlen($v) <= 40 && !in_array($v, $out, true)) $out[] = $v;
    }
    return array_slice($out, 0, 10);
}

// Changes a user's password. Returns an error message, or null if it worked.
function change_user_password($pdo, $uid, $current, $new, $confirm) {
    $st = $pdo->prepare('SELECT password FROM users WHERE id = ?');
    $st->execute([$uid]);
    $hash = $st->fetchColumn();
    if (!$hash || !password_verify($current, $hash)) return 'Your current password is incorrect.';
    if (strlen($new) < 8 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/[0-9]/', $new))
        return 'New password must be at least 8 characters with letters and numbers.';
    if ($new !== $confirm) return 'New passwords do not match.';
    $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
    return null;
}