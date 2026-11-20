<?php
require_once __DIR__ . '/includes/functions.php';
$pageTitle = 'Products';

$categories = $pdo->query("SELECT id, name FROM categories WHERE status='active' ORDER BY id")->fetchAll();

$q    = trim($_GET['q'] ?? '');
$cat  = (int)($_GET['category'] ?? 0);
$min  = trim($_GET['min'] ?? '');
$max  = trim($_GET['max'] ?? '');
$sort = $_GET['sort'] ?? 'new';
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;

$where  = ["p.status = 'approved'", "s.approval_status = 'approved'"];
$params = [];
if ($q !== '')          { $where[] = '(p.title LIKE ? OR p.description LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($cat > 0)           { $where[] = 'p.category_id = ?'; $params[] = $cat; }
if (is_numeric($min))   { $where[] = 'p.price >= ?'; $params[] = $min; }
if (is_numeric($max))   { $where[] = 'p.price <= ?'; $params[] = $max; }
$whereSql = implode(' AND ', $where);

$orderBy = ['new' => 'p.created_at DESC', 'low' => 'p.price ASC', 'high' => 'p.price DESC'][$sort] ?? 'p.created_at DESC';

$st = $pdo->prepare("SELECT COUNT(*) FROM products p JOIN sellers s ON s.id = p.seller_id WHERE $whereSql");
$st->execute($params);
$total = (int)$st->fetchColumn();
$pages = max(1, (int)ceil($total / $perPage));
$page  = min($page, $pages);
$offset = ($page - 1) * $perPage;

$st = $pdo->prepare("
    SELECT p.id, p.title, p.price, p.stock,
      (SELECT image_path FROM product_images WHERE product_id = p.id ORDER BY is_primary DESC, id ASC LIMIT 1) AS image
    FROM products p JOIN sellers s ON s.id = p.seller_id
    WHERE $whereSql ORDER BY $orderBy LIMIT $perPage OFFSET $offset
");
$st->execute($params);
$products = $st->fetchAll();

$keep = array_filter(['q' => $q, 'category' => $cat ?: '', 'min' => $min, 'max' => $max, 'sort' => $sort], fn($v) => $v !== '');

require __DIR__ . '/includes/header.php';
?>
<div class="container my-4">
  <div class="row g-4">
    <div class="col-lg-3">
      <form method="get" class="card border-0 shadow-sm p-3">
        <h6 class="mb-3">Filters</h6>
        <input type="hidden" name="q" value="<?= e($q) ?>">
        <div class="mb-3">
          <label class="form-label small">Category</label>
          <select name="category" class="form-select form-select-sm">
            <option value="0">All categories</option>
            <?php foreach ($categories as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= $cat === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-6">
            <label class="form-label small">Min price</label>
            <input type="number" name="min" min="0" class="form-control form-control-sm" value="<?= e($min) ?>">
          </div>
          <div class="col-6">
            <label class="form-label small">Max price</label>
            <input type="number" name="max" min="0" class="form-control form-control-sm" value="<?= e($max) ?>">
          </div>
        </div>
        <div class="mb-3">
          <label class="form-label small">Sort by</label>
          <select name="sort" class="form-select form-select-sm">
            <option value="new"  <?= $sort === 'new'  ? 'selected' : '' ?>>Newest</option>
            <option value="low"  <?= $sort === 'low'  ? 'selected' : '' ?>>Price: low to high</option>
            <option value="high" <?= $sort === 'high' ? 'selected' : '' ?>>Price: high to low</option>
          </select>
        </div>
        <button class="btn btn-dark btn-sm w-100 mb-2" type="submit">Apply</button>
        <a href="products.php" class="btn btn-outline-secondary btn-sm w-100">Reset</a>
      </form>
    </div>

    <div class="col-lg-9">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0"><?= $q !== '' ? 'Results for "' . e($q) . '"' : 'All Products' ?></h4>
        <span class="text-muted small"><?= $total ?> product<?= $total === 1 ? '' : 's' ?></span>
      </div>
      <div class="row g-3">
        <?php if (!$products): ?><p class="text-muted">No products found. Try changing your filters.</p><?php endif; ?>
        <?php foreach ($products as $p): ?>
          <div class="col-6 col-md-4">
            <div class="card product-card">
              <?php if ($p['image']): ?>
                <img class="product-img" src="<?= BASE_URL ?>/uploads/products/<?= e($p['image']) ?>" alt="<?= e($p['title']) ?>">
              <?php else: ?>
                <div class="product-img-placeholder"><i class="bi bi-image"></i></div>
              <?php endif; ?>
              <div class="card-body">
                <h6 class="card-title text-truncate"><?= e($p['title']) ?></h6>
                <div class="price mb-1"><?= format_price($p['price']) ?></div>
                <?php if ((int)$p['stock'] === 0): ?><div class="small text-danger mb-2">Out of stock</div><?php else: ?><div class="small text-success mb-2">In stock</div><?php endif; ?>
                <a href="product-details.php?id=<?= (int)$p['id'] ?>" class="btn btn-sm btn-dark w-100">View Details</a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <?php if ($pages > 1): ?>
        <nav class="mt-4">
          <ul class="pagination justify-content-center">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
              <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                <a class="page-link" href="?<?= e(http_build_query($keep + ['page' => $i])) ?>"><?= $i ?></a>
              </li>
            <?php endfor; ?>
          </ul>
        </nav>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>