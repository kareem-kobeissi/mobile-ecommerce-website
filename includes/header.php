


<?php
// includes/header.php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Use the app's config (adjust path if needed)
require_once dirname(__DIR__) . '/config.php';

/* Compact mode:
   Set $HEADER_MODE = 'compact' (or $HEADER_COMPACT = true) BEFORE including this file
   to show a logo-only header. */
$compact = (!empty($HEADER_COMPACT)) || (isset($HEADER_MODE) && $HEADER_MODE === 'compact');
?>

<header class="bg-light shadow-sm sticky-top">
  <nav class="navbar navbar-expand-lg navbar-light container d-flex justify-content-between align-items-center py-2">

    <!-- BRAND: always shown -->
    <a class="navbar-brand d-flex align-items-center gap-2" href="index.php" aria-label="Mobilab home">
      <span class="brand-wrap d-flex align-items-center">
        <!-- Monogram -->
        <svg class="brand-icon" viewBox="0 0 120 120" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" style="width:32px;height:32px;">
          <rect x="10" y="10" width="100" height="100" rx="24" ry="24" fill="none" stroke="currentColor" stroke-width="12" />
          <path d="M76 36 H52 a16 16 0 0 0 -16 16 v24 a20 20 0 0 0 20 20 h4 a20 20 0 0 0 20 -20 v-12"
                fill="none" stroke="currentColor" stroke-width="12" stroke-linecap="round" stroke-linejoin="round" />
        </svg>

        <span class="brand-divider mx-1" aria-hidden="true"></span>

        <!-- Wordmark -->
        <span class="brand-word d-flex align-items-center fw-bold" aria-label="MOBILAB" style="letter-spacing:.04em;">
          <span class="brand-word-left">MOBIL</span>
          <svg class="brand-A mx-1" viewBox="0 0 80 72" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" style="width:22px;height:22px;">
            <defs>
              <mask id="aCut2">
                <rect width="100%" height="100%" fill="white"/>
                <polygon points="40,20 56,54 24,54" fill="black"/>
                <polygon points="52,28 74,34 60,50 48,44" fill="black"/>
              </mask>
            </defs>
            <path d="M40 0 L80 72 H62 L54 56 H26 L18 72 H0 L40 0 Z" fill="currentColor" mask="url(#aCut2)"/>
          </svg>
          <span class="brand-word-right">B</span>
        </span>
      </span>
    </a>

   <!-- ACTIONS: only when NOT compact -->
<?php if (!$compact): ?>
  <div class="header-actions ms-lg-auto">
    <!-- Search -->
    <button id="toggleSearch" class="action-circle" title="Search" aria-label="Open search">
      <i class="bi bi-search"></i>
    </button>


    <!-- dropdownn categoryyy -->
    <div class="dropdown">
  <button
    class="action-pill dropdown-toggle"
    type="button"
    id="categoryDropdown"
    data-bs-toggle="dropdown"
    data-bs-display="static"
    aria-expanded="false"
  >
    <i class="bi bi-list"></i>
    <span class="action-label d-none d-sm-inline">Categories</span>
    <i class="bi bi-caret-down-fill ms-1 small d-none d-sm-inline"></i>
  </button>

  <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="categoryDropdown">
    <?php
      $catDropdown = $conn->query("SELECT * FROM categories ORDER BY name");
      while ($cat = $catDropdown->fetch_assoc()):
        $slug = strtolower(str_replace([' & ', ' '], ['-', '-'], $cat['name']));
        $url  = ($cat['important'] == 1) ? "index.php#$slug" : "category.php?slug=" . urlencode($slug);
    ?>
      <li><a class="dropdown-item" href="<?= $url ?>"><?= htmlspecialchars($cat['name']) ?></a></li>
    <?php endwhile; ?>
  </ul>
</div>


    <!-- Cart -->
    <a class="action-pill" href="cart.php" aria-label="Cart">
      <i class="bi bi-cart"></i>
      <span class="action-label d-none d-sm-inline">Cart</span>
    </a>
  </div>
<?php endif; ?>

  </nav>

  <!-- SEARCH BAR: only when NOT compact -->
  <?php if (!$compact): ?>
    <style>
      #searchToggleBox{display:none;background:#fff;padding:1rem;border-bottom:1px solid #dee2e6;transition:.3s}
      .autocomplete-suggestions{border:1px solid #ccc;border-top:none;max-height:200px;overflow-y:auto;background:#fff;margin-top:4px;position:absolute;z-index:10}
      .autocomplete-suggestion{padding:8px 12px;cursor:pointer;border-bottom:1px solid #f1f1f1}
      .autocomplete-suggestion:hover{background:#f8f9fa}
    </style>
    <div id="searchToggleBox">
      <div class="container position-relative">
        <form method="GET" action="index.php" class="d-flex">
          <input type="text" id="searchInput" name="search" class="form-control me-2 rounded-pill" placeholder="Search products...">
          <button type="submit" class="btn btn-dark rounded-pill px-4"><i class="bi bi-arrow-return-left"></i></button>
        </form>
        <div id="suggestionBox" class="autocomplete-suggestions w-100 rounded shadow-sm mt-2"></div>
      </div>
    </div>

    <!-- jQuery only needed for autocomplete -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script>
      document.addEventListener('DOMContentLoaded', function(){
        const btn = document.getElementById('toggleSearch');
        const box = document.getElementById('searchToggleBox');
        if(btn && box){
          btn.addEventListener('click', function(){
            box.style.display = 'block';
            const input = document.getElementById('searchInput');
            if(input) input.focus();
          });
        }
      });
      (function($){
        $(function(){
          $('#searchInput').on('keyup', function(){
            const val = $(this).val();
            if(val.length){
              $.post('search_suggestions.php', {keyword: val}, function(html){
                $('#suggestionBox').html(html);
              });
            } else {
              $('#suggestionBox').empty();
            }
          });
          $(document).on('click', '.autocomplete-suggestion', function(){
            const id = $(this).data('id');
            if(id){ window.location.href = 'product.php?id='+id; }
          });
        });
      })(jQuery);
    </script>
  <?php endif; ?>
</header>
