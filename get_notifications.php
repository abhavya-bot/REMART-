<?php
// ============================================
// Re-Mart: API — Get Notifications (for badge)
// ============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    // FIX: Return 401 to allow the client to distinguish "not logged in"
    // from a legitimate zero-count response.
    http_response_code(401);
    echo json_encode(['count' => 0]);
    exit;
}

$count = getUnreadCount($_SESSION['user_id']);
echo json_encode(['count' => (int)$count]);
