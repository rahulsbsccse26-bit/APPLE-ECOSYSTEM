<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Contact Us';
$errors = [];
$old = ['name' => '', 'email' => '', 'subject' => '', 'message' => ''];

if (is_logged_in()) {
    $st = $pdo->prepare('SELECT name, email FROM users WHERE id = ?');
    $st->execute([$_SESSION['user_id']]);
    if ($u = $st->fetch()) { $old['name'] = $u['name']; $old['email'] = $u['email']; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        foreach ($old as $k => $v) $old[$k] = trim($_POST[$k] ?? '');
        if (strlen($old['name']) < 2 || strlen($old['name']) > 100) $errors[] = 'Please enter your name.';
        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
        if (strlen($old['subject']) < 3 || strlen($old['subject']) > 150) $errors[] = 'Subject must be 3 to 150 characters.';
        if (strlen($old['message']) < 10 || strlen($old['message']) > 2000) $errors[] = 'Message must be 10 to 2000 characters.';

        if (!$errors) {
            $pdo->prepare('INSERT INTO contact_messages (name, email, subject, message) VALUES (?,?,?,?)')
                ->execute([$old['name'], $old['email'], $old['subject'], $old['message']]);
            set_flash('success', 'Thank you! Your message has been sent. We will get back to you soon.');
            redirect('contact.php');
        }
    }
}
require __DIR__ . '/includes/header.php';
?>
<section class="hero text-center" style="padding:50px 0;">
  <div class="container">
    <h1 class="display-6 fw-bold"><i class="bi bi-envelope"></i> Contact Us</h1>
    <p class="lead mb-0">Questions, feedback or problems? We would love to hear from you.</p>
  </div>
</section>

<div class="container my-5">
  <div class="row g-4">
    <div class="col-lg-5">
      <div class="card border-0 shadow-sm p-3 mb-3">
        <div class="d-flex gap-3"><i class="bi bi-geo-alt fs-3"></i>
          <div><h6 class="mb-0">Address</h6><span class="text-muted small">Your College Name, City, India</span></div></div>
      </div>
      <div class="card border-0 shadow-sm p-3 mb-3">
        <div class="d-flex gap-3"><i class="bi bi-envelope fs-3"></i>
          <div><h6 class="mb-0">Email</h6><span class="text-muted small">support@appleecosystem.com</span></div></div>
      </div>
      <div class="card border-0 shadow-sm p-3 mb-3">
        <div class="d-flex gap-3"><i class="bi bi-telephone fs-3"></i>
          <div><h6 class="mb-0">Phone</h6><span class="text-muted small">+91 98765 43210</span></div></div>
      </div>
      <div class="card border-0 shadow-sm p-3">
        <div class="d-flex gap-3"><i class="bi bi-clock fs-3"></i>
          <div><h6 class="mb-0">Working hours</h6><span class="text-muted small">Mon to Sat, 9:00 AM to 6:00 PM</span></div></div>
      </div>
    </div>

    <div class="col-lg-7">
      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <h5 class="mb-3">Send us a message</h5>
          <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
          <form method="post">
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Your name</label>
                <input type="text" name="name" class="form-control" value="<?= e($old['name']) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control" value="<?= e($old['email']) ?>" required>
              </div>
              <div class="col-12">
                <label class="form-label">Subject</label>
                <input type="text" name="subject" class="form-control" value="<?= e($old['subject']) ?>" required>
              </div>
              <div class="col-12">
                <label class="form-label">Message</label>
                <textarea name="message" rows="5" class="form-control" required><?= e($old['message']) ?></textarea>
              </div>
              <div class="col-12">
                <button class="btn btn-dark" type="submit"><i class="bi bi-send"></i> Send Message</button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>

  <h4 class="mt-5 mb-3">Frequently asked questions</h4>
  <div class="accordion" id="faq">
    <div class="accordion-item">
      <h2 class="accordion-header"><button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#f1">How do I become a seller?</button></h2>
      <div id="f1" class="accordion-collapse collapse show" data-bs-parent="#faq"><div class="accordion-body">Register and choose "Sell products". After the admin approves your account you can add products with photos.</div></div>
    </div>
    <div class="accordion-item">
      <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f2">How can I track my order?</button></h2>
      <div id="f2" class="accordion-collapse collapse" data-bs-parent="#faq"><div class="accordion-body">Log in, open <strong>My Orders</strong> and click an order to see its status from placed to delivered.</div></div>
    </div>
    <div class="accordion-item">
      <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f3">Can I cancel an order?</button></h2>
      <div id="f3" class="accordion-collapse collapse" data-bs-parent="#faq"><div class="accordion-body">Yes, until it is shipped. A paid order that is cancelled is refunded automatically.</div></div>
    </div>
    <div class="accordion-item">
      <h2 class="accordion-header"><button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f4">Is my payment safe?</button></h2>
      <div id="f4" class="accordion-collapse collapse" data-bs-parent="#faq"><div class="accordion-body">Yes. Payments are verified on the server and we never store card numbers or other sensitive payment details.</div></div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>