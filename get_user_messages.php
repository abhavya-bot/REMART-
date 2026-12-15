<?php
// ============================================
// Re-Mart: API — Get User Messages (Threads)
// File: api/get_user_messages.php
// Returns grouped conversations for dashboard
// ============================================
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Login required']);
    exit;
}

$userId = $_SESSION['user_id'];
$db     = getDB();

// FIX: The original correlated subquery for last_content used unbound `?`
// placeholders inside a subquery string — these are NOT covered by the outer
// execute() call and cause a PDO parameter-count error at runtime.
//
// Fix: resolve other_user_id in the outer query via a CASE expression and
// pass it into the correlated subquery using a self-join alias so that all
// parameters are bound through execute() with no inner `?` placeholders.
//
// FIX: The original last_content subquery did NOT filter by the other
// participant, so it could return a message from a completely different
// user on the same product listing. Now it correctly scopes to the same
// (product_id, other_user_id) pair.

$stmt = $db->prepare('
    SELECT
        m.product_id,
        p.title                                                          AS product_title,
        p.image_path,
        other_u.user_id                                                  AS other_user_id,
        CONCAT(other_u.first_name, " ", other_u.last_name)              AS other_name,
        COUNT(m.message_id)                                              AS msg_count,
        MAX(m.created_at)                                                AS last_date,
        SUM(CASE WHEN m.receiver_id = ? AND m.is_read = 0 THEN 1 ELSE 0 END) > 0
                                                                         AS unread,
        (
            SELECT m2.content
            FROM   messages m2
            WHERE  m2.product_id = m.product_id
              AND  (
                       (m2.sender_id   = ? AND m2.receiver_id = other_u.user_id)
                    OR (m2.receiver_id = ? AND m2.sender_id   = other_u.user_id)
                   )
            ORDER BY m2.created_at DESC
            LIMIT 1
        )                                                                AS last_content
    FROM   messages      m
    JOIN   products      p       ON p.product_id = m.product_id
    JOIN   users         other_u ON other_u.user_id =
               CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END
    WHERE  (m.sender_id = ? OR m.receiver_id = ?)
    GROUP  BY m.product_id, other_u.user_id
    ORDER  BY last_date DESC
');

// Parameter order matches the 6 `?` placeholders above.
$stmt->execute([$userId, $userId, $userId, $userId, $userId, $userId]);
$threads = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($threads);
