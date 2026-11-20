<?php
require_once __DIR__ . '/../includes/functions.php';
if (is_logged_in()) { header('Location: ' . dashboard_url()); exit; }
$pageTitle = 'Register';
$errors = [];
$old = ['name' => '', 'email' => '', 'phone' => '', 'role' => 'buyer', 'store_name' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $old['name']       = trim($_POST['name'] ?? '');
        $old['email']      = strtolower(trim($_POST['email'] ?? ''));
        $old['phone']      = trim($_POST['phone'] ?? '');
        $old['role']       = $_POST['role'] ?? 'buyer';
        $old['store_name'] = trim($_POST['store_name'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        if (strlen($old['name']) < 2 || strlen($old['name']) > 100) $errors[] = 'Name must be 2 to 100 characters.';
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
        if ($old['phone'] !== '' && !preg_match('/^[0-9]{10}$/', $old['phone'])) $errors[] = 'Phone must be 10 digits.';
        if (!in_array($old['role'], ['buyer', 'seller'], true)) $errors[] = 'Invalid account type.';
        if ($old['role'] === 'seller' && strlen($old['store_name']) < 2) $errors[] = 'Store name is required for sellers.';
        if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password))
            $errors[] = 'Password must be at least 8 characters with letters and numbers.';
        if ($password !== $confirm) $errors[] = 'Passwords do not match.';

        if (!$errors) {
            $st = $pdo->prepare('SELECT id FROM users WHERE email = ?');
            $st->execute([$old['email']]);
            if ($st->fetch()) $errors[] = 'This email is already registered.';
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO users (name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$old['name'], $old['email'], password_hash($password, PASSWORD_DEFAULT),
                               $old['phone'] ?: null, $old['role']]);
                $uid = (int)$pdo->lastInsertId();
                if ($old['role'] === 'seller') {
                    $pdo->prepare('INSERT INTO sellers (user_id, store_name) VALUES (?, ?)')
                        ->execute([$uid, $old['store_name']]);
                }
                $pdo->commit();
                set_flash('success', $old['role'] === 'seller'
                    ? 'Registered! You can login now. Your seller account needs admin approval before you can sell.'
                    : 'Registered successfully! Please login.');
                redirect('auth/login.php');
            } catch (PDOException $ex) {
                $pdo->rollBack();
                $errors[] = 'Something went wrong. Please try again.';
            }
        }
    }
}
require __DIR__ . '/../includes/header.php';
?>
<div class="container my-5">
  <div class="row justify-content-center">
    <div class="col-md-7 col-lg-5">
      <div class="card shadow-sm border-0">
        <div class="card-body p-4">
          <h4 class="mb-3 text-center">Create your account</h4>
          <?php foreach ($errors as $er): ?>
            <div class="alert alert-danger py-2"><?= e($er) ?></div>
          <?php endforeach; ?>
          <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">I want to</label>
              <select name="role" id="role" class="form-select">
                <option value="buyer"  <?= $old['role'] === 'buyer'  ? 'selected' : '' ?>>Buy products (Buyer)</option>
                <option value="seller" <?= $old['role'] === 'seller' ? 'selected' : '' ?>>Sell products (Seller)</option>
              </select>
            </div>
            <div class="mb-3">
              <label class="form-label">Full name</label>
              <input type="text" name="name" class="form-control" value="<?= e($old['name']) ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
            </div>
            <div class="mb-3">
              <label class="form-label">Phone (optional)</label>
              <input type="text" name="phone" class="form-control" maxlength="10" value="<?= e($old['phone']) ?>">
            </div>
            <div class="mb-3" id="storeBox" style="display:none;">
              <label class="form-label">Store name</label>
              <input type="text" name="store_name" class="form-control" value="<?= e($old['store_name']) ?>">
            </div>
            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" required>
              <div class="form-text">Minimum 8 characters, with letters and numbers.</div>
            </div>
            <div class="mb-3">
              <label class="form-label">Confirm password</label>
              <input type="password" name="confirm_password" class="form-control" required>
            </div>
            <button class="btn btn-primary w-100" type="submit">Register</button>
          </form>
          <p class="text-center mt-3 mb-0 small">Already have an account? <a href="login.php">Login</a></p>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
  const roleSel = document.getElementById('role');
  const storeBox = document.getElementById('storeBox');
  function toggleStore() { storeBox.style.display = roleSel.value === 'seller' ? 'block' : 'none'; }
  roleSel.addEventListener('change', toggleStore);
  toggleStore();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>