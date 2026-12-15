<?php
// ============================================
// Re-Mart: Login Page
// File: login.php
// ============================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

if (isLoggedIn()) redirect('index.php');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = loginUser($_POST['email'] ?? '', $_POST['password'] ?? '');
    if ($result['ok']) {
        redirect($result['role'] === 'admin' ? 'admin.php' : 'index.php', 'Welcome back!', 'success');
    } else {
        $errors[] = $result['msg'];
    }
}

$flash     = $_SESSION['flash_msg']  ?? '';
$flashType = $_SESSION['flash_type'] ?? 'success';
unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login — Re-Mart</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
  <div class="container">
<a href="index.php" class="navbar-brand"><img src="images/logo.jpg" alt="Logo" style="height: 32px; vertical-align: middle; margin-right: 8px;">Re<span>-Mart</span></a>
    <ul class="navbar-links">
      <li><a href="index.php">Home</a></li>
      <li><a href="register.php">Register</a></li>
    </ul>
  </div>
</nav>

<main class="page-wrap">
  <div class="container">
    <div class="form-wrap">
      <h2>Log In to Re-Mart</h2>

      <?php if ($flash): ?>
        <div class="flash flash-<?= esc($flashType) ?>"><?= esc($flash) ?></div>
      <?php endif; ?>
      <?php foreach ($errors as $e): ?>
        <div class="flash flash-error"><?= esc($e) ?></div>
      <?php endforeach; ?>

      <form method="POST" action="login.php">
        <div class="form-group">
          <label for="email">Email Address</label>
          <input id="email" class="form-control" type="email" name="email" required
                 value="<?= esc($_POST['email'] ?? '') ?>">
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <input id="password" class="form-control" type="password" name="password" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block mt-2">Log In</button>

        <p class="text-center mt-2" style="font-size:.9rem;">
          Don't have an account? <a href="register.php">Register now</a>
        </p>
      </form>
    </div>
  </div>
</main>

<script src="assets/js/main.js"></script>
</body>
</html>
