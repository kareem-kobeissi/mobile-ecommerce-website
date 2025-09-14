<?php
session_start();
$HEADER_MODE = 'compact'; // logo-only header on this page
require_once __DIR__ . '/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <title>Shopping Cart - Mobilab</title>
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet" />
  <link rel="stylesheet" href="css/style.css" />
  <style>
    html, body { height: 100%; margin: 0; display: flex; flex-direction: column; }
    main { flex: 1; }

    /* ---------- Modern look & scoped rules ---------- */
    :root{
      --c-border:#e5e7eb;
      --c-muted:#64748b;
      --c-shadow:0 8px 24px rgba(2,6,23,.06);
    }
    .cart-title{ font-weight:800; letter-spacing:.2px; }
    .card-elev{ border:1px solid var(--c-border); border-radius:14px; background:#fff; box-shadow:var(--c-shadow); }
    .checkout-btn{ height:48px; border-radius:999px; font-weight:600; }
    .checkout-btn:hover{ transform:translateY(-1px); box-shadow:0 14px 36px rgba(34,197,94,.18); }
    .remove-btn{ border-radius:999px; }

    /* desktop table vs mobile cards */
    .table-classic{ display:none; }
    @media (min-width:577px){ .table-classic{display:block;} .modern-card{display:none;} }

    /* mobile card list */
    .modern-card .item{
      border:1px solid var(--c-border);
      border-radius:14px;
      padding:1rem 1.25rem;
      margin-bottom:1.25rem;
      background:#fff;
      box-shadow:var(--c-shadow);
    }
    .modern-card .row-label{ font-weight:600; color:#111827; }
    .modern-card .row-item{ display:grid; grid-template-columns:1fr auto; padding:.35rem 0; border-bottom:1px solid #f3f4f6; }
    .modern-card .row-item:last-child{ border-bottom:none; }
    .modern-card .remove-btn{ margin-top:.75rem; width:100%; }

    /* cart-only responsive buttons */
    @media (max-width:576px){
      .text-end.fs-5{ font-size:1rem !important; }
      .cart-page .btn{ width:100%; margin-top:.5rem; } /* scoped to cart only */
    }

    /* never stretch footer buttons/pills */
    .site-footer .btn,
    .site-footer .ig-pill{ width:auto !important; }
  </style>
</head>
<body>

  <?php require __DIR__ . '/includes/header.php'; ?>

  <main class="container my-5 px-3 px-sm-5 cart-page">
    <div class="mx-auto" style="max-width: 980px;">
      <h2 class="mb-4 text-center cart-title">Your Shopping Cart</h2>

      <?php if (!empty($_SESSION['cart'])): ?>

        <!-- Desktop table view -->
        <div class="table-responsive table-classic card-elev p-3">
          <table class="table align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th class="text-muted fw-semibold">Product</th>
                <th class="text-muted fw-semibold">Price</th>
                <th class="text-muted fw-semibold">Quantity</th>
                <th class="text-muted fw-semibold">Subtotal</th>
                <th class="text-muted fw-semibold text-center">Action</th>
              </tr>
            </thead>
            <tbody>
              <?php
                $total = 0;
                foreach ($_SESSION['cart'] as $item):
                  $name = htmlspecialchars($item['name']);
                  $price = (float)$item['price'];
                  $qty = (int)$item['quantity'];
                  $subtotal = $price * $qty;
                  $total += $subtotal;
              ?>
              <tr>
                <td><?= $name ?></td>
                <td>$<?= number_format($price, 2) ?></td>
                <td><?= $qty ?></td>
                <td>$<?= number_format($subtotal, 2) ?></td>
                <td class="text-center">
                  <form action="remove_from_cart.php" method="POST" class="d-inline">
                    <input type="hidden" name="product_name" value="<?= $name ?>">
                    <button type="submit" class="btn btn-outline-danger btn-sm remove-btn">
                      <i class="bi bi-trash"></i> Remove
                    </button>
                  </form>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Mobile card view -->
        <div class="modern-card mt-3">
          <?php
            $total = 0;
            foreach ($_SESSION['cart'] as $item):
              $name = htmlspecialchars($item['name']);
              $price = (float)$item['price'];
              $qty = (int)$item['quantity'];
              $subtotal = $price * $qty;
              $total += $subtotal;
          ?>
          <div class="item">
            <div class="row-item"><div class="row-label">Product:</div><div><?= $name ?></div></div>
            <div class="row-item"><div class="row-label">Price:</div><div>$<?= number_format($price, 2) ?></div></div>
            <div class="row-item"><div class="row-label">Quantity:</div><div><?= $qty ?></div></div>
            <div class="row-item"><div class="row-label">Subtotal:</div><div>$<?= number_format($subtotal, 2) ?></div></div>
            <form action="remove_from_cart.php" method="POST">
              <input type="hidden" name="product_name" value="<?= $name ?>">
              <button type="submit" class="btn btn-danger remove-btn">
                <i class="bi bi-trash"></i> Remove
              </button>
            </form>
          </div>
          <?php endforeach; ?>
        </div>

        <div class="d-flex justify-content-between align-items-center mt-4">
          <div class="text-muted">Taxes and shipping calculated at checkout.</div>
          <div class="fs-5 fw-semibold">Total: $<?= number_format($total, 2) ?></div>
        </div>

        <div class="text-center mt-3">
          <a href="checkout.php" class="btn btn-success px-4 checkout-btn">
            <i class="bi bi-credit-card me-1"></i> Proceed to Checkout
          </a>
        </div>

      <?php else: ?>
        <div class="card-elev p-4 text-center">
          <p class="mb-3">Your cart is currently empty.</p>
          <a class="btn btn-primary" href="index.php">
            <i class="bi bi-arrow-left-short me-1"></i> Continue Shopping
          </a>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <?php require __DIR__ . '/includes/footer.php'; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
