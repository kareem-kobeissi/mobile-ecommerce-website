<?php
session_start();
$HEADER_MODE = 'compact'; // or: $HEADER_COMPACT = true;
require_once 'config.php'; // database connection

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['cart'])) {
  header('Location: checkout.php');
  exit;
}

/* -------- collect raw inputs (no htmlspecialchars here) -------- */
$contact     = trim($_POST['contact'] ?? '');
$subscribe   = isset($_POST['subscribe']) ? 'Yes' : 'No';
$delivery    = trim($_POST['delivery_method'] ?? 'Ship');
$country     = trim($_POST['country'] ?? 'Lebanon');
$first_name  = trim($_POST['first_name'] ?? '');
$last_name   = trim($_POST['last_name'] ?? '');
$address     = trim($_POST['address'] ?? '');
$apartment   = trim($_POST['apartment'] ?? '');
$city        = trim($_POST['city'] ?? '');
$postal      = trim($_POST['postal'] ?? '');
$phone       = trim($_POST['phone'] ?? '');
$note        = trim($_POST['note'] ?? '');
$payment     = trim($_POST['payment_method'] ?? 'COD');

/* -------- totals -------- */
$delivery_fees = ($delivery === 'Pickup') ? 0.00 : 3.00;
$total = 0.0;
foreach ($_SESSION['cart'] as $item) {
  $price    = (float)$item['price'];
  $quantity = (int)$item['quantity'];
  $total   += $price * $quantity;
}
$grand_total = $total + $delivery_fees;

/* -------- save order + items in a transaction -------- */
$conn->begin_transaction();
try {
  $stmt = $conn->prepare("
    INSERT INTO orders
      (contact, first_name, last_name, phone, country, address, apartment, city, postal, note,
       delivery_method, payment_method, subscribe, total)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
  ");
  $stmt->bind_param(
    "sssssssssssssd",
    $contact, $first_name, $last_name, $phone, $country, $address, $apartment, $city, $postal, $note,
    $delivery, $payment, $subscribe, $grand_total
  );
  $stmt->execute();
  $order_id = $stmt->insert_id;
  $stmt->close();

  $stmt_item = $conn->prepare("
    INSERT INTO order_items (order_id, product_name, quantity, price)
    VALUES (?, ?, ?, ?)
  ");
  foreach ($_SESSION['cart'] as $item) {
    $pname = $item['name'];                 // raw
    $qty   = (int)$item['quantity'];
    $price = (float)$item['price'];
    $stmt_item->bind_param("isid", $order_id, $pname, $qty, $price);
    $stmt_item->execute();
  }
  $stmt_item->close();

  $conn->commit();
  // clear cart after successful commit
  $_SESSION['cart'] = [];
} catch (Throwable $e) {
  $conn->rollback();
  http_response_code(500);
  die("Sorry, we couldn't place your order right now.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Order Confirmation - Mobilab</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<?php require __DIR__ . '/includes/header.php'; ?>

<div class="container my-5">
  <h2 class="text-center text-success mb-2">Thank You for Your Order!</h2>
  <p class="text-center mb-4">Your order <strong>#<?= (int)$order_id ?></strong> has been received and is being processed.</p>

  <div class="row g-4">
    <div class="col-md-6">
      <h5>Customer Info</h5>
      <ul class="list-group">
        <li class="list-group-item">
          Name: <?= htmlspecialchars($first_name . ' ' . $last_name) ?>
        </li>
        <li class="list-group-item">
          Phone: <?= htmlspecialchars($phone) ?>
        </li>
        <li class="list-group-item">
          Email/Mobile: <?= htmlspecialchars($contact) ?>
        </li>
        <li class="list-group-item">
          Subscribed: <?= htmlspecialchars($subscribe) ?>
        </li>
      </ul>
    </div>

    <div class="col-md-6">
      <h5>Shipping Info</h5>
      <ul class="list-group">
        <li class="list-group-item">Delivery Method: <?= htmlspecialchars($delivery) ?></li>
        <li class="list-group-item">Country: <?= htmlspecialchars($country) ?></li>
        <li class="list-group-item">
          Address: <?= htmlspecialchars(trim($address . ' ' . $apartment)) ?: 'N/A' ?>
        </li>
        <li class="list-group-item">
          City / Postal: <?= htmlspecialchars(trim($city . ($postal ? " ($postal)" : ''))) ?: 'N/A' ?>
        </li>
        <li class="list-group-item">Note: <?= htmlspecialchars($note) ?: 'N/A' ?></li>
      </ul>
    </div>

    <div class="col-12">
      <h5>Payment Method</h5>
      <p><?= htmlspecialchars($payment) ?></p>
      <?php if ($payment === 'Whish Money'): ?>
        <div class="alert alert-info">
          Please transfer <strong>$<?= number_format($grand_total, 2) ?></strong> to
          <strong>+961 03/095 449</strong> via Whish Money.<br>
          Include your order name or phone in the transfer description.
        </div>
      <?php endif; ?>
    </div>

    <div class="col-12">
      <h5>Total Amount</h5>
      <ul class="list-group">
        <li class="list-group-item">Products: $<?= number_format($total, 2) ?></li>
        <li class="list-group-item">Delivery Fees: $<?= number_format($delivery_fees, 2) ?></li>
        <li class="list-group-item fw-bold">Total: $<?= number_format($grand_total, 2) ?></li>
      </ul>
    </div>
  </div>

  <div class="text-center mt-5">
    <a href="index.php" class="btn btn-primary">Back to Home</a>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

</body>
</html>
