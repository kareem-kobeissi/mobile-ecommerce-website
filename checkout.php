<?php
session_start();
require_once __DIR__ . '/config.php';

/* Totals */
$total = 0.0;
if (!empty($_SESSION['cart'])) {
  foreach ($_SESSION['cart'] as $item) {
    $total += ((float)$item['price']) * ((int)$item['quantity']);
  }
}
$delivery_fees = 3.00;
$grand_total   = $total + $delivery_fees;

/* Compact header (logo only) */
$HEADER_MODE = 'compact';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Checkout - Mobilab</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/style.css" />
  <style>
    /* ---------- Scoped checkout theme ---------- */
    :root{
      --bd:#e5e7eb;
      --muted:#64748b;
      --shadow:0 10px 30px rgba(2,6,23,.07);
    }
    .checkout-page .stepper{
      display:flex; gap:.75rem; align-items:center; justify-content:center;
      color:var(--muted); font-weight:600; margin-bottom:1.25rem;
    }
    .checkout-page .stepper .dot{
      width:.5rem; height:.5rem; border-radius:50%; background:#cbd5e1;
    }
    .checkout-page .card-elev{
      border:1px solid var(--bd); border-radius:14px; background:#fff; box-shadow:var(--shadow);
    }
    .checkout-page .card-title{
      font-weight:800; letter-spacing:.2px;
    }
    .checkout-page .form-section h6{
      font-weight:700; margin-bottom:.5rem;
    }
    .checkout-page .summary-total{
      font-weight:800; font-size:1.15rem;
    }
    .checkout-page .checkout-btn{
      height:48px; border-radius:999px; font-weight:700;
    }
    .checkout-page .checkout-btn:hover{
      transform:translateY(-1px); box-shadow:0 16px 38px rgba(34,197,94,.18);
    }
    /* prevent footer pills from stretching on mobile */
    .site-footer .btn, .site-footer .ig-pill{ width:auto !important; }
  </style>
</head>
<body class="checkout-page">

  <?php require __DIR__ . '/includes/header.php'; ?>

  <main class="container py-4 py-md-5">
    <div class="stepper">
      <span><i class="bi bi-bag me-1"></i>Cart</span>
      <span class="dot"></span>
      <span class="text-dark"><i class="bi bi-person-check me-1"></i>Details</span>
      <span class="dot"></span>
      <span><i class="bi bi-credit-card me-1"></i>Payment</span>
    </div>

    <h2 class="text-center mb-4 fw-bold">Checkout</h2>

    <?php if (!empty($_SESSION['cart'])): ?>
    <div class="row g-4">
      <!-- Left: Form -->
      <div class="col-lg-7">
        <form action="place_order.php" method="POST" class="card-elev p-3 p-md-4">
          <!-- Contact -->
          <div class="form-section mb-3">
            <h6>Contact</h6>
            <input type="text" name="contact" class="form-control" placeholder="Email or Mobile" required>
          </div>

          <!-- Delivery -->
          <div class="form-section mb-3">
            <h6>Delivery</h6>
            <div class="form-check">
              <input class="form-check-input delivery-method" type="radio" name="delivery_method" value="Ship" id="dShip" checked>
              <label class="form-check-label" for="dShip">Ship</label>
            </div>
            <div class="form-check">
              <input class="form-check-input delivery-method" type="radio" name="delivery_method" value="Pickup" id="dPickup">
              <label class="form-check-label" for="dPickup">Pickup in store</label>
            </div>
          </div>

          <!-- Address (hidden on Pickup) -->
          <div id="addressFields" class="form-section mb-3">
            <div class="row g-3">
              <div class="col-12">
                <label class="form-label">Country</label>
                <select class="form-select" name="country">
                  <option selected>Lebanon</option>
                </select>
              </div>
              <div class="col-12 col-sm-6">
                <label class="form-label">First Name</label>
                <input type="text" name="first_name" class="form-control" required>
              </div>
              <div class="col-12 col-sm-6">
                <label class="form-label">Last Name</label>
                <input type="text" name="last_name" class="form-control" required>
              </div>
              <div class="col-12">
                <label class="form-label">Address</label>
                <input type="text" name="address" class="form-control" required>
              </div>
              <div class="col-12">
                <label class="form-label">Apartment, suite, etc. (optional)</label>
                <input type="text" name="apartment" class="form-control">
              </div>
              <div class="col-12 col-sm-6">
                <label class="form-label">City</label>
                <input type="text" name="city" class="form-control" required>
              </div>
              <div class="col-12 col-sm-6">
                <label class="form-label">Postal Code (optional)</label>
                <input type="text" name="postal" class="form-control">
              </div>
            </div>
          </div>

          <!-- Phone -->
          <div class="form-section mb-3">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" class="form-control" required>
          </div>

          <!-- Note -->
          <div class="form-section mb-3">
            <label class="form-label">Note (optional)</label>
            <textarea name="note" class="form-control" rows="3"></textarea>
          </div>

          <!-- Payment -->
          <div class="form-section mb-4">
            <h6>Payment</h6>

            <div class="form-check">
              <input class="form-check-input" type="radio" name="payment_method" value="COD" id="pCOD" checked>
              <label class="form-check-label" for="pCOD">Cash on Delivery (COD)</label>
            </div>

            <div class="form-check mt-2">
              <input class="form-check-input" type="radio" name="payment_method" value="Whish Money" id="pWish">
              <label class="form-check-label" for="pWish">Whish Money</label>
              <div class="text-muted ms-4 small">
                To pay via Whish Money, transfer to <strong>+961 03095 449</strong> and include your order number.
              </div>
            </div>

            <div class="form-check d-none mt-2" id="payInStoreOption">
              <input class="form-check-input" type="radio" name="payment_method" value="Pay in Store" id="pStore">
              <label class="form-check-label" for="pStore">Pay in Store</label>
            </div>
          </div>

          <div class="text-center">
            <button type="submit" class="btn btn-success checkout-btn w-100 w-sm-auto px-4">
              <i class="bi bi-check2-circle me-1"></i>Place Order
            </button>
          </div>
        </form>
      </div>

      <!-- Right: Summary -->
      <div class="col-lg-5">
        <div class="card-elev p-3 p-md-4">
          <div class="d-flex align-items-center justify-content-between mb-3">
            <h5 class="card-title mb-0">Order Summary</h5>
            <a href="cart.php" class="small text-decoration-none"><i class="bi bi-pencil-square me-1"></i>Edit cart</a>
          </div>

          <ul class="list-group mb-3">
            <?php foreach ($_SESSION['cart'] as $item): ?>
              <li class="list-group-item d-flex justify-content-between align-items-center">
                <?= htmlspecialchars($item['name']) ?> × <?= (int)$item['quantity'] ?>
                <span>$<?= number_format(((float)$item['price'] * (int)$item['quantity']), 2) ?></span>
              </li>
            <?php endforeach; ?>
            <li class="list-group-item d-flex justify-content-between">
              <span class="text-muted">Delivery Fees</span>
              <span id="deliveryFeeDisplay">$<?= number_format($delivery_fees, 2) ?></span>
            </li>
            <li class="list-group-item d-flex justify-content-between summary-total">
              <span>Total</span>
              <span id="totalDisplay">$<?= number_format($grand_total, 2) ?></span>
            </li>
          </ul>

          <div class="small text-muted">
            Taxes and shipping are estimated and will be confirmed by the courier if needed.
          </div>
        </div>
      </div>
    </div>
    <?php else: ?>
      <div class="card-elev p-5 text-center">
        <p class="mb-3">Your cart is empty.</p>
        <a href="index.php" class="btn btn-primary"><i class="bi bi-arrow-left-short me-1"></i>Shop now</a>
      </div>
    <?php endif; ?>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <?php if (!empty($_SESSION['cart'])): ?>
  <script>
    document.addEventListener("DOMContentLoaded", function () {
      const deliveryRadios      = document.querySelectorAll('.delivery-method');
      const payInStoreOption    = document.getElementById('payInStoreOption');
      const addressFields       = document.getElementById('addressFields');
      const deliveryFeeDisplay  = document.getElementById('deliveryFeeDisplay');
      const totalDisplay        = document.getElementById('totalDisplay');

      const baseTotal   = <?= json_encode($total) ?>;
      const deliveryFee = <?= json_encode($delivery_fees) ?>;

      function updateSummary(method){
        if(method === "Pickup"){
          payInStoreOption.classList.remove("d-none");
          payInStoreOption.querySelector("input").checked = true;
          addressFields.classList.add("d-none");
          deliveryFeeDisplay.textContent = "$0.00";
          totalDisplay.textContent       = "$" + baseTotal.toFixed(2);
        }else{
          payInStoreOption.classList.add("d-none");
          addressFields.classList.remove("d-none");
          document.getElementById('pCOD').checked = true;
          deliveryFeeDisplay.textContent = "$" + deliveryFee.toFixed(2);
          totalDisplay.textContent       = "$" + (baseTotal + deliveryFee).toFixed(2);
        }
      }

      deliveryRadios.forEach(r => r.addEventListener('change', e => updateSummary(e.target.value)));
      const selected = document.querySelector('input[name="delivery_method"]:checked');
      if(selected) updateSummary(selected.value);
    });
  </script>
  <?php endif; ?>
</body>
</html>
