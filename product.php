<?php
session_start();
$HEADER_MODE = 'compact'; // or: $HEADER_COMPACT = true;
include 'config.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  header("Location: index.php");
  exit;
}

$productId = intval($_GET['id']);
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $productId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
  echo "<h2 class='text-center mt-5'>Product not found.</h2>";
  exit;
}

$product = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($product['name']) ?> - Mobilab</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"/>
  <link rel="stylesheet" href="css/style.css"/>
</head>
<body>

<!-- Header -->
  <?php require __DIR__ . '/includes/header.php'; ?>

<!-- Product Content -->
<main class="container py-5">
  <div class="row g-5 align-items-start">
    <div class="col-md-5">
      <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" class="img-fluid rounded shadow-sm">
    </div>
    <div class="col-md-7">
      <h2 class="mb-3"><?= htmlspecialchars($product['name']) ?></h2>
      <p class="text-muted fs-5 mb-3">Price: <strong>$<?= number_format($product['price'], 2) ?></strong></p>

      <?php if (!empty($product['description'])): ?>
        <p class="mb-4"><?= nl2br(htmlspecialchars($product['description'])) ?></p>
      <?php endif; ?>

      <form method="POST" action="add_to_cart.php">
        <input type="hidden" name="product_name" value="<?= htmlspecialchars($product['name']) ?>">
        <input type="hidden" name="product_price" value="<?= $product['price'] ?>">
        <button type="submit" class="btn btn-primary btn-lg rounded-pill">
          <i class="bi bi-cart-plus me-2"></i> Add to Cart
        </button>
      </form>
    </div>
  </div>
</main>

<!-- Footer -->
  <?php require __DIR__ . '/includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
