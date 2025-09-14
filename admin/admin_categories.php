<?php
// /admin/admin_categories.php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
  header("Location: admin_login.php"); exit;
}
require_once '../config.php';

// Add category (kept simple; now using prepared statements)
if (isset($_POST['add_category'])) {
  $name          = trim($_POST['name']);
  $display_order = isset($_POST['display_order']) ? (int)$_POST['display_order'] : 0;
  $important     = isset($_POST['show_on_homepage']) ? 1 : 0;

  $stmt = $conn->prepare("INSERT INTO categories (name, display_order, important) VALUES (?, ?, ?)");
  $stmt->bind_param("sii", $name, $display_order, $important);
  $stmt->execute();
  header("Location: admin_categories.php"); exit;
}

// Delete category (still via GET to match your flow; safe with prepared)
if (isset($_GET['delete'])) {
  $id   = (int)$_GET['delete'];
  $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
  $stmt->bind_param("i", $id);
  $stmt->execute();
  header("Location: admin_categories.php"); exit;
}

// Fetch categories
$categories = $conn->query("SELECT id, name, display_order, important FROM categories ORDER BY display_order ASC, name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Categories - Mobilab Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?php require __DIR__ . '/includes/header.php'; ?>

<main class="container py-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Manage Categories</h1>
    <a href="admin_dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
  </div>

  <form method="POST" class="row g-3 mb-4">
    <div class="col-md-5">
      <label class="form-label">Category Name</label>
      <input type="text" name="name" class="form-control" required>
    </div>
    <div class="col-md-3">
      <label class="form-label">Display Order</label>
      <input type="number" name="display_order" class="form-control" min="0" value="0">
    </div>
    <div class="col-md-2 d-flex align-items-end">
      <div class="form-check">
        <input class="form-check-input" type="checkbox" name="show_on_homepage" id="show">
        <label class="form-check-label" for="show">Show on homepage</label>
      </div>
    </div>
    <div class="col-md-2 d-flex align-items-end">
      <button type="submit" name="add_category" class="btn btn-primary w-100">Add</button>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table table-bordered align-middle bg-white">
      <thead class="table-light">
        <tr>
          <th style="width:70px">#</th>
          <th>Name</th>
          <th style="width:140px">Order</th>
          <th style="width:140px">Homepage</th>
          <th style="width:160px">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $categories->fetch_assoc()): ?>
        <tr>
          <td><?= (int)$row['id'] ?></td>
          <td><?= htmlspecialchars($row['name']) ?></td>
          <td><?= (int)$row['display_order'] ?></td>
          <td><?= $row['important'] ? 'Yes' : 'No' ?></td>
          <td>
            <a href="?delete=<?= (int)$row['id'] ?>"
               class="btn btn-sm btn-danger"
               onclick="return confirm('Delete this category?')">Delete</a>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
