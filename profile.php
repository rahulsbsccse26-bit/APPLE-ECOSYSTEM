<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('seller');
$pageTitle = 'Seller Profile';
$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('danger', 'Invalid request.');
        redirect('seller/profile.php');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $name  = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $store = trim($_POST['store_name'] ?? '');
        $desc  = trim($_POST['store_description'] ?? '');
        $addr  = trim($_POST['address'] ?? '');
        if (strlen($name) < 2 || strlen($name) > 100) set_flash('danger', 'Name must be 2 to 100 characters.');
        elseif ($phone !== '' && !preg_match('/^[0-9]{10}$/', $phone)) set_flash('danger', 'Phone must be 10 digits.');
        elseif (strlen($store) < 2 || strlen($store) > 150) set_flash('danger', 'Store name must be 2 to 150 characters.');
        elseif (strlen($desc) > 1000 || strlen($addr) > 255) set_flash('danger', 'Description or address is too long.');
        else {
            $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?')->execute([$name, $phone ?: null, $uid]);
            $pdo->prepare('UPDATE sellers SET store_name = ?, store_description = ?, address = ? WHERE user_id = ?')
                ->execute([$store, $desc ?: null, $addr ?: null, $uid]);
            $_SESSION['name'] = $name;
            set_flash('success', 'Profile updated.');
        }
    } elseif ($action === 'change_password') {
        $err = change_user_password($pdo, $uid, $_POST['current_password'] ?? '', $_POST['new_password'] ?? '', $_POST['confirm_password'] ?? '');
        set_flash($err ? 'danger' : 'success', $err ?: 'Password changed successfully.');
    }
    redirect('seller/profile.php');
}

$st = $pdo->prepare('SELECT u.name, u.email, u.phone, s.store_name, s.store_description, s.address, s.approval_status
                     FROM users u JOIN sellers s ON s.user_id = u.id WHERE u.id = ?');
$st->execute([$uid]);
$p = $st->fetch();

require __DIR__ . '/../includes/header.php';
?>
<div class="container my-4">
  <h3 class="mb-3">Seller Profile</h3>
  <div class="row g-4">
    <div class="col-lg-7">
      <div class="card border-0 shadow-sm p-4">
        <div class="d-flex justify-content-between">
          <h5>Store &amp; personal details</h5>
          <span class="badge bg-<?= badge_class($p['approval_status']) ?> align-self-start"><?= e($p['approval_status']) ?></span>
        </div>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="update_profile">
          <div class="mb-3"><label class="form-label">Email</label>
            <input type="email" class="form-control" value="<?= e($p['email']) ?>" disabled></div>
          <div class="row">
            <div class="col-md-6 mb-3"><label class="form-label">Your name</label>
              <input type="text" name="name" class="form-control" value="<?= e($p['name']) ?>" required></div>
            <div class="col-md-6 mb-3"><label class="form-label">Phone</label>
              <input type="text" name="phone" maxlength="10" class="form-control" value="<?= e($p['phone']) ?>"></div>
          </div>
          <div class="mb-3"><label class="form-label">Store name</label>
            <input type="text" name="store_name" class="form-control" value="<?= e($p['store_name']) ?>" required></div>
          <div class="mb-3"><label class="form-label">Store description</label>
            <textarea name="store_description" rows="3" class="form-control"><?= e($p['store_description']) ?></textarea></div>
          <div class="mb-3"><label class="form-label">Store address</label>
            <input type="text" name="address" class="form-control" value="<?= e($p['address']) ?>"></div>
          <button class="btn btn-dark">Save changes</button>
        </form>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card border-0 shadow-sm p-4">
        <h5>Change password</h5>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="change_password">
          <div class="mb-3"><label class="form-label">Current password</label>
            <input type="password" name="current_password" class="form-control" required></div>
          <div class="mb-3"><label class="form-label">New password</label>
            <input type="password" name="new_password" class="form-control" required>
            <div class="form-text">At least 8 characters, with letters and numbers.</div></div>
          <div class="mb-3"><label class="form-label">Confirm new password</label>
            <input type="password" name="confirm_password" class="form-control" required></div>
          <button class="btn btn-dark">Change password</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>