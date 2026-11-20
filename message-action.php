<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

function json_out($ok, $msg, $extra = []) {
    echo json_encode(array_merge(['ok' => $ok, 'message' => $msg], $extra));
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(false, 'Invalid request.');
if (!verify_csrf($_POST['csrf_token'] ?? '')) json_out(false, 'Invalid request. Please refresh the page.');
if (!is_logged_in()) json_out(false, 'Please login to message the seller.', ['login' => true]);
if (current_role() !== 'buyer') json_out(false, 'Only buyers can message sellers.');

$pid = (int)($_POST['product_id'] ?? 0);
$msg = trim($_POST['message'] ?? '');
if ($msg === '' || strlen($msg) > 1000) json_out(false, 'Write a message (max 1000 characters).');

$st = $pdo->prepare("SELECT s.user_id, p.title FROM products p JOIN sellers s ON s.id = p.seller_id WHERE p.id = ? AND p.status = 'approved'");
$st->execute([$pid]);
$r = $st->fetch();
if (!$r) json_out(false, 'Product not found.');

$pdo->prepare('INSERT INTO messages (sender_id, receiver_id, product_id, message) VALUES (?,?,?,?)')
    ->execute([$_SESSION['user_id'], $r['user_id'], $pid, $msg]);
notify($pdo, $r['user_id'], 'New message', $_SESSION['name'] . ' sent you a message about "' . $r['title'] . '".');
json_out(true, 'Message sent! The seller can reply in your Messages.');