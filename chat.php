<?php
// ============================================
// Re-Mart: Real-Time Chat Room
// File: chat.php?id=[product_id]
// ============================================
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';
requireLogin();

$productId = (int)($_GET['id'] ?? 0);
if (!$productId) {
    redirect('dashboard.php', 'Select a conversation.', 'error');
}

$product = getProduct($productId);
if (!$product) {
    redirect('dashboard.php', 'Product not found.', 'error');
}

$db          = getDB();   // always initialise $db first
$otherUserId = (int)$product['seller_id'];

if ($_SESSION['user_id'] === $otherUserId) {
    // Seller viewing chat — find the buyer from messages
    $stmt = $db->prepare(
        'SELECT DISTINCT sender_id FROM messages
         WHERE receiver_id = ? AND product_id = ? LIMIT 1'
    );
    $stmt->execute([$_SESSION['user_id'], $productId]);
    $found = $stmt->fetchColumn();
    if ($found) $otherUserId = (int)$found;
}

$ouStmt = $db->prepare('SELECT first_name, last_name FROM users WHERE user_id = ?');
$ouStmt->execute([$otherUserId]);
$otherUser = $ouStmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Chat — <?= esc($product['title']) ?> — Re-Mart</title>
  <link rel="stylesheet" href="assets/css/style.css">
  <style>
    .chat-room { display: flex; height: calc(100vh - 100px); }
    .chat-sidebar { width: 280px; background: var(--clr-white); border-right: 1px solid var(--clr-border); padding: 1rem; }
    .chat-main { flex: 1; display: flex; flex-direction: column; }
    .chat-header { background: var(--clr-primary); color: white; padding: 1rem; }
    .chat-messages { flex: 1; overflow-y: auto; padding: 1rem; background: #faf9f6; }
    .chat-input { padding: 1rem; border-top: 1px solid var(--clr-border); display: flex; gap: .5rem; }
    .chat-msg { margin-bottom: 1rem; padding: .75rem; border-radius: 16px; max-width: 70%; }
    .chat-msg.sent { background: var(--clr-primary); color: white; margin-left: auto; }
    .chat-msg.recv { background: white; border: 1px solid var(--clr-border); }
    .typing { font-style: italic; color: #888; padding: .5rem; }
  </style>
</head>
<body>
<nav class="navbar">
  <div class="container">
    <a href="dashboard.php" class="navbar-brand">← Back to Dashboard</a>
  </div>
</nav>

<div class="chat-room">
  <div class="chat-sidebar">
    <h4>Conversations</h4>
    <div id="conversations-list">
      Loading...
    </div>
  </div>
  <div class="chat-main">
    <div class="chat-header">
      <h3><?= esc($product['title']) ?></h3>
      <small>with <?= esc($otherUser['first_name'] ?? 'User') ?></small>
    </div>
    <div class="chat-messages" id="chat-messages">
      <div style="text-align:center; color:#aaa; padding:2rem;">Start the conversation!</div>
    </div>
    <form class="chat-input" id="chat-form">
      <input type="text" id="message-input" placeholder="Type a message..." required style="flex:1;">
      <button type="submit">Send</button>
    </form>
  </div>
</div>

<script src="assets/js/main.js"></script>
<script>
// All variables set by PHP
let productId   = <?= (int)$productId ?>;
let userId      = <?= (int)$_SESSION['user_id'] ?>;
let otherUserId = <?= (int)$otherUserId ?>;
let pollInterval;

function escHtml(str) {
  const d = document.createElement('div');
  d.appendChild(document.createTextNode(str));
  return d.innerHTML;
}

// Load & render messages
async function loadMessages() {
  try {
    const res      = await fetch('api/get_conversation.php?product_id=' + productId);
    if (!res.ok)   throw new Error('API error');
    const messages = await res.json();
    const box      = document.getElementById('chat-messages');
    if (!Array.isArray(messages) || messages.error) { return; }
    box.innerHTML  = messages.map(msg => `
      <div class="chat-msg ${parseInt(msg.sender_id) === userId ? 'sent' : 'recv'}">
        <strong style="font-size:.78rem;opacity:.75;">${escHtml(msg.first_name)}</strong>
        <div>${escHtml(msg.content)}</div>
        <small>${new Date(msg.created_at).toLocaleString()}</small>
      </div>
    `).join('') || '<div style="text-align:center;color:#aaa;padding:2rem;">No messages yet.</div>';
    box.scrollTop  = box.scrollHeight;
  } catch (e) {
    console.error('loadMessages:', e);
  }
}

// Send message
document.getElementById('chat-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const input   = document.getElementById('message-input');
  const content = input.value.trim();
  if (!content) return;
  const sendBtn = e.submitter || e.target.querySelector('button[type="submit"]');
  sendBtn.disabled = true;

  try {
    const res  = await fetch('api/send_message.php', {
      method:  'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body:    `receiver_id=${otherUserId}&product_id=${productId}&content=${encodeURIComponent(content)}`
    });
    const data = await res.json();
    if (data.ok) {
      input.value = '';
      await loadMessages();
    } else {
      showToast(data.msg || 'Send failed', 'error');
    }
  } catch {
    showToast('Network error', 'error');
  } finally {
    sendBtn.disabled = false;
  }
});

// Sidebar conversations
async function loadConversations() {
  try {
    const res     = await fetch('api/get_user_messages.php?' + Date.now());
    const threads = await res.json();
    const list    = document.getElementById('conversations-list');
    if (!Array.isArray(threads) || !threads.length) {
      list.innerHTML = '<div style="color:#aaa;font-size:.85rem;">No conversations yet.</div>';
      return;
    }
    list.innerHTML = threads.map(t => `
      <div class="conversation-item ${parseInt(t.product_id) === productId ? 'active' : ''}"
           style="padding:.65rem .75rem;border-radius:7px;margin-bottom:.4rem;cursor:pointer;
                  background:${parseInt(t.product_id) === productId ? 'var(--clr-primary)' : '#f5f0ea'};
                  color:${parseInt(t.product_id) === productId ? '#fff' : 'inherit'};"
           onclick="switchChat(${t.product_id}, ${t.other_user_id}, this)">
        <div style="font-weight:600;font-size:.85rem;">${escHtml(t.product_title)}</div>
        <div style="font-size:.78rem;opacity:.8;">${escHtml(t.other_name)}</div>
        ${parseInt(t.unread) ? '<span style="background:#e74c3c;color:#fff;padding:1px 7px;border-radius:99px;font-size:.72rem;">NEW</span>' : ''}
      </div>
    `).join('');
  } catch {
    document.getElementById('conversations-list').innerHTML = '<div style="color:#c0392b;font-size:.85rem;">Error loading</div>';
  }
}

function switchChat(pid, oid, el) {
  productId   = parseInt(pid);
  otherUserId = parseInt(oid);
  loadMessages();
  document.querySelectorAll('.conversation-item').forEach(item => {
    item.style.background = '#f5f0ea';
    item.style.color      = 'inherit';
  });
  if (el) { el.style.background = 'var(--clr-primary)'; el.style.color = '#fff'; }
}

// Boot
document.addEventListener('DOMContentLoaded', () => {
  loadConversations();
  loadMessages();
  pollInterval = setInterval(loadMessages, 4000);
});

window.addEventListener('beforeunload', () => clearInterval(pollInterval));
</script>
</body>
</html>

