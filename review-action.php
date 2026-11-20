<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('buyer');
$uid = (int)$_SESSION['user_id'];
$pid = (int)($_POST['product_id'] ?? 0);
$back = 'product-details.php?id=' . $pid;

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verify_csrf($_POST['csrf_token'] ?? '')) {
    set_flash('danger', 'Invalid request.');
    redirect($back);
}
$rating  = (int)($_POST['rating'] ?? 0);
$comment = trim($_POST['comment'] ?? '');
if ($rating < 1 || $rating > 5 || $comment === '' || strlen($comment) > 1000) {
    set_flash('danger', 'Choose a rating and write a short review (max 1000 characters).');
    redirect($back);
}
// only buyers who received the product can review it
$st = $pdo->prepare("SELECT 1 FROM order_items oi JOIN orders o ON o.id = oi.order_id
                     WHERE o.user_id = ? AND oi.product_id = ? AND oi.item_status = 'delivered' LIMIT 1");
$st->execute([$uid, $pid]);
if (!$st->fetchColumn()) {
    set_flash('danger', 'You can only review products that were delivered to you.');
    redirect($back);
}
$pdo->prepare('INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (?,?,?,?)
               ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment)')
    ->execute([$pid, $uid, $rating, $comment]);

$st = $pdo->prepare('SELECT s.user_id, p.title FROM products p JOIN sellers s ON s.id = p.seller_id WHERE p.id = ?');
$st->execute([$pid]);
if ($r = $st->fetch()) notify($pdo, $r['user_id'], 'New review', 'A buyer reviewed "' . $r['title'] . '" (' . $rating . '/5).');

set_flash('success', 'Thanks for your review!');
redirect($back);