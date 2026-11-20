<?php
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

function json_out($ok, $msg, $extra = []) {
    echo json_encode(array_merge(['ok' => $ok, 'message' => $msg], $extra));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(false, 'Invalid request.');
if (!verify_csrf($_POST['csrf_token'] ?? '')) json_out(false, 'Invalid request. Please refresh the page.');
if (!is_logged_in()) json_out(false, 'Please login to continue.', ['login' => true]);
if (current_role() !== 'buyer') json_out(false, 'Only buyers can use the wishlist.');

$uid = (int)$_SESSION['user_id'];
$pid = (int)($_POST['product_id'] ?? 0);

$st = $pdo->prepare('SELECT id FROM products WHERE id = ?');
$st->execute([$pid]);
if (!$st->fetch()) json_out(false, 'Product not found.');

$st = $pdo->prepare('SELECT id FROM wishlist WHERE user_id = ? AND product_id = ?');
$st->execute([$uid, $pid]);
if ($st->fetch()) {
    $pdo->prepare('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?')->execute([$uid, $pid]);
    json_out(true, 'Removed from wishlist.', ['wished' => false]);
}
$pdo->prepare('INSERT INTO wishlist (user_id, product_id) VALUES (?, ?)')->execute([$uid, $pid]);
json_out(true, 'Added to wishlist!', ['wished' => true]);