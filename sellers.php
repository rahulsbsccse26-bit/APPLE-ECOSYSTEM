<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('admin');
$pageTitle = 'Manage Sellers';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Invalid request.');
        redirect('admin/sellers.php');
    }
    $id = (int)($_POST['seller_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if ($id && in_array($action, ['approve', 'reject'], true)) {
        $status = $action === 'approve' ? 'approved' : 'rejected';
        $pdo->prepare('UPDATE sellers SET approval_status = ? WHERE id = ?')->execute([$status, $id]);
        $st = $pdo->prepare('SELECT user_id FROM sellers WHERE id = ?');
        $st->execute([$id]);
        if ($uid = $st->fetchColumn()) {
            notify($pdo, $uid, 'Seller account ' . $status, 'Your seller account has been ' . $status . ' by the admin.');
        }
        set_flash('success', 'Seller ' . $status . '.');
    }
    redirect('admin/sellers.php');
}

$sellers = $pdo->query("
    SELECT s.id, s.store_name, s.approval_status, s.created_at, u.name, u.email, u.phone
    FROM sellers s JOIN users u ON u.id = s.user_id
    ORDER BY FIELD(s.approval_status,'pending','approved','rejected'), s.created_at DESC
")->fetchAll();

require __DIR__ . '/../includes/header.php';
?>
<div class="container my-4">
  <h3>Manage Sellers</h3>
  <div class="card border-0 shadow-sm mt-3">
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0">
        <thead class="table-light">
          <tr><th>#</th><th>Store</th><th>Owner</th><th>Email</th><th>Phone</th><th>Status</th><th>Action</th></tr>
        </thead>
        <tbody>
        <?php if (!$sellers): ?><tr><td colspan="7" class="text-center text-muted py-4">No sellers yet.</td></tr><?php endif; ?>
        <?php foreach ($sellers as $s): ?>
          <tr>
            <td><?= (int)$s['id'] ?></td>
            <td><?= e($s['store_name']) ?></td>
            <td><?= e($s['name']) ?></td>
            <td><?= e($s['email']) ?></td>
            <td><?= e($s['phone'] ?: '-') ?></td>
            <td><span class="badge bg-<?= badge_class($s['approval_status']) ?>"><?= e($s['approval_status']) ?></span></td>
            <td>
              <form method="post" class="d-inline"><?= csrf_field() ?>
                <input type="hidden" name="seller_id" value="<?= (int)$s['id'] ?>">
                <button name="action" value="approve" class="btn btn-sm btn-success" <?= $s['approval_status'] === 'approved' ? 'disabled' : '' ?>>Approve</button>
                <button name="action" value="reject" class="btn btn-sm btn-danger" <?= $s['approval_status'] === 'rejected' ? 'disabled' : '' ?>>Reject</button>
              </form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>