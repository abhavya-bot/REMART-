<?php
// ============================================
// Re-Mart: API — Search Suggestions
// File: api/search_suggestions.php
// ============================================
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json');

$q = trim($_GET['q'] ?? '');

// FIX: Reject queries that are too short or suspiciously long to prevent
// abuse and reduce unnecessary DB load from huge LIKE patterns.
if (strlen($q) < 2 || strlen($q) > 100) {
    echo '[]';
    exit;
}

$db   = getDB();
$stmt = $db->prepare(
    'SELECT product_id, title, price
     FROM   products
     WHERE  status = "Active"
       AND  (title LIKE ? OR description LIKE ?)
     ORDER  BY created_at DESC
     LIMIT  6'
);
$like = '%' . $q . '%';
$stmt->execute([$like, $like]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
