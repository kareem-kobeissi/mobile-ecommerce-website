<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
  header("Location: admin_login.php");
  exit;
}

include '../config.php';

/* ---------------- Helpers ---------------- */
/** Decode entities from DB (e.g. it&#039;s) then escape safely for HTML. */
function safeText($s) {
  return htmlspecialchars(
    html_entity_decode((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
    ENT_NOQUOTES,
    'UTF-8'
  );
}

/* ---------- BULK DELETE: delete ALL orders + items ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_all'])) {
  $conn->begin_transaction();
  try {
    $conn->query("DELETE FROM order_items");
    $conn->query("DELETE FROM orders");
    $conn->commit();
    header("Location: admin_orders.php?deleted_all=1");
    exit;
  } catch (Throwable $e) {
    $conn->rollback();
    die("Bulk delete failed: " . $conn->error);
  }
}

/* ---------- Delete single order ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
  $delete_id = (int)$_POST['delete_id'];
  $conn->query("DELETE FROM order_items WHERE order_id = $delete_id");
  $conn->query("DELETE FROM orders WHERE id = $delete_id");
  header("Location: admin_orders.php?deleted=1");
  exit;
}

/* ---------- Update status ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
  $order_id   = (int)$_POST['order_id'];
  $new_status = $_POST['status'];
  $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE id = ?");
  if (!$stmt) { die("SQL Error: " . $conn->error); }
  $stmt->bind_param("si", $new_status, $order_id);
  $stmt->execute();
  header("Location: admin_orders.php?status_updated=1");
  exit;
}

/* ---------- Optional filter ---------- */
$filterStatus = $_GET['filter_status'] ?? '';
$statuses = ['Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled'];

if ($filterStatus && in_array($filterStatus, $statuses, true)) {
  $stmt = $conn->prepare("SELECT * FROM orders WHERE status = ? ORDER BY created_at DESC");
  $stmt->bind_param("s", $filterStatus);
  $stmt->execute();
  $orders = $stmt->get_result();
} else {
  $orders = $conn->query("SELECT * FROM orders ORDER BY created_at DESC");
}

/* Count for disabling bulk button when empty */
$countRes  = $conn->query("SELECT COUNT(*) AS c FROM orders");
$hasOrders = ((int)$countRes->fetch_assoc()['c']) > 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>All Orders - Mobilab Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    /* ---- Page layout (sticky footer) ---- */
    html, body { height: 100%; }
    body {
      display: flex; flex-direction: column;
      background:#f8f9fa; font-size:16px;
    }
    main.admin-main { flex: 1 0 auto; }
    footer { flex-shrink: 0; }

    /* ---- Table & wrappers ---- */
    :root{ --label-w: 140px; }
    .orders-toolbar{gap:.5rem}
    .orders-toolbar .btn{white-space:nowrap}

    .table-wrap{
      background:#fff; border-radius:.5rem;
      box-shadow:0 6px 20px rgba(0,0,0,.04);
    }
    .table{margin-bottom:0}
    .table th,.table td{vertical-align:top;font-size:15px; padding:.65rem .75rem}
    .table thead th{position:sticky; top:0; background:#f8fafc; z-index:1}

    .note-box{white-space:pre-wrap; word-break:break-word}
    .items-list{margin-bottom:0; padding-left:1.1rem}
    .items-list li{margin:.15rem 0}

    .status-form select{font-size:14px;padding:6px 10px}
    .btn-sm{padding:4px 10px;font-size:14px}

    /* Hide lower-priority columns on mid laptop widths to reduce scrolling */
    /* show only on xl+ */
    .xl-only { display: table-cell; }
    @media (max-width: 1199.98px){
      .xl-only { display: none !important; }
    }
    /* show only on lg+ */
    .lg-only { display: table-cell; }
    @media (max-width: 991.98px){
      .lg-only { display: none !important; }
    }

    /* Horizontal scroll tweaks (iOS momentum) */
    .table-responsive{ -webkit-overflow-scrolling: touch; }

    /* ---- Mobile card-style rows ---- */
    @media (max-width: 768px){
      :root{ --label-w: 120px; }
      .table thead{display:none}
      .table tr{display:block; margin:0 0 1rem; border:1px solid #e9ecef; border-radius:.5rem}
      .table td{display:flex; width:100%; border-top:0; border-bottom:1px solid #f1f3f5; padding:.6rem .75rem}
      .table td:last-child{border-bottom:0}
      .table td::before{
        content:attr(data-label);
        flex:0 0 var(--label-w);
        font-weight:600; color:#6c757d; margin-right:.5rem;
      }
      .status-form{
        width:100%;
        display:grid; grid-template-columns: 1fr auto; gap:.5rem;
      }
      .actions-wrap{display:grid; grid-template-columns:1fr; gap:.4rem; width:100%}
      .actions-wrap .btn{width:100%}
      /* bring back hidden cells for mobile card layout */
      .lg-only, .xl-only { display:block !important; }
    }
  </style>
</head>
<body>

<?php require __DIR__ . '/includes/header.php'; ?>

<main class="admin-main">
  <div class="container py-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap orders-toolbar mb-3">
      <h2 class="mb-0">All Orders</h2>

      <div class="d-flex align-items-center gap-2 flex-wrap">
        <!-- Status Filter -->
        <form method="GET" class="d-flex align-items-center gap-2">
          <label for="filter_status" class="form-label mb-0">Filter:</label>
          <select name="filter_status" id="filter_status" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
            <option value="">All</option>
            <?php foreach ($statuses as $s): ?>
              <option value="<?= $s ?>" <?= ($filterStatus === $s) ? 'selected' : '' ?>><?= $s ?></option>
            <?php endforeach; ?>
          </select>
        </form>

        <!-- Delete ALL button (opens modal) -->
        <button class="btn btn-outline-danger btn-sm"
                data-bs-toggle="modal" data-bs-target="#confirmDeleteAll"
                <?= $hasOrders ? '' : 'disabled' ?>>
          Delete all orders
        </button>
      </div>
    </div>

    <?php if (isset($_GET['deleted_all'])): ?>
      <div class="alert alert-danger text-center">All orders have been deleted.</div>
    <?php elseif (isset($_GET['deleted'])): ?>
      <div class="alert alert-danger text-center">Order deleted successfully.</div>
    <?php elseif (isset($_GET['status_updated'])): ?>
      <div class="alert alert-success text-center">Order status updated.</div>
    <?php endif; ?>

    <div class="table-responsive table-wrap mb-4">
      <table class="table table-bordered align-middle text-start bg-white">
        <thead>
          <tr>
            <th>ID</th>
            <th>Customer</th>
            <th class="lg-only">Contact</th>
            <th>Phone</th>
            <th class="lg-only">Country</th>
            <th class="lg-only">City</th>
            <th>Address</th>
            <th class="xl-only">Apartment</th>
            <th class="xl-only">Postal</th>
            <th>Delivery</th>
            <th>Payment</th>
            <th>Note</th>
            <th>Items</th>
            <th>Total</th>
            <th>Date</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
        <?php while ($row = $orders->fetch_assoc()):
          $orderId = (int)$row['id'];

          // Items for this order
          $itemsQ = $conn->query("SELECT * FROM order_items WHERE order_id = $orderId");
          $itemDetails = [];
          while ($item = $itemsQ->fetch_assoc()) {
            $itemDetails[] = safeText($item['product_name'])
                           . ' x' . (int)$item['quantity']
                           . ' ($' . number_format((float)$item['price'], 2) . ')';
          }

          // Status badge color
          $badgeClass = match ($row['status']) {
            'Pending' => 'secondary',
            'Processing' => 'info',
            'Shipped' => 'warning',
            'Delivered' => 'success',
            'Cancelled' => 'danger',
            default => 'light'
          };
        ?>
          <tr>
            <td data-label="ID"><?= $orderId ?></td>
            <td data-label="Customer"><?= safeText($row['first_name'] . ' ' . $row['last_name']) ?></td>
            <td data-label="Contact" class="lg-only"><?= safeText($row['contact']) ?></td>
            <td data-label="Phone"><?= safeText($row['phone']) ?></td>
            <td data-label="Country" class="lg-only"><?= safeText($row['country']) ?></td>
            <td data-label="City" class="lg-only"><?= safeText($row['city']) ?></td>
            <td data-label="Address"><?= safeText($row['address']) ?></td>
            <td data-label="Apartment" class="xl-only"><?= safeText($row['apartment']) ?></td>
            <td data-label="Postal" class="xl-only"><?= safeText($row['postal']) ?></td>
            <td data-label="Delivery"><?= safeText($row['delivery_method']) ?></td>
            <td data-label="Payment"><?= safeText($row['payment_method']) ?></td>
            <td data-label="Note" class="note-box"><?= nl2br(safeText($row['note'])) ?></td>
            <td data-label="Items">
              <ul class="items-list">
                <?php foreach ($itemDetails as $detail): ?>
                  <li><?= $detail ?></li>
                <?php endforeach; ?>
              </ul>
            </td>
            <td data-label="Total">$<?= number_format((float)$row['total'], 2) ?></td>
            <td data-label="Date"><?= safeText($row['created_at']) ?></td>
            <td data-label="Status">
              <span class="badge bg-<?= $badgeClass ?>"><?= safeText($row['status']) ?></span>
              <form method="POST" class="status-form mt-2 align-items-center" action="admin_orders.php">
                <input type="hidden" name="order_id" value="<?= $orderId ?>">
                <select name="status" class="form-select form-select-sm">
                  <?php foreach ($statuses as $status): ?>
                    <option value="<?= $status ?>" <?= ($row['status'] === $status ? 'selected' : '') ?>><?= $status ?></option>
                  <?php endforeach; ?>
                </select>
                <button class="btn btn-outline-secondary btn-sm" name="update_status">Save</button>
              </form>
            </td>
            <td data-label="Actions" class="text-nowrap">
              <div class="actions-wrap">
                <a href="invoice.php?id=<?= $orderId ?>" class="btn btn-sm btn-primary">Invoice</a>
                <form method="POST" action="admin_orders.php" style="display:inline-block;"
                      onsubmit="return confirm('Are you sure to delete this order?')">
                  <input type="hidden" name="delete_order" value="1">
                  <input type="hidden" name="delete_id" value="<?= $orderId ?>">
                  <button class="btn btn-sm btn-danger">Delete</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

<!-- Confirm Delete ALL modal -->
<div class="modal fade" id="confirmDeleteAll" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-danger text-white">
        <h5 class="modal-title">Delete ALL orders?</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        This will permanently remove <strong>all orders and their items</strong>. This action cannot be undone.
      </div>
      <div class="modal-footer">
        <button class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <form method="POST" action="admin_orders.php" class="ms-2">
          <input type="hidden" name="delete_all" value="1">
          <button class="btn btn-danger">Delete everything</button>
        </form>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
