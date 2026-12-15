<?php
// API: Get full conversation by product_id
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    exit(json_encode(['error' => 'Login required']));
}

$productId = (int)($_GET['product_id'] ?? 0);
$userId    = $_SESSION['user_id'];
$db        = getDB();

if (!$productId) {
    http_response_code(400);
    exit(json_encode(['error' => 'Product ID required']));
}

// FIX: Verify the product exists AND the current user is actually a participant,
// preventing fishing for messages across unrelated products.
$check = $db->prepare('
    SELECT 1 FROM messages
    WHERE product_id = ?
      AND (sender_id = ? OR receiver_id = ?)
    LIMIT 1
');
$check->execute([$productId, $userId, $userId]);
if (!$check->fetch()) {
    http_response_code(403);
    exit(json_encode(['error' => 'Access denied']));
}

$stmt = $db->prepare('
    SELECT m.message_id, m.product_id, m.sender_id, m.receiver_id,
           m.content, m.is_read, m.created_at,
           u.first_name, u.last_name
    FROM messages m
    JOIN users u ON u.user_id = m.sender_id
    WHERE m.product_id = ?
      AND (m.sender_id = ? OR m.receiver_id = ?)
    ORDER BY m.created_at ASC
');
$stmt->execute([$productId, $userId, $userId]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// FIX: Only run the UPDATE when there are actually messages to mark read.
if (!empty($messages)) {
    $db->prepare('UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND product_id = ?')
       ->execute([$userId, $productId]);
}

echo json_encode($messages);
