<?php
include '../config.php';
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
  header("Location: admin_login.php");
  exit;
}

// ✅ Handle Add Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
  $name        = $_POST['name'];
  $price       = $_POST['price'];
  $category    = $_POST['category'];
  $is_featured = isset($_POST['is_featured']) ? 1 : 0;
  $on_offer    = isset($_POST['on_offer']) ? 1 : 0;

  $imagePath = '';
  if (!empty($_FILES['image']['name'])) {
    $imageName = 'img_' . uniqid() . '.' . pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $target = '../images/' . $imageName;
    move_uploaded_file($_FILES['image']['tmp_name'], $target);
    $imagePath = 'images/' . $imageName;
  }

  $stmt = $conn->prepare("INSERT INTO products (name, price, image, category, is_featured, on_offer) VALUES (?, ?, ?, ?, ?, ?)");
  $stmt->bind_param("sdssii", $name, $price, $imagePath, $category, $is_featured, $on_offer);
  $stmt->execute();

  header("Location: admin_products.php?added=1");
  exit;
}

// ✅ Handle Delete Product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
  $delete_id = (int) $_POST['delete_id'];
  $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
  $stmt->bind_param("i", $delete_id);
  $stmt->execute();
  header("Location: admin_products.php?deleted=1");
  exit;
}

// Load products & categories
$products = $conn->query("SELECT products.*, categories.name AS category_name FROM products LEFT JOIN categories ON products.category = categories.id ORDER BY products.id DESC");
$categories = $conn->query("SELECT * FROM categories ORDER BY name");
$categoryOptions = '';
while ($cat = $categories->fetch_assoc()) {
  $categoryOptions .= "<option value=\"{$cat['id']}\">" . htmlspecialchars($cat['name']) . "</option>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin - Products</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .table img { width: 50px; height: auto; }
  </style>
</head>
<body>

<?php require __DIR__ . '/includes/header.php'; ?>


<div class="container my-5">
  <h2 class="mb-4 d-flex justify-content-between align-items-center">
    Products
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addProductModal">+ Add Product</button>
  </h2>

  <?php if (isset($_GET['added'])): ?>
    <div class="alert alert-success text-center">Product added successfully.</div>
  <?php elseif (isset($_GET['deleted'])): ?>
    <div class="alert alert-danger text-center">Product deleted successfully.</div>
  <?php endif; ?>

  <div class="table-responsive">
    <table class="table table-bordered text-center align-middle">
      <thead class="table-light">
        <tr>
          <th>ID</th>
          <th>Name</th>
          <th>Price ($)</th>
          <th>Category</th>
          <th>Image</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($p = $products->fetch_assoc()): ?>
        <tr>
          <td><?= $p['id'] ?></td>
          <td><?= htmlspecialchars($p['name']) ?></td>
          <td><?= number_format($p['price'], 2) ?></td>
          <td><?= htmlspecialchars($p['category_name'] ?? 'Uncategorized') ?></td>
          <td><img src="../<?= $p['image'] ?>" alt=""></td>
          <td>
            <a href="edit_product.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-warning">Edit</a>
            <form method="POST" action="admin_products.php" style="display:inline-block;" onsubmit="return confirm('Delete this product?');">
              <input type="hidden" name="delete_id" value="<?= $p['id'] ?>">
              <button class="btn btn-sm btn-danger" type="submit">Delete</button>
            </form>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" action="admin_products.php" enctype="multipart/form-data" class="modal-content">
      <input type="hidden" name="add_product" value="1">
      <div class="modal-header">
        <h5 class="modal-title">Add Product</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-3"><input name="name" class="form-control" placeholder="Product name" required></div>
        <div class="mb-3"><input name="price" type="number" class="form-control" placeholder="Price" step="0.01" required></div>
        <div class="mb-3">
          <select name="category" class="form-select" required>
            <option value="">-- Select Category --</option>
            <?= $categoryOptions ?>
          </select>
        </div>
        <div class="mb-3"><input type="file" name="image" class="form-control" required></div>

        <div class="form-check mb-2">
          <input class="form-check-input" type="checkbox" name="is_featured" value="1" id="featuredCheck">
          <label class="form-check-label" for="featuredCheck">Mark as Featured</label>
        </div>
        <div class="form-check mb-2">
          <input class="form-check-input" type="checkbox" name="on_offer" value="1" id="offerCheck">
          <label class="form-check-label" for="offerCheck">Mark as Special Offer</label>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-success" type="submit">Add</button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
