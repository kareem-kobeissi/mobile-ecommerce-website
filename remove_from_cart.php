<?php
session_start();

if (isset($_POST['product_name']) && isset($_SESSION['cart'])) {
  $name = $_POST['product_name'];
  foreach ($_SESSION['cart'] as $key => $item) {
    if ($item['name'] === $name) {
      unset($_SESSION['cart'][$key]);
      break;
    }
  }
  // Reindex array
  $_SESSION['cart'] = array_values($_SESSION['cart']);
}

header("Location: cart.php");
exit;
