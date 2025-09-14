<?php
session_start();
$HEADER_MODE = 'compact'; // or: $HEADER_COMPACT = true;
require_once __DIR__ . '/config.php';

/* --- Helpers --- */
if (!function_exists('slugify')) {
  function slugify($str) { return strtolower(str_replace([' & ', ' '], ['-', '-'], $str)); }
}

/* --- Get slug from URL --- */
$slug = isset($_GET['slug']) ? strtolower(trim($_GET['slug'])) : '';
if ($slug === '') { die('Category slug is required.'); }

/* --- Find category by slug (DB has no slug column, so compute) --- */
$catRow = null;
$res = $conn->query("SELECT id, name FROM categories");
while ($row = $res->fetch_assoc()) {
  if (slugify($row['name']) === $slug) {
    $catRow = $row; break;
  }
}
if (!$catRow) { die('Category not found.'); }

$categoryId   = (int)$catRow['id'];
$categoryName = $catRow['name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= htmlspecialchars($categoryName) ?> - Mobilab</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"/>
  <link rel="stylesheet" href="css/style.css"/>
</head>
<body>

  <?php /* match iphones page look */ require __DIR__ . '/includes/header.php'; ?>

  <section class="py-5 bg-light">
    <div class="container">
      <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0"><?= htmlspecialchars($categoryName) ?></h2>
        <a href="index.php#<?= slugify($categoryName) ?>" class="btn btn-outline-secondary btn-sm">Back to Home</a>
      </div>

      <div class="row g-4">
        <?php
          $stmt = $conn->prepare("SELECT * FROM products WHERE category = ? ORDER BY id DESC");
          $stmt->bind_param("i", $categoryId);
          $stmt->execute();
          $products = $stmt->get_result();

          if ($products->num_rows === 0) {
            echo '<p class="text-muted">No products in this category yet.</p>';
          }

          while ($p = $products->fetch_assoc()):
        ?>
        <div class="col-6 col-md-4 col-lg-3">
          <a href="product.php?id=<?= $p['id'] ?>" class="text-decoration-none text-dark">
            <div class="card h-100 shadow-sm">
              <img src="<?= htmlspecialchars($p['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($p['name']) ?>">
              <div class="card-body">
                <h5 class="card-title"><?= htmlspecialchars($p['name']) ?></h5>
                <p class="card-text text-muted">$<?= number_format((float)$p['price'], 2) ?></p>
                <form action="add_to_cart.php" method="POST" onClick="event.stopPropagation();">
                  <input type="hidden" name="product_name" value="<?= htmlspecialchars($p['name']) ?>">
                  <input type="hidden" name="product_price" value="<?= $p['price'] ?>">
                  <button type="submit" class="btn btn-primary w-100">Add to Cart</button>
                </form>
              </div>
            </div>
          </a>
        </div>
        <?php endwhile; $stmt->close(); ?>
      </div>
    </div>
  </section>

  <?php require __DIR__ . '/includes/footer.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
