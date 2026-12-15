<?php
// ============================================
// Re-Mart: Homepage
// File: index.php
// ============================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$categories = getCategories();
$filters    = [];

// Apply filters from URL params
if (!empty($_GET['keyword']))     $filters['keyword']     = strip_tags($_GET['keyword']);
if (!empty($_GET['category_id'])) $filters['category_id'] = (int)$_GET['category_id'];
if (!empty($_GET['min_price']))   $filters['min_price']   = (float)$_GET['min_price'];
if (!empty($_GET['max_price']))   $filters['max_price']   = (float)$_GET['max_price'];
if (!empty($_GET['condition']))   $filters['condition']   = strip_tags($_GET['condition']);
if (!empty($_GET['city']))        $filters['city']        = strip_tags($_GET['city']);
if (!empty($_GET['sort']))        $filters['sort']        = strip_tags($_GET['sort']);

$products   = searchProducts($filters);
$isSearch   = !empty($filters);
$flash      = $_SESSION['flash_msg']  ?? '';
$flashType  = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Re-Mart — Second-Hand Online Mart</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .hero-logo {
      animation: float 3s ease-in-out infinite;
    }
    @keyframes float {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-10px); }
    }
    .hero-logo:hover,
    .hero-logo:active {
      animation-play-state: paused;
      transform: scale(1.05) rotateY(360deg);
      transition: transform 0.6s ease;
    }
  </style>

</head>
<body>

<!-- ── NAVBAR ──────────────────────────────────── -->
<nav class="navbar">
  <div class="container">
<a href="index.php" class="navbar-brand"><img src="images/logo.jpg" alt="Re-Mart Logo" style="height:32px;width:auto;margin-right:8px;vertical-align:middle;">Re<span>-Mart</span></a>

    <form class="navbar-search" method="GET" action="index.php">
      <input type="text" name="keyword" placeholder="Search products…"
             value="<?= esc($_GET['keyword'] ?? '') ?>">
      <button type="submit">🔍</button>
    </form>

    <ul class="navbar-links">
      <li><a href="index.php" class="active">Home</a></li>
      <?php if (isLoggedIn()): ?>
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="chat.php" id="messages-link">💬 Messages <span class="notif-badge">0</span></a></li>
      <li><a href="profile.php">Profile</a></li>
        <li><a href="create_listing.php" class="btn-nav">+ Sell</a></li>
<li><a href="cart.php">🛒 Cart <span class="cart-count">0</span></a></li>
        <li><a href="dashboard.php" id="notif-link">🔔 <span class="notif-count">0</span></a></li>
        <li><a href="logout.php">Logout</a></li>
      <?php else: ?>
        <li><a href="login.php">Login</a></li>
        <li><a href="register.php" class="btn-nav">Register</a></li>
      <?php endif; ?>
    </ul>

    <button class="hamburger" aria-label="Menu">
      <span></span><span></span><span></span>
    </button>
  </div>
</nav>

<?php if (!$isSearch): ?>
<!-- ── HERO ──────────────────────────────────── -->
<section class="hero">
<div class="container hero-content" style="display: flex; align-items: center; gap: 4rem; max-width: 1000px; margin: 0 auto;">
    <div style="flex: 1;">
      <h1>Buy & Sell <span>Second-Hand</span><br>Products Easily</h1>
      <p>Re-Mart connects buyers and sellers for affordable, sustainable shopping across the university campus.</p>
    </div>
    <div style="flex-shrink: 0; text-align: center;">
      <img src="images/logo.jpg" alt="Re-Mart Logo" class="hero-logo" style="height: 180px; width: auto; margin: 0 auto 1.5rem; display: block; border-radius: 8px;">
      <div class="hero-cta" style="display: flex; flex-direction: row; gap: 1rem; align-items: center; flex-wrap: wrap; justify-content: center;">
        <a href="index.php#listings" class="btn btn-secondary">Browse Listings</a>
        <?php if (!isLoggedIn()): ?>
          <a href="register.php" class="btn btn-outline" style="border-color:#fff;color:#fff;">Start Selling</a>
        <?php else: ?>
          <a href="create_listing.php" class="btn btn-outline" style="border-color:#fff;color:#fff;">+ New Listing</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- ── MAIN ───────────────────────────────────── -->
<main class="page-wrap" id="listings">
  <div class="container">

    <?php if ($flash): ?>
      <div class="flash flash-<?= esc($flashType) ?>"><?= esc($flash) ?></div>
    <?php endif; ?>

    <!-- Category pills -->
    <?php if (!$isSearch): ?>
    <div class="categories-strip">
      <div class="cat-pill <?= empty($filters['category_id']) ? 'active' : '' ?>" data-id="">
        All
      </div>
      <?php foreach ($categories as $cat): ?>
        <a href="index.php?category_id=<?= $cat['category_id'] ?>"
           class="cat-pill <?= (($filters['category_id'] ?? '') == $cat['category_id']) ? 'active' : '' ?>">
          <?= esc($cat['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Filter bar -->
    <form class="filter-bar" method="GET" action="index.php">
      <div class="form-group">
        <label>Keyword</label>
        <input class="form-control" type="text" name="keyword"
               placeholder="e.g. iPhone…" value="<?= esc($filters['keyword'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Category</label>
        <select class="form-control" name="category_id">
          <option value="">All Categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['category_id'] ?>"
              <?= (($filters['category_id'] ?? '') == $cat['category_id']) ? 'selected' : '' ?>>
              <?= esc($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Condition</label>
        <select class="form-control" name="condition">
          <option value="">Any</option>
          <?php foreach (['New','Like New','Used','Refurbished'] as $c): ?>
            <option value="<?= $c ?>" <?= (($filters['condition'] ?? '') === $c) ? 'selected' : '' ?>>
              <?= $c ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="form-group">
        <label>Min Price (₹)</label>
        <input class="form-control" type="number" name="min_price" min="0"
               placeholder="0" value="<?= esc($filters['min_price'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Max Price (₹)</label>
        <input class="form-control" type="number" name="max_price" min="0"
               placeholder="Any" value="<?= esc($filters['max_price'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>City</label>
        <input class="form-control" type="text" name="city"
               placeholder="e.g. Delhi" value="<?= esc($filters['city'] ?? '') ?>">
      </div>
      <div class="form-group">
        <label>Sort By</label>
        <select class="form-control" name="sort">
          <option value="">Newest First</option>
          <option value="price_asc"  <?= (($filters['sort'] ?? '') === 'price_asc')  ? 'selected' : '' ?>>Price: Low to High</option>
          <option value="price_desc" <?= (($filters['sort'] ?? '') === 'price_desc') ? 'selected' : '' ?>>Price: High to Low</option>
          <option value="date_asc"   <?= (($filters['sort'] ?? '') === 'date_asc')   ? 'selected' : '' ?>>Oldest First</option>
        </select>
      </div>
      <div class="form-group" style="align-self:flex-end;">
        <button type="submit" class="btn btn-primary">Filter</button>
        <a href="index.php" class="btn btn-outline" style="margin-left:.5rem;">Clear</a>
      </div>
    </form>

    <!-- Results count -->
    <p class="mb-2" style="color:#888;font-size:.9rem;">
      <?= count($products) ?> listing<?= count($products) !== 1 ? 's' : '' ?> found
    </p>

    <!-- Product grid -->
    <?php if (empty($products)): ?>
      <div class="text-center" style="padding:3rem 0;">
        <div style="font-size:3rem;margin-bottom:1rem;">📦</div>
        <h3>No listings found</h3>
        <p>Try adjusting your filters or <a href="index.php">browse all items</a>.</p>
      </div>
    <?php else: ?>
      <div class="product-grid">
        <?php foreach ($products as $p): ?>
          <?php
            $condClass = [
              'New'        => 'badge-new',
              'Like New'   => 'badge-like-new',
              'Used'       => 'badge-used',
              'Refurbished'=> 'badge-refurb',
            ][$p['condition']] ?? '';
          ?>
          <div class="card">
            <div class="card-img-wrap">
              <?php if ($p['image_path']): ?>
                <img src="<?= esc($p['image_path']) ?>" alt="<?= esc($p['title']) ?>" loading="lazy">
              <?php else: ?>
                <div class="card-img-placeholder">🛒</div>
              <?php endif; ?>
            </div>
            <div class="card-body">
              <div class="card-title" title="<?= esc($p['title']) ?>"><?= esc($p['title']) ?></div>
              <div class="card-price">₹ <?= number_format($p['price'], 0) ?></div>
              <div class="card-meta">
                <span class="badge <?= $condClass ?>"><?= esc($p['condition']) ?></span>
                &nbsp;📍 <?= esc($p['city']) ?>
                &nbsp;🏷️ <?= esc($p['category_name']) ?>
              </div>
              <div class="card-meta" style="margin-top:.25rem;">
                By <?= esc($p['first_name'] . ' ' . $p['last_name']) ?> ·
                <?= date('d M Y', strtotime($p['created_at'])) ?>
              </div>
              <div class="card-actions">
                <a href="product.php?id=<?= $p['product_id'] ?>" class="btn btn-primary btn-sm">View</a>
                <?php if (isLoggedIn()): ?>
                  <button class="btn btn-outline btn-sm btn-add-cart"
                          data-product="<?= $p['product_id'] ?>">🛒</button>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

  </div>
</main>

<!-- ── FOOTER ─────────────────────────────────── -->
<footer class="footer">
  <div class="container">
    <div class="footer-grid">
      <div>
        <h4>Re-Mart</h4>
        <p style="font-size:.85rem;color:#888;">The university's trusted second-hand marketplace. Buy smart, sell campus fast.</p>
      </div>
      <div>
        <h4>Quick Links</h4>
        <a href="index.php">Home</a>
        <a href="register.php">Register</a>
        <a href="login.php">Login</a>
        <a href="create_listing.php">Sell an Item</a>
      </div>
      <div>
        <h4>Categories</h4>
        <?php foreach (array_slice($categories, 0, 5) as $cat): ?>
          <a href="index.php?category_id=<?= $cat['category_id'] ?>"><?= esc($cat['name']) ?></a>
        <?php endforeach; ?>
      </div>
      <div>
        <h4>Support</h4>
        <a href="#">Help Center</a>
        <a href="#">Safety Tips</a>
        <a href="#">Privacy Policy</a>
        <a href="#">Terms of Use</a>
      </div>
    </div>
    <div class="footer-bottom">
      &copy; <?= date('Y') ?> Re-Mart. All rights reserved.
    </div>
  </div>
</footer>

<script src="assets/js/main.js"></script>
</body>
</html>
