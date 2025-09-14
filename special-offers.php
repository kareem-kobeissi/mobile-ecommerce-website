<?php
$HEADER_MODE = 'compact';
require __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>All Special Offers - Mobilab</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css"><!-- makes the dark footer visible -->
</head>
<body>
  <?php require __DIR__ . '/includes/header.php'; ?>

  <div class="container my-5">
    <h2 class="mb-4 text-center">All Special Offers</h2>
    <div class="row g-4">
      <?php
      $offers = $conn->query("SELECT * FROM products WHERE on_offer = 1 ORDER BY id DESC");
      if ($offers && $offers->num_rows > 0):
        while ($p = $offers->fetch_assoc()):
      ?>
      <div class="col-6 col-md-4 col-lg-3">
        <div class="card h-100 shadow-sm">
          <img src="<?= htmlspecialchars($p['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($p['name']) ?>">
          <div class="card-body">
            <span class="badge bg-danger mb-2">SALE!</span>
            <h5 class="card-title"><?= htmlspecialchars($p['name']) ?></h5>
            <p class="card-text text-muted">$<?= number_format((float)$p['price'], 2) ?></p>
            <form action="add_to_cart.php" method="POST">
              <input type="hidden" name="product_name" value="<?= htmlspecialchars($p['name']) ?>">
              <input type="hidden" name="product_price" value="<?= $p['price'] ?>">
              <button type="submit" class="btn btn-primary w-100">Add to Cart</button>
            </form>
          </div>
        </div>
      </div>
      <?php endwhile; else: ?>
        <p class="text-muted">No special offers available at the moment.</p>
      <?php endif; ?>
    </div>
  </div>

  <?php require __DIR__ . '/includes/footer.php'; ?>
  <!-- If your footer.php already prints the JS and </body></html>, remove the two lines below. -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
