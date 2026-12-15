<?php
// ============================================
// Re-Mart: Create / Edit Listing
// File: create_listing.php
// ============================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$categories = getCategories();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = createListing($_SESSION['user_id'], $_POST, $_FILES['image'] ?? null);
    if ($result['ok']) {
        redirect('dashboard.php', 'Listing created successfully!', 'success');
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
  <title>Create Listing — Re-Mart</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
  <div class="container">
<a href="index.php" class="navbar-brand"><img src="images/logo.jpg" alt="Logo" style="height: 32px; vertical-align: middle; margin-right: 8px;">Re<span>-Mart</span></a>
    <ul class="navbar-links">
      <li><a href="index.php">Home</a></li>
      <li><a href="dashboard.php">Dashboard</a></li>
      <li><a href="logout.php">Logout</a></li>
    </ul>
  </div>
</nav>

<main class="page-wrap">
  <div class="container">
    <div class="form-wrap" style="max-width:640px;">
      <h2>📦 Create New Listing</h2>

      <?php foreach ($errors as $e): ?>
        <div class="flash flash-error"><?= esc($e) ?></div>
      <?php endforeach; ?>

      <form method="POST" action="create_listing.php" enctype="multipart/form-data" id="form-listing" novalidate>

        <div class="form-group">
          <label for="title">Product Title *</label>
          <input id="title" class="form-control" type="text" name="title"
                 required maxlength="200" placeholder="e.g. Samsung Galaxy S21 256GB"
                 value="<?= esc($_POST['title'] ?? '') ?>">
        </div>

        <div class="form-group">
          <label for="description">Description *</label>
          <textarea id="description" class="form-control" name="description" required maxlength="2000"
                    placeholder="Describe the item's condition, features, reason for selling…"><?= esc($_POST['description'] ?? '') ?></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="category_id">Category *</label>
            <select id="category_id" class="form-control" name="category_id" required>
              <option value="">Select category</option>
              <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['category_id'] ?>"
                  <?= (($_POST['category_id'] ?? '') == $cat['category_id']) ? 'selected' : '' ?>>
                  <?= esc($cat['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="condition">Condition *</label>
            <select id="condition" class="form-control" name="condition" required>
              <option value="">Select condition</option>
              <?php foreach (['New','Like New','Used','Refurbished'] as $c): ?>
                <option value="<?= $c ?>" <?= (($_POST['condition'] ?? '') === $c) ? 'selected' : '' ?>>
                  <?= $c ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label for="price">Price (₹) *</label>
            <input id="price" class="form-control" type="number" name="price"
                   min="1" step="0.01" required placeholder="e.g. 15000"
                   value="<?= esc($_POST['price'] ?? '') ?>">
          </div>

          <div class="form-group">
            <label for="city">City *</label>
            <input id="city" class="form-control" type="text" name="city"
                   required maxlength="100" placeholder="e.g. Lahore"
                   value="<?= esc($_POST['city'] ?? '') ?>">
          </div>
        </div>

        <div class="form-group">
          <label for="image">Product Image (JPG only) *</label>
          <input id="image" class="form-control" type="file"
                 name="image" accept="image/jpeg,image/jpg">
        </div>

        <button type="submit" class="btn btn-primary btn-block mt-2">
          🚀 Publish Listing
        </button>
      </form>
    </div>
  </div>
</main>

<script src="assets/js/main.js"></script>
</body>
</html>
