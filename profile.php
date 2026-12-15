<?php
// ============================================
// Re-Mart: Profile View/Edit
// File: profile.php
// ============================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$userId = $_SESSION['user_id'];
$db = getDB();

$user = $db->prepare('SELECT * FROM users WHERE user_id = ?');
$user->execute([$userId]);
$user = $user->fetch();

$errors = [];
$flash = $_SESSION['flash_msg'] ?? '';
$flashType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $res = updateProfile($userId, $_POST, $_FILES['profile_pic'] ?? null);
    if ($res['ok']) {
        redirect('profile.php', 'Profile updated successfully!', 'success');
    } else {
        $errors[] = $res['msg'];
    }
    // Refresh user data
    $user = $db->prepare('SELECT * FROM users WHERE user_id = ?');
    $user->execute([$userId]);
    $user = $user->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile — Re-Mart</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
  <div class="container">
    <a href="index.php" class="navbar-brand"><img src="images/logo.jpg" alt="Logo" style="height: 32px; vertical-align: middle; margin-right: 8px;">Re<span>-Mart</span></a>
    <ul class="navbar-links">
      <li><a href="dashboard.php">← Dashboard</a></li>
      <li><a href="index.php">Home</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </div>
</nav>

<main class="page-wrap">
  <div class="container">
    <div style="max-width: 700px; margin: 0 auto;">

      <?php if ($flash): ?>
        <div class="flash flash-<?= esc($flashType) ?>"><?= esc($flash) ?></div>
      <?php endif; ?>

      <?php foreach ($errors as $e): ?>
        <div class="flash flash-error"><?= esc($e) ?></div>
      <?php endforeach; ?>

      <div style="background: #fff; border-radius: var(--radius); box-shadow: var(--shadow); padding: 2.5rem; margin-bottom: 2rem;">
        <h2 style="margin-bottom: 2rem; text-align: center;">👤 My Profile</h2>
        
        <div style="display: flex; gap: 2rem; align-items: center; margin-bottom: 2rem;">
          <div style="flex-shrink: 0;">
            <?php if ($user['profile_pic']): ?>
              <img src="<?= esc($user['profile_pic']) ?>" alt="Profile" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid var(--clr-light);">
            <?php else: ?>
              <div style="width: 120px; height: 120px; border-radius: 50%; background: var(--clr-border); display: flex; align-items: center; justify-content: center; font-size: 3rem; color: var(--clr-mid);">👤</div>
            <?php endif; ?>
          </div>
          <div style="flex: 1;">
            <h3 style="margin-bottom: .25rem;"><?= esc($user['first_name'] . ' ' . $user['last_name']) ?></h3>
            <p style="color: var(--clr-primary); font-weight: 600; margin-bottom: .5rem;"><?= esc($user['role']) ?></p>
            <p style="color: #888; font-size: .95rem;"><?= esc($user['email']) ?></p>
            <p style="color: #888; font-size: .95rem;"><?= esc($user['mobile']) ?></p>
          </div>
        </div>

        <form method="POST" enctype="multipart/form-data" id="profile-form">
          <div class="form-row">
            <div class="form-group">
              <label>Mobile</label>
              <input class="form-control" type="tel" name="mobile" value="<?= esc($user['mobile']) ?>" required>
            </div>
            <div class="form-group">
              <label>City</label>
              <input class="form-control" type="text" name="city" value="<?= esc($user['city'] ?? '') ?>">
            </div>
          </div>
          <div class="form-group">
            <label>Address</label>
            <textarea class="form-control" name="address" rows="3"><?= esc($user['address'] ?? '') ?></textarea>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Postal Code</label>
              <input class="form-control" type="text" name="postal_code" value="<?= esc($user['postal_code'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label>Profile Picture</label>
              <input class="form-control" type="file" name="profile_pic" accept="image/jpeg,image/jpg">
              <?php if ($user['profile_pic']): ?>
                <small style="color: #888;">Current photo will be replaced.</small>
              <?php endif; ?>
            </div>
          </div>
          <button type="submit" name="update_profile" value="1" class="btn btn-primary">💾 Update Profile</button>
        </form>
      </div>

    </div>
  </div>
</main>

<script src="assets/js/main.js"></script>
</body>
</html>

