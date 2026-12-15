<?php
// ============================================
// Re-Mart: Core PHP Backend
// File: includes/functions.php
// Contains all major server-side logic
// ============================================

require_once __DIR__ . '/../config/db.php';

// ============================================
// AUTH: Register a new user
// ============================================
function registerUser(array $data): array {
    $db = getDB();

    // Validate required fields
    $required = ['first_name','last_name','email','mobile','password','confirm_password','role'];
    foreach ($required as $field) {
        if (empty(trim($data[$field] ?? ''))) {
            return ['ok' => false, 'msg' => ucfirst(str_replace('_',' ',$field)) . ' is required.'];
        }
    }

    $firstName = trim($data['first_name']);
    $lastName  = trim($data['last_name']);
    $email     = strtolower(trim($data['email']));
    $mobile    = trim($data['mobile']);
    $password  = $data['password'];

    // Name length
    if (strlen($firstName) < 2 || strlen($firstName) > 50) {
        return ['ok' => false, 'msg' => 'First name must be between 2 and 50 characters.'];
    }
    if (strlen($lastName) < 2 || strlen($lastName) > 50) {
        return ['ok' => false, 'msg' => 'Last name must be between 2 and 50 characters.'];
    }

    // Email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'msg' => 'Invalid email address format.'];
    }

    // Mobile: allow digits, spaces, +, dashes — min 7 digits
    if (!preg_match('/^[+\d\s\-]{7,20}$/', $mobile)) {
        return ['ok' => false, 'msg' => 'Enter a valid mobile number (7–20 digits).'];
    }

    // Password policy: min 8 chars, 1 uppercase, 1 digit
    if (strlen($password) < 8) {
        return ['ok' => false, 'msg' => 'Password must be at least 8 characters long.'];
    }
    if (!preg_match('/[A-Z]/', $password)) {
        return ['ok' => false, 'msg' => 'Password must contain at least one uppercase letter.'];
    }
    if (!preg_match('/[0-9]/', $password)) {
        return ['ok' => false, 'msg' => 'Password must contain at least one number.'];
    }

    // Confirm password match
    if ($password !== $data['confirm_password']) {
        return ['ok' => false, 'msg' => 'Passwords do not match.'];
    }

    // Role validation
    $role = $data['role'] ?? '';
    if (!in_array($role, ['buyer', 'seller'], true)) {
        return ['ok' => false, 'msg' => 'Please select a valid account type (Buyer or Seller).'];
    }

    // Unique email check
    $stmt = $db->prepare('SELECT user_id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        return ['ok' => false, 'msg' => 'An account with this email address already exists.'];
    }

    $hash = password_hash($password, PASSWORD_BCRYPT);
    $stmt = $db->prepare(
        'INSERT INTO users (first_name, last_name, email, mobile, password_hash, role)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$firstName, $lastName, $email, $mobile, $hash, $role]);
    $userId = (int)$db->lastInsertId();

    // Audit log
    logAction($userId, 'USER_REGISTER', 'New user registration');

    return ['ok' => true, 'user_id' => $userId];
}

// ============================================
// AUTH: Login
// ============================================
function loginUser(string $email, string $password): array {
    $db   = getDB();
    $email = strtolower(trim($email));

    if (empty($email) || empty($password)) {
        return ['ok' => false, 'msg' => 'Email and password are required.'];
    }

    $stmt  = $db->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['ok' => false, 'msg' => 'Invalid email or password.'];
    }

    // Check if account is locked
    if ($user['locked_until'] && new DateTime() < new DateTime($user['locked_until'])) {
        $lockTime = date('H:i', strtotime($user['locked_until']));
        return ['ok' => false, 'msg' => "Account temporarily locked due to too many failed attempts. Try again after $lockTime."];
    }

    if (!$user['is_active']) {
        return ['ok' => false, 'msg' => 'Your account has been deactivated. Contact support for assistance.'];
    }

    if (!password_verify($password, $user['password_hash'])) {
        // Increment failed attempts
        $attempts = $user['login_attempts'] + 1;
        $lock     = null;
        if ($attempts >= 5) {
            $lock     = date('Y-m-d H:i:s', strtotime('+15 minutes'));
            $attempts = 0;
            $msg = 'Too many failed attempts. Account locked for 15 minutes.';
        } else {
            $remaining = 5 - $attempts;
            $msg = "Invalid email or password. ($remaining attempt" . ($remaining > 1 ? 's' : '') . " remaining)";
        }
        $db->prepare('UPDATE users SET login_attempts=?, locked_until=? WHERE user_id=?')
           ->execute([$attempts, $lock, $user['user_id']]);
        return ['ok' => false, 'msg' => $msg];
    }

    // Reset login attempts on success
    $db->prepare('UPDATE users SET login_attempts=0, locked_until=NULL WHERE user_id=?')
       ->execute([$user['user_id']]);

    // Set session
    session_regenerate_id(true);
    $_SESSION['user_id']    = $user['user_id'];
    $_SESSION['first_name'] = $user['first_name'];
    $_SESSION['email']      = $user['email'];
    $_SESSION['role']       = $user['role'];

    logAction($user['user_id'], 'USER_LOGIN', 'User logged in');
    return ['ok' => true, 'role' => $user['role']];
}

// ============================================
// AUTH: Logout
// ============================================
function logoutUser(): void {
    if (isLoggedIn()) {
        logAction($_SESSION['user_id'], 'USER_LOGOUT', 'User logged out');
    }
    session_destroy();
    redirect('index.php');
}

// ============================================
// PROFILE: Update profile
// ============================================
function updateProfile(int $userId, array $data, ?array $file = null): array {
    $db = getDB();

    $pic = null;
    if (!empty($file['tmp_name'])) {
        $allowed = ['image/jpeg','image/jpg','image/png'];
        if (!in_array($file['type'], $allowed, true)) {
            return ['ok' => false, 'msg' => 'Only JPG/PNG images are allowed.'];
        }
        if ($file['size'] > 5 * 1024 * 1024) {
            return ['ok' => false, 'msg' => 'Profile picture must be under 5MB.'];
        }
        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $pic = 'uploads/profiles/' . $userId . '_' . time() . '.' . $ext;
        $uploadPath = __DIR__ . '/../' . $pic;
        $uploadDir = dirname($uploadPath);
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            return ['ok' => false, 'msg' => 'Image upload failed.'];
        }
    }

    $sql = 'UPDATE users SET mobile=?, address=?, city=?, postal_code=?';
    $params = [
        trim($data['mobile']      ?? ''),
        trim($data['address']     ?? ''),
        trim($data['city']        ?? ''),
        trim($data['postal_code'] ?? ''),
    ];

    if ($pic !== null) {
        $sql     .= ', profile_pic=?';
        $params[] = $pic;
    }

    $sql .= ' WHERE user_id=?';
    $params[] = $userId;
    $db->prepare($sql)->execute($params);

    return ['ok' => true];
}

// ============================================
// PRODUCTS: Create listing
// ============================================
function createListing(int $sellerId, array $data, ?array $file = null): array {
    $db = getDB();

    $required = ['title','description','category_id','condition','price','city'];
    foreach ($required as $f) {
        if (empty(trim($data[$f] ?? ''))) {
            return ['ok' => false, 'msg' => ucfirst($f) . ' is required.'];
        }
    }

    $price = (float)$data['price'];
    if ($price <= 0) {
        return ['ok' => false, 'msg' => 'Price must be greater than zero.'];
    }
    if ($price > 10000000) {
        return ['ok' => false, 'msg' => 'Price seems too high. Please enter a realistic value.'];
    }

    $validConditions = ['New','Like New','Used','Refurbished'];
    if (!in_array($data['condition'], $validConditions, true)) {
        return ['ok' => false, 'msg' => 'Invalid condition selected.'];
    }

    $imagePath = null;
    if (!empty($file['tmp_name'])) {
        $allowed = ['image/jpeg','image/jpg','image/png'];
        if (!in_array($file['type'], $allowed, true)) {
            return ['ok' => false, 'msg' => 'Only JPG/PNG images are allowed.'];
        }
        if ($file['size'] > 10 * 1024 * 1024) {
            return ['ok' => false, 'msg' => 'Image must be under 10MB.'];
        }
        $ext       = pathinfo($file['name'], PATHINFO_EXTENSION);
        $imagePath = 'uploads/products/' . $sellerId . '_' . time() . '.' . $ext;
        $uploadPath = __DIR__ . '/../' . $imagePath;
        $uploadDir = dirname($uploadPath);
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            return ['ok' => false, 'msg' => 'Image upload failed. Check server permissions.'];
        }
    }

    $stmt = $db->prepare(
        'INSERT INTO products (seller_id, category_id, title, description,
         price, `condition`, city, image_path)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $sellerId,
        (int)$data['category_id'],
        trim($data['title']),
        trim($data['description']),
        $price,
        $data['condition'],
        trim($data['city']),
        $imagePath,
    ]);

    $productId = (int)$db->lastInsertId();
    logAction($sellerId, 'PRODUCT_CREATE', "Listing created: $productId");

    return ['ok' => true, 'product_id' => $productId];
}

// ============================================
// PRODUCTS: Search & filter
// ============================================
function searchProducts(array $filters = []): array {
    $db     = getDB();
    $sql    = 'SELECT p.*, c.name AS category_name, u.first_name, u.last_name
               FROM products p
               JOIN categories c ON c.category_id = p.category_id
               JOIN users u ON u.user_id = p.seller_id
               WHERE p.status = "Active"';
    $params = [];

    if (!empty($filters['keyword'])) {
        $sql     .= ' AND (p.title LIKE ? OR p.description LIKE ?)';
        $kw       = '%' . $filters['keyword'] . '%';
        $params[] = $kw;
        $params[] = $kw;
    }
    if (!empty($filters['category_id'])) {
        $sql     .= ' AND p.category_id = ?';
        $params[] = (int)$filters['category_id'];
    }
    if (!empty($filters['min_price'])) {
        $sql     .= ' AND p.price >= ?';
        $params[] = (float)$filters['min_price'];
    }
    if (!empty($filters['max_price'])) {
        $sql     .= ' AND p.price <= ?';
        $params[] = (float)$filters['max_price'];
    }
    if (!empty($filters['condition'])) {
        $sql     .= ' AND p.`condition` = ?';
        $params[] = $filters['condition'];
    }
    if (!empty($filters['city'])) {
        $sql     .= ' AND p.city LIKE ?';
        $params[] = '%' . $filters['city'] . '%';
    }

    $sortMap = [
        'price_asc'  => 'p.price ASC',
        'price_desc' => 'p.price DESC',
        'date_desc'  => 'p.created_at DESC',
        'date_asc'   => 'p.created_at ASC',
    ];
    $sort = $sortMap[$filters['sort'] ?? ''] ?? 'p.created_at DESC';
    $sql .= " ORDER BY $sort";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// ============================================
// PRODUCTS: Get single product
// ============================================
function getProduct(int $productId): ?array {
    $db   = getDB();
    $stmt = $db->prepare(
        'SELECT p.*, c.name AS category_name,
                u.first_name, u.last_name, u.email AS seller_email,
                u.mobile AS seller_mobile, u.profile_pic AS seller_pic
         FROM products p
         JOIN categories c ON c.category_id = p.category_id
         JOIN users u ON u.user_id = p.seller_id
         WHERE p.product_id = ?'
    );
    $stmt->execute([$productId]);
    return $stmt->fetch() ?: null;
}

// ============================================
// MESSAGES: Send message
// ============================================
function sendMessage(int $senderId, int $receiverId, int $productId, string $content): array {
    if (empty(trim($content))) {
        return ['ok' => false, 'msg' => 'Message cannot be empty.'];
    }
    if ($senderId === $receiverId) {
        return ['ok' => false, 'msg' => 'Cannot message yourself.'];
    }
    if (mb_strlen($content) > 2000) {
        return ['ok' => false, 'msg' => 'Message is too long (max 2000 characters).'];
    }

    $db = getDB();

    // Verify receiver exists
    $recvCheck = $db->prepare('SELECT user_id FROM users WHERE user_id = ? AND is_active = 1');
    $recvCheck->execute([$receiverId]);
    if (!$recvCheck->fetch()) {
        return ['ok' => false, 'msg' => 'Recipient not found.'];
    }

    $db->prepare(
        'INSERT INTO messages (sender_id, receiver_id, product_id, content) VALUES (?,?,?,?)'
    )->execute([$senderId, $receiverId, $productId, trim($content)]);

    // Notify receiver
    $db->prepare('INSERT INTO notifications (user_id, message) VALUES (?,?)')
       ->execute([$receiverId, 'You have a new message!']);

    return ['ok' => true];
}

// ============================================
// TRANSACTIONS: Create purchase
// ============================================
function createTransaction(int $buyerId, int $productId, array $paymentData): array {
    $db      = getDB();
    $product = getProduct($productId);

    if (!$product) {
        return ['ok' => false, 'msg' => 'Product not found.'];
    }

    if ($product['status'] === 'Reserved') {
        return ['ok' => false, 'msg' => 'This item is currently reserved by another buyer and is not available for purchase.'];
    }

    if ($product['status'] !== 'Active') {
        return ['ok' => false, 'msg' => 'This product is no longer available (status: ' . $product['status'] . ').'];
    }

    // Prevent seller buying own item
    if ((int)$product['seller_id'] === $buyerId) {
        return ['ok' => false, 'msg' => 'You cannot purchase your own listing.'];
    }

    $itemPrice  = (float)$product['price'];
    $serviceFee = round($itemPrice * SERVICE_FEE_RATE, 2);
    $total      = $itemPrice + $serviceFee;

    $paymentMethod = $paymentData['payment_method'] ?? 'cod';
    $paymentStatus = ($paymentMethod === 'cod') ? 'Pending' : 'Completed';
    $cardholder    = trim($paymentData['cardholder_name'] ?? '');
    $cardLast4     = substr($paymentData['card_number'] ?? '', -4);

    $stmt = $db->prepare(
        'INSERT INTO transactions
         (buyer_id, product_id, item_price, service_fee, total_amount,
          payment_status, payment_method, cardholder_name, card_last4)
         VALUES (?,?,?,?,?,?,?,?,?)'
    );
    $stmt->execute([
        $buyerId, $productId, $itemPrice, $serviceFee, $total,
        $paymentStatus, $paymentMethod,
        $paymentMethod === 'cod' ? null : $cardholder,
        $paymentMethod === 'cod' ? null : ($cardLast4 ?: null),
    ]);

    $txId = (int)$db->lastInsertId();

    if ($paymentMethod === 'cod') {
        // COD: Reserve item — seller must confirm delivery to mark Sold
        $db->prepare('UPDATE products SET status="Reserved" WHERE product_id=?')
           ->execute([$productId]);

        // Notify seller with buyer details
        $buyerStmt = $db->prepare('SELECT first_name, last_name, mobile FROM users WHERE user_id=?');
        $buyerStmt->execute([$buyerId]);
        $buyer = $buyerStmt->fetch();
        $buyerName = $buyer ? ($buyer['first_name'] . ' ' . $buyer['last_name']) : 'A buyer';
        $buyerPhone = $buyer['mobile'] ?? 'N/A';

        $db->prepare('INSERT INTO notifications (user_id, message) VALUES (?,?)')
           ->execute([$product['seller_id'],
               "📦 New COD order for '{$product['title']}' from {$buyerName} (📞 {$buyerPhone}). Total: ₹" .
               number_format($total, 2) . ". Confirm delivery from Dashboard → Pending COD Orders."]);
    } else {
        // Card: instant payment, mark Sold immediately
        $db->prepare('UPDATE products SET status="Sold" WHERE product_id=?')
           ->execute([$productId]);
        $db->prepare('INSERT INTO notifications (user_id, message) VALUES (?,?)')
           ->execute([$product['seller_id'], "✅ Your item '{$product['title']}' was sold!"]);
    }

    logAction($buyerId, 'TRANSACTION', "Purchase tx#$txId product#$productId method:$paymentMethod");
    return ['ok' => true, 'transaction_id' => $txId, 'total' => $total];
}

// ============================================
// TRANSACTIONS: Seller approves COD delivery
// ============================================
function approveCodOrder(int $sellerId, int $txId): array {
    $db = getDB();

    $stmt = $db->prepare('
        SELECT t.*, p.seller_id, p.title FROM transactions t
        JOIN products p ON p.product_id = t.product_id
        WHERE t.transaction_id = ? AND p.seller_id = ?
          AND t.payment_method = "cod" AND t.payment_status = "Pending"
    ');
    $stmt->execute([$txId, $sellerId]);
    $tx = $stmt->fetch();

    if (!$tx) {
        return ['ok' => false, 'msg' => 'Invalid or unauthorized order.'];
    }

    $db->prepare('UPDATE transactions SET payment_status = "Completed" WHERE transaction_id = ?')
       ->execute([$txId]);
    $db->prepare('UPDATE products SET status = "Sold" WHERE product_id = ?')
       ->execute([$tx['product_id']]);

    // Notify buyer
    $db->prepare('INSERT INTO notifications (user_id, message) VALUES (?, ?)')
       ->execute([$tx['buyer_id'],
           "✅ Your COD order #$txId for '{$tx['title']}' has been confirmed by the seller. Enjoy your purchase!"]);

    logAction($sellerId, 'COD_APPROVE', "Seller approved COD tx#$txId");
    return ['ok' => true, 'msg' => '✅ Delivery confirmed! Item marked as Sold.'];
}

// ============================================
// TRANSACTIONS: Seller cancels reservation
// ============================================
function cancelCodOrder(int $sellerId, int $txId): array {
    $db = getDB();

    $stmt = $db->prepare('
        SELECT t.*, p.seller_id, p.title FROM transactions t
        JOIN products p ON p.product_id = t.product_id
        WHERE t.transaction_id = ? AND p.seller_id = ?
          AND t.payment_method = "cod" AND t.payment_status = "Pending"
    ');
    $stmt->execute([$txId, $sellerId]);
    $tx = $stmt->fetch();

    if (!$tx) {
        return ['ok' => false, 'msg' => 'Invalid or unauthorized order.'];
    }

    $db->prepare('UPDATE transactions SET payment_status = "Failed" WHERE transaction_id = ?')
       ->execute([$txId]);
    $db->prepare('UPDATE products SET status = "Active" WHERE product_id = ?')
       ->execute([$tx['product_id']]);

    // Notify buyer
    $db->prepare('INSERT INTO notifications (user_id, message) VALUES (?, ?)')
       ->execute([$tx['buyer_id'],
           "❌ Your COD reservation for '{$tx['title']}' has been cancelled by the seller. The item is now available again."]);

    logAction($sellerId, 'COD_CANCEL', "Seller cancelled COD tx#$txId");
    return ['ok' => true, 'msg' => '🔄 Reservation cancelled. Item is listed as Active again.'];
}

// ============================================
// ADMIN: Get all users
// ============================================
function getAllUsers(): array {
    return getDB()->query(
        'SELECT user_id, first_name, last_name, email, role, is_active, created_at
         FROM users ORDER BY created_at DESC'
    )->fetchAll();
}

// ============================================
// ADMIN: Suspend / reactivate user
// ============================================
function setUserActive(int $userId, bool $active): void {
    $db = getDB();
    $db->prepare('UPDATE users SET is_active=? WHERE user_id=?')
       ->execute([(int)$active, $userId]);
    $action = $active ? 'USER_ACTIVATE' : 'USER_SUSPEND';
    logAction($_SESSION['user_id'] ?? null, $action, "User $userId");
}

// ============================================
// ADMIN: Remove listing
// ============================================
function removeListing(int $productId): void {
    $db = getDB();
    $db->prepare('UPDATE products SET status="Removed" WHERE product_id=?')
       ->execute([$productId]);
    logAction($_SESSION['user_id'] ?? null, 'PRODUCT_REMOVE', "Product $productId removed by admin");
}

// ============================================
// UTIL: Audit log
// ============================================
function logAction(?int $userId, string $action, string $description = ''): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    getDB()->prepare(
        'INSERT INTO audit_logs (user_id, action, description, ip_address) VALUES (?,?,?,?)'
    )->execute([$userId, $action, $description, $ip]);
}

// ============================================
// UTIL: Get all categories
// ============================================
function getCategories(): array {
    return getDB()->query('SELECT * FROM categories ORDER BY name')->fetchAll();
}

// ============================================
// UTIL: Get unread notification count
// ============================================
function getUnreadCount(int $userId): int {
    $db = getDB();
    $s1 = $db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
    $s1->execute([$userId]);
    $s2 = $db->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id=? AND is_read=0');
    $s2->execute([$userId]);
    return (int)$s1->fetchColumn() + (int)$s2->fetchColumn();
}

// ============================================
// SELLER: Get public profile stats
// ============================================
function getSellerStats(int $sellerId): array {
    $db = getDB();

    $listStmt = $db->prepare(
        'SELECT COUNT(*) FROM products WHERE seller_id=? AND status NOT IN ("Removed","Sold")'
    );
    $listStmt->execute([$sellerId]);
    $listings = (int)$listStmt->fetchColumn();

    $salesStmt = $db->prepare(
        'SELECT COUNT(*) FROM transactions t
         JOIN products p ON p.product_id = t.product_id
         WHERE p.seller_id = ? AND t.payment_status = "Completed"'
    );
    $salesStmt->execute([$sellerId]);
    $sales = (int)$salesStmt->fetchColumn();

    $stars = min(5, max(1, (int)round(3.5 + $sales * 0.1)));
    return ['listings' => $listings, 'sales' => $sales, 'stars' => $stars];
}
