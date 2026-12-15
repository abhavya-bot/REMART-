<?php
$password = 'Admin@1234';
$hash = password_hash($password, PASSWORD_BCRYPT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Hash Generator — Re-Mart</title>
  <style>
    body { font-family: Arial, sans-serif; background: #f5f0ea; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
    .box { background: #fff; border-radius: 12px; padding: 2.5rem; max-width: 600px; width: 100%; box-shadow: 0 4px 20px rgba(0,0,0,.1); }
    h2 { color: #C85A0A; margin-bottom: 1.5rem; }
    .label { font-size: .85rem; color: #888; font-weight: 600; text-transform: uppercase; margin-bottom: .4rem; }
    .hash-box { background: #f5f0ea; border: 1.5px solid #e2d9cf; border-radius: 8px; padding: 1rem; font-family: monospace; font-size: .85rem; word-break: break-all; color: #1a1a1a; margin-bottom: 1.5rem; }
    .step { background: #fff3cd; border-left: 4px solid #ffc107; border-radius: 6px; padding: .85rem 1rem; font-size: .9rem; color: #856404; margin-bottom: 1rem; }
    .sql-box { background: #1c1c1c; color: #f8f8f2; border-radius: 8px; padding: 1rem; font-family: monospace; font-size: .82rem; word-break: break-all; margin-bottom: 1.5rem; line-height: 1.7; }
    .sql-box span { color: #F7C94B; }
    .btn { display: inline-block; background: #C85A0A; color: #fff; border: none; border-radius: 8px; padding: .7rem 1.4rem; font-size: .95rem; font-weight: 600; cursor: pointer; }
    .btn:hover { background: #a84808; }
    .warning { background: #fde8e8; border-left: 4px solid #e74c3c; border-radius: 6px; padding: .85rem 1rem; font-size: .88rem; color: #c0392b; margin-top: 1.5rem; }
  </style>
</head>
<body>
<div class="box">
  <h2>🔐 Admin Password Generator</h2>

  <div class="label">Your Password</div>
  <div class="hash-box"><?= htmlspecialchars($password) ?></div>

  <div class="label">Generated Hash (copy this)</div>
  <div class="hash-box" id="hash"><?= htmlspecialchars($hash) ?></div>
  <button class="btn" onclick="copyHash()">📋 Copy Hash</button>

  <hr style="margin: 1.5rem 0; border: none; border-top: 1px solid #e2d9cf;">

  <div class="label">Run this SQL in phpMyAdmin</div>
  <div class="sql-box">
    <span>UPDATE</span> users<br>
    <span>SET</span> password_hash = '<?= htmlspecialchars($hash) ?>',<br>
    &nbsp;&nbsp;&nbsp;&nbsp;login_attempts = <span>0</span>,<br>
    &nbsp;&nbsp;&nbsp;&nbsp;locked_until = <span>NULL</span><br>
    <span>WHERE</span> email = 'admin@remart.com';
  </div>
  <button class="btn" onclick="copySQL()">📋 Copy SQL</button>

  <div style="margin-top:1.5rem; background:#d5f5e3; border-left:4px solid #27ae60; border-radius:6px; padding:.85rem 1rem; font-size:.9rem; color:#1e8449;">
    ✅ After running the SQL, login at <strong>login.php</strong> with:<br>
    Email: <strong>admin@remart.com</strong><br>
    Password: <strong><?= htmlspecialchars($password) ?></strong>
  </div>

  <div class="warning">
    ⚠️ <strong>Delete this file immediately after use!</strong><br>
    Delete <code>hash.php</code> from your remart folder once you have logged in successfully.
  </div>
</div>

<script>
function copyHash() {
  const text = document.getElementById('hash').innerText;
  navigator.clipboard.writeText(text).then(() => alert('Hash copied!'));
}
function copySQL() {
  const sql = `UPDATE users SET password_hash = '<?= addslashes($hash) ?>', login_attempts = 0, locked_until = NULL WHERE email = 'admin@remart.com';`;
  navigator.clipboard.writeText(sql).then(() => alert('SQL copied!'));
}
</script>
</body>
</html>
