<?php
session_start();
$HEADER_MODE = 'compact'; // or: $HEADER_COMPACT = true;
include 'config.php';

/* ---------- Inputs ---------- */
$q       = isset($_GET['q']) ? trim($_GET['q']) : '';
$page    = max(1, (int)($_GET['page'] ?? 1));
$perPage = 12;

$sortMap = [
  'new'        => 'id DESC',
  'price_low'  => 'price ASC',
  'price_high' => 'price DESC',
  'name'       => 'name ASC'
];
$sortKey = $_GET['sort'] ?? 'new';
$orderBy = $sortMap[$sortKey] ?? $sortMap['new'];

/* ---------- Build queries (safe) ---------- */
$where    = "WHERE is_featured = 1";
$bindLike = null;
if ($q !== '') {
  $where .= " AND name LIKE ?";
  $bindLike = "%$q%";
}

/* total count */
if ($bindLike) {
  $stmtCount = $conn->prepare("SELECT COUNT(*) AS total FROM products $where");
  $stmtCount->bind_param("s", $bindLike);
} else {
  $stmtCount = $conn->prepare("SELECT COUNT(*) AS total FROM products $where");
}
$stmtCount->execute();
$total = (int)$stmtCount->get_result()->fetch_assoc()['total'];
$stmtCount->close();

$totalPages = max(1, (int)ceil($total / $perPage));
$offset     = ($page - 1) * $perPage;

/* data */
$sql = "SELECT * FROM products $where ORDER BY $orderBy LIMIT ? OFFSET ?";
if ($bindLike) {
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("sii", $bindLike, $perPage, $offset);
} else {
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("ii", $perPage, $offset);
}
$stmt->execute();
$products = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Featured • Mobilab</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"/>
  <link rel="stylesheet" href="css/style.css"/>

  <style>
    /* --- Minimal, classy look --- */
    .page-wrap { padding-block: 24px; }
    .breadcrumb { --bs-breadcrumb-divider: '›'; font-size: .9rem; margin-bottom: .5rem; }
    .title-row { gap: .75rem; }

    .toolbar {
      display: grid;
      grid-template-columns: 1fr auto;
      gap: .75rem;
      margin-bottom: 1.25rem;
    }
    .toolbar .form-control, .toolbar .form-select { border-radius: 999px; }
    .toolbar .form-control { padding-left: 2.5rem; }
    .search-icon {
      position: relative;
    }
    .search-icon i {
      position: absolute; left: .85rem; top: 50%; transform: translateY(-50%);
      pointer-events: none; opacity: .6;
    }

    .product-card { border-radius: 16px; transition: transform .15s ease, box-shadow .15s ease; }
    .product-card:hover { transform: translateY(-3px); box-shadow: 0 10px 24px rgba(0,0,0,.08); }
    .product-img-wrap { border-top-left-radius: 16px; border-top-right-radius: 16px; overflow: hidden; }
    .ratio-1x1 { aspect-ratio: 1/1; object-fit: cover; }
    .btn-pill { border-radius: 999px; }
    .badge-sale { position:absolute; top:.6rem; left:.6rem; }

    .muted-count { font-size: .9rem; color: #6c757d; }
  </style>
</head>
<body>

<?php include __DIR__ . '/includes/header.php'; ?>

<section class="page-wrap bg-light">
  <div class="container">

    <!-- tiny breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-1">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Home</a></li>
        <li class="breadcrumb-item active" aria-current="page">Featured</li>
      </ol>
    </nav>

    <!-- title row -->
    <div class="d-flex justify-content-between align-items-center title-row mb-2">
      <h3 class="mb-0">Featured Products</h3>
      <span class="muted-count">Showing <?= min($perPage, max(0, $total - $offset)) ?> of <?= $total ?></span>
    </div>

    <!-- simple toolbar -->
    <form class="toolbar" method="get" action="featured.php">
      <div class="search-icon">
        <i class="bi bi-search"></i>
        <input type="text" name="q" class="form-control" placeholder="Search featured…" value="<?= htmlspecialchars($q) ?>"/>
      </div>
      <div class="d-flex gap-2">
        <select name="sort" class="form-select">
          <option value="new"        <?= $sortKey==='new'?'selected':''; ?>>Newest</option>
          <option value="price_low"  <?= $sortKey==='price_low'?'selected':''; ?>>Price: Low → High</option>
          <option value="price_high" <?= $sortKey==='price_high'?'selected':''; ?>>Price: High → Low</option>
          <option value="name"       <?= $sortKey==='name'?'selected':''; ?>>Name A–Z</option>
        </select>
        <button class="btn btn-dark btn-pill px-4" type="submit">Apply</button>
      </div>
    </form>

    <!-- grid -->
    <div class="row g-4">
      <?php if ($products && $products->num_rows > 0): ?>
        <?php while ($p = $products->fetch_assoc()): ?>
          <div class="col-6 col-md-4 col-lg-3">
            <a href="product.php?id=<?= $p['id'] ?>" class="text-decoration-none text-dark">
              <div class="card product-card h-100 shadow-sm position-relative">
                <?php if (!empty($p['on_offer'])): ?>
                  <span class="badge bg-danger badge-sale">SALE</span>
                <?php endif; ?>
                <div class="product-img-wrap">
                  <img src="<?= htmlspecialchars($p['image']) ?>" class="card-img-top ratio-1x1" alt="<?= htmlspecialchars($p['name']) ?>">
                </div>
                <div class="card-body d-flex flex-column">
                  <h6 class="mb-1 text-truncate"><?= htmlspecialchars($p['name']) ?></h6>
                  <p class="text-muted mb-3">$<?= number_format((float)$p['price'], 2) ?></p>
                  <form action="add_to_cart.php" method="POST" onClick="event.stopPropagation();" class="mt-auto">
                    <input type="hidden" name="product_name" value="<?= htmlspecialchars($p['name']) ?>">
                    <input type="hidden" name="product_price" value="<?= $p['price'] ?>">
                    <button type="submit" class="btn btn-primary w-100 btn-pill">Add to Cart</button>
                  </form>
                </div>
              </div>
            </a>
          </div>
        <?php endwhile; ?>
      <?php else: ?>
        <div class="col-12"><p class="text-muted">No featured products found.</p></div>
      <?php endif; ?>
    </div>

    <!-- pagination -->
    <?php if ($totalPages > 1): ?>
      <nav class="mt-4" aria-label="Featured pagination">
        <ul class="pagination justify-content-center">
          <?php
          function pageLink($p, $q, $sort) {
            $params = [];
            if ($q !== '') $params['q'] = $q;
            if ($sort !== '') $params['sort'] = $sort;
            $params['page'] = $p;
            return 'featured.php?' . http_build_query($params);
          }
          ?>
          <li class="page-item <?= $page<=1 ? 'disabled':'' ?>">
            <a class="page-link" href="<?= $page<=1 ? '#' : pageLink($page-1, $q, $sortKey) ?>" aria-label="Previous">&laquo;</a>
          </li>
          <?php
          $start = max(1, $page-2);
          $end   = min($totalPages, $page+2);
          if ($start > 1) {
            echo '<li class="page-item"><a class="page-link" href="'.pageLink(1,$q,$sortKey).'">1</a></li>';
            if ($start > 2) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
          }
          for ($i = $start; $i <= $end; $i++) {
            $active = $i == $page ? ' active' : '';
            echo '<li class="page-item'.$active.'"><a class="page-link" href="'.pageLink($i,$q,$sortKey).'">'.$i.'</a></li>';
          }
          if ($end < $totalPages) {
            if ($end < $totalPages-1) echo '<li class="page-item disabled"><span class="page-link">…</span></li>';
            echo '<li class="page-item"><a class="page-link" href="'.pageLink($totalPages,$q,$sortKey).'">'.$totalPages.'</a></li>';
          }
          ?>
          <li class="page-item <?= $page>=$totalPages ? 'disabled':'' ?>">
            <a class="page-link" href="<?= $page>=$totalPages ? '#' : pageLink($page+1, $q, $sortKey) ?>" aria-label="Next">&raquo;</a>
          </li>
        </ul>
      </nav>
    <?php endif; ?>

  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
