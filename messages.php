<?php
require_once __DIR__ . '/includes/functions.php';
require_role(['buyer', 'seller']);
$pageTitle = 'Messages';
$uid = (int)$_SESSION['user_id'];
$otherRole = current_role() === 'buyer' ? 'seller' : 'buyer';
$with = (int)($_GET['with'] ?? $_POST['with'] ?? 0);

$other = null;
if ($with) {
    $st = $pdo->prepare("SELECT id, name FROM users WHERE id = ? AND role = ? AND status = 'active'");
    $st->execute([$with, $otherRole]);
    $other = $st->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $msg = trim($_POST['message'] ?? '');
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Invalid request.');
    } elseif (!$other) {
        set_flash('danger', 'User not found.');
    } elseif ($msg === '' || strlen($msg) > 1000) {
        set_flash('danger', 'Write a message (max 1000 characters).');
    } else {
        $pdo->prepare('INSERT INTO messages (sender_id, receiver_id, message) VALUES (?,?,?)')->execute([$uid, $with, $msg]);
        notify($pdo, $with, 'New message', 'You have a new message from ' . $_SESSION['name'] . '.');
    }
    redirect('messages.php?with=' . $with);
}

$thread = [];
if ($other) {
    $pdo->prepare('UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ?')->execute([$uid, $with]);
    $st = $pdo->prepare("SELECT m.*, p.title FROM messages m LEFT JOIN products p ON p.id = m.product_id
                         WHERE (m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?)
                         ORDER BY m.created_at ASC, m.id ASC");
    $st->execute([$uid, $with, $with, $uid]);
    $thread = $st->fetchAll();
}

$st = $pdo->prepare("
    SELECT u.id, u.name, MAX(m.created_at) AS last_at, SUM(m.receiver_id = ? AND m.is_read = 0) AS unread
    FROM messages m JOIN users u ON u.id = IF(m.sender_id = ?, m.receiver_id, m.sender_id)
    WHERE m.sender_id = ? OR m.receiver_id = ?
    GROUP BY u.id, u.name ORDER BY last_at DESC
");
$st->execute([$uid, $uid, $uid, $uid]);
$convos = $st->fetchAll();

require __DIR__ . '/includes/header.php';
?>
<div class="container my-4">
  <h3 class="mb-3">Messages</h3>
  <div class="row g-3">
    <div class="col-md-4">
      <div class="list-group shadow-sm">
        <?php if (!$convos): ?><div class="list-group-item text-muted small">No conversations yet.</div><?php endif; ?>
        <?php foreach ($convos as $c): ?>
          <a href="messages.php?with=<?= (int)$c['id'] ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center <?= $with === (int)$c['id'] ? 'active' : '' ?>">
            <span><?= e($c['name']) ?></span>
            <?php if ((int)$c['unread'] > 0): ?><span class="badge bg-danger"><?= (int)$c['unread'] ?></span><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="col-md-8">
      <?php if (!$other): ?>
        <div class="card border-0 shadow-sm p-5 text-center text-muted">Select a conversation.</div>
      <?php else: ?>
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white"><strong><?= e($other['name']) ?></strong></div>
          <div class="card-body" style="max-height:420px;overflow-y:auto">
            <?php if (!$thread): ?><p class="text-muted small mb-0">No messages yet. Say hello!</p><?php endif; ?>
            <?php foreach ($thread as $m): $mine = (int)$m['sender_id'] === $uid; ?>
              <div class="d-flex <?= $mine ? 'justify-content-end' : '' ?> mb-2">
                <div class="p-2 rounded <?= $mine ? 'bg-dark text-white' : 'bg-light border' ?>" style="max-width:75%">
                  <?php if ($m['title']): ?><div class="small opacity-75">About: <?= e($m['title']) ?></div><?php endif; ?>
                  <?= nl2br(e($m['message'])) ?>
                  <div class="small opacity-50 text-end"><?= e(date('d M, h:i A', strtotime($m['created_at']))) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <div class="card-footer bg-white">
            <form method="post" class="d-flex gap-2">
              <?= csrf_field() ?>
              <input type="hidden" name="with" value="<?= (int)$with ?>">
              <input type="text" name="message" class="form-control" maxlength="1000" placeholder="Type a reply..." required>
              <button class="btn btn-dark">Send</button>
            </form>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>