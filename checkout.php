<?php
require_once __DIR__ . '/../includes/functions.php';
require_role('buyer');
$pageTitle = 'Checkout';
$uid = (int)$_SESSION['user_id'];

$st = $pdo->prepare("
    SELECT c.product_id, c.quantity, p.title, p.price, p.stock, p.seller_id
    FROM cart c
    JOIN products p ON p.id = c.product_id
    JOIN sellers s ON s.id = p.seller_id
    WHERE c.user_id = ? AND p.status = 'approved' AND s.approval_status = 'approved'
");
$st->execute([$uid]);
$items = $st->fetchAll();
if (!$items) {
    set_flash('warning', 'Your cart is empty.');
    redirect('buyer/cart.php');
}
$total = 0;
foreach ($items as $it) $total += $it['price'] * $it['quantity'];

$st = $pdo->prepare('SELECT * FROM addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC');
$st->execute([$uid]);
$addresses = $st->fetchAll();

$errors = [];
$new = ['full_name' => $_SESSION['name'] ?? '', 'phone' => '', 'address_line' => '', 'city' => '', 'state' => '', 'pincode' => ''];
$choice = $addresses ? (string)$addresses[0]['id'] : 'new';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        $choice = $_POST['address_id'] ?? '';
        foreach ($new as $k => $v) $new[$k] = trim($_POST[$k] ?? '');

        foreach ($items as $it) {
            if ($it['quantity'] > $it['stock']) {
                $errors[] = $it['title'] . ': only ' . (int)$it['stock'] . ' left in stock. Please update your cart.';
            }
        }

        $addressId = 0;
        if ($choice === 'new') {
            if (strlen($new['full_name']) < 2 || strlen($new['full_name']) > 100) $errors[] = 'Enter the full name.';
            if (!preg_match('/^[0-9]{10}$/', $new['phone'])) $errors[] = 'Phone must be 10 digits.';
            if (strlen($new['address_line']) < 5 || strlen($new['address_line']) > 255) $errors[] = 'Enter a proper address.';
            if (strlen($new['city']) < 2) $errors[] = 'Enter the city.';
            if (strlen($new['state']) < 2) $errors[] = 'Enter the state.';
            if (!preg_match('/^[0-9]{6}$/', $new['pincode'])) $errors[] = 'Pincode must be 6 digits.';
        } else {
            $ids = array_map('intval', array_column($addresses, 'id'));
            if (!in_array((int)$choice, $ids, true)) $errors[] = 'Please select a delivery address.';
            else $addressId = (int)$choice;
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();
                if ($choice === 'new') {
                    $pdo->prepare('INSERT INTO addresses (user_id, full_name, phone, address_line, city, state, pincode, is_default) VALUES (?,?,?,?,?,?,?,?)')
                        ->execute([$uid, $new['full_name'], $new['phone'], $new['address_line'], $new['city'], $new['state'], $new['pincode'], $addresses ? 0 : 1]);
                    $addressId = (int)$pdo->lastInsertId();
                }
                $pdo->prepare('INSERT INTO orders (user_id, address_id, total_amount) VALUES (?,?,?)')
                    ->execute([$uid, $addressId, $total]);
                $orderId = (int)$pdo->lastInsertId();

                                $ins = $pdo->prepare('INSERT INTO order_items (order_id, product_id, seller_id, quantity, price, color, storage) VALUES (?,?,?,?,?,?,?)');
                foreach ($items as $it) {
                    $ins->execute([$orderId, $it['product_id'], $it['seller_id'], $it['quantity'], $it['price'], $it['color'], $it['storage']]);
                }
                $pdo->prepare("INSERT INTO payments (order_id, method, amount) VALUES (?, 'online', ?)")
                    ->execute([$orderId, $total]);
                $pdo->commit();
                redirect('buyer/payment.php?order=' . $orderId);
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = 'Could not place the order. Please try again.';
            }
        }
    }
}
require __DIR__ . '/../includes/header.php';
?>
<div class="container my-4">
  <h3 class="mb-3">Checkout</h3>
  <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card border-0 shadow-sm p-3">
          <h5 class="mb-3">Delivery Address</h5>
          <?php foreach ($addresses as $a): ?>
            <label class="border rounded p-3 mb-2 d-block">
              <input type="radio" name="address_id" value="<?= (int)$a['id'] ?>" class="form-check-input me-2" <?= $choice === (string)$a['id'] ? 'checked' : '' ?>>
              <strong><?= e($a['full_name']) ?></strong> (<?= e($a['phone']) ?>)<br>
              <span class="text-muted small ms-4"><?= e($a['address_line']) ?>, <?= e($a['city']) ?>, <?= e($a['state']) ?> - <?= e($a['pincode']) ?></span>
            </label>
          <?php endforeach; ?>
          <label class="border rounded p-3 d-block">
            <input type="radio" name="address_id" value="new" class="form-check-input me-2" <?= $choice === 'new' ? 'checked' : '' ?>>
            <strong>Add a new address</strong>
          </label>

          <div id="newAddr" class="mt-3" style="display:none;">
            <div class="row g-2">
              <div class="col-md-6"><input class="form-control" name="full_name" placeholder="Full name" value="<?= e($new['full_name']) ?>"></div>
              <div class="col-md-6"><input class="form-control" name="phone" placeholder="Phone (10 digits)" maxlength="10" value="<?= e($new['phone']) ?>"></div>
              <div class="col-12"><input class="form-control" name="address_line" placeholder="House no, street, area" value="<?= e($new['address_line']) ?>"></div>
              <div class="col-md-4"><input class="form-control" name="city" placeholder="City" value="<?= e($new['city']) ?>"></div>
              <div class="col-md-4"><input class="form-control" name="state" placeholder="State" value="<?= e($new['state']) ?>"></div>
              <div class="col-md-4"><input class="form-control" name="pincode" placeholder="Pincode" maxlength="6" value="<?= e($new['pincode']) ?>"></div>
            </div>
          </div>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card border-0 shadow-sm p-3">
          <h5>Order Summary</h5>
          <?php foreach ($items as $it): ?>
            <div class="d-flex justify-content-between small my-1">
              <span><?= e($it['title']) ?> × <?= (int)$it['quantity'] ?></span>
              <span><?= format_price($it['price'] * $it['quantity']) ?></span>
            </div>
          <?php endforeach; ?>
          <hr>
          <div class="d-flex justify-content-between mb-3"><strong>Total</strong><strong><?= format_price($total) ?></strong></div>
          <button class="btn btn-dark w-100" type="submit">Place Order &amp; Pay</button>
          <a href="cart.php" class="btn btn-link w-100 mt-1">Back to cart</a>
        </div>
      </div>
    </div>
  </form>
</div>
<script>
  const radios = document.querySelectorAll('input[name="address_id"]');
  const box = document.getElementById('newAddr');
  function toggleNew() {
    const sel = document.querySelector('input[name="address_id"]:checked');
    box.style.display = (sel && sel.value === 'new') ? 'block' : 'none';
  }
  radios.forEach(r => r.addEventListener('change', toggleNew));
  toggleNew();
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>