<?php
// ============================================
// Re-Mart: User Registration Page
// File: register.php
// ============================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) redirect('index.php');

$errors = [];
$old    = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old    = $_POST;
    $result = registerUser($_POST);
    if ($result['ok']) {
        redirect('login.php', 'Registration successful! Please log in.', 'success');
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
  <title>Register — Re-Mart</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
  <div class="container">
<a href="index.php" class="navbar-brand"><img src="images/logo.jpg" alt="Logo" style="height: 32px; vertical-align: middle; margin-right: 8px;">Re<span>-Mart</span></a>
    <ul class="navbar-links">
      <li><a href="index.php">Home</a></li>
      <li><a href="login.php">Login</a></li>
    </ul>
  </div>
</nav>

<main class="page-wrap">
  <div class="container">
    <div class="form-wrap">
      <h2>Create an Account</h2>

      <?php foreach ($errors as $e): ?>
        <div class="flash flash-error"><?= esc($e) ?></div>
      <?php endforeach; ?>

      <form method="POST" action="register.php" id="form-register" novalidate>
        <div class="form-row">
          <div class="form-group">
            <label for="first_name">First Name *</label>
            <input id="first_name" class="form-control" type="text" name="first_name"
                   value="<?= esc($old['first_name'] ?? '') ?>" required maxlength="50">
          </div>
          <div class="form-group">
            <label for="last_name">Last Name *</label>
            <input id="last_name" class="form-control" type="text" name="last_name"
                   value="<?= esc($old['last_name'] ?? '') ?>" required maxlength="50">
          </div>
        </div>

        <div class="form-group">
          <label for="email">Email Address *</label>
          <input id="email" class="form-control" type="email" name="email"
                 value="<?= esc($old['email'] ?? '') ?>" required maxlength="100">
        </div>

        <div class="form-group">
          <label for="mobile">Mobile Number *</label>
          <input id="mobile" class="form-control" type="tel" name="mobile"
                 value="<?= esc($old['mobile'] ?? '') ?>" required maxlength="20"
                 placeholder="+91 XXXX XXXXXX">
        </div>

        <div class="form-group">
          <label for="password">Password *</label>
          <input id="password" class="form-control" type="password" name="password" required>
          <small style="color:#888;font-size:.8rem;">Min 8 chars, 1 uppercase, 1 number</small>
        </div>

        <div class="form-group">
          <label for="confirm_password">Confirm Password *</label>
          <input id="confirm_password" class="form-control" type="password" name="confirm_password" required>
        </div>

        <div class="form-group">
          <label for="role">Account Type *</label>
          <select id="role" class="form-control" name="role" required>
            <option value="">Select role</option>
            <option value="buyer" <?= esc($old['role'] ?? '') === 'buyer' ? 'selected' : '' ?>>Buyer</option>
            <option value="seller" <?= esc($old['role'] ?? '') === 'seller' ? 'selected' : '' ?>>Seller</option>
          </select>
        </div>

        <button type="submit" class="btn btn-primary btn-block mt-2">Create Account</button>

        <p class="text-center mt-2" style="font-size:.9rem;">
          Already have an account? <a href="login.php">Log in</a>
        </p>
      </form>
    </div>
  </div>
</main>

<script src="assets/js/main.js"></script>
</body>
</html>
