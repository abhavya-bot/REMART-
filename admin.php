<?php
// ============================================
// Re-Mart: Admin Panel
// File: admin.php
// ============================================
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
requireAdmin();

$db = getDB();

// Handle admin actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!empty($_POST['suspend_user'])) {
        setUserActive((int)$_POST['user_id'], false);
        redirect('admin.php', 'User suspended.', 'success');
    }
    if (!empty($_POST['activate_user'])) {
        setUserActive((int)$_POST['user_id'], true);
        redirect('admin.php', 'User activated.', 'success');
    }
    if (!empty($_POST['remove_listing'])) {
        removeListing((int)$_POST['product_id']);
        redirect('admin.php', 'Listing removed.', 'success');
    }
}

$users = getAllUsers();

$products = $db->query(
    'SELECT p.*, c.name AS category_name, u.first_name, u.last_name
     FROM products p
     JOIN categories c ON c.category_id = p.category_id
     JOIN users u ON u.user_id = p.seller_id
     ORDER BY p.created_at DESC LIMIT 100'
)->fetchAll();

$txns = $db->query(
    'SELECT t.*, p.title, u.first_name, u.last_name
     FROM transactions t
     JOIN products p ON p.product_id = t.product_id
     JOIN users u ON u.user_id = t.buyer_id
     ORDER BY t.created_at DESC LIMIT 50'
)->fetchAll();

$totalRevenue = $db->query(
    'SELECT COALESCE(SUM(total_amount), 0) FROM transactions WHERE payment_status="Completed"'
)->fetchColumn();

$totalPending = $db->query(
    'SELECT COUNT(*) FROM transactions WHERE payment_status="Pending"'
)->fetchColumn();

$flash     = $_SESSION['flash_msg']  ?? '';
$flashType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Panel — Re-Mart</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    /* ── Admin Layout ── */
    .admin-layout {
      display: grid;
      grid-template-columns: 230px 1fr;
      min-height: 100vh;
    }
    .admin-sidebar {
      background: #1C1C1C;
      padding: 0;
      position: sticky;
      top: 0;
      height: 100vh;
      overflow-y: auto;
      display: flex;
      flex-direction: column;
    }
    .sidebar-brand {
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 1.4rem 1.5rem;
      border-bottom: 1px solid rgba(255,255,255,.08);
      text-decoration: none;
    }
    .sidebar-brand img {
      height: 30px;
      width: auto;
      border-radius: 4px;
      object-fit: cover;
    }
    .sidebar-brand span {
      font-family: 'Playfair Display', serif;
      font-size: 1.3rem;
      color: #fff;
      letter-spacing: -.3px;
    }
    .sidebar-brand span em {
      color: #F7C94B;
      font-style: normal;
    }
    .sidebar-nav {
      flex: 1;
      padding: 1rem 0;
    }
    .sidebar-nav a {
      display: flex;
      align-items: center;
      gap: .7rem;
      padding: .75rem 1.5rem;
      color: #aaa;
      font-size: .9rem;
      font-weight: 500;
      text-decoration: none;
      transition: background .2s, color .2s;
      border-left: 3px solid transparent;
    }
    .sidebar-nav a:hover {
      background: rgba(255,255,255,.07);
      color: #fff;
    }
    .sidebar-nav a.active {
      background: rgba(200,90,10,.15);
      color: #F7C94B;
      border-left-color: #C85A0A;
    }
    .sidebar-nav .nav-divider {
      border: none;
      border-top: 1px solid rgba(255,255,255,.07);
      margin: .75rem 1.5rem;
    }
    .sidebar-footer {
      padding: 1rem 1.5rem;
      border-top: 1px solid rgba(255,255,255,.08);
    }
    .sidebar-footer a {
      display: flex;
      align-items: center;
      gap: .6rem;
      color: #888;
      font-size: .88rem;
      text-decoration: none;
      padding: .4rem 0;
      transition: color .2s;
    }
    .sidebar-footer a:hover { color: #fff; }

    /* ── Admin Content ── */
    .admin-content {
      padding: 2rem 2.5rem;
      background: #F5F0EA;
      min-height: 100vh;
    }
    .admin-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 2rem;
    }
    .admin-header h2 { margin: 0; }
    .admin-user-badge {
      display: flex;
      align-items: center;
      gap: .5rem;
      background: #fff;
      border-radius: 99px;
      padding: .4rem 1rem .4rem .5rem;
      font-size: .85rem;
      box-shadow: 0 2px 8px rgba(0,0,0,.06);
    }
    .admin-avatar {
      width: 28px; height: 28px;
      border-radius: 50%;
      background: #C85A0A;
      color: #fff;
      display: flex; align-items: center; justify-content: center;
      font-size: .75rem; font-weight: 700;
    }

    /* ── Stats Grid ── */
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
      gap: 1.25rem;
      margin-bottom: 2.5rem;
    }
    .stat-card {
      background: #fff;
      border-radius: 12px;
      padding: 1.4rem 1.25rem;
      box-shadow: 0 2px 12px rgba(0,0,0,.06);
      border-left: 4px solid var(--clr-primary);
      transition: transform .2s, box-shadow .2s;
    }
    .stat-card:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,0,0,.1); }
    .stat-card .value {
      font-size: 1.9rem;
      font-weight: 700;
      color: var(--clr-primary);
      font-family: 'Playfair Display', serif;
      line-height: 1;
      margin-bottom: .3rem;
    }
    .stat-card .label {
      font-size: .8rem;
      color: #888;
      font-weight: 500;
      text-transform: uppercase;
      letter-spacing: .04em;
    }
    .stat-card.green  { border-left-color: #27ae60; }
    .stat-card.green .value { color: #27ae60; }
    .stat-card.blue   { border-left-color: #2471a3; }
    .stat-card.blue .value { color: #2471a3; }
    .stat-card.amber  { border-left-color: #e67e22; }
    .stat-card.amber .value { color: #e67e22; }

    /* ── Section Headers ── */
    .section-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      margin-bottom: 1rem;
      margin-top: 2rem;
    }
    .section-header h3 { margin: 0; font-size: 1.1rem; }
    .section-count {
      background: #e2d9cf;
      color: #6b4e35;
      font-size: .75rem;
      font-weight: 700;
      padding: .2rem .65rem;
      border-radius: 99px;
    }

    /* ── Tables ── */
    .table-wrap {
      background: #fff;
      border-radius: 12px;
      box-shadow: 0 2px 12px rgba(0,0,0,.06);
      overflow: hidden;
      margin-bottom: 2rem;
    }
    table { width: 100%; border-collapse: collapse; font-size: .88rem; }
    thead th {
      background: #1C1C1C;
      color: #ddd;
      padding: .75rem 1rem;
      text-align: left;
      font-weight: 600;
      font-size: .8rem;
      text-transform: uppercase;
      letter-spacing: .05em;
    }
    tbody tr { border-bottom: 1px solid #f5f0ea; transition: background .15s; }
    tbody tr:last-child { border-bottom: none; }
    tbody tr:hover { background: #faf5ef; }
    tbody td { padding: .75rem 1rem; color: #444; vertical-align: middle; }
    tbody td a { color: #C85A0A; font-weight: 500; }
    tbody td a:hover { text-decoration: underline; }

    /* ── Badges ── */
    .badge {
      display: inline-block;
      padding: .2rem .65rem;
      border-radius: 99px;
      font-size: .75rem;
      font-weight: 600;
    }
    .badge-active   { background: #d5f5e3; color: #1e8449; }
    .badge-suspended{ background: #fde8e8; color: #c0392b; }
    .badge-pending  { background: #fff3cd; color: #856404; }
    .badge-complete { background: #d5f5e3; color: #1e8449; }
    .badge-failed   { background: #fde8e8; color: #c0392b; }
    .badge-reserved { background: #fff3cd; color: #856404; }
    .badge-sold     { background: #d6eaf8; color: #1a5276; }
    .badge-removed  { background: #f0ece8; color: #888; }
    .tag {
      display: inline-block;
      background: #f0ebe4;
      padding: .2rem .6rem;
      border-radius: 4px;
      font-size: .78rem;
      color: #C85A0A;
      font-weight: 600;
    }

    /* ── Buttons ── */
    .btn { display: inline-flex; align-items: center; gap: .3rem; padding: .4rem .85rem; border-radius: 6px; font-family: inherit; font-size: .82rem; font-weight: 600; cursor: pointer; border: 1.5px solid transparent; transition: all .2s; text-decoration: none; }
    .btn-danger  { background: #e74c3c; color: #fff; border-color: #e74c3c; }
    .btn-danger:hover  { background: #c0392b; }
    .btn-outline { background: transparent; color: #C85A0A; border-color: #C85A0A; }
    .btn-outline:hover { background: #C85A0A; color: #fff; }
    .btn-success { background: #27ae60; color: #fff; border-color: #27ae60; }
    .btn-success:hover { background: #219150; }

    /* ── Flash messages ── */
    .flash { padding: .85rem 1.2rem; border-radius: 10px; margin-bottom: 1.5rem; font-weight: 500; display: flex; align-items: center; gap: .6rem; }
    .flash-success { background: #d5f5e3; color: #1e8449; border-left: 4px solid #27ae60; }
    .flash-error   { background: #fde8e8; color: #c0392b; border-left: 4px solid #e74c3c; }

    /* ── Empty state ── */
    .empty-state { text-align: center; padding: 3rem 1rem; color: #aaa; font-size: .9rem; }
    .empty-state div { font-size: 2.5rem; margin-bottom: .75rem; }

    /* ── Responsive ── */
    @media (max-width: 900px) {
      .admin-layout { grid-template-columns: 1fr; }
      .admin-sidebar { height: auto; position: relative; flex-direction: row; flex-wrap: wrap; }
      .admin-content { padding: 1.25rem; }
    }
  </style>
</head>
<body>

<div class="admin-layout">

  <!-- ── SIDEBAR ── -->
  <aside class="admin-sidebar">
    <a href="index.php" class="sidebar-brand">
      <img src="images/logo.jpg" alt="Re-Mart Logo">
      <span>Re<em>-Mart</em></span>
    </a>

    <nav class="sidebar-nav">
      <a href="#dashboard" class="active">📊 Dashboard</a>
      <a href="#users">👥 Users</a>
      <a href="#products">📦 Listings</a>
      <a href="#txns">💳 Transactions</a>
      <hr class="nav-divider">
      <a href="index.php">🌐 View Site</a>
    </nav>

    <div class="sidebar-footer">
      <a href="logout.php">🚪 Logout</a>
    </div>
  </aside>

  <!-- ── MAIN CONTENT ── -->
  <div class="admin-content">

    <!-- Header -->
    <div class="admin-header" id="dashboard">
      <div>
        <h2 style="margin-bottom:.2rem;">Admin Dashboard</h2>
        <p style="color:#888;font-size:.88rem;margin:0;">Re-Mart control panel</p>
      </div>
      <div class="admin-user-badge">
        <div class="admin-avatar">A</div>
        <span><?= esc($_SESSION['first_name'] ?? 'Admin') ?></span>
      </div>
    </div>

    <?php if ($flash): ?>
      <div class="flash flash-<?= esc($flashType) ?>"><?= esc($flash) ?></div>
    <?php endif; ?>

    <!-- ── STATS ── -->
    <div class="stats-grid">
      <div class="stat-card">
        <div class="value"><?= count($users) ?></div>
        <div class="label">Total Users</div>
      </div>
      <div class="stat-card blue">
        <div class="value"><?= count($products) ?></div>
        <div class="label">Total Listings</div>
      </div>
      <div class="stat-card amber">
        <div class="value"><?= (int)$totalPending ?></div>
        <div class="label">Pending COD</div>
      </div>
      <div class="stat-card">
        <div class="value"><?= count($txns) ?></div>
        <div class="label">Transactions</div>
      </div>
      <div class="stat-card green">
        <div class="value" style="font-size:1.4rem;">₹ <?= number_format((float)$totalRevenue, 0) ?></div>
        <div class="label">Total Revenue</div>
      </div>
    </div>

    <!-- ── USERS TABLE ── -->
    <div class="section-header" id="users">
      <h3>👥 User Management</h3>
      <span class="section-count"><?= count($users) ?> users</span>
    </div>

    <div class="table-wrap">
      <?php if (empty($users)): ?>
        <div class="empty-state"><div>👥</div>No users found.</div>
      <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Email</th>
            <th>Mobile</th>
            <th>Role</th>
            <th>Status</th>
            <th>Joined</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
          <tr>
            <td style="color:#aaa;">#<?= $u['user_id'] ?></td>
            <td style="font-weight:600;"><?= esc($u['first_name'] . ' ' . $u['last_name']) ?></td>
            <td><?= esc($u['email']) ?></td>
            <td><?= esc($u['mobile'] ?? '—') ?></td>
            <td><span class="tag"><?= esc($u['role']) ?></span></td>
            <td>
              <?php if ($u['is_active']): ?>
                <span class="badge badge-active">Active</span>
              <?php else: ?>
                <span class="badge badge-suspended">Suspended</span>
              <?php endif; ?>
            </td>
            <td style="color:#aaa;"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
            <td>
              <?php if ($u['role'] !== 'admin'): ?>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                  <?php if ($u['is_active']): ?>
                    <button type="submit" name="suspend_user" value="1"
                            class="btn btn-danger"
                            onclick="return confirm('Suspend this user?')">
                      Suspend
                    </button>
                  <?php else: ?>
                    <button type="submit" name="activate_user" value="1"
                            class="btn btn-success">
                      Activate
                    </button>
                  <?php endif; ?>
                </form>
              <?php else: ?>
                <span style="color:#ccc;font-size:.8rem;">Protected</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

    <!-- ── LISTINGS TABLE ── -->
    <div class="section-header" id="products">
      <h3>📦 Listings Management</h3>
      <span class="section-count"><?= count($products) ?> listings</span>
    </div>

    <div class="table-wrap">
      <?php if (empty($products)): ?>
        <div class="empty-state"><div>📦</div>No listings found.</div>
      <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Title</th>
            <th>Seller</th>
            <th>Category</th>
            <th>Price</th>
            <th>Condition</th>
            <th>Status</th>
            <th>Listed</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($products as $p): ?>
          <tr>
            <td style="color:#aaa;">#<?= $p['product_id'] ?></td>
            <td>
              <a href="product.php?id=<?= $p['product_id'] ?>">
                <?= esc(mb_strimwidth($p['title'], 0, 35, '…')) ?>
              </a>
            </td>
            <td><?= esc($p['first_name'] . ' ' . $p['last_name']) ?></td>
            <td><?= esc($p['category_name']) ?></td>
            <td style="font-weight:600;color:#C85A0A;">₹ <?= number_format($p['price'], 0) ?></td>
            <td><?= esc($p['condition']) ?></td>
            <td>
              <?php
                $badgeMap = [
                  'Active'   => 'badge-active',
                  'Reserved' => 'badge-reserved',
                  'Sold'     => 'badge-sold',
                  'Removed'  => 'badge-removed',
                ];
                $bc = $badgeMap[$p['status']] ?? '';
              ?>
              <span class="badge <?= $bc ?>"><?= esc($p['status']) ?></span>
            </td>
            <td style="color:#aaa;"><?= date('d M Y', strtotime($p['created_at'])) ?></td>
            <td>
              <?php if ($p['status'] === 'Active'): ?>
                <form method="POST" style="display:inline;">
                  <input type="hidden" name="product_id" value="<?= $p['product_id'] ?>">
                  <button type="submit" name="remove_listing" value="1"
                          class="btn btn-danger"
                          onclick="return confirm('Remove this listing permanently?')">
                    Remove
                  </button>
                </form>
              <?php elseif ($p['status'] === 'Reserved'): ?>
                <span style="color:#aaa;font-size:.8rem;">🔒 Reserved</span>
              <?php else: ?>
                <span style="color:#ccc;font-size:.8rem;">—</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

    <!-- ── TRANSACTIONS TABLE ── -->
    <div class="section-header" id="txns">
      <h3>💳 Recent Transactions</h3>
      <span class="section-count"><?= count($txns) ?> records</span>
    </div>

    <div class="table-wrap">
      <?php if (empty($txns)): ?>
        <div class="empty-state"><div>💳</div>No transactions yet.</div>
      <?php else: ?>
      <table>
        <thead>
          <tr>
            <th>TX ID</th>
            <th>Buyer</th>
            <th>Product</th>
            <th>Item Price</th>
            <th>Service Fee</th>
            <th>Total</th>
            <th>Method</th>
            <th>Status</th>
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($txns as $t): ?>
          <tr>
            <td style="color:#aaa;">#<?= $t['transaction_id'] ?></td>
            <td><?= esc($t['first_name'] . ' ' . $t['last_name']) ?></td>
            <td>
              <a href="product.php?id=<?= $t['product_id'] ?>">
                <?= esc(mb_strimwidth($t['title'], 0, 30, '…')) ?>
              </a>
            </td>
            <td>₹ <?= number_format($t['item_price'], 0) ?></td>
            <td style="color:#aaa;">₹ <?= number_format($t['service_fee'], 0) ?></td>
            <td style="font-weight:600;color:#C85A0A;">₹ <?= number_format($t['total_amount'], 0) ?></td>
            <td><span class="tag"><?= strtoupper(esc($t['payment_method'])) ?></span></td>
            <td>
              <?php
                $stMap = [
                  'Pending'   => 'badge-pending',
                  'Completed' => 'badge-complete',
                  'Failed'    => 'badge-failed',
                  'Refunded'  => 'badge-sold',
                ];
                $sc = $stMap[$t['payment_status']] ?? '';
              ?>
              <span class="badge <?= $sc ?>"><?= esc($t['payment_status']) ?></span>
            </td>
            <td style="color:#aaa;"><?= date('d M Y', strtotime($t['created_at'])) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>

    <div style="text-align:center;color:#bbb;font-size:.82rem;margin-top:2rem;">
      &copy; <?= date('Y') ?> Re-Mart Admin Panel &mdash; Logged in as <?= esc($_SESSION['first_name'] ?? 'Admin') ?>
    </div>

  </div><!-- /admin-content -->
</div><!-- /admin-layout -->

<script src="assets/js/main.js"></script>
</body>
</html>