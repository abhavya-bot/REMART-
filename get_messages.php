<?php
// ============================================
// Re-Mart: API — Get Messages (for polling)
// File: api/get_messages.php
// ============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    exit(json_encode([]));
}

$productId = (int)($_GET['product_id'] ?? 0);
$lastId    = (int)($_GET['last'] ?? 0);
$userId    = $_SESSION['user_id'];
$db        = getDB();

if (!$productId) {
    http_response_code(400);
    exit(json_encode(['error' => 'Product ID required']));
}

// Get NEW messages since last_id for participant
$stmt = $db->prepare('
    SELECT m.*, u.first_name 
    FROM messages m
    JOIN users u ON u.user_id = m.sender_id
    WHERE m.product_id = ? 
      AND (m.sender_id = ? OR m.receiver_id = ?) 
      AND m.message_id > ?
    ORDER BY m.created_at ASC
');
$stmt->execute([$productId, $userId, $userId, $lastId]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mark unread as read
$db->prepare('UPDATE messages SET is_read=1 WHERE receiver_id=? AND product_id=? AND message_id > ?')
   ->execute([$userId, $productId, $lastId]);

echo json_encode($messages);
?>

