<?php
// /admin/includes/header.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
if (empty($_SESSION['admin_logged_in'])) {
  header('Location: ../admin_login.php'); exit;
}
?>
<header class="bg-dark text-white sticky-top shadow-sm">
  <nav class="navbar navbar-expand-lg navbar-dark container">
    <a class="navbar-brand fw-semibold" href="admin_dashboard.php">
      Mobilab <span class="text-info">Admin</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="adminNav">
      <ul class="navbar-nav ms-auto">
        <li class="nav-item"><a class="nav-link" href="admin_dashboard.php">Dashboard</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_orders.php">Orders</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_products.php">Products</a></li>
        <li class="nav-item"><a class="nav-link active" href="admin_categories.php">Categories</a></li>
        <li class="nav-item"><a class="nav-link" href="admin_logout.php">Logout</a></li>
      </ul>
    </div>
  </nav>
</header>
