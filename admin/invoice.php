<?php
include '../config.php';
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
  header("Location: admin_login.php");
  exit;
}

if (!isset($_GET['id'])) {
  echo "Order ID missing.";
  exit;
}

$orderId = (int)$_GET['id'];
$order = $conn->query("SELECT * FROM orders WHERE id = $orderId")->fetch_assoc();
if (!$order) {
  echo "Order not found.";
  exit;
}

$items = $conn->query("SELECT * FROM order_items WHERE order_id = $orderId");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Invoice #<?= $orderId ?></title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    body {
      font-family: Arial, sans-serif;
      padding: 40px;
      background-color: #f8f9fa;
    }
    .logo {
      max-width: 200px;
      margin-bottom: 20px;
    }
    h2 {
      margin-bottom: 5px;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 20px;
    }
    th, td {
      border: 1px solid #ddd;
      padding: 8px;
      text-align: left;
    }
    th {
      background-color: #f4f4f4;
    }
    .total-row {
      font-weight: bold;
    }
    .text-right {
      text-align: right;
    }
    .badge {
      display: inline-block;
      padding: 5px 10px;
      font-size: 14px;
      border-radius: 5px;
      background-color: #ddd;
      font-weight: bold;
    }
    .status-Pending { background-color: #6c757d; color: #fff; }
    .status-Processing { background-color: #0dcaf0; color: #000; }
    .status-Shipped { background-color: #ffc107; color: #000; }
    .status-Delivered { background-color: #198754; color: #fff; }
    .status-Cancelled { background-color: #dc3545; color: #fff; }
    .print-btn {
      margin-top: 20px;
    }
  </style>
</head>
<body>

<!-- MOBILAB Logo -->
<img src="../images/MOBILAB.png" alt="Mobilab Logo" class="logo">

<h2>Invoice #<?= $orderId ?></h2>
<p>
  <strong>Date:</strong> <?= $order['created_at'] ?><br>
  <strong>Status:</strong>
  <span class="badge status-<?= htmlspecialchars($order['status']) ?>">
    <?= htmlspecialchars($order['status']) ?>
  </span>
</p>

<hr>

<p><strong>Customer:</strong> <?= htmlspecialchars($order['first_name'] . ' ' . $order['last_name']) ?><br>
<strong>Phone:</strong> <?= htmlspecialchars($order['phone']) ?><br>
<strong>Email:</strong> <?= htmlspecialchars($order['contact']) ?><br>
<strong>Address:</strong> <?= htmlspecialchars($order['address']) ?>, <?= htmlspecialchars($order['city']) ?>, <?= htmlspecialchars($order['country']) ?></p>

<hr>

<table>
  <thead>
    <tr>
      <th>Item</th>
      <th>Qty</th>
      <th>Price</th>
      <th>Subtotal</th>
    </tr>
  </thead>
  <tbody>
    <?php
    $total = 0;
    while ($item = $items->fetch_assoc()):
      $subtotal = $item['price'] * $item['quantity'];
      $total += $subtotal;
    ?>
      <tr>
        <td><?= htmlspecialchars($item['product_name']) ?></td>
        <td><?= $item['quantity'] ?></td>
        <td>$<?= number_format($item['price'], 2) ?></td>
        <td>$<?= number_format($subtotal, 2) ?></td>
      </tr>
    <?php endwhile; ?>
    <tr class="total-row">
      <td colspan="3" class="text-right">Delivery Fee</td>
      <td>$3.00</td>
    </tr>
    <tr class="total-row">
      <td colspan="3" class="text-right">Total</td>
      <td>$<?= number_format($total + 3.00, 2) ?></td>
    </tr>
  </tbody>
</table>

<p class="print-btn">
  <button onclick="window.print()">Print Invoice</button>
</p>

</body>
</html>
