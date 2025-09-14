<?php
session_start();
include 'config.php';

// Handle search
$searchResults = null;
if (isset($_GET['search']) && !empty(trim($_GET['search']))) {
  $searchTerm = $conn->real_escape_string(trim($_GET['search']));
  $query = "SELECT * FROM products WHERE name LIKE '{$searchTerm}%' ORDER BY id DESC";
  $searchResults = $conn->query($query);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Mobilab - Mobile Store</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"/>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet"/>
  <link rel="stylesheet" href="css/style.css"/>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <style>
    #searchToggleBox {
      display: none;
      background: #fff;
      padding: 1rem;
      border-bottom: 1px solid #dee2e6;
      transition: all 0.3s ease-in-out;
    }
    .autocomplete-suggestions {
      border: 1px solid #ccc;
      border-top: none;
      max-height: 200px;
      overflow-y: auto;
      background: #fff;
      margin-top: 4px;
      position: absolute;
      z-index: 10;
    }
    .autocomplete-suggestion {
      padding: 8px 12px;
      cursor: pointer;
      border-bottom: 1px solid #f1f1f1;
    }
    .autocomplete-suggestion:hover {
      background-color: #f8f9fa;
    }
  </style>
</head>
<body>

<!-- Header -->
<header class="bg-light shadow-sm sticky-top">
  <nav class="navbar navbar-expand-lg navbar-light container d-flex justify-content-between align-items-center py-2">
<a class="navbar-brand d-flex align-items-center gap-2" href="index.php" aria-label="Mobilab home">
  <span class="brand-wrap d-flex align-items-center">

    <!-- Monogram (bronze outline + hook) -->
    <svg class="brand-icon" viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
      <!-- Outer rounded-square outline -->
      <rect x="10" y="10" width="100" height="100" rx="24" ry="24"
            fill="none" stroke="currentColor" stroke-width="12" />
      <!-- Inner “hook” stroke -->
      <path d="M76 36
               H52
               a16 16 0 0 0 -16 16
               v24
               a20 20 0 0 0 20 20
               h4
               a20 20 0 0 0 20 -20
               v-12"
            fill="none" stroke="currentColor" stroke-width="12"
            stroke-linecap="round" stroke-linejoin="round" />
    </svg>

    <!-- Divider -->
    <span class="brand-divider" aria-hidden="true"></span>

    <!-- Wordmark with custom bar-less A (diagonal cut) -->
    <span class="brand-word" aria-label="MOBILAB">
      <span class="brand-word-left">MOBIL</span>

      <!-- A with diagonal cut (closer to your reference) -->
      <svg class="brand-A" viewBox="0 0 80 72" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
        <defs>
          <mask id="aCut2">
            <!-- solid A base -->
            <rect width="100%" height="100%" fill="white"/>
            <!-- inner void (triangle) -->
            <polygon points="40,20 56,54 24,54" fill="black"/>
            <!-- diagonal notch on the right leg -->
            <polygon points="52,28 74,34 60,50 48,44" fill="black"/>
          </mask>
        </defs>
        <!-- wider A shape with softer corners -->
        <path d="M40 0 L80 72 H62 L54 56 H26 L18 72 H0 L40 0 Z"
              fill="currentColor" mask="url(#aCut2)"/>
      </svg>

      <span class="brand-word-right">B</span>
    </span>

  </span>
</a>



    <!-- existing actions -->
    <div class="d-flex align-items-center gap-3 flex-wrap header-actions">
      <!-- search / categories / cart -->




      <!-- Toggle Search Icon -->
      <button id="toggleSearch" class="btn btn-outline-dark rounded-circle" title="Search">
        <i class="bi bi-search"></i>
      </button>

      <div class="dropdown">
        <button class="btn btn-outline-dark rounded-pill dropdown-toggle" type="button" id="categoryDropdown" data-bs-toggle="dropdown" aria-expanded="false">
          <i class="bi bi-list"></i> Categories
        </button>
        <ul class="dropdown-menu" aria-labelledby="categoryDropdown">
        <?php
$catDropdown = $conn->query("SELECT * FROM categories ORDER BY name");
while ($cat = $catDropdown->fetch_assoc()):
  $slug = strtolower(str_replace([' & ', ' '], ['-', '-'], $cat['name']));
  $url = $cat['important'] == 1
    ? "index.php#$slug"
    : "category.php?slug=" . urlencode($slug);
?>
  <li><a class="dropdown-item" href="<?= $url ?>"><?= htmlspecialchars($cat['name']) ?></a></li>
<?php endwhile; ?>

        </ul>
      </div>

      <a class="btn btn-outline-primary rounded-pill" href="cart.php">
        <i class="bi bi-cart"></i> Cart
      </a>
    </div>
  </nav>
</header>

<!-- Search Box -->
<div id="searchToggleBox">
  <div class="container position-relative">
    <form method="GET" action="index.php" class="d-flex">
      <input type="text" id="searchInput" name="search" class="form-control me-2 rounded-pill" placeholder="Search products..." value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : '' ?>">
      <button type="submit" class="btn btn-dark rounded-pill px-4"><i class="bi bi-arrow-return-left"></i></button>
    </form>
    <div id="suggestionBox" class="autocomplete-suggestions w-100 rounded shadow-sm mt-2"></div>
  </div>
</div>

<script>
  const toggleBtn = document.getElementById('toggleSearch');
  const searchBox = document.getElementById('searchToggleBox');

  toggleBtn.addEventListener('click', () => {
    searchBox.style.display = 'block';
    const input = document.getElementById('searchInput');
    if (input) input.focus();
  });

  $(document).ready(function () {
    $('#searchInput').on('keyup', function () {
      const query = $(this).val();
      if (query.length > 0) {
        $.ajax({
          url: 'search_suggestions.php',
          method: 'POST',
          data: { keyword: query },
          success: function (data) {
            $('#suggestionBox').html(data);
          }
        });
      } else {
        $('#suggestionBox').html('');
      }
    });

    $(document).on('click', '.autocomplete-suggestion', function () {
      const id = $(this).data('id');
      if (id) {
        window.location.href = 'product.php?id=' + id;
      }
    });
  });
</script>


<!-- Hero Banner -->
<div class="hero-wallpaper d-flex align-items-center justify-content-center text-white text-center"
     style="background: url('images/mobilabwall.png') center center / cover no-repeat; height: 50vh;">
</div>

<!-- Search Results -->
<?php if ($searchResults): ?>
<section class="py-5 bg-light">
  <div class="container">
    <h2 class="mb-4">Search Results</h2>
    <div class="row g-4">
      <?php if ($searchResults->num_rows > 0): ?>
        <?php while ($p = $searchResults->fetch_assoc()): ?>
        <div class="col-6 col-md-4 col-lg-3">
          <div class="card h-100 shadow-sm">
            <img src="<?= htmlspecialchars($p['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($p['name']) ?>">
            <div class="card-body">
              <h5 class="card-title">
  <a href="product.php?id=<?= $p['id'] ?>" class="text-decoration-none text-dark">
    <?= htmlspecialchars($p['name']) ?>
  </a>
</h5>

              <p class="card-text text-muted">$<?= number_format($p['price'], 2) ?></p>
              <form action="add_to_cart.php" method="POST">
                <input type="hidden" name="product_name" value="<?= htmlspecialchars($p['name']) ?>">
                <input type="hidden" name="product_price" value="<?= $p['price'] ?>">
                <button type="submit" class="btn btn-primary w-100">Add to Cart</button>
              </form>
            </div>
          </div>
        </div>
        <?php endwhile; ?>
      <?php else: ?>
        <p>No products found starting with "<?= htmlspecialchars($_GET['search']) ?>".</p>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- Featured Products (colorful + compact) -->
<section class="py-5 featured-colored">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center section-head">
      <h2 class="mb-0">Featured Products</h2>
      <?php
        $countRes = $conn->query("SELECT COUNT(*) AS total FROM products WHERE is_featured = 1");
        $totalFeatured = ($countRes && $row = $countRes->fetch_assoc()) ? (int)$row['total'] : 0;
      ?>
      <?php if ($totalFeatured > 6): ?>
        <a href="featured.php" class="btn btn-outline-primary seeall">See all</a>
      <?php endif; ?>
    </div>

    <div class="row g-4">
      <?php
        $featured = $conn->query("SELECT * FROM products WHERE is_featured = 1 ORDER BY id DESC LIMIT 6");
        if ($featured && $featured->num_rows > 0):
          while ($p = $featured->fetch_assoc()):
      ?>
      <div class="col-6 col-md-4 col-lg-3">
        <a href="product.php?id=<?= $p['id'] ?>" class="text-decoration-none text-dark" aria-label="<?= htmlspecialchars($p['name']) ?>">
          <div class="feat-card h-100">
            <div class="feat-media">
              <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" loading="lazy">
            </div>
            <div class="feat-body d-flex flex-column">
              <div class="feat-title"><?= htmlspecialchars($p['name']) ?></div>
              <div class="feat-price">$<?= number_format((float)$p['price'], 2) ?></div>
              <form action="add_to_cart.php" method="POST" onClick="event.stopPropagation();" class="mt-auto">
                <input type="hidden" name="product_name" value="<?= htmlspecialchars($p['name']) ?>">
                <input type="hidden" name="product_price" value="<?= $p['price'] ?>">
                <button type="submit" class="btn btn-primary w-100 btn-pill">
                  <i class="bi bi-cart-plus me-1"></i>Add to Cart
                </button>
              </form>
            </div>
          </div>
        </a>
      </div>
      <?php endwhile; else: ?>
        <p class="text-muted">No featured products at the moment.</p>
      <?php endif; ?>
    </div>
  </div>
</section>


<!-- iPhones Section (show 6 + See all) -->
<?php
$iphoneCat = $conn->query("SELECT id, name FROM categories WHERE LOWER(name) = 'iphones' LIMIT 1");

if ($iphoneCat && $iphoneCat->num_rows):
  $iph   = $iphoneCat->fetch_assoc();
  $iphId = (int)$iph['id'];

  // slug helper (same rule you already use)
  if (!function_exists('slugify')) {
    function slugify($str) { return strtolower(str_replace([' & ', ' '], ['-', '-'], $str)); }
  }
  $iphSlug = slugify($iph['name']);

  // Count how many iPhone products exist
  $cnt = $conn->prepare("SELECT COUNT(*) AS total FROM products WHERE category = ?");
  $cnt->bind_param("i", $iphId);
  $cnt->execute();
  $iphTotal = (int)$cnt->get_result()->fetch_assoc()['total'];
  $cnt->close();
?>
<section class="py-5" id="<?= $iphSlug ?>">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2 class="mb-0"><?= htmlspecialchars($iph['name']) ?></h2>
      <?php if ($iphTotal > 6): ?>
        <!-- Link to all iPhones -->
       <a href="iphones.php" class="btn btn-outline-primary btn-sm">See all</a>

      <?php endif; ?>
    </div>

    <div class="row g-4">
      <?php
      // Show only the latest 6 iPhones
      $iphP = $conn->prepare("SELECT * FROM products WHERE category = ? ORDER BY id DESC LIMIT 6");
      $iphP->bind_param("i", $iphId);
      $iphP->execute();
      $result = $iphP->get_result();
      while ($p = $result->fetch_assoc()):
      ?>
      <div class="col-6 col-md-4 col-lg-3">
        <a href="product.php?id=<?= $p['id'] ?>" class="text-decoration-none text-dark">
          <div class="card h-100 shadow-sm">
            <img src="<?= htmlspecialchars($p['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($p['name']) ?>">
            <div class="card-body">
              <h5 class="card-title"><?= htmlspecialchars($p['name']) ?></h5>
              <p class="card-text text-muted">$<?= number_format((float)$p['price'], 2) ?></p>
              <form action="add_to_cart.php" method="POST" onClick="event.stopPropagation();">
                <input type="hidden" name="product_name" value="<?= htmlspecialchars($p['name']) ?>">
                <input type="hidden" name="product_price" value="<?= $p['price'] ?>">
               <button type="submit" class="btn btn-primary w-100 btn-pill">
  <i class="bi bi-cart-plus me-1"></i> Add to Cart
</button>

              </form>
            </div>
          </div>
        </a>
      </div>
      <?php endwhile; $iphP->close(); ?>
    </div>
  </div>
</section>
<?php endif; ?>


<!-- Special Offers Carousel -->
<section class="py-5 text-white position-relative special-offers">
  <div class="container position-relative" style="z-index: 2;">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2 class="mb-0">Special Offers</h2>
      <a href="special-offers.php" class="text-white text-decoration-underline">See All</a>
    </div>

    <?php
    $offers = $conn->query("SELECT * FROM products WHERE on_offer = 1 ORDER BY id DESC LIMIT 10");
    if ($offers && $offers->num_rows > 0):
      $chunks = array_chunk($offers->fetch_all(MYSQLI_ASSOC), 4); // 4 products per slide
    ?>
    <div id="offerCarousel" class="carousel slide" data-bs-ride="carousel">
      <div class="carousel-inner">
        <?php foreach ($chunks as $index => $group): ?>
        <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
          <div class="row g-4">
            <?php foreach ($group as $p): ?>
            <div class="col-6 col-md-3">
              <a href="product.php?id=<?= $p['id'] ?>" class="text-decoration-none text-dark">
                <div class="card h-100 shadow-sm">
                  <img src="<?= htmlspecialchars($p['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($p['name']) ?>">
                  <div class="card-body">
                    <span class="badge bg-danger mb-2">SALE!</span>
                    <h5 class="card-title"><?= htmlspecialchars($p['name']) ?></h5>
                    <p class="card-text text-muted">$<?= number_format($p['price'], 2) ?></p>
                    <form action="add_to_cart.php" method="POST" onClick="event.stopPropagation();">
                      <input type="hidden" name="product_name" value="<?= htmlspecialchars($p['name']) ?>">
                      <input type="hidden" name="product_price" value="<?= $p['price'] ?>">
                      <button type="submit" class="btn btn-offer w-100 text-white">Add to Cart</button>
                    </form>
                  </div>
                </div>
              </a>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>

      <!-- Controls -->
      <button class="carousel-control-prev" type="button" data-bs-target="#offerCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon"></span>
      </button>
      <button class="carousel-control-next" type="button" data-bs-target="#offerCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon"></span>
      </button>
    </div>
    <?php else: ?>
      <p class="text-white">No special offers at the moment.</p>
    <?php endif; ?>
  </div>
</section>




<!-- Remaining Important Categories (excluding iPhones) -->
<?php
$categories = $conn->query("
  SELECT id, name
  FROM categories
  WHERE important = 1 AND name != 'iPhones'
  ORDER BY display_order ASC, name ASC
");
while ($cat = $categories->fetch_assoc()):
  $categoryId   = (int)$cat['id'];
  $categoryName = $cat['name'];
  $slug = strtolower(str_replace([' & ', ' '], ['-', '-'], $categoryName));

  // Count how many products in this category
  $cntStmt = $conn->prepare("SELECT COUNT(*) AS total FROM products WHERE category = ?");
  $cntStmt->bind_param("i", $categoryId);
  $cntStmt->execute();
  $totalRow = $cntStmt->get_result()->fetch_assoc();
  $totalInCat = (int)$totalRow['total'];
  $cntStmt->close();
?>
<section class="py-5" id="<?= $slug ?>">
  <div class="container">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h2 class="mb-0"><?= htmlspecialchars($categoryName) ?></h2>
      <?php if ($totalInCat > 6): ?>
        <a href="category.php?slug=<?= urlencode($slug) ?>" class="btn btn-outline-primary btn-sm">See all</a>
      <?php endif; ?>
    </div>

    <div class="row g-4">
      <?php
      // Show only the newest 6 products from this category
      $stmt = $conn->prepare("SELECT * FROM products WHERE category = ? ORDER BY id DESC LIMIT 6");
      $stmt->bind_param("i", $categoryId);
      $stmt->execute();
      $products = $stmt->get_result();
      while ($p = $products->fetch_assoc()):
      ?>
      <div class="col-6 col-md-4 col-lg-3">
        <a href="product.php?id=<?= $p['id'] ?>" class="text-decoration-none text-dark">
          <div class="card h-100 shadow-sm">
            <img src="<?= htmlspecialchars($p['image']) ?>" class="card-img-top" alt="<?= htmlspecialchars($p['name']) ?>">
            <div class="card-body">
              <h5 class="card-title"><?= htmlspecialchars($p['name']) ?></h5>
              <p class="card-text text-muted">$<?= number_format((float)$p['price'], 2) ?></p>
              <form action="add_to_cart.php" method="POST" onClick="event.stopPropagation();">
                <input type="hidden" name="product_name" value="<?= htmlspecialchars($p['name']) ?>">
                <input type="hidden" name="product_price" value="<?= $p['price'] ?>">
               <button type="submit" class="btn btn-primary w-100 btn-pill">
  <i class="bi bi-cart-plus me-1"></i> Add to Cart
</button>

              </form>
            </div>
          </div>
        </a>
      </div>
      <?php endwhile; $stmt->close(); ?>
    </div>
  </div>
</section>
<?php endwhile; ?>


<!-- Services Highlights Section -->
<section class="py-5 border-top bg-white">
  <div class="container text-center">
    <h2 class="mb-3 fw-bold">We've Got You Covered</h2>
    <p class="text-muted mb-5">Your satisfaction is our priority. Enjoy premium service with every purchase.</p>
    <div class="row gy-4">
      <div class="col-6 col-md-3">
        <div class="d-flex flex-column align-items-center">
          <div class="rounded-circle border p-4 mb-3">
            <i class="bi bi-truck fs-1 text-primary"></i>
          </div>
          <h6 class="fw-semibold">Fast Delivery</h6>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="d-flex flex-column align-items-center">
          <div class="rounded-circle border p-4 mb-3">
            <i class="bi bi-shield-check fs-1 text-success"></i>
          </div>
          <h6 class="fw-semibold">Secure & Safe</h6>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="d-flex flex-column align-items-center">
          <div class="rounded-circle border p-4 mb-3">
            <i class="bi bi-arrow-repeat fs-1 text-warning"></i>
          </div>
          <h6 class="fw-semibold">Easy Return</h6>
        </div>
      </div>
      <div class="col-6 col-md-3">
        <div class="d-flex flex-column align-items-center">
          <div class="rounded-circle border p-4 mb-3">
            <i class="bi bi-headset fs-1 text-danger"></i>
          </div>
          <h6 class="fw-semibold">24/7 Support</h6>
        </div>
      </div>
    </div>
  </div>
</section>


<a href="https://wa.me/9613095449?text=Hello%20Mobilab%2C%20I%20have%20a%20question."
   class="whatsapp-fab"
   target="_blank" rel="noopener"
   aria-label="Chat with Mobilab on WhatsApp" title="Chat on WhatsApp">
  <i class="bi bi-whatsapp"></i>
</a>


<?php require __DIR__ . '/includes/footer.php'; ?>



<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
