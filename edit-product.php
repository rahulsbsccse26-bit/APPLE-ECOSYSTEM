<?php
require_once __DIR__ . '/../includes/functions.php';
$seller = require_approved_seller($pdo);
$pageTitle = 'Edit Product';
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

$st = $pdo->prepare('SELECT * FROM products WHERE id = ? AND seller_id = ?');
$st->execute([$id, $seller['id']]);
$product = $st->fetch();
if (!$product) {
    set_flash('danger', 'Product not found.');
    redirect('seller/manage-products.php');
}

$categories = $pdo->query("SELECT id, name FROM categories WHERE status='active' ORDER BY id")->fetchAll();
$errors = [];
$imgSt = $pdo->prepare('SELECT * FROM product_images WHERE product_id = ? ORDER BY is_primary DESC, id ASC');
$f = $product;
$f['colors'] = $f['colors'] ?? '';
$f['storage_options'] = $f['storage_options'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        foreach (['title', 'category_id', 'price', 'stock', 'colors', 'storage_options', 'description'] as $k) $f[$k] = trim($_POST[$k] ?? '');
        $newFiles = normalize_files($_FILES['images'] ?? []);
        $colorList = parse_options($f['colors']);
        $storageList = parse_options($f['storage_options']);
        $imgSt->execute([$id]);
        $existing = $imgSt->fetchAll();
        $del = array_map('intval', $_POST['delete_images'] ?? []);
        $keep = 0;
        foreach ($existing as $im) if (!in_array((int)$im['id'], $del, true)) $keep++;

        if (strlen($f['title']) < 3 || strlen($f['title']) > 200) $errors[] = 'Title must be 3 to 200 characters.';
        if (!in_array((int)$f['category_id'], array_column($categories, 'id'), true)) $errors[] = 'Select a valid category.';
        if (!is_numeric($f['price']) || $f['price'] <= 0 || $f['price'] > 10000000) $errors[] = 'Enter a valid price.';
        if (filter_var($f['stock'], FILTER_VALIDATE_INT) === false || (int)$f['stock'] < 0) $errors[] = 'Stock must be 0 or more.';
        if ($f['colors'] !== '' && !$colorList) $errors[] = 'Enter colours separated by commas, e.g. Black, White.';
        if ($f['storage_options'] !== '' && !$storageList) $errors[] = 'Enter storage options separated by commas, e.g. 128GB, 256GB.';
        if (strlen($f['description']) > 5000) $errors[] = 'Description is too long.';
        if ($keep + count($newFiles) < 1) $errors[] = 'A product needs at least 1 image.';
        if ($keep + count($newFiles) > 5) $errors[] = 'A product can have a maximum of 5 images.';

        if (!$errors) {
            $newStatus = $product['status'] === 'rejected' ? 'pending' : $product['status'];
            $pdo->prepare('UPDATE products SET title=?, category_id=?, description=?, price=?, stock=?, colors=?, storage_options=?, status=? WHERE id=?')
                ->execute([$f['title'], (int)$f['category_id'], $f['description'], $f['price'], (int)$f['stock'],
                           implode(', ', $colorList) ?: null, implode(', ', $storageList) ?: null, $newStatus, $id]);

            foreach ($existing as $im) {
                if (in_array((int)$im['id'], $del, true)) {
                    $pdo->prepare('DELETE FROM product_images WHERE id = ?')->execute([$im['id']]);
                    @unlink(__DIR__ . '/../uploads/products/' . $im['image_path']);
                }
            }
            foreach ($newFiles as $file) {
                [$name, $err] = save_product_image($file);
                if ($err) { $errors[] = $err; continue; }
                $pdo->prepare('INSERT INTO product_images (product_id, image_path) VALUES (?, ?)')->execute([$id, $name]);
            }
            $pdo->prepare('UPDATE product_images SET is_primary = 0 WHERE product_id = ?')->execute([$id]);
            $pdo->prepare('UPDATE product_images SET is_primary = 1 WHERE product_id = ? ORDER BY id ASC LIMIT 1')->execute([$id]);

            if (!$errors) {
                set_flash('success', 'Product updated.');
                redirect('seller/manage-products.php');
            }
        }
    }
}

$imgSt->execute([$id]);
$images = $imgSt->fetchAll();
require __DIR__ . '/../includes/header.php';
?>
<div class="container my-4">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <h4 class="mb-3">Edit Product</h4>
          <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
          <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int)$id ?>">
            <div class="mb-3">
              <label class="form-label">Title</label>
              <input type="text" name="title" class="form-control" value="<?= e($f['title']) ?>" required>
            </div>
            <div class="row">
              <div class="col-md-4 mb-3">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select" required>
                  <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (int)$f['category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label">Price (₹)</label>
                <input type="number" step="0.01" min="1" name="price" class="form-control" value="<?= e($f['price']) ?>" required>
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label">Stock</label>
                <input type="number" min="0" name="stock" class="form-control" value="<?= e($f['stock']) ?>" required>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Colours available (optional)</label>
                <input type="text" name="colors" class="form-control" placeholder="Black, White, Blue" value="<?= e($f['colors']) ?>">
                <div class="form-text">Separate with commas.</div>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Storage / GB options (optional)</label>
                <input type="text" name="storage_options" class="form-control" placeholder="128GB, 256GB, 512GB" value="<?= e($f['storage_options']) ?>">
                <div class="form-text">Separate with commas.</div>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Description</label>
              <textarea name="description" rows="4" class="form-control"><?= e($f['description']) ?></textarea>
            </div>

            <div class="mb-3">
              <label class="form-label">Current photos (tick to remove)</label>
              <div class="d-flex flex-wrap gap-3">
                <?php foreach ($images as $im): ?>
                  <label class="text-center small">
                    <img src="<?= BASE_URL ?>/uploads/products/<?= e($im['image_path']) ?>" width="90" height="90" class="rounded d-block mb-1" style="object-fit:cover" alt="">
                    <input type="checkbox" name="delete_images[]" value="<?= (int)$im['id'] ?>"> Remove
                  </label>
                <?php endforeach; ?>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Add more photos (max 5 in total)</label>
              <input type="file" name="images[]" id="images" class="form-control" accept=".jpg,.jpeg,.png,.webp" multiple>
              <div class="form-text">Click again to add more photos. They add up.</div>
              <div id="preview" class="d-flex flex-wrap gap-2 mt-2"></div>
            </div>
            <button class="btn btn-primary" type="submit">Save Changes</button>
            <a href="manage-products.php" class="btn btn-outline-secondary">Cancel</a>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
var MAX_PHOTOS = 5;
var input = document.getElementById('images');
var preview = document.getElementById('preview');
var dt = new DataTransfer();

input.addEventListener('change', function () {
  Array.from(input.files).forEach(function (f) {
    var dup = Array.from(dt.files).some(function (x) { return x.name === f.name && x.size === f.size; });
    if (!dup && dt.items.length < MAX_PHOTOS) dt.items.add(f);
  });
  input.files = dt.files;
  render();
});

function render() {
  preview.innerHTML = '';
  Array.from(dt.files).forEach(function (f, i) {
    var box = document.createElement('div');
    box.style.position = 'relative';
    var img = document.createElement('img');
    img.src = URL.createObjectURL(f);
    img.style.cssText = 'width:90px;height:90px;object-fit:cover;border-radius:8px';
    var x = document.createElement('button');
    x.type = 'button';
    x.textContent = '\u00d7';
    x.className = 'btn btn-sm btn-danger';
    x.style.cssText = 'position:absolute;top:2px;right:2px;padding:0 6px;line-height:1.3';
    x.onclick = function () {
      var n = new DataTransfer();
      Array.from(dt.files).forEach(function (g, j) { if (j !== i) n.items.add(g); });
      dt = n; input.files = dt.files; render();
    };
    box.appendChild(img); box.appendChild(x); preview.appendChild(box);
  });
}
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>