<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = $_POST['product_name'];
  $price = floatval($_POST['product_price']);

  // Initialize cart if not already
  if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
  }

  // Check if item exists in cart
  $found = false;
  foreach ($_SESSION['cart'] as &$item) {
    if ($item['name'] === $name) {
      $item['quantity'] += 1;
      $found = true;
      break;
    }
  }

  // If not found, add new
  if (!$found) {
    $_SESSION['cart'][] = [
      'name' => $name,
      'price' => $price,
      'quantity' => 1
    ];
  }
}

header("Location: cart.php");
exit;
