<?php
// admin/admin_dashboard.php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
  header("Location: admin_login.php");
  exit;
}

require_once '../config.php';

/* ---------------- CSRF token ---------------- */
if (empty($_SESSION['csrf'])) {
  $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/* ---------------- Delete Product (secure) ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
  if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    http_response_code(403);
    exit('Invalid CSRF token');
  }
  $delete_id = (int) $_POST['delete_id'];
  $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
  $stmt->bind_param("i", $delete_id);
  $stmt->execute();
  $stmt->close();
  header("Location: admin_dashboard.php?deleted=1");
  exit;
}

/* ---------------- Stats ---------------- */
$totalOrders   = (int)($conn->query("SELECT COUNT(*) AS c FROM orders")->fetch_assoc()['c'] ?? 0);
$totalProducts = (int)($conn->query("SELECT COUNT(*) AS c FROM products")->fetch_assoc()['c'] ?? 0);
$latestOrder   = $conn->query("SELECT MAX(created_at) AS d FROM orders")->fetch_assoc()['d'] ?? null;
$totalRevenue  = (float)($conn->query("SELECT SUM(total) AS s FROM orders")->fetch_assoc()['s'] ?? 0);
$averageOrder  = $totalOrders ? ($totalRevenue / $totalOrders) : 0;

/* ---------------- Revenue (last 14 days) ---------------- */
$revQ = $conn->query("
  SELECT DATE(created_at) AS d, ROUND(SUM(total), 2) AS s
  FROM orders
  GROUP BY DATE(created_at)
  ORDER BY d DESC
  LIMIT 14
");
$revLabels = $revData = [];
while ($row = $revQ->fetch_assoc()) { $revLabels[] = $row['d']; $revData[] = (float)$row['s']; }
$revLabels = array_reverse($revLabels);
$revData   = array_reverse($revData);

/* ---------------- Orders by status (for donut) ---------------- */
$statusKeys   = ['Pending','Processing','Shipped','Delivered','Cancelled'];
$statusCounts = array_fill_keys($statusKeys, 0);
$sc = $conn->query("SELECT status, COUNT(*) AS c FROM orders GROUP BY status");
while ($row = $sc->fetch_assoc()) { if (isset($statusCounts[$row['status']])) $statusCounts[$row['status']] = (int)$row['c']; }

/* ---------------- Recent products with category names ---------------- */
$recentProducts = $conn->query("
  SELECT p.*, c.name AS category_name 
  FROM products p 
  LEFT JOIN categories c ON p.category = c.id 
  ORDER BY p.id DESC 
  LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Dashboard - Mobilab</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- CSS / Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

  <!-- Chart.js -->
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

  <style>
    :root{
      --sidebar-bg:#1e293b;
      --sidebar-fg:#e2e8f0;
      --sidebar-hover:#0f172a;
    }
    body {
      display: flex;
      min-height: 100vh;
      margin: 0;
      background-color: #f6f7fb;
    }
    /* Sidebar (desktop/laptop) */
    .sidebar {
      width: 240px;
      background-color: var(--sidebar-bg);
      color: var(--sidebar-fg);
      padding: 20px 0;
      position: sticky;
      top: 0;
      height: 100vh;
      z-index: 1045;
    }
    .sidebar .brand { font-weight: 700; letter-spacing:.5px; }
    .sidebar a {
      color: var(--sidebar-fg);
      display: flex; align-items: center; gap: 10px;
      padding: 10px 20px; text-decoration: none;
      border-left: 3px solid transparent;
      transition: background .2s, border-color .2s;
    }
    .sidebar a:hover, .sidebar a.active { background-color: var(--sidebar-hover); border-left-color: #60a5fa; }
    .sidebar .logout-btn { display:block; margin: 16px 20px 0; }

    /* Main */
    .main {
      flex: 1;
      padding: 28px;
      background: url('../admin/images/lines.png') center bottom / cover no-repeat;
      background-attachment: fixed;
    }
    .page-title { display:flex; align-items:center; gap:.6rem; margin-bottom: 24px; }

    /* Cards */
    .kpi-card { border: 0; border-radius: 14px; box-shadow: 0 8px 30px rgba(0,0,0,.06); }
    .kpi-card .kpi-label { color:#6b7280; font-weight:600; letter-spacing:.02em; }
    .kpi-card .kpi-value { font-size: 1.6rem; font-weight: 700; }

    /* Table */
    .table img { width: 45px; height: 45px; object-fit: cover; border-radius: 6px; }

    /* Generic card style */
    .card { border: 0; border-radius: 14px; box-shadow: 0 8px 30px rgba(0,0,0,.06); }
    .search-input { max-width: 280px; }

    /* ------ Chart boxes (make canvases responsive) ------ */
    .chart-box{
      position: relative;
      width: 100%;
      aspect-ratio: 16 / 9;           /* desktop/laptop look */
    }
    .chart-box > canvas{
      position:absolute; inset:0;
      width:100% !important; height:100% !important;
    }

    /* -------- Mobile / iPhone responsiveness (desktop unchanged) -------- */
    .admin-mbar { display:none; } /* mobile header */

    @media (max-width: 991.98px) {
      body { display:block; }

      .admin-mbar{ padding-top: max(.5rem, env(safe-area-inset-top)); }
      .main{ padding: 16px; padding-bottom: max(16px, env(safe-area-inset-bottom)); background-attachment: scroll; }
      .page-title h2{ font-size: 1.25rem; }
      .search-input{ max-width: 100%; width:100%; }

      /* Mobile header */
      .admin-mbar{
        display:flex; position: sticky; top:0; z-index:1050;
        align-items:center; justify-content:space-between;
        background:#fff; border-bottom:1px solid rgba(0,0,0,.06);
        padding:.5rem .75rem;
      }
      .admin-mbar .menu-btn{ border:0; background:transparent; font-size:1.6rem; line-height:1; padding:.25rem .5rem; }
      .admin-mbar .brand-text{ font-weight:700; letter-spacing:.02em; }

      /* Sidebar as slide-in drawer */
      .sidebar{
        position: fixed; inset:0 auto 0 0;
        width: 260px; height: 100%;
        transform: translateX(-100%);
        transition: transform .25s ease;
        box-shadow: none;
        overflow-y: auto; -webkit-overflow-scrolling: touch;
      }
      .sidebar.open{ transform: translateX(0); box-shadow: 8px 0 30px rgba(0,0,0,.35); }
      .sidebar .logout-btn{ margin-bottom: max(16px, env(safe-area-inset-bottom)); }

      .sidebar-overlay{
        position: fixed; inset:0; background: rgba(0,0,0,.35);
        opacity:0; pointer-events:none; transition: opacity .2s; z-index:1040;
      }
      .sidebar-overlay.show{ opacity:1; pointer-events:auto; }

      /* Taller charts on phones */
      .chart-box{ aspect-ratio: 1 / 1; } /* squares read better on narrow screens */

      /* Table momentum scrolling */
      .table-responsive{ -webkit-overflow-scrolling: touch; }
    }
  </style>
</head>
<body>

<!-- Mobile top bar (only visible under 992px) -->
<header class="admin-mbar d-lg-none">
  <button class="menu-btn" id="menuBtn" aria-label="Open menu" aria-expanded="false">
    <i class="bi bi-list"></i>
  </button>
  <div class="brand-text">Mobilab Admin</div>
  <a href="admin_logout.php" class="btn btn-sm btn-outline-secondary">Logout</a>
</header>

<!-- Sidebar -->
<div class="sidebar-overlay d-lg-none" id="sidebarOverlay"></div>
<aside class="sidebar" id="sidebar">
  <div class="px-3 d-none d-lg-block">
    <h4 class="brand text-center mb-3">Mobilab Admin</h4>
  </div>
  <hr class="border-secondary opacity-25 d-none d-lg-block">
  <nav>
    <a href="admin_dashboard.php" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a>
    <a href="admin_orders.php"><i class="bi bi-receipt-cutoff"></i> Orders</a>
    <a href="admin_products.php"><i class="bi bi-box-seam"></i> Products</a>
    <a href="admin_categories.php"><i class="bi bi-tags"></i> Categories</a>
    <a href="../index.php"><i class="bi bi-box-arrow-left"></i> Back to Site</a>
  </nav>
  <a href="admin_logout.php" class="btn btn-outline-light btn-sm logout-btn">Logout</a>
</aside>

<!-- Main -->
<main class="main">
  <div class="page-title">
    <i class="bi bi-speedometer2 fs-3 text-primary"></i>
    <h2 class="mb-0">Dashboard Overview</h2>
  </div>

  <?php if (isset($_GET['deleted'])): ?>
    <div class="alert alert-danger text-center">Product deleted successfully.</div>
  <?php endif; ?>

  <!-- KPI Cards -->
  <div class="row g-4 mb-4">
    <div class="col-6 col-md-3">
      <div class="card kpi-card p-3 text-center">
        <div class="kpi-label">Total Orders</div>
        <div class="kpi-value"><?= number_format($totalOrders) ?></div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card kpi-card p-3 text-center">
        <div class="kpi-label">Total Products</div>
        <div class="kpi-value"><?= number_format($totalProducts) ?></div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card kpi-card p-3 text-center">
        <div class="kpi-label">Total Revenue</div>
        <div class="kpi-value">$<?= number_format($totalRevenue, 2) ?></div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card kpi-card p-3 text-center">
        <div class="kpi-label">Avg. Order Value</div>
        <div class="kpi-value">$<?= number_format($averageOrder, 2) ?></div>
      </div>
    </div>
  </div>

  <!-- Latest Order -->
  <div class="row g-4 mb-4">
    <div class="col-md-4">
      <div class="card p-3">
        <h6 class="text-muted mb-1">Latest Order</h6>
        <p class="mb-0"><?= htmlspecialchars($latestOrder ?: 'No orders yet', ENT_QUOTES, 'UTF-8') ?></p>
      </div>
    </div>
  </div>

  <!-- Charts -->
  <div class="row g-4 mb-5">
    <div class="col-lg-8">
      <div class="card p-3">
        <div class="d-flex justify-content-between align-items-center">
          <h6 class="text-muted mb-2 mb-lg-0">Revenue (last 14 days)</h6>
        </div>
        <div class="chart-box"><canvas id="revChart"></canvas></div>
      </div>
    </div>
    <div class="col-lg-4">
      <div class="card p-3">
        <h6 class="text-muted mb-2 mb-lg-0">Orders by Status</h6>
        <div class="chart-box"><canvas id="statusChart"></canvas></div>
      </div>
    </div>
  </div>

  <!-- Recent Products -->
  <div class="card">
    <div class="card-header d-flex flex-wrap gap-2 justify-content-between align-items-center">
      <div class="d-flex align-items-center gap-2">
        <strong>Recent Products</strong>
        <span class="badge bg-light text-dark border"><?= number_format($totalProducts) ?> total</span>
      </div>
      <div class="d-flex align-items-center gap-2 flex-grow-1 flex-lg-grow-0">
        <input type="text" id="tableSearch" class="form-control form-control-sm search-input" placeholder="Search products...">
        <a href="admin_products.php" class="btn btn-sm btn-outline-primary">View All</a>
      </div>
    </div>
    <div class="table-responsive">
      <table class="table table-bordered text-center align-middle mb-0" id="prodTable">
        <thead class="table-light">
          <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Price ($)</th>
            <th>Category</th>
            <th>Image</th>
            <th style="min-width:150px;">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($p = $recentProducts->fetch_assoc()): ?>
            <?php
              $pid    = (int)$p['id'];
              $pname  = htmlspecialchars($p['name'] ?? '', ENT_QUOTES, 'UTF-8');
              $pcat   = htmlspecialchars($p['category_name'] ?? 'Unknown', ENT_QUOTES, 'UTF-8');
              $pimg   = htmlspecialchars('../' . ($p['image'] ?? ''), ENT_QUOTES, 'UTF-8');
              $pprice = number_format((float)$p['price'], 2);
            ?>
            <tr>
              <td><?= $pid ?></td>
              <td class="text-start"><?= $pname ?></td>
              <td><?= $pprice ?></td>
              <td><?= $pcat ?></td>
              <td>
                <img src="<?= $pimg ?>" alt="product image"
                     onerror="this.src='https://via.placeholder.com/90x90?text=No+Image'">
              </td>
              <td class="text-nowrap">
                <a href="edit_product.php?id=<?= $pid ?>" class="btn btn-sm btn-primary">Edit</a>
                <form method="POST" action="admin_dashboard.php" style="display:inline-block;"
                      onsubmit="return confirm('Delete this product?');">
                  <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="delete_id" value="<?= $pid ?>">
                  <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                </form>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>

<!-- JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
  // ------- Mobile drawer toggle -------
  (function(){
    const mq = window.matchMedia('(max-width: 991.98px)');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const btn = document.getElementById('menuBtn');
    if(!sidebar || !overlay || !btn) return;

    const close = () => {
      sidebar.classList.remove('open');
      overlay.classList.remove('show');
      btn.setAttribute('aria-expanded','false');
    };
    const open = () => {
      sidebar.classList.add('open');
      overlay.classList.add('show');
      btn.setAttribute('aria-expanded','true');
    };

    btn.addEventListener('click', () => {
      if(sidebar.classList.contains('open')) close(); else open();
    });
    overlay.addEventListener('click', close);
    document.addEventListener('keydown', (e) => { if(e.key === 'Escape') close(); });
    sidebar.querySelectorAll('a').forEach(a => a.addEventListener('click', close));
    mq.addEventListener('change', e => { if(!e.matches) close(); });
  })();

  // ------- Table search (client-side) -------
  (function(){
    const input = document.getElementById('tableSearch');
    const table = document.getElementById('prodTable');
    if(!input || !table) return;
    input.addEventListener('input', function(){
      const q = this.value.toLowerCase();
      table.querySelectorAll('tbody tr').forEach(tr => {
        const text = tr.innerText.toLowerCase();
        tr.style.display = text.includes(q) ? '' : 'none';
      });
    });
  })();

  // ------- Charts -------
  let revChart, statusChart;
  const isMobile = window.matchMedia('(max-width: 991.98px)').matches;

  (function(){
    const c1 = document.getElementById('revChart');
    if (!c1) return;
    revChart = new Chart(c1, {
      type: 'line',
      data: {
        labels: <?= json_encode($revLabels, JSON_UNESCAPED_SLASHES) ?>,
        datasets: [{
          label: 'Revenue $',
          data: <?= json_encode($revData, JSON_UNESCAPED_SLASHES) ?>,
          tension: 0.35,
          borderWidth: 2,
          fill: true
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,   // <-- key
        resizeDelay: 50,
        plugins: { legend: { display: false } },
        interaction: { mode: 'index', intersect: false },
        scales: { y: { beginAtZero: true, ticks: { callback: (v)=>'$'+v } } }
      }
    });
  })();

  (function(){
    const c2 = document.getElementById('statusChart');
    if (!c2) return;
    const statusData = <?= json_encode(array_values($statusCounts)) ?>;
    const statusLabels = <?= json_encode(array_keys($statusCounts)) ?>;
    statusChart = new Chart(c2, {
      type: 'doughnut',
      data: { labels: statusLabels, datasets: [{ data: statusData }] },
      options: {
        responsive: true,
        maintainAspectRatio: false,   // <-- key
        resizeDelay: 50,
        plugins: { legend: { position: isMobile ? 'bottom' : 'right' } },
        cutout: '60%'
      }
    });
  })();

  // Ensure charts redraw on size/orientation changes (esp. iPhone)
  (function(){
    const ro = new ResizeObserver(() => {
      if (revChart) revChart.resize();
      if (statusChart) statusChart.resize();
    });
    // observe the main area (resizes when viewport/orientation changes)
    const mainEl = document.querySelector('.main');
    if (mainEl) ro.observe(mainEl);
    // also listen to orientationchange
    window.addEventListener('orientationchange', () => {
      setTimeout(()=>{ if (revChart) revChart.resize(); if (statusChart) statusChart.resize(); }, 120);
    });
  })();
</script>
</body>
</html>
