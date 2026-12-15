<?php
// ============================================
// Re-Mart: Single Product Detail (Enhanced)
// File: product.php
// ============================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$productId = (int)($_GET['id'] ?? 0);
$product   = getProduct($productId);

if (!$product) {
    redirect('index.php', 'Product not found.', 'error');
}

$sellerId   = (int)$product['seller_id'];
$msgSuccess = '';
$msgError   = '';

// Handle message send
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message']) && isLoggedIn()) {
    $res = sendMessage(
        (int)$_SESSION['user_id'],
        $sellerId,
        $productId,
        $_POST['content'] ?? ''
    );
    if ($res['ok']) $msgSuccess = 'Message sent! The seller will reply soon.';
    else            $msgError   = $res['msg'];
}

// ── Seller profile data ──
$db = getDB();
$sellerStmt = $db->prepare('SELECT user_id, first_name, last_name, profile_pic, city, created_at FROM users WHERE user_id = ?');
$sellerStmt->execute([$sellerId]);
$seller = $sellerStmt->fetch();

// Seller listing count
$listingCount = (int)$db->prepare('SELECT COUNT(*) FROM products WHERE seller_id = ? AND status != "Removed"')->execute([$sellerId]) ? $db->query("SELECT COUNT(*) FROM products WHERE seller_id=$sellerId AND status != 'Removed'")->fetchColumn() : 0;

// Recent seller listings (up to 4, excluding current)
$recentListingsStmt = $db->prepare(
    'SELECT product_id, title, price, image_path, `condition` FROM products
     WHERE seller_id = ? AND status = "Active" AND product_id != ?
     ORDER BY created_at DESC LIMIT 4'
);
$recentListingsStmt->execute([$sellerId, $productId]);
$recentListings = $recentListingsStmt->fetchAll();

// Completed sales count (rough "rating" proxy)
$salesCount = (int)$db->query("SELECT COUNT(*) FROM transactions t JOIN products p ON p.product_id=t.product_id WHERE p.seller_id=$sellerId AND t.payment_status='Completed'")->fetchColumn();

$flash     = $_SESSION['flash_msg']  ?? '';
$flashType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);

$condClass = [
    'New'         => 'badge-new',
    'Like New'    => 'badge-like-new',
    'Used'        => 'badge-used',
    'Refurbished' => 'badge-refurb',
][$product['condition']] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= esc($product['title']) ?> — Re-Mart</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    /* ── Seller Profile Card ── */
    .seller-card {
      background: #fff; border-radius: 14px; padding: 1.5rem;
      box-shadow: var(--shadow); margin-top: 2.5rem;
      border: 1.5px solid var(--clr-border, #e2d9cf);
    }
    .seller-card-header {
      display: flex; align-items: center; gap: 1.1rem; margin-bottom: 1.25rem;
      padding-bottom: 1.1rem; border-bottom: 1px solid #f0ece8;
    }
    .seller-avatar {
      width: 64px; height: 64px; border-radius: 50%; object-fit: cover;
      border: 3px solid var(--clr-border, #e2d9cf); flex-shrink: 0;
    }
    .seller-avatar-placeholder {
      width: 64px; height: 64px; border-radius: 50%;
      background: linear-gradient(135deg, #f5ece4, #e8d5c4);
      display: flex; align-items: center; justify-content: center;
      font-size: 1.75rem; flex-shrink: 0;
      border: 3px solid var(--clr-border, #e2d9cf);
    }
    .seller-name { font-size: 1.1rem; font-weight: 700; color: #1a1a1a; margin-bottom: .2rem; }
    .seller-meta { font-size: .82rem; color: #888; display: flex; gap: .75rem; flex-wrap: wrap; }
    .seller-meta span { display: flex; align-items: center; gap: .25rem; }
    .seller-stats { display: flex; gap: .75rem; margin-bottom: 1.2rem; }
    .seller-stat {
      flex: 1; background: #faf9f6; border-radius: 8px; padding: .75rem;
      text-align: center; border: 1px solid #f0ece8;
    }
    .seller-stat .sv { font-size: 1.3rem; font-weight: 700; color: var(--clr-primary, #C85A0A); }
    .seller-stat .sl { font-size: .75rem; color: #888; margin-top: .15rem; }
    .star-rating { color: #f4a820; font-size: .95rem; letter-spacing: .05em; }
    .recent-listings-grid {
      display: grid; grid-template-columns: repeat(auto-fill, minmax(120px, 1fr)); gap: .65rem;
    }
    .recent-listing-thumb {
      border-radius: 8px; overflow: hidden; border: 1px solid #f0ece8;
      text-decoration: none; color: inherit; display: block;
      transition: box-shadow .18s, transform .18s;
    }
    .recent-listing-thumb:hover { box-shadow: 0 3px 12px rgba(0,0,0,.12); transform: translateY(-2px); }
    .recent-listing-thumb img {
      width: 100%; height: 80px; object-fit: cover; display: block; background: #f5efe9;
    }
    .rlt-no-img { width:100%; height:80px; background:#f5efe9; display:flex; align-items:center; justify-content:center; font-size:1.5rem; }
    .recent-listing-thumb .rlt-info { padding: .4rem .5rem; background: #fff; }
    .rlt-title { font-size: .75rem; font-weight: 600; color: #1a1a1a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .rlt-price { font-size: .72rem; color: var(--clr-primary, #C85A0A); font-weight: 600; }
    .msg-seller-btn { display: flex; align-items: center; gap: .4rem; margin-top: 1rem; }

    /* Trust badge */
    .trust-badge {
      display: inline-flex; align-items: center; gap: .3rem; font-size: .75rem;
      background: #eaf6ee; color: #2d7a4a; border: 1px solid #b7e0c8;
      border-radius: 20px; padding: .2rem .65rem; font-weight: 600;
    }
  </style>
</head>
<body>

<nav class="navbar">
  <div class="container">
    <a href="index.php" class="navbar-brand">
      <img src="images/logo.jpg" alt="Re-Mart Logo" style="height:32px;width:auto;margin-right:8px;vertical-align:middle;border-radius:4px;">
      Re<span>-Mart</span>
    </a>
    <form class="navbar-search" method="GET" action="index.php">
      <input type="text" name="keyword" placeholder="Search products…" value="<?= esc($_GET['keyword'] ?? '') ?>">
      <button type="submit">🔍</button>
    </form>
    <ul class="navbar-links">
      <li><a href="index.php">← Home</a></li>
      <?php if (isLoggedIn()): ?>
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="cart.php">🛒 Cart <span class="cart-count"></span></a></li>
        <li><a href="dashboard.php" id="notif-link">🔔 <span class="notif-count"></span></a></li>
        <li><a href="logout.php">Logout</a></li>
      <?php else: ?>
        <li><a href="login.php">Login</a></li>
        <li><a href="register.php" class="btn-nav">Register</a></li>
      <?php endif; ?>
    </ul>
    <button class="hamburger" aria-label="Menu"><span></span><span></span><span></span></button>
  </div>
</nav>

<main class="page-wrap">
  <div class="container">

    <?php if ($flash): ?>
      <div class="flash flash-<?= esc($flashType) ?>"><?= esc($flash) ?></div>
    <?php endif; ?>
    <?php if ($msgSuccess): ?>
      <div class="flash flash-success"><?= esc($msgSuccess) ?></div>
    <?php endif; ?>
    <?php if ($msgError): ?>
      <div class="flash flash-error"><?= esc($msgError) ?></div>
    <?php endif; ?>

    <div class="product-detail">

      <div class="product-detail-img">
        <?php if ($product['image_path']): ?>
          <img src="<?= esc($product['image_path']) ?>" alt="<?= esc($product['title']) ?>">
        <?php else: ?>
          <div style="font-size:5rem;color:#ccc;text-align:center;padding:4rem 0;">📦</div>
        <?php endif; ?>
      </div>

      <div class="product-detail-info">
        <span class="tag"><?= esc($product['category_name']) ?></span>
        <h1><?= esc($product['title']) ?></h1>
        <div class="product-detail-price">₹ <?= number_format($product['price'], 0) ?></div>

        <ul class="product-meta-list">
          <li><strong>Condition</strong>
            <span class="badge <?= $condClass ?>"><?= esc($product['condition']) ?></span></li>
          <li><strong>Location</strong> <?= esc($product['city']) ?></li>
          <li><strong>Status</strong>   <?= esc($product['status']) ?></li>
          <li><strong>Listed</strong>   <?= date('d M Y', strtotime($product['created_at'])) ?></li>
          <li><strong>Seller</strong>   <?= esc($product['first_name'] . ' ' . $product['last_name']) ?></li>
        </ul>

        <h3 style="margin-top:1.2rem;margin-bottom:.5rem;">Description</h3>
        <p style="white-space:pre-wrap;line-height:1.65;color:#444;"><?= esc($product['description']) ?></p>

        <?php if ($product['status'] === 'Active'): ?>
          <div style="display:flex;gap:.75rem;margin-top:1.5rem;flex-wrap:wrap;">
            <?php if (isLoggedIn() && $_SESSION['user_id'] !== $sellerId): ?>
              <a href="checkout.php?product_id=<?= $productId ?>" class="btn btn-primary">💳 Buy Now</a>
              <button class="btn btn-outline btn-add-cart" data-product="<?= $productId ?>">🛒 Add to Cart</button>
            <?php elseif (!isLoggedIn()): ?>
              <a href="login.php" class="btn btn-primary">Login to Buy</a>
            <?php else: ?>
              <a href="dashboard.php" class="btn btn-outline">Manage My Listing</a>
            <?php endif; ?>
          </div>
        <?php elseif ($product['status'] === 'Reserved'): ?>
          <div class="flash flash-info" style="margin-top:1.5rem;">
            🔒 This item is <strong>reserved</strong> for a pending COD order and is not available for purchase.
          </div>
        <?php else: ?>
          <div class="flash flash-info" style="margin-top:1.5rem;">
            This item is <strong><?= strtolower(esc($product['status'])) ?></strong>
            and no longer available.
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- ══ SELLER PROFILE CARD ══════════════════════════ -->
    <?php if ($seller): ?>
    <div class="seller-card" id="seller-profile">
      <h3 style="margin-bottom:1.25rem;display:flex;align-items:center;gap:.5rem;">
        👤 About the Seller
        <?php if ($salesCount >= 3): ?>
          <span class="trust-badge">✓ Trusted Seller</span>
        <?php endif; ?>
      </h3>

      <!-- Header: avatar + name + meta -->
      <div class="seller-card-header">
        <?php if (!empty($seller['profile_pic'])): ?>
          <img class="seller-avatar" src="<?= esc($seller['profile_pic']) ?>" alt="<?= esc($seller['first_name']) ?>">
        <?php else: ?>
          <div class="seller-avatar-placeholder">👤</div>
        <?php endif; ?>
        <div>
          <div class="seller-name"><?= esc($seller['first_name'] . ' ' . $seller['last_name']) ?></div>
          <div class="seller-meta">
            <?php if (!empty($seller['city'])): ?>
              <span>📍 <?= esc($seller['city']) ?></span>
            <?php endif; ?>
            <span>📅 Member since <?= date('M Y', strtotime($seller['created_at'])) ?></span>
          </div>
          <!-- Star rating based on completed sales -->
          <div style="margin-top:.4rem;">
            <?php
              $stars = min(5, max(1, round(3.5 + ($salesCount * 0.1))));
              echo '<span class="star-rating">' . str_repeat('★', $stars) . str_repeat('☆', 5 - $stars) . '</span>';
              echo ' <span style="font-size:.8rem;color:#888;">(' . $salesCount . ' sale' . ($salesCount !== 1 ? 's' : '') . ')</span>';
            ?>
          </div>
        </div>
      </div>

      <!-- Stats row -->
      <div class="seller-stats">
        <div class="seller-stat">
          <div class="sv"><?= $listingCount ?></div>
          <div class="sl">Active Listings</div>
        </div>
        <div class="seller-stat">
          <div class="sv"><?= $salesCount ?></div>
          <div class="sl">Completed Sales</div>
        </div>
        <div class="seller-stat">
          <div class="sv"><?= $stars ?>/5</div>
          <div class="sl">Seller Rating</div>
        </div>
      </div>

      <!-- Recent listings -->
      <?php if (!empty($recentListings)): ?>
        <div style="margin-bottom:.75rem;font-weight:600;font-size:.88rem;color:#555;">Other listings by this seller</div>
        <div class="recent-listings-grid">
          <?php foreach ($recentListings as $rl): ?>
            <a href="product.php?id=<?= $rl['product_id'] ?>" class="recent-listing-thumb">
              <?php if ($rl['image_path']): ?>
                <img src="<?= esc($rl['image_path']) ?>" alt="<?= esc($rl['title']) ?>">
              <?php else: ?>
                <div class="rlt-no-img">📦</div>
              <?php endif; ?>
              <div class="rlt-info">
                <div class="rlt-title"><?= esc($rl['title']) ?></div>
                <div class="rlt-price">₹ <?= number_format($rl['price'], 0) ?></div>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Message / action buttons -->
      <div class="msg-seller-btn">
        <?php if (isLoggedIn() && $_SESSION['user_id'] !== $sellerId): ?>
          <a href="#message-section" class="btn btn-outline btn-sm">💬 Message Seller</a>
        <?php elseif (!isLoggedIn()): ?>
          <a href="login.php" class="btn btn-outline btn-sm">Login to Message</a>
        <?php endif; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- ══ MESSAGE SELLER ════════════════════════════════ -->
    <?php if (isLoggedIn() && $_SESSION['user_id'] !== $sellerId): ?>
      <div style="max-width:640px;margin-top:2.5rem;" id="message-section">
        <h3 style="margin-bottom:1rem;">💬 Message the Seller</h3>
        <div class="chat-box">
          <form method="POST" action="product.php?id=<?= $productId ?>"
                class="chat-input-row" id="chat-form">
            <input class="form-control" type="text" name="content"
                   placeholder="Ask about this item…" required maxlength="500" autocomplete="off">
            <input type="hidden" name="receiver_id"  value="<?= $sellerId ?>">
            <input type="hidden" name="product_id"   value="<?= $productId ?>">
            <input type="hidden" name="send_message" value="1">
            <button type="submit" class="btn btn-primary">Send</button>
          </form>
          <p style="margin-top:.75rem;font-size:.85rem;color:#888;">
            💡 See the full conversation in your <a href="dashboard.php">Dashboard → Messages</a>
          </p>
        </div>
      </div>
    <?php endif; ?>

  </div>
</main>

<footer class="footer">
  <div class="container">
    <div class="footer-bottom">&copy; <?= date('Y') ?> Re-Mart. All rights reserved.</div>
  </div>
</footer>

<script src="assets/js/main.js"></script>
</body>
</html>
