<?php
// ============================================
// Re-Mart: User Dashboard
// File: dashboard.php
// ============================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$db     = getDB();
$userId = $_SESSION['user_id'];

// ── Handle POST actions ──
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Seller: approve COD → mark Sold + Completed
    if (!empty($_POST['approve_cod'])) {
        $txId = (int)$_POST['tx_id'];
        $res  = approveCodOrder($userId, $txId);
        redirect('dashboard.php', $res['msg'], $res['ok'] ? 'success' : 'error');
    }

    // Seller: cancel reservation → mark Active + Failed
    if (!empty($_POST['cancel_cod'])) {
        $txId = (int)$_POST['tx_id'];
        $res  = cancelCodOrder($userId, $txId);
        redirect('dashboard.php', $res['msg'], $res['ok'] ? 'success' : 'error');
    }

    // Seller: re-list a Sold item back to Active
    if (!empty($_POST['mark_available'])) {
        $pid = (int)$_POST['product_id'];
        $chk = $db->prepare('SELECT status FROM products WHERE product_id=? AND seller_id=?');
        $chk->execute([$pid, $userId]);
        $row = $chk->fetch();
        if ($row && $row['status'] === 'Sold') {
            $db->prepare('UPDATE products SET status="Active" WHERE product_id=? AND seller_id=?')
               ->execute([$pid, $userId]);
            logAction($userId, 'PRODUCT_RELIST', "Re-listed product #$pid");
            redirect('dashboard.php', '✅ Item is now Available again.', 'success');
        } else {
            redirect('dashboard.php', 'Cannot re-list this item.', 'error');
        }
    }

    // Seller: remove listing (blocked if Reserved)
    if (!empty($_POST['delete_listing'])) {
        $pid = (int)$_POST['product_id'];
        $chk = $db->prepare('SELECT status FROM products WHERE product_id=? AND seller_id=?');
        $chk->execute([$pid, $userId]);
        $row = $chk->fetch();
        if (!$row) {
            redirect('dashboard.php', 'Listing not found.', 'error');
        }
        if ($row['status'] === 'Reserved') {
            redirect('dashboard.php', '⚠️ Cannot remove a Reserved item. Approve or cancel the COD order first.', 'error');
        }
        $db->prepare('UPDATE products SET status="Removed" WHERE product_id=? AND seller_id=?')
           ->execute([$pid, $userId]);
        redirect('dashboard.php', 'Listing removed.', 'success');
    }

    // Deactivate own account
    if (!empty($_POST['deactivate'])) {
        $db->prepare('UPDATE users SET is_active=0 WHERE user_id=?')->execute([$userId]);
        logAction($userId, 'USER_DEACTIVATE', 'Self-deactivated');
        logoutUser();
    }
}

// ── Fetch user ──
$userStmt = $db->prepare('SELECT * FROM users WHERE user_id=?');
$userStmt->execute([$userId]);
$user = $userStmt->fetch();

// ── My listings ──
$myListings = $db->prepare(
    'SELECT p.*, c.name AS category_name
     FROM products p
     JOIN categories c ON c.category_id = p.category_id
     WHERE p.seller_id = ? AND p.status != "Removed"
     ORDER BY p.created_at DESC'
);
$myListings->execute([$userId]);
$myListings = $myListings->fetchAll();

// ── Pending COD orders where I am the seller ──
$pendingStmt = $db->prepare('
    SELECT t.*,
           p.title AS product_title, p.image_path, p.product_id,
           u.first_name AS buyer_first, u.last_name AS buyer_last,
           u.mobile AS buyer_mobile, u.email AS buyer_email,
           u.city AS buyer_city, u.profile_pic AS buyer_pic,
           u.created_at AS buyer_joined
    FROM transactions t
    JOIN products p ON p.product_id = t.product_id
    JOIN users u    ON u.user_id    = t.buyer_id
    WHERE p.seller_id        = ?
      AND t.payment_method   = "cod"
      AND t.payment_status   = "Pending"
    ORDER BY t.created_at DESC
');
$pendingStmt->execute([$userId]);
$pendingOrders = $pendingStmt->fetchAll();

// ── COD history (completed / cancelled) ──
$historyStmt = $db->prepare('
    SELECT t.*,
           p.title AS product_title, p.product_id,
           u.first_name AS buyer_first, u.last_name AS buyer_last,
           u.mobile AS buyer_mobile
    FROM transactions t
    JOIN products p ON p.product_id = t.product_id
    JOIN users u    ON u.user_id    = t.buyer_id
    WHERE p.seller_id       = ?
      AND t.payment_method  = "cod"
      AND t.payment_status IN ("Completed","Failed")
    ORDER BY t.created_at DESC
    LIMIT 20
');
$historyStmt->execute([$userId]);
$codHistory = $historyStmt->fetchAll();

// ── My purchases as buyer ──
$myPurchases = $db->prepare(
    'SELECT t.*, p.title, p.product_id
     FROM transactions t
     JOIN products p ON p.product_id = t.product_id
     WHERE t.buyer_id = ?
     ORDER BY t.created_at DESC'
);
$myPurchases->execute([$userId]);
$myPurchases = $myPurchases->fetchAll();

// ── Notifications ──
$notifs = $db->prepare(
    'SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 10'
);
$notifs->execute([$userId]);
$notifs = $notifs->fetchAll();
$db->prepare('UPDATE notifications SET is_read=1 WHERE user_id=?')->execute([$userId]);

// ── Unread message count ──
$unreadStmt = $db->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id=? AND is_read=0');
$unreadStmt->execute([$userId]);
$unreadMsgs = (int)$unreadStmt->fetchColumn();

$flash     = $_SESSION['flash_msg']  ?? '';
$flashType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Dashboard — Re-Mart</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    /* COD order card */
    .cod-card {
      background: #fff;
      border: 1.5px solid #f0cfa8;
      border-radius: 14px;
      padding: 1.25rem 1.5rem;
      margin-bottom: 1rem;
      box-shadow: 0 2px 10px rgba(0,0,0,.06);
      display: grid;
      grid-template-columns: 74px 1fr auto;
      gap: 1.1rem;
      align-items: start;
      transition: box-shadow .2s;
    }
    .cod-card:hover { box-shadow: 0 4px 20px rgba(200,90,10,.12); }
    .cod-thumb {
      width: 74px; height: 74px; border-radius: 10px;
      object-fit: cover; border: 1px solid #f0ece8;
    }
    .cod-thumb-ph {
      width: 74px; height: 74px; border-radius: 10px;
      background: #f5f0eb; display: flex;
      align-items: center; justify-content: center; font-size: 1.8rem;
    }
    .buyer-row { display: flex; align-items: center; gap: .6rem; margin: .4rem 0 .5rem; }
    .buyer-ava {
      width: 32px; height: 32px; border-radius: 50%;
      object-fit: cover; border: 2px solid #e2d9cf;
    }
    .buyer-ava-ph {
      width: 32px; height: 32px; border-radius: 50%;
      background: linear-gradient(135deg,#f5ece4,#e8d5c4);
      display: flex; align-items: center; justify-content: center;
      font-size: 1rem; border: 2px solid #e2d9cf;
    }
    .cod-meta { display: flex; gap: .85rem; flex-wrap: wrap; font-size: .8rem; color: #666; margin-bottom: .5rem; }
    .cod-actions { display: flex; flex-direction: column; gap: .5rem; min-width: 140px; }
    .cod-actions form { margin: 0; }
    .cod-actions .btn { width: 100%; justify-content: center; font-size: .83rem; padding: .55rem .75rem; }

    /* Badges */
    .badge { display: inline-block; padding: .2rem .65rem; border-radius: 99px; font-size: .74rem; font-weight: 700; }
    .b-active   { background:#d5f5e3; color:#1e8449; }
    .b-reserved { background:#fff3cd; color:#856404; }
    .b-sold     { background:#d6eaf8; color:#1a5276; }
    .b-removed  { background:#f0ece8; color:#888; }
    .b-pending  { background:#fff3cd; color:#856404; }
    .b-complete { background:#d5f5e3; color:#1e8449; }
    .b-failed   { background:#fde8e8; color:#c0392b; }

    /* Extra button variants */
    .btn-success { background:#27ae60; color:#fff; border-color:#27ae60; }
    .btn-success:hover { background:#219150; color:#fff; text-decoration:none; }
    .btn-info    { background:#2471a3; color:#fff; border-color:#2471a3; }
    .btn-info:hover { background:#1a5276; color:#fff; text-decoration:none; }

    /* Pending count bubble */
    .count-bubble {
      display: inline-flex; align-items: center; justify-content: center;
      background: #e74c3c; color: #fff; border-radius: 99px;
      font-size: .7rem; font-weight: 700; padding: .1rem .55rem;
      vertical-align: middle; margin-left: .4rem;
      font-family: 'DM Sans', sans-serif;
    }

    @media (max-width: 600px) {
      .cod-card { grid-template-columns: 1fr; }
      .cod-actions { flex-direction: row; min-width: unset; }
    }
  </style>
</head>
<body>

<nav class="navbar">
  <div class="container">
    <a href="index.php" class="navbar-brand">
      <img src="images/logo.jpg" alt="Re-Mart"
           style="height:32px;width:auto;vertical-align:middle;margin-right:8px;border-radius:5px;">
      Re<span>-Mart</span>
    </a>
    <ul class="navbar-links">
      <li><a href="index.php">Home</a></li>
      <li><a href="profile.php">Profile</a></li>
      <li>
        <a href="chat.php" class="btn-nav">
          💬 Messages
          <?php if ($unreadMsgs > 0): ?>
            <span class="notif-badge" style="display:inline-flex;"><?= $unreadMsgs ?></span>
          <?php endif; ?>
        </a>
      </li>
      <li><a href="create_listing.php" class="btn-nav">+ New Listing</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </div>
</nav>

<main class="page-wrap">
  <div class="container">

    <?php if ($flash): ?>
      <div class="flash flash-<?= esc($flashType) ?>"><?= esc($flash) ?></div>
    <?php endif; ?>

    <h2 style="margin-bottom:1.5rem;">Welcome, <?= esc($user['first_name']) ?>! 👋</h2>

    <!-- Stats -->
    <div class="stats-grid" style="margin-bottom:1.5rem;">
      <div class="stat-card">
        <div class="value"><?= count($myListings) ?></div>
        <div class="label">My Listings</div>
      </div>
      <div class="stat-card" style="border-left:4px solid #e67e22;">
        <div class="value" style="color:#e67e22;"><?= count($pendingOrders) ?></div>
        <div class="label">Pending COD</div>
      </div>
      <div class="stat-card" style="border-left:4px solid #27ae60;">
        <div class="value" style="color:#27ae60;"><?= count($codHistory) ?></div>
        <div class="label">COD History</div>
      </div>
      <div class="stat-card" style="border-left:4px solid #2471a3;">
        <div class="value" style="color:#2471a3;"><?= count($myPurchases) ?></div>
        <div class="label">My Purchases</div>
      </div>
    </div>
    <a href="profile.php" class="btn btn-outline" style="margin-bottom:2rem;">👤 Edit Profile</a>

    <!-- ══════════════════════════════════════
         PENDING COD ORDERS — SELLER ACTIONS
         ══════════════════════════════════════ -->
    <h3 style="margin-bottom:.4rem;">
      📋 Pending COD Orders
      <?php if (count($pendingOrders) > 0): ?>
        <span class="count-bubble"><?= count($pendingOrders) ?></span>
      <?php endif; ?>
    </h3>
    <p style="color:#888;font-size:.86rem;margin-bottom:1.1rem;">
      Buyers below have placed a Cash on Delivery order on your items.
      Their item is <strong>reserved</strong> and unavailable to others until you act.
    </p>

    <?php if (empty($pendingOrders)): ?>
      <div class="flash flash-info" style="margin-bottom:2rem;">No pending COD orders. 🎉</div>
    <?php else: ?>
      <?php foreach ($pendingOrders as $t): ?>
      <div class="cod-card">

        <!-- Thumb -->
        <div>
          <?php if ($t['image_path']): ?>
            <img class="cod-thumb" src="<?= esc($t['image_path']) ?>" alt="">
          <?php else: ?>
            <div class="cod-thumb-ph">📦</div>
          <?php endif; ?>
        </div>

        <!-- Details -->
        <div>
          <div style="font-weight:700;font-size:.97rem;margin-bottom:.15rem;">
            <a href="product.php?id=<?= $t['product_id'] ?>"
               style="color:#1a1a1a;text-decoration:none;">
              <?= esc($t['product_title']) ?>
            </a>
            &nbsp;<span class="badge b-reserved">🔒 Reserved</span>
          </div>

          <!-- Buyer profile -->
          <div class="buyer-row">
            <?php if (!empty($t['buyer_pic'])): ?>
              <img class="buyer-ava" src="<?= esc($t['buyer_pic']) ?>" alt="">
            <?php else: ?>
              <div class="buyer-ava-ph">👤</div>
            <?php endif; ?>
            <div>
              <strong style="font-size:.9rem;">
                <?= esc($t['buyer_first'] . ' ' . $t['buyer_last']) ?>
              </strong>
              <?php if (!empty($t['buyer_city'])): ?>
                <span style="color:#aaa;font-size:.78rem;"> · <?= esc($t['buyer_city']) ?></span>
              <?php endif; ?>
            </div>
          </div>

          <div class="cod-meta">
            <span>📞 <strong><?= esc($t['buyer_mobile']) ?></strong></span>
            <span>✉️ <?= esc($t['buyer_email']) ?></span>
            <?php if (!empty($t['buyer_joined'])): ?>
              <span>📅 Member since <?= date('M Y', strtotime($t['buyer_joined'])) ?></span>
            <?php endif; ?>
          </div>

          <div>
            <span style="font-size:1.05rem;font-weight:700;color:var(--clr-primary);">
              ₹ <?= number_format($t['total_amount'], 2) ?>
            </span>
            <span style="font-size:.78rem;color:#aaa;margin-left:.6rem;">
              Ordered <?= date('d M Y · H:i', strtotime($t['created_at'])) ?>
            </span>
          </div>
        </div>

        <!-- Action buttons -->
        <div class="cod-actions">

          <!-- ✅ APPROVE: cash collected, item handed over → Sold + Completed -->
          <form method="POST"
                onsubmit="return confirm('Confirm delivery? Item will be marked SOLD and transaction COMPLETED.')">
            <input type="hidden" name="tx_id" value="<?= $t['transaction_id'] ?>">
            <button type="submit" name="approve_cod" value="1" class="btn btn-success">
              ✅ Approve &amp; Sold
            </button>
          </form>

          <!-- ✖ CANCEL: buyer didn't show / deal fell through → Active + Failed -->
          <form method="POST"
                onsubmit="return confirm('Cancel this reservation? Item will be listed as Available again.')">
            <input type="hidden" name="tx_id" value="<?= $t['transaction_id'] ?>">
            <button type="submit" name="cancel_cod" value="1" class="btn btn-danger">
              ✖ Cancel &amp; Re-list
            </button>
          </form>

        </div>
      </div>
      <?php endforeach; ?>
    <?php endif; ?>

    <!-- ══════════════════════════════════════
         COD HISTORY
         ══════════════════════════════════════ -->
    <?php if (!empty($codHistory)): ?>
    <h3 style="margin-bottom:1rem;margin-top:2rem;">📜 COD Order History</h3>
    <div class="table-wrap" style="margin-bottom:2.5rem;">
      <table>
        <thead>
          <tr>
            <th>TX #</th>
            <th>Product</th>
            <th>Buyer</th>
            <th>Phone</th>
            <th>Total</th>
            <th>Result</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($codHistory as $t): ?>
          <tr>
            <td style="color:#aaa;">#<?= $t['transaction_id'] ?></td>
            <td>
              <a href="product.php?id=<?= $t['product_id'] ?>">
                <?= esc(mb_strimwidth($t['product_title'], 0, 30, '…')) ?>
              </a>
            </td>
            <td><?= esc($t['buyer_first'] . ' ' . $t['buyer_last']) ?></td>
            <td><?= esc($t['buyer_mobile']) ?></td>
            <td style="font-weight:600;color:var(--clr-primary);">
              ₹ <?= number_format($t['total_amount'], 0) ?>
            </td>
            <td>
              <?php if ($t['payment_status'] === 'Completed'): ?>
                <span class="badge b-complete">✅ Completed</span>
              <?php else: ?>
                <span class="badge b-failed">✖ Cancelled</span>
              <?php endif; ?>
            </td>
            <td style="color:#aaa;"><?= date('d M Y', strtotime($t['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>

    <!-- ══════════════════════════════════════
         MY LISTINGS
         ══════════════════════════════════════ -->
    <h3 style="margin-bottom:1rem;">📦 My Listings</h3>
    <?php if (empty($myListings)): ?>
      <div class="flash flash-info">
        No listings yet. <a href="create_listing.php">Create one now!</a>
      </div>
    <?php else: ?>
    <div class="table-wrap" style="margin-bottom:2.5rem;">
      <table>
        <thead>
          <tr>
            <th>Title</th>
            <th>Price</th>
            <th>Condition</th>
            <th>Status</th>
            <th>Listed</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($myListings as $p): ?>
          <tr>
            <td>
              <a href="product.php?id=<?= $p['product_id'] ?>">
                <?= esc(mb_strimwidth($p['title'], 0, 38, '…')) ?>
              </a>
            </td>
            <td style="font-weight:600;color:var(--clr-primary);">
              ₹ <?= number_format($p['price'], 0) ?>
            </td>
            <td><?= esc($p['condition']) ?></td>
            <td>
              <?php if ($p['status'] === 'Active'): ?>
                <span class="badge b-active">● Active</span>
              <?php elseif ($p['status'] === 'Reserved'): ?>
                <span class="badge b-reserved">🔒 Reserved</span>
              <?php elseif ($p['status'] === 'Sold'): ?>
                <span class="badge b-sold">✅ Sold</span>
              <?php else: ?>
                <span class="badge b-removed"><?= esc($p['status']) ?></span>
              <?php endif; ?>
            </td>
            <td style="color:#aaa;"><?= date('d M Y', strtotime($p['created_at'])) ?></td>
            <td>
              <div style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center;">

                <?php if ($p['status'] === 'Active'): ?>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                    <button type="submit" name="delete_listing" value="1"
                            class="btn btn-danger btn-sm"
                            onclick="return confirm('Remove this listing?')">
                      Remove
                    </button>
                  </form>

                <?php elseif ($p['status'] === 'Reserved'): ?>
                  <span style="font-size:.78rem;color:#856404;">
                    🔒 Approve/cancel COD above
                  </span>

                <?php elseif ($p['status'] === 'Sold'): ?>
                  <!-- Re-list back to Active -->
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                    <button type="submit" name="mark_available" value="1"
                            class="btn btn-info btn-sm"
                            onclick="return confirm('Re-list this item as Available?')">
                      🔄 Re-list
                    </button>
                  </form>
                  <form method="POST" style="display:inline;">
                    <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                    <button type="submit" name="delete_listing" value="1"
                            class="btn btn-danger btn-sm"
                            onclick="return confirm('Remove permanently?')">
                      Remove
                    </button>
                  </form>
                <?php endif; ?>

              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>

    <!-- ══════════════════════════════════════
         MESSAGES
         ══════════════════════════════════════ -->
    <h3 style="margin-bottom:1rem;">💬 Messages (<?= $unreadMsgs ?>)</h3>
    <div id="messages-container"
         style="background:#fff;border-radius:10px;padding:1.5rem;box-shadow:var(--shadow);margin-bottom:2rem;">
      <div id="messages-loading" style="text-align:center;padding:2rem;color:#aaa;">Loading messages...</div>
    </div>
    <script>
    (function(){
      const ME=<?= (int)$_SESSION['user_id'] ?>;
      function esc(s){return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
      function bubble(m){
        const mine=parseInt(m.sender_id)===ME;
        const bg=mine?'var(--clr-primary)':'#f0ece8',clr=mine?'#fff':'#1a1a1a';
        const al=mine?'flex-end':'flex-start',rad=mine?'16px 16px 4px 16px':'16px 16px 16px 4px';
        return `<div style="display:flex;flex-direction:column;align-items:${al};margin-bottom:.6rem;"><div style="max-width:72%;padding:.5rem .9rem;border-radius:${rad};background:${bg};color:${clr};font-size:.87rem;line-height:1.45;">${mine?'':'<strong style="font-size:.76rem;opacity:.75;">'+esc(m.first_name)+'</strong><br>'}${esc(m.content)}</div><div style="font-size:.7rem;color:#bbb;margin-top:.15rem;">${new Date(m.created_at).toLocaleString()}</div></div>`;
      }
      async function loadConv(pid,box){
        box.innerHTML='<div style="color:#aaa;text-align:center;padding:1rem;">Loading…</div>';
        try{const r=await fetch('api/get_conversation.php?product_id='+pid);const msgs=await r.json();
        if(!Array.isArray(msgs)||!msgs.length){box.innerHTML='<div style="color:#aaa;text-align:center;padding:1rem;">No messages yet.</div>';}
        else{box.innerHTML=msgs.map(bubble).join('');box.scrollTop=box.scrollHeight;}}
        catch(e){box.innerHTML='<div style="color:#e74c3c;padding:1rem;">Error: '+esc(e.message)+'</div>';}
      }
      async function sendReply(form,box,pid){
        const inp=form.querySelector('[name="content"]'),btn=form.querySelector('button'),txt=inp.value.trim();
        if(!txt){inp.focus();return;}btn.disabled=true;btn.textContent='…';
        try{const r=await fetch('api/send_message.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'receiver_id='+form.querySelector('[name="receiver_id"]').value+'&product_id='+pid+'&content='+encodeURIComponent(txt)});
        const d=await r.json();if(d.ok){inp.value='';await loadConv(pid,box);}else alert(d.msg||'Could not send.');}
        catch{alert('Network error.');}finally{btn.disabled=false;btn.textContent='Send';}
      }
      function threadHTML(t){
        const prev=t.last_content?(t.last_content.length>80?t.last_content.slice(0,80)+'…':t.last_content):'(no messages yet)';
        const unread=parseInt(t.unread)?'<span style="background:#e74c3c;color:#fff;padding:1px 8px;border-radius:12px;font-size:.72rem;margin-left:.4rem;">NEW</span>':'';
        return `<div class="message-thread" data-pid="${esc(String(t.product_id))}" data-oid="${esc(String(t.other_user_id))}" style="margin-bottom:.75rem;"><div class="thread-hdr" style="border:1px solid #e2d9cf;border-radius:8px;padding:.9rem 1rem;background:#faf9f6;cursor:pointer;"><div style="display:flex;justify-content:space-between;align-items:flex-start;gap:.5rem;"><div style="flex:1;min-width:0;"><strong style="color:#C85A0A;">${esc(t.product_title)}</strong><span style="font-size:.82rem;color:#666;"> with ${esc(t.other_name)}</span>${unread}<div style="font-size:.82rem;color:#555;margin-top:.25rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(prev)}</div></div><div style="text-align:right;flex-shrink:0;"><div style="font-size:.74rem;color:#aaa;">${new Date(t.last_date).toLocaleString()}</div><div class="toggle-arr" style="color:#C85A0A;font-size:.8rem;margin-top:.2rem;">▼ Open</div></div></div></div><div class="chat-panel" style="display:none;border:1px solid #e2d9cf;border-top:none;border-radius:0 0 8px 8px;overflow:hidden;"><div class="msg-area" style="height:260px;overflow-y:auto;padding:1rem;background:#fff;display:flex;flex-direction:column;"></div><form class="reply-form" style="display:flex;gap:.5rem;padding:.65rem 1rem;border-top:1px solid #e2d9cf;background:#faf9f6;"><input type="hidden" name="product_id" value="${esc(String(t.product_id))}"><input type="hidden" name="receiver_id" value="${esc(String(t.other_user_id))}"><input type="text" name="content" placeholder="Type your reply…" maxlength="2000" autocomplete="off" style="flex:1;padding:.45rem .75rem;border:1px solid #ddd;border-radius:6px;font-size:.87rem;outline:none;"><button type="submit" style="padding:.45rem 1rem;background:#C85A0A;color:#fff;border:none;border-radius:6px;cursor:pointer;font-size:.87rem;font-weight:600;">Send</button></form></div></div>`;
      }
      fetch('api/get_user_messages.php?'+Date.now())
        .then(r=>{if(!r.ok)throw new Error();return r.json();})
        .then(threads=>{
          const box=document.getElementById('messages-container');
          if(!Array.isArray(threads)||!threads.length){box.innerHTML='<div class="flash flash-info" style="margin:0;">No conversations yet. Start one from a product page.</div>';return;}
          box.innerHTML=threads.map(threadHTML).join('');
          box.querySelectorAll('.message-thread').forEach(el=>{
            const pid=el.dataset.pid,hdr=el.querySelector('.thread-hdr'),pan=el.querySelector('.chat-panel'),area=el.querySelector('.msg-area'),frm=el.querySelector('.reply-form'),arr=el.querySelector('.toggle-arr');let loaded=false;
            hdr.addEventListener('click',async()=>{const open=pan.style.display==='block';pan.style.display=open?'none':'block';arr.textContent=open?'▼ Open':'▲ Close';if(!open&&!loaded){loaded=true;await loadConv(pid,area);}});
            frm.addEventListener('submit',async e=>{e.preventDefault();e.stopPropagation();await sendReply(frm,area,pid);});
          });
        })
        .catch(()=>{const l=document.getElementById('messages-loading');if(l)l.textContent='Could not load messages.';});
    })();
    </script>

    <!-- ══════════════════════════════════════
         NOTIFICATIONS
         ══════════════════════════════════════ -->
    <?php if ($notifs): ?>
    <div style="background:#fff;border-radius:10px;padding:1.5rem;box-shadow:var(--shadow);margin-bottom:2rem;">
      <h3 style="margin-bottom:1rem;">🔔 Recent Notifications</h3>
      <?php foreach ($notifs as $n): ?>
        <div style="padding:.5rem 0;border-bottom:1px solid #f0ebe4;font-size:.88rem;color:#555;">
          <?= esc($n['message']) ?>
          <span style="float:right;color:#aaa;font-size:.78rem;">
            <?= date('d M H:i', strtotime($n['created_at'])) ?>
          </span>
        </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- ══════════════════════════════════════
         MY PURCHASES
         ══════════════════════════════════════ -->
    <h3 style="margin-bottom:1rem;">🛒 My Purchases</h3>
    <?php if (empty($myPurchases)): ?>
      <div class="flash flash-info">No purchases yet. <a href="index.php">Start shopping!</a></div>
    <?php else: ?>
    <div class="table-wrap" style="margin-bottom:2.5rem;">
      <table>
        <thead>
          <tr><th>Product</th><th>Item Price</th><th>Service Fee</th><th>Total</th><th>Method</th><th>Status</th><th>Date</th></tr>
        </thead>
        <tbody>
          <?php foreach ($myPurchases as $t): ?>
          <tr>
            <td><a href="product.php?id=<?= $t['product_id'] ?>"><?= esc(mb_strimwidth($t['title'], 0, 32, '…')) ?></a></td>
            <td>₹ <?= number_format($t['item_price'], 0) ?></td>
            <td style="color:#aaa;">₹ <?= number_format($t['service_fee'], 0) ?></td>
            <td style="font-weight:600;color:var(--clr-primary);">₹ <?= number_format($t['total_amount'], 0) ?></td>
            <td><span class="tag"><?= strtoupper(esc($t['payment_method'])) ?></span></td>
            <td>
              <?php $bc=['Pending'=>'b-pending','Completed'=>'b-complete','Failed'=>'b-failed'][$t['payment_status']]??''; ?>
              <span class="badge <?= $bc ?>"><?= esc($t['payment_status']) ?></span>
            </td>
            <td style="color:#aaa;"><?= date('d M Y', strtotime($t['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>

    <!-- Danger zone -->
    <div style="padding:1.5rem;background:#fff;border-radius:10px;box-shadow:var(--shadow);border-left:4px solid var(--clr-danger);">
      <h4 style="color:var(--clr-danger);margin-bottom:.4rem;">⚠️ Danger Zone</h4>
      <p style="font-size:.87rem;color:#888;margin-bottom:1rem;">Deactivating your account logs you out and prevents future logins.</p>
      <form method="POST">
        <button type="submit" name="deactivate" value="1" class="btn btn-danger btn-sm"
                onclick="return confirm('Deactivate your account? Are you sure?')">
          Deactivate Account
        </button>
      </form>
    </div>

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
