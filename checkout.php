<?php
// ============================================
// Re-Mart: Checkout — Cash on Delivery Only
// File: checkout.php
// ============================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$productId = (int)($_GET['product_id'] ?? 0);
$product   = $productId ? getProduct($productId) : null;

if (!$product || $product['status'] !== 'Active') {
    redirect('index.php', 'Product is not available.', 'error');
}
if ((int)$product['seller_id'] === $_SESSION['user_id']) {
    redirect('product.php?id=' . $productId, 'You cannot purchase your own listing.', 'error');
}

$serviceFee = round($product['price'] * SERVICE_FEE_RATE, 2);
$total      = $product['price'] + $serviceFee;
$errors     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Force COD — only payment method available
    $_POST['payment_method'] = 'cod';
    $result = createTransaction($_SESSION['user_id'], $productId, $_POST);
    if ($result['ok']) {
        redirect('dashboard.php',
            "📦 COD order placed! Transaction #" . $result['transaction_id'] .
            " — Item is reserved for you. The seller will contact you to arrange delivery.",
            'success');
    } else {
        $errors[] = $result['msg'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Checkout — Re-Mart</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .checkout-wrap {
      max-width: 660px;
      margin: 0 auto;
    }

    /* Order summary card */
    .order-card {
      background: #fff;
      border-radius: 14px;
      padding: 1.6rem;
      box-shadow: 0 2px 14px rgba(0,0,0,.08);
      margin-bottom: 1.5rem;
      border: 1.5px solid #f0ece8;
    }
    .order-card h3 {
      font-size: 1rem;
      color: #888;
      text-transform: uppercase;
      letter-spacing: .06em;
      margin-bottom: 1.1rem;
      font-weight: 600;
    }
    .product-row {
      display: flex;
      gap: 1rem;
      align-items: center;
      margin-bottom: 1.2rem;
    }
    .product-row img {
      width: 78px; height: 78px;
      object-fit: cover; border-radius: 10px;
      border: 1px solid #f0ece8; flex-shrink: 0;
    }
    .product-row .no-img {
      width: 78px; height: 78px;
      border-radius: 10px; background: #f5f0eb;
      display: flex; align-items: center;
      justify-content: center; font-size: 2.2rem;
      flex-shrink: 0;
    }
    .product-title  { font-weight: 700; font-size: 1rem; color: #1a1a1a; margin-bottom: .25rem; }
    .product-sub    { font-size: .85rem; color: #888; }
    .price-breakdown { border-top: 1px solid #f0ece8; padding-top: .9rem; margin-top: .2rem; }
    .price-line     { display: flex; justify-content: space-between; margin-bottom: .45rem; font-size: .94rem; color: #444; }
    .price-line.fee { color: #aaa; font-size: .88rem; }
    .price-line.total {
      font-weight: 700; font-size: 1.15rem;
      color: var(--clr-primary, #C85A0A);
      border-top: 1.5px solid #f0ece8;
      padding-top: .7rem; margin-top: .3rem;
    }

    /* COD info card */
    .cod-card {
      background: #fff;
      border-radius: 14px;
      padding: 1.6rem;
      box-shadow: 0 2px 14px rgba(0,0,0,.08);
      border: 1.5px solid #f0cfa8;
      margin-bottom: 1.5rem;
    }
    .cod-header {
      display: flex; align-items: center; gap: .65rem;
      margin-bottom: 1.1rem;
    }
    .cod-icon-circle {
      width: 46px; height: 46px; border-radius: 50%;
      background: linear-gradient(135deg, #fff3e8, #ffe0c0);
      display: flex; align-items: center; justify-content: center;
      font-size: 1.4rem; flex-shrink: 0;
      border: 2px solid #f0cfa8;
    }
    .cod-header-text h4 { font-size: 1.05rem; color: #6b3000; margin: 0 0 .15rem; }
    .cod-header-text p  { font-size: .82rem; color: #a06020; margin: 0; }

    .cod-steps { list-style: none; padding: 0; margin: 0 0 1.1rem; }
    .cod-steps li {
      display: flex; align-items: flex-start; gap: .7rem;
      padding: .5rem 0; font-size: .9rem; color: #4a3020;
      line-height: 1.5; border-bottom: 1px solid #fce8d0;
    }
    .cod-steps li:last-child { border-bottom: none; }
    .step-dot {
      min-width: 24px; height: 24px;
      background: var(--clr-primary, #C85A0A);
      color: #fff; border-radius: 50%;
      font-size: .72rem; font-weight: 700;
      display: flex; align-items: center; justify-content: center;
      margin-top: 1px; flex-shrink: 0;
    }

    .reserve-strip {
      background: linear-gradient(90deg, #fff3cd, #fff8e1);
      border: 1.5px solid #ffc107;
      border-radius: 8px;
      padding: .7rem 1rem;
      display: flex; align-items: center; gap: .55rem;
      font-size: .86rem; font-weight: 600; color: #7a5800;
    }

    /* Payment method badge — just COD shown */
    .method-badge {
      display: inline-flex; align-items: center; gap: .4rem;
      background: #fff5f0; border: 1.5px solid var(--clr-primary, #C85A0A);
      border-radius: 8px; padding: .5rem 1rem;
      font-size: .9rem; font-weight: 600; color: var(--clr-primary, #C85A0A);
      margin-bottom: 1.25rem;
    }

    /* Submit button */
    .cod-submit {
      width: 100%;
      padding: 1rem 1.5rem;
      font-size: 1.05rem;
      font-weight: 700;
      letter-spacing: .03em;
      border-radius: 10px;
      cursor: pointer;
      border: none;
      background: var(--clr-primary, #C85A0A);
      color: #fff;
      transition: background .2s, transform .15s, box-shadow .2s;
      box-shadow: 0 4px 14px rgba(200,90,10,.25);
    }
    .cod-submit:hover:not(:disabled) {
      background: #a84800;
      transform: translateY(-1px);
      box-shadow: 0 6px 18px rgba(200,90,10,.3);
    }
    .cod-submit:active:not(:disabled) { transform: translateY(0); }
    .cod-submit:disabled { opacity: .55; cursor: not-allowed; transform: none; }

    .terms-note {
      text-align: center;
      font-size: .82rem;
      color: #aaa;
      margin-top: .85rem;
    }
    .terms-note a { color: #888; }

    /* Spinner inside button */
    @keyframes spin { to { transform: rotate(360deg); } }
    .spinner {
      display: inline-block;
      width: 16px; height: 16px;
      border: 2.5px solid rgba(255,255,255,.4);
      border-top-color: #fff;
      border-radius: 50%;
      animation: spin .7s linear infinite;
      vertical-align: middle;
      margin-right: .4rem;
    }
  </style>
</head>
<body>

<nav class="navbar">
  <div class="container">
    <a href="index.php" class="navbar-brand">
      <img src="images/logo.jpg" alt="Re-Mart Logo"
           style="height:32px;width:auto;vertical-align:middle;margin-right:8px;border-radius:4px;">
      Re<span>-Mart</span>
    </a>
    <ul class="navbar-links">
      <li><a href="product.php?id=<?= $productId ?>">← Back to Item</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </div>
</nav>

<main class="page-wrap">
  <div class="container">
    <div class="checkout-wrap">

      <h2 style="margin-bottom:1.5rem;">🛒 Place Your Order</h2>

      <?php foreach ($errors as $e): ?>
        <div class="flash flash-error"><?= esc($e) ?></div>
      <?php endforeach; ?>

      <!-- ── Order Summary ── -->
      <div class="order-card">
        <h3>Order Summary</h3>
        <div class="product-row">
          <?php if ($product['image_path']): ?>
            <img src="<?= esc($product['image_path']) ?>" alt="<?= esc($product['title']) ?>">
          <?php else: ?>
            <div class="no-img">📦</div>
          <?php endif; ?>
          <div style="flex:1; min-width:0;">
            <div class="product-title"><?= esc($product['title']) ?></div>
            <div class="product-sub"><?= esc($product['condition']) ?> · <?= esc($product['city']) ?></div>
            <div class="product-sub" style="margin-top:.25rem;">
              Sold by: <strong><?= esc($product['first_name'] . ' ' . $product['last_name']) ?></strong>
            </div>
          </div>
        </div>
        <div class="price-breakdown">
          <div class="price-line"><span>Item Price</span><span>₹ <?= number_format($product['price'], 2) ?></span></div>
          <div class="price-line fee"><span>Platform Service Fee (5%)</span><span>₹ <?= number_format($serviceFee, 2) ?></span></div>
          <div class="price-line total"><span>Total Payable on Delivery</span><span>₹ <?= number_format($total, 2) ?></span></div>
        </div>
      </div>

      <!-- ── COD Info ── -->
      <div class="cod-card">
        <div class="cod-header">
          <div class="cod-icon-circle">🚚</div>
          <div class="cod-header-text">
            <h4>Cash on Delivery</h4>
            <p>Pay in cash when your item arrives</p>
          </div>
        </div>

        <ol class="cod-steps">
          <li>
            <span class="step-dot">1</span>
            <span>Place the order now — <strong>no payment required today</strong>.</span>
          </li>
          <li>
            <span class="step-dot">2</span>
            <span>The item is <strong>reserved exclusively for you</strong> — no one else can buy it.</span>
          </li>
          <li>
            <span class="step-dot">3</span>
            <span>The seller will contact you using your registered details to arrange pickup or delivery.</span>
          </li>
          <li>
            <span class="step-dot">4</span>
            <span>Hand over <strong>₹ <?= number_format($total, 2) ?> cash</strong> when you receive the item.</span>
          </li>
          <li>
            <span class="step-dot">5</span>
            <span>The seller confirms delivery on their Dashboard — the order is marked complete.</span>
          </li>
        </ol>

        <div class="reserve-strip">
          🔒 This item will be reserved the moment you place the order.
        </div>
      </div>

      <!-- ── Confirm & Place Order Form ── -->
      <div class="order-card" style="border-color:#e2d9cf;">
        <div class="method-badge">🚚 Cash on Delivery selected</div>

        <form method="POST" action="checkout.php?product_id=<?= $productId ?>" id="cod-form">
          <!-- No extra fields needed — just confirm -->
          <button type="submit" class="cod-submit" id="place-btn">
            📦 Confirm &amp; Place COD Order — ₹ <?= number_format($total, 2) ?>
          </button>
        </form>

        <p class="terms-note">
          By placing this order you agree to Re-Mart's <a href="#">Terms of Use</a>.<br>
          Your seller will reach out shortly to arrange delivery.
        </p>
      </div>

    </div><!-- /checkout-wrap -->
  </div>
</main>

<script src="assets/js/main.js"></script>
<script>
document.getElementById('cod-form').addEventListener('submit', function() {
  const btn = document.getElementById('place-btn');
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner"></span> Placing your order…';
});
</script>
</body>
</html>
