<?php
require_once __DIR__ . '/../includes/functions.php';
$seller = require_approved_seller($pdo);
$pageTitle = 'Add Product';

$categories = $pdo->query("SELECT id, name FROM categories WHERE status='active' ORDER BY id")->fetchAll();
$errors = [];
$old = ['title' => '', 'category_id' => '', 'price' => '', 'stock' => '', 'colors' => '', 'storage_options' => '', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request. Please try again.';
    } else {
        foreach ($old as $k => $v) $old[$k] = trim($_POST[$k] ?? '');
        $files = normalize_files($_FILES['images'] ?? []);
        $colorList = parse_options($old['colors']);
        $storageList = parse_options($old['storage_options']);

        if (strlen($old['title']) < 3 || strlen($old['title']) > 200) $errors[] = 'Title must be 3 to 200 characters.';
        if (!in_array((int)$old['category_id'], array_column($categories, 'id'), true)) $errors[] = 'Select a valid category.';
        if (!is_numeric($old['price']) || $old['price'] <= 0 || $old['price'] > 10000000) $errors[] = 'Enter a valid price.';
        if (filter_var($old['stock'], FILTER_VALIDATE_INT) === false || (int)$old['stock'] < 0) $errors[] = 'Stock must be 0 or more.';
        if ($old['colors'] !== '' && !$colorList) $errors[] = 'Enter colours separated by commas, e.g. Black, White.';
        if ($old['storage_options'] !== '' && !$storageList) $errors[] = 'Enter storage options separated by commas, e.g. 128GB, 256GB.';
        if (strlen($old['description']) > 5000) $errors[] = 'Description is too long.';
        if (count($files) < 1) $errors[] = 'Upload at least 1 image.';
        if (count($files) > 5) $errors[] = 'You can upload a maximum of 5 images.';

        if (!$errors) {
            $saved = [];
            try {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO products (seller_id, category_id, title, description, price, stock, colors, storage_options) VALUES (?,?,?,?,?,?,?,?)')
                    ->execute([$seller['id'], (int)$old['category_id'], $old['title'], $old['description'], $old['price'], (int)$old['stock'],
                               implode(', ', $colorList) ?: null, implode(', ', $storageList) ?: null]);
                $pid = (int)$pdo->lastInsertId();

                foreach ($files as $i => $f) {
                    [$name, $err] = save_product_image($f);
                    if ($err) { $errors[] = $err; break; }
                    $saved[] = $name;
                    $pdo->prepare('INSERT INTO product_images (product_id, image_path, is_primary) VALUES (?,?,?)')
                        ->execute([$pid, $name, $i === 0 ? 1 : 0]);
                }

                if ($errors) {
                    $pdo->rollBack();
                    foreach ($saved as $n) @unlink(__DIR__ . '/../uploads/products/' . $n);
                } else {
                    $pdo->commit();
                    set_flash('success', 'Product added! It will be visible after admin approval.');
                    redirect('seller/manage-products.php');
                }
            } catch (PDOException $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                foreach ($saved as $n) @unlink(__DIR__ . '/../uploads/products/' . $n);
                $errors[] = 'Something went wrong. Please try again.';
            }
        }
    }
}
require __DIR__ . '/../includes/header.php';
?>
<div class="container my-4">
  <div class="row justify-content-center">
    <div class="col-lg-8">
      <div class="card border-0 shadow-sm">
        <div class="card-body p-4">
          <h4 class="mb-3">Add New Product</h4>
          <?php foreach ($errors as $er): ?><div class="alert alert-danger py-2"><?= e($er) ?></div><?php endforeach; ?>
          <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="mb-3">
              <label class="form-label">Title</label>
              <input type="text" name="title" class="form-control" value="<?= e($old['title']) ?>" required>
            </div>
            <div class="row">
              <div class="col-md-4 mb-3">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select" required>
                  <option value="">Select...</option>
                  <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['id'] ?>" <?= (string)$old['category_id'] === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label">Price (₹)</label>
                <input type="number" step="0.01" min="1" name="price" class="form-control" value="<?= e($old['price']) ?>" required>
              </div>
              <div class="col-md-4 mb-3">
                <label class="form-label">Stock</label>
                <input type="number" min="0" name="stock" class="form-control" value="<?= e($old['stock']) ?>" required>
              </div>
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label class="form-label">Colours available (optional)</label>
                <input type="text" name="colors" class="form-control" placeholder="Black, White, Blue" value="<?= e($old['colors']) ?>">
                <div class="form-text">Separate with commas.</div>
              </div>
              <div class="col-md-6 mb-3">
                <label class="form-label">Storage / GB options (optional)</label>
                <input type="text" name="storage_options" class="form-control" placeholder="128GB, 256GB, 512GB" value="<?= e($old['storage_options']) ?>">
                <div class="form-text">Separate with commas. The price is the same for all options.</div>
              </div>
            </div>
            <div class="mb-3">
              <label class="form-label">Description</label>
              <textarea name="description" rows="4" class="form-control"><?= e($old['description']) ?></textarea>
            </div>
            <div class="mb-3">
              <label class="form-label">Photos (up to 5, JPG/PNG/WEBP, max 2 MB each)</label>
              <input type="file" name="images[]" id="images" class="form-control" accept=".jpg,.jpeg,.png,.webp" multiple>
              <div class="form-text">Click again to add more photos. They add up. The first photo is the main one.</div>
              <div id="preview" class="d-flex flex-wrap gap-2 mt-2"></div>
            </div>
            <button class="btn btn-primary" type="submit">Add Product</button>
            <a href="manage-products.php" class="btn btn-outline-secondary">Cancel</a>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<script>
// Keeps every photo you pick (adds up instead of replacing) and shows previews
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