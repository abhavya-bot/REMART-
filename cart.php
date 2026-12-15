<?php
// ============================================
// Re-Mart: API — Cart Management (FIXED)
// File: api/cart.php
// ============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

try {
    if (!isLoggedIn()) {
        throw new Exception('Please log in to use the cart.');
    }

    $data      = json_decode(file_get_contents('php://input'), true) ?? [];
    $action    = $data['action'] ?? ($_POST['action'] ?? '');
    $productId = (int)($data['product_id'] ?? ($_POST['product_id'] ?? 0));
// No quantity support (matches existing schema)
    $userId    = $_SESSION['user_id'];
    $db        = getDB();

// Removed quantity validation

    switch ($action) {
        case 'add':
            if (!$productId) {
                throw new Exception('Invalid product.');
            }
            // Check product exists and is active
            $stmt = $db->prepare('SELECT product_id FROM products WHERE product_id=? AND status="Active"');
            $stmt->execute([$productId]);
            if (!$stmt->fetch()) {
                throw new Exception('Product not available.');
            }
            
            // Upsert with quantity (NEW: Use INSERT ... ON DUPLICATE KEY UPDATE)
$db->prepare('INSERT IGNORE INTO cart (user_id, product_id) VALUES (?,?)')
           ->execute([$userId, $productId]);

            // FIXED: Safe prepared statement for count
            $stmt = $db->prepare('SELECT COUNT(*) FROM cart WHERE user_id=?');
            $stmt->execute([$userId]);
            $count = (int)$stmt->fetchColumn();
            
            echo json_encode(['ok' => true, 'count' => $count, 'msg' => 'Added to cart']);
            break;

        case 'remove':
            $stmt = $db->prepare('DELETE FROM cart WHERE user_id=? AND product_id=?');
            $stmt->execute([$userId, $productId]);
            echo json_encode(['ok' => true, 'msg' => 'Removed from cart']);
            break;

// Removed update_quantity (no quantity column)

        case 'list':
$stmt = $db->prepare(
    'SELECT c.product_id, p.title, p.price, p.image_path, p.status
     FROM cart c 
     JOIN products p ON p.product_id = c.product_id 
     WHERE c.user_id = ?'
);
           
            $stmt->execute([$userId]);
            $items = $stmt->fetchAll();
            echo json_encode($items);
            break;

        case 'clear':
            $db->prepare('DELETE FROM cart WHERE user_id=?')->execute([$userId]);
            echo json_encode(['ok' => true]);
            break;

        default:
            throw new Exception('Unknown action: ' . $action);
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'msg' => 'Database error. Please try again.']);
}
