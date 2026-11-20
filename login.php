<?php
require_once __DIR__ . '/../includes/functions.php';
if (is_logged_in()) { header('Location: ' . dashboard_url()); exit; }
$pageTitle = 'Login';
$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid request. Please try again.';
    } else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        $st = $pdo->prepare('SELECT id, name, password, role, status FROM users WHERE email = ?');
        $st->execute([$email]);
        $user = $st->fetch();

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Incorrect email or password.';
        } elseif ($user['status'] === 'blocked') {
            $error = 'Your account has been blocked. Contact the admin.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['role']    = $user['role'];
            set_flash('success', 'Welcome back, ' . $user['name'] . '!');
            header('Location: ' . dashboard_url());
            exit;
        }
    }
}
require __DIR__ . '/../includes/header.php';
?>
<div class="container my-5">
  <div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
      <div class="card shadow-sm border-0">
        <div class="card-body p-4">
          <h4 class="mb-3 text-center">Login</h4>
          <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
          <form method="post">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control" value="<?= e($email) ?>" required autofocus>
            </div>
            <div class="mb-3">
              <label class="form-label">Password</label>
              <input type="password" name="password" class="form-control" required>
            </div>
            <button class="btn btn-primary w-100" type="submit">Login</button>
          </form>
          <p class="text-center mt-3 mb-0 small">New here? <a href="register.php">Create an account</a></p>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>