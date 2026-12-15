<?php
// ============================================
// Re-Mart: API — Messages
// File: api/send_message.php
// ============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'msg' => 'Login required.']);
    exit;
}

$senderId   = (int)$_SESSION['user_id'];
$receiverId = (int)($_POST['receiver_id'] ?? 0);
$productId  = (int)($_POST['product_id']  ?? 0);
$content    = trim($_POST['content'] ?? '');

if (!$receiverId) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Receiver ID is required.']);
    exit;
}

// FIX: Prevent a user from sending a message to themselves.
if ($receiverId === $senderId) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'You cannot message yourself.']);
    exit;
}

if (!$productId) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Product ID is required.']);
    exit;
}

if ($content === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Message content cannot be empty.']);
    exit;
}

// FIX: Enforce a reasonable maximum message length to prevent oversized payloads.
if (mb_strlen($content) > 2000) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => 'Message is too long (max 2000 characters).']);
    exit;
}

$result = sendMessage($senderId, $receiverId, $productId, $content);
echo json_encode($result);
