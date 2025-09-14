<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
  header("Location: admin_login.php");
  exit;
}

include '../config.php';

// Get product ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
  die("Invalid product ID.");
}

$product_id = (int) $_GET['id'];

// Fetch product
$product = $conn->query("SELECT * FROM products WHERE id = $product_id")->fetch_assoc();
if (!$product) {
  die("Product not found.");
}

// Fetch categories
$categories = $conn->query("SELECT id, name FROM categories ORDER BY name");

// Update on form submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name           = $conn->real_escape_string($_POST['name']);
  $price          = (float) $_POST['price'];
  $category       = (int) $_POST['category'];
  $is_featured    = isset($_POST['is_featured']) ? 1 : 0;
  $on_offer       = isset($_POST['on_offer']) ? 1 : 0;
  $original_price = $_POST['original_price'] !== '' ? (float) $_POST['original_price'] : null;

  // Handle image upload (optional)
  $imagePath = $product['image'];
  if (!empty($_FILES['image']['name'])) {
    $targetDir = "../images/";
    $fileName = 'img_' . uniqid() . '.' . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $targetFile = $targetDir . $fileName;
    move_uploaded_file($_FILES['image']['tmp_name'], $targetFile);
    $imagePath = "images/" . $fileName;
  }

  // Update product
  $stmt = $conn->prepare("UPDATE products SET name=?, price=?, image=?, category=?, is_featured=?, original_price=?, on_offer=? WHERE id=?");
  $stmt->bind_param("sdsiidii", $name, $price, $imagePath, $category, $is_featured, $original_price, $on_offer, $product_id);

  if ($stmt->execute()) {
    header("Location: admin_products.php?updated=1");
    exit;
  } else {
    $error = "Failed to update product.";
  }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Product - Mobilab Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
  <?php require __DIR__ . '/includes/header.php'; ?>
<div class="container my-5">
  <h2>Edit Product</h2>
  <a href="admin_products.php" class="btn btn-secondary btn-sm mb-4">Back to Products</a>

  <?php if (isset($error)): ?>
    <div class="alert alert-danger"><?= $error ?></div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data" class="row g-4">
    <div class="col-md-6">
      <label class="form-label">Name</label>
      <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($product['name']) ?>" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Price ($)</label>
      <input type="number" step="0.01" name="price" class="form-control" value="<?= $product['price'] ?>" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Category</label>
      <select name="category" class="form-select" required>
        <?php while ($cat = $categories->fetch_assoc()): ?>
          <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $product['category'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($cat['name']) ?>
          </option>
        <?php endwhile; ?>
      </select>
    </div>
    <div class="col-md-6">
      <label class="form-label">Original Price (optional)</label>
      <input type="number" step="0.01" name="original_price" class="form-control" value="<?= $product['original_price'] ?>">
    </div>
    <div class="col-12">
      <label class="form-label">Image</label><br>
      <img src="../<?= $product['image'] ?>" alt="Current Image" class="img-thumbnail mb-2" style="max-width: 150px;">
      <input type="file" name="image" class="form-control">
    </div>
    <div class="col-md-6 form-check">
      <input type="checkbox" class="form-check-input" id="featured" name="is_featured" <?= $product['is_featured'] ? 'checked' : '' ?>>
      <label class="form-check-label" for="featured">Featured</label>
    </div>
    <div class="col-md-6 form-check">
      <input type="checkbox" class="form-check-input" id="offer" name="on_offer" <?= $product['on_offer'] ? 'checked' : '' ?>>
      <label class="form-check-label" for="offer">On Offer</label>
    </div>
    <div class="col-12 text-center mt-4">
      <button type="submit" class="btn btn-primary px-5">Update Product</button>
    </div>
  </form>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
