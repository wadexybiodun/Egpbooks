<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();

$action = $_POST['action'] ?? '';

// Admin login bypasses auth check
if ($action !== 'admin_login' && (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin')) {
    jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
}

$db = getDB();

function logAdmin($db, $action, $details = '') {
    try {
        $st = $db->prepare("INSERT INTO activity_log (admin_id, admin_name, action, details, ip_address) VALUES (?, ?, ?, ?, ?)");
        $st->execute([$_SESSION['user_id'] ?? 0, $_SESSION['full_name'] ?? 'Unknown', $action, $details, $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (Exception $e) {}
}

try {
    switch ($action) {
        case 'admin_login': handleAdminLogin($db); break;
        case 'toggle_user_status': handleToggleUserStatus($db); break;
        case 'update_user': handleUpdateUser($db); break;
        case 'toggle_book_status': handleToggleBookStatus($db); break;
        case 'update_book': handleUpdateBook($db); break;
        case 'add_book': handleAddBook($db); break;
        case 'toggle_category': handleToggleCategory($db); break;
        case 'delete_category': handleDeleteCategory($db); break;
        case 'add_category': handleAddCategory($db); break;
        case 'update_order_status': handleUpdateOrderStatus($db); break;
        case 'toggle_publisher_verification': handleTogglePublisherVerification($db); break;
        case 'update_publisher': handleUpdatePublisher($db); break;
        case 'approve_review': handleApproveReview($db); break;
        case 'delete_review': handleDeleteReview($db); break;
        case 'add_coupon': handleAddCoupon($db); break;
        case 'delete_coupon': handleDeleteCoupon($db); break;
        case 'send_bulk_notification': handleSendBulkNotification($db); break;
        case 'bulk_user_action': handleBulkUserAction($db); break;
        case 'export_csv': handleExportCsv($db); break;
        case 'get_withdrawals': handleGetWithdrawals($db); break;
        case 'approve_withdrawal': handleApproveWithdrawal($db); break;
        case 'reject_withdrawal': handleRejectWithdrawal($db); break;
        case 'get_payouts': handleGetPayouts($db); break;
        case 'mark_payout_paid': handleMarkPayoutPaid($db); break;
        case 'get_transactions': handleGetTransactions($db); break;
        default: jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
    }
} catch (Exception $e) {
    error_log('Admin API Error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}

function handleAdminLogin($db) {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!$email || !$password) jsonResponse(['success' => false, 'message' => 'Email and password required']);
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin' AND is_active = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password'])) {
        jsonResponse(['success' => false, 'message' => 'Invalid admin credentials']);
    }
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = 'admin';
    jsonResponse(['success' => true, 'message' => 'Admin login successful', 'redirect' => '/egpbooks/admin/index.php']);
}

function handleToggleUserStatus($db) {
    $userId = intval($_POST['user_id'] ?? 0);
    if (!$userId) jsonResponse(['success' => false, 'message' => 'Invalid user'], 400);
    $stmt = $db->prepare("SELECT is_active FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) jsonResponse(['success' => false, 'message' => 'User not found'], 404);
    $newStatus = $user['is_active'] ? 0 : 1;
    $db->prepare("UPDATE users SET is_active = ? WHERE id = ?")->execute([$newStatus, $userId]);
    logAdmin($db, $newStatus ? 'User activated' : 'User suspended', "User ID: $userId");
    jsonResponse(['success' => true, 'message' => $newStatus ? 'User activated' : 'User suspended']);
}

function handleUpdateUser($db) {
    $userId = intval($_POST['user_id'] ?? 0);
    if (!$userId) jsonResponse(['success' => false, 'message' => 'Invalid user'], 400);
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $role = sanitize($_POST['role'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonResponse(['success' => false, 'message' => 'Invalid email']);
    if (!in_array($role, ['reader', 'publisher', 'affiliate', 'admin'])) jsonResponse(['success' => false, 'message' => 'Invalid role']);
    if ($password) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, role = ?, password = ? WHERE id = ?");
        $stmt->execute([$full_name, $email, $phone, $role, $hashed, $userId]);
    } else {
        $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, role = ? WHERE id = ?");
        $stmt->execute([$full_name, $email, $phone, $role, $userId]);
    }
    logAdmin($db, 'User updated', "User ID: $userId, Role: $role");
    jsonResponse(['success' => true, 'message' => 'User updated']);
}

function handleToggleBookStatus($db) {
    $bookId = intval($_POST['book_id'] ?? 0);
    if (!$bookId) jsonResponse(['success' => false, 'message' => 'Invalid book'], 400);
    $stmt = $db->prepare("SELECT is_active FROM books WHERE id = ?");
    $stmt->execute([$bookId]);
    $book = $stmt->fetch();
    if (!$book) jsonResponse(['success' => false, 'message' => 'Book not found'], 404);
    $newStatus = $book['is_active'] ? 0 : 1;
    $db->prepare("UPDATE books SET is_active = ? WHERE id = ?")->execute([$newStatus, $bookId]);
    logAdmin($db, $newStatus ? 'Book activated' : 'Book deactivated', "Book ID: $bookId");
    jsonResponse(['success' => true, 'message' => $newStatus ? 'Book activated' : 'Book deactivated']);
}

function handleUpdateBook($db) {
    $bookId = intval($_POST['book_id'] ?? 0);
    if (!$bookId) jsonResponse(['success' => false, 'message' => 'Invalid book'], 400);
    $title = sanitize($_POST['title'] ?? '');
    $author = sanitize($_POST['author'] ?? '');
    $description = $_POST['description'] ?? '';
    $price = floatval($_POST['price'] ?? 0);
    $discount_price = floatval($_POST['discount_price'] ?? 0);
    $language = sanitize($_POST['language'] ?? 'English');
    $stock = intval($_POST['stock'] ?? 0);
    $is_featured = intval($_POST['is_featured'] ?? 0);
    $categories = json_decode($_POST['categories'] ?? '[]', true);
    if (!$title || !$author) jsonResponse(['success' => false, 'message' => 'Title and author required']);
    $slug = generateSlug($title);
    $db->prepare("UPDATE books SET title = ?, slug = ?, author = ?, description = ?, price = ?, discount_price = ?, language = ?, stock = ?, is_featured = ? WHERE id = ?")
        ->execute([$title, $slug . '-' . $bookId, $author, $description, $price, $discount_price ?: null, $language, $stock, $is_featured, $bookId]);
    $db->prepare("DELETE FROM book_categories WHERE book_id = ?")->execute([$bookId]);
    if (!empty($categories)) {
        $stmt = $db->prepare("INSERT INTO book_categories (book_id, category_id) VALUES (?, ?)");
        foreach ($categories as $catId) { $stmt->execute([$bookId, intval($catId)]); }
    }
    logAdmin($db, 'Book updated', "Book ID: $bookId");
    jsonResponse(['success' => true, 'message' => 'Book updated']);
}

function handleAddBook($db) {
    $publisherId = intval($_POST['publisher_id'] ?? 0);
    $title = sanitize($_POST['title'] ?? '');
    $author = sanitize($_POST['author'] ?? '');
    $description = $_POST['description'] ?? '';
    $price = floatval($_POST['price'] ?? 0);
    $discount_price = floatval($_POST['discount_price'] ?? 0);
    $language = sanitize($_POST['language'] ?? 'English');
    $coverImage = sanitize($_POST['cover_image'] ?? '');
    $fileUrl = sanitize($_POST['file_url'] ?? '');
    $fileFormat = sanitize($_POST['file_format'] ?? 'pdf');
    $stock = intval($_POST['stock'] ?? 0);
    $categories = json_decode($_POST['categories'] ?? '[]', true);
    if (!$publisherId || !$title || !$author) jsonResponse(['success' => false, 'message' => 'Publisher, title, and author required']);
    $slug = generateSlug($title) . '-' . bin2hex(random_bytes(3));
    $db->prepare("INSERT INTO books (publisher_id, title, slug, author, description, price, discount_price, cover_image, file_url, file_format, language, stock, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)")
        ->execute([$publisherId, $title, $slug, $author, $description, $price, $discount_price ?: null, $coverImage, $fileUrl, $fileFormat, $language, $stock]);
    $bookId = $db->lastInsertId();
    if (!empty($categories)) {
        $stmt = $db->prepare("INSERT INTO book_categories (book_id, category_id) VALUES (?, ?)");
        foreach ($categories as $catId) { $stmt->execute([$bookId, intval($catId)]); }
    }
    logAdmin($db, 'Book created', "Title: $title");
    jsonResponse(['success' => true, 'message' => 'Book created']);
}

function handleToggleCategory($db) {
    $catId = intval($_POST['category_id'] ?? 0);
    if (!$catId) jsonResponse(['success' => false, 'message' => 'Invalid category'], 400);
    $stmt = $db->prepare("SELECT is_active FROM categories WHERE id = ?");
    $stmt->execute([$catId]);
    $cat = $stmt->fetch();
    if (!$cat) jsonResponse(['success' => false, 'message' => 'Category not found'], 404);
    $newStatus = $cat['is_active'] ? 0 : 1;
    $db->prepare("UPDATE categories SET is_active = ? WHERE id = ?")->execute([$newStatus, $catId]);
    logAdmin($db, $newStatus ? 'Category activated' : 'Category deactivated', "Category ID: $catId");
    jsonResponse(['success' => true, 'message' => $newStatus ? 'Category activated' : 'Category deactivated']);
}

function handleDeleteCategory($db) {
    $catId = intval($_POST['category_id'] ?? 0);
    if (!$catId) jsonResponse(['success' => false, 'message' => 'Invalid category'], 400);
    $db->prepare("DELETE FROM book_categories WHERE category_id = ?")->execute([$catId]);
    $db->prepare("DELETE FROM categories WHERE id = ?")->execute([$catId]);
    logAdmin($db, 'Category deleted', "Category ID: $catId");
    jsonResponse(['success' => true, 'message' => 'Category deleted']);
}

function handleAddCategory($db) {
    $name = sanitize($_POST['name'] ?? '');
    $slug = sanitize($_POST['slug'] ?? '');
    $description = $_POST['description'] ?? '';
    if (!$name) jsonResponse(['success' => false, 'message' => 'Name required']);
    if (!$slug) $slug = generateSlug($name);
    $db->prepare("INSERT INTO categories (name, slug, description, is_active) VALUES (?, ?, ?, 1)")->execute([$name, $slug, $description]);
    logAdmin($db, 'Category created', "Name: $name");
    jsonResponse(['success' => true, 'message' => 'Category created']);
}

function handleUpdateOrderStatus($db) {
    $orderId = intval($_POST['order_id'] ?? 0);
    $status = sanitize($_POST['status'] ?? '');
    $paymentStatus = sanitize($_POST['payment_status'] ?? '');
    if (!$orderId) jsonResponse(['success' => false, 'message' => 'Invalid order'], 400);
    $allowedStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    $allowedPayments = ['pending', 'completed', 'failed', 'refunded'];
    if (!in_array($status, $allowedStatuses)) jsonResponse(['success' => false, 'message' => 'Invalid status']);
    if (!in_array($paymentStatus, $allowedPayments)) jsonResponse(['success' => false, 'message' => 'Invalid payment status']);
    $db->prepare("UPDATE orders SET status = ?, payment_status = ? WHERE id = ?")->execute([$status, $paymentStatus, $orderId]);
    logAdmin($db, 'Order updated', "Order ID: $orderId, Status: $status, Payment: $paymentStatus");
    jsonResponse(['success' => true, 'message' => 'Order updated']);
}

function handleTogglePublisherVerification($db) {
    $pubId = intval($_POST['publisher_id'] ?? 0);
    if (!$pubId) jsonResponse(['success' => false, 'message' => 'Invalid publisher'], 400);
    $stmt = $db->prepare("SELECT is_verified FROM publishers WHERE id = ?");
    $stmt->execute([$pubId]);
    $pub = $stmt->fetch();
    if (!$pub) jsonResponse(['success' => false, 'message' => 'Publisher not found'], 404);
    $newStatus = $pub['is_verified'] ? 0 : 1;
    $db->prepare("UPDATE publishers SET is_verified = ? WHERE id = ?")->execute([$newStatus, $pubId]);
    logAdmin($db, $newStatus ? 'Publisher verified' : 'Publisher unverified', "Publisher ID: $pubId");
    jsonResponse(['success' => true, 'message' => $newStatus ? 'Publisher verified' : 'Publisher unverified']);
}

function handleUpdatePublisher($db) {
    $pubId = intval($_POST['publisher_id'] ?? 0);
    if (!$pubId) jsonResponse(['success' => false, 'message' => 'Invalid publisher'], 400);
    $name = sanitize($_POST['name'] ?? '');
    $slug = sanitize($_POST['slug'] ?? '');
    $description = $_POST['description'] ?? '';
    $commissionRate = floatval($_POST['commission_rate'] ?? 10);
    $website = sanitize($_POST['website'] ?? '');
    if (!$name || !$slug) jsonResponse(['success' => false, 'message' => 'Name and slug required']);
    $db->prepare("UPDATE publishers SET name = ?, slug = ?, description = ?, commission_rate = ?, website = ? WHERE id = ?")
        ->execute([$name, $slug, $description, $commissionRate, $website, $pubId]);
    logAdmin($db, 'Publisher updated', "Publisher ID: $pubId");
    jsonResponse(['success' => true, 'message' => 'Publisher updated']);
}

function handleApproveReview($db) {
    $reviewId = intval($_POST['review_id'] ?? 0);
    if (!$reviewId) jsonResponse(['success' => false, 'message' => 'Invalid review'], 400);
    $db->prepare("UPDATE reviews SET is_approved = 1 WHERE id = ?")->execute([$reviewId]);
    logAdmin($db, 'Review approved', "Review ID: $reviewId");
    jsonResponse(['success' => true, 'message' => 'Review approved']);
}

function handleDeleteReview($db) {
    $reviewId = intval($_POST['review_id'] ?? 0);
    if (!$reviewId) jsonResponse(['success' => false, 'message' => 'Invalid review'], 400);
    $db->prepare("DELETE FROM reviews WHERE id = ?")->execute([$reviewId]);
    logAdmin($db, 'Review deleted', "Review ID: $reviewId");
    jsonResponse(['success' => true, 'message' => 'Review deleted']);
}

function handleAddCoupon($db) {
    $code = strtoupper(sanitize($_POST['code'] ?? ''));
    $type = sanitize($_POST['type'] ?? 'percentage');
    $value = floatval($_POST['value'] ?? 0);
    $minPurchase = floatval($_POST['min_purchase'] ?? 0);
    $maxUses = intval($_POST['max_uses'] ?? 100);
    $publisherId = intval($_POST['publisher_id'] ?? 0);
    $expiresAt = sanitize($_POST['expires_at'] ?? '');
    if (!$code || $value <= 0) jsonResponse(['success' => false, 'message' => 'Invalid code or value']);
    if (!in_array($type, ['percentage', 'fixed'])) jsonResponse(['success' => false, 'message' => 'Invalid type']);
    $db->prepare("INSERT INTO coupons (code, type, value, min_purchase, max_uses, publisher_id, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)")
        ->execute([$code, $type, $value, $minPurchase, $maxUses, $publisherId ?: null, $expiresAt ?: null]);
    logAdmin($db, 'Coupon created', "Code: $code, Value: $value");
    jsonResponse(['success' => true, 'message' => 'Coupon created']);
}

function handleDeleteCoupon($db) {
    $couponId = intval($_POST['coupon_id'] ?? 0);
    if (!$couponId) jsonResponse(['success' => false, 'message' => 'Invalid coupon'], 400);
    $db->prepare("DELETE FROM coupons WHERE id = ?")->execute([$couponId]);
    logAdmin($db, 'Coupon deleted', "Coupon ID: $couponId");
    jsonResponse(['success' => true, 'message' => 'Coupon deleted']);
}

function handleSendBulkNotification($db) {
    $target = sanitize($_POST['target'] ?? '');
    $title = sanitize($_POST['title'] ?? '');
    $message = $_POST['message'] ?? '';
    if (!$title || !$message) jsonResponse(['success' => false, 'message' => 'Title and message required']);
    $where = '';
    if ($target === 'readers') $where = "WHERE role = 'reader'";
    elseif ($target === 'publishers') $where = "WHERE role = 'publisher'";
    elseif ($target === 'affiliates') $where = "WHERE role = 'affiliate'";
    $users = $db->query("SELECT id FROM users $where")->fetchAll();
    $count = 0;
    $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, 'admin')");
    foreach ($users as $u) {
        $stmt->execute([$u['id'], $title, $message]);
        $count++;
    }
    logAdmin($db, 'Bulk notification sent', "Target: $target, Title: $title, Recipients: $count");
    jsonResponse(['success' => true, 'message' => "Notification sent to $count user(s)"]);
}

function handleBulkUserAction($db) {
    $action = sanitize($_POST['bulk_action'] ?? '');
    $ids = $_POST['user_ids'] ?? '';
    $userIds = array_filter(array_map('intval', explode(',', $ids)));
    if (empty($userIds)) jsonResponse(['success' => false, 'message' => 'No users selected']);
    $placeholders = implode(',', array_fill(0, count($userIds), '?'));
    switch ($action) {
        case 'activate':
            $db->prepare("UPDATE users SET is_active = 1 WHERE id IN ($placeholders)")->execute($userIds);
            logAdmin($db, 'Bulk user activation', 'Users: ' . implode(',', $userIds));
            jsonResponse(['success' => true, 'message' => count($userIds) . ' user(s) activated']);
            break;
        case 'suspend':
            $db->prepare("UPDATE users SET is_active = 0 WHERE id IN ($placeholders)")->execute($userIds);
            logAdmin($db, 'Bulk user suspension', 'Users: ' . implode(',', $userIds));
            jsonResponse(['success' => true, 'message' => count($userIds) . ' user(s) suspended']);
            break;
        case 'delete':
            $db->prepare("DELETE FROM users WHERE id IN ($placeholders)")->execute($userIds);
            logAdmin($db, 'Bulk user deletion', 'Users: ' . implode(',', $userIds));
            jsonResponse(['success' => true, 'message' => count($userIds) . ' user(s) deleted']);
            break;
        default:
            jsonResponse(['success' => false, 'message' => 'Invalid bulk action'], 400);
    }
}

function handleExportCsv($db) {
    $type = sanitize($_POST['export_type'] ?? '');
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $type . '_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    switch ($type) {
        case 'users':
            fputcsv($output, ['ID', 'Name', 'Email', 'Role', 'Verified', 'Active', 'Joined']);
            $rows = $db->query("SELECT id, full_name, email, role, email_verified, is_active, created_at FROM users ORDER BY id")->fetchAll();
            foreach ($rows as $r) fputcsv($output, [$r['id'], $r['full_name'], $r['email'], $r['role'], $r['email_verified'] ? 'Yes' : 'No', $r['is_active'] ? 'Yes' : 'No', $r['created_at']]);
            break;
        case 'orders':
            fputcsv($output, ['Order #', 'Customer', 'Email', 'Total', 'Discount', 'Final', 'Status', 'Payment', 'Date']);
            $rows = $db->query("SELECT o.order_number, u.full_name, u.email, o.total_amount, o.discount_amount, o.final_amount, o.status, o.payment_status, o.created_at FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.id")->fetchAll();
            foreach ($rows as $r) fputcsv($output, [$r['order_number'], $r['full_name'], $r['email'], $r['total_amount'], $r['discount_amount'], $r['final_amount'], $r['status'], $r['payment_status'], $r['created_at']]);
            break;
        case 'books':
            fputcsv($output, ['ID', 'Title', 'Author', 'Price', 'Language', 'Stock', 'Active', 'Created']);
            $rows = $db->query("SELECT id, title, author, price, language, stock, is_active, created_at FROM books ORDER BY id")->fetchAll();
            foreach ($rows as $r) fputcsv($output, [$r['id'], $r['title'], $r['author'], $r['price'], $r['language'], $r['stock'], $r['is_active'] ? 'Yes' : 'No', $r['created_at']]);
            break;
        case 'transactions':
            fputcsv($output, ['Ref', 'Party', 'Type', 'Amount', 'Status', 'Date']);
            $rows = $db->query("
                SELECT o.order_number as ref, u.full_name as party, 'sale' as tx_type, o.final_amount as amount, o.payment_status as status, o.created_at as date FROM orders o JOIN users u ON o.user_id = u.id WHERE o.payment_status = 'completed'
                UNION ALL
                SELECT CONCAT('PP-', pp.id), p.name, 'publisher_payout', pp.amount, pp.status, pp.created_at FROM publisher_payouts pp JOIN publishers p ON pp.publisher_id = p.id
                UNION ALL
                SELECT CONCAT('AP-', ap.id), CONCAT('Affiliate #', a.referral_code), 'affiliate_payout', ap.amount, ap.status, ap.created_at FROM affiliate_payouts ap JOIN affiliates a ON ap.affiliate_id = a.id
                ORDER BY date DESC
            ")->fetchAll();
            foreach ($rows as $r) fputcsv($output, [$r['ref'], $r['party'], $r['tx_type'], $r['amount'], $r['status'], $r['date']]);
            break;
        default:
            jsonResponse(['success' => false, 'message' => 'Invalid export type'], 400);
    }
    fclose($output);
    logAdmin($db, 'CSV export', "Type: $type");
    exit;
}

function handleGetWithdrawals($db) {
    $statusFilter = sanitize($_POST['status'] ?? 'pending');
    $type = sanitize($_POST['type'] ?? '');
    $page = max(1, intval($_POST['page'] ?? 1));
    $perPage = 20;
    $rows = []; $total = 0;
    $where = "status = ?"; $params = [$statusFilter];
    if ($type === 'publisher' || !$type) {
        $count = $db->prepare("SELECT COUNT(*) FROM publisher_payouts WHERE $where");
        $count->execute($params);
        $total += (int)$count->fetchColumn();
        $offset = ($page - 1) * $perPage;
        $stmt = $db->prepare("SELECT pp.*, p.name as entity_name, u.full_name as owner_name, u.email, 'publisher' as type FROM publisher_payouts pp JOIN publishers p ON pp.publisher_id = p.id LEFT JOIN users u ON p.user_id = u.id WHERE $where ORDER BY pp.created_at DESC LIMIT ? OFFSET ?");
        $allParams = array_merge($params, [$perPage, $offset]);
        $stmt->execute($allParams);
        $rows = array_merge($rows, $stmt->fetchAll());
    }
    if ($type === 'affiliate' || !$type) {
        $count = $db->prepare("SELECT COUNT(*) FROM affiliate_payouts WHERE $where");
        $count->execute($params);
        $total += (int)$count->fetchColumn();
        $offset = ($page - 1) * $perPage;
        $stmt = $db->prepare("SELECT ap.*, a.referral_code as entity_name, u.full_name as owner_name, u.email, 'affiliate' as type FROM affiliate_payouts ap JOIN affiliates a ON ap.affiliate_id = a.id LEFT JOIN users u ON a.user_id = u.id WHERE $where ORDER BY ap.created_at DESC LIMIT ? OFFSET ?");
        $allParams = array_merge($params, [$perPage, $offset]);
        $stmt->execute($allParams);
        $rows = array_merge($rows, $stmt->fetchAll());
    }
    usort($rows, fn($a, $b) => strtotime($b['created_at']) - strtotime($a['created_at']));
    $rows = array_slice($rows, 0, $perPage);
    jsonResponse(['success' => true, 'data' => $rows, 'total' => $total, 'page' => $page]);
}

function handleApproveWithdrawal($db) {
    $id = intval($_POST['id'] ?? 0);
    $type = sanitize($_POST['type'] ?? 'publisher');
    if (!$id) jsonResponse(['success' => false, 'message' => 'Invalid withdrawal ID']);
    $table = $type === 'publisher' ? 'publisher_payouts' : 'affiliate_payouts';
    $stmt = $db->prepare("SELECT * FROM $table WHERE id = ? AND status = 'pending'");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) jsonResponse(['success' => false, 'message' => 'Withdrawal not found or already processed']);
    $db->prepare("UPDATE $table SET status = 'approved', processed_at = NOW() WHERE id = ?")->execute([$id]);
    logAdmin($db, 'Withdrawal approved', "$type ID: $id, Amount: {$row['amount']}");
    jsonResponse(['success' => true, 'message' => 'Withdrawal approved']);
}

function handleRejectWithdrawal($db) {
    $id = intval($_POST['id'] ?? 0);
    $type = sanitize($_POST['type'] ?? 'publisher');
    if (!$id) jsonResponse(['success' => false, 'message' => 'Invalid withdrawal ID']);
    $table = $type === 'publisher' ? 'publisher_payouts' : 'affiliate_payouts';
    $idField = $type === 'publisher' ? 'publisher_id' : 'affiliate_id';
    $entityTable = $type === 'publisher' ? 'publishers' : 'affiliates';
    $stmt = $db->prepare("SELECT * FROM $table WHERE id = ? AND status = 'pending'");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) jsonResponse(['success' => false, 'message' => 'Withdrawal not found or already processed']);
    $db->beginTransaction();
    $db->prepare("UPDATE $table SET status = 'cancelled', processed_at = NOW() WHERE id = ?")->execute([$id]);
    $db->prepare("UPDATE $entityTable SET withdrawable_balance = withdrawable_balance + ? WHERE id = ?")->execute([$row['amount'], $row[$idField]]);
    $db->commit();
    logAdmin($db, 'Withdrawal rejected', "$type ID: $id, Amount refunded: {$row['amount']}");
    jsonResponse(['success' => true, 'message' => 'Withdrawal rejected, balance refunded']);
}

function handleGetPayouts($db) {
    $statusFilter = sanitize($_POST['status'] ?? 'approved');
    $type = sanitize($_POST['type'] ?? '');
    $page = max(1, intval($_POST['page'] ?? 1));
    $perPage = 20;
    $rows = []; $total = 0;
    $where = "status = ?"; $params = [$statusFilter];
    if ($type === 'publisher' || !$type) {
        $count = $db->prepare("SELECT COUNT(*) FROM publisher_payouts WHERE $where");
        $count->execute($params);
        $total += (int)$count->fetchColumn();
        $stmt = $db->prepare("SELECT pp.*, p.name as entity_name, u.full_name as owner_name, 'publisher' as type FROM publisher_payouts pp JOIN publishers p ON pp.publisher_id = p.id LEFT JOIN users u ON p.user_id = u.id WHERE $where ORDER BY pp.created_at DESC LIMIT 50");
        $stmt->execute($params);
        $rows = array_merge($rows, $stmt->fetchAll());
    }
    if ($type === 'affiliate' || !$type) {
        $count = $db->prepare("SELECT COUNT(*) FROM affiliate_payouts WHERE $where");
        $count->execute($params);
        $total += (int)$count->fetchColumn();
        $stmt = $db->prepare("SELECT ap.*, a.referral_code as entity_name, u.full_name as owner_name, 'affiliate' as type FROM affiliate_payouts ap JOIN affiliates a ON ap.affiliate_id = a.id LEFT JOIN users u ON a.user_id = u.id WHERE $where ORDER BY ap.created_at DESC LIMIT 50");
        $stmt->execute($params);
        $rows = array_merge($rows, $stmt->fetchAll());
    }
    usort($rows, fn($a, $b) => strtotime($b['created_at']) - strtotime($a['created_at']));
    jsonResponse(['success' => true, 'data' => $rows, 'total' => $total]);
}

function handleMarkPayoutPaid($db) {
    $id = intval($_POST['id'] ?? 0);
    $type = sanitize($_POST['type'] ?? 'publisher');
    if (!$id) jsonResponse(['success' => false, 'message' => 'Invalid payout ID']);
    $table = $type === 'publisher' ? 'publisher_payouts' : 'affiliate_payouts';
    $stmt = $db->prepare("SELECT * FROM $table WHERE id = ? AND status = 'approved'");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) jsonResponse(['success' => false, 'message' => 'Payout not found or not approved']);
    $db->prepare("UPDATE $table SET status = 'paid', processed_at = NOW() WHERE id = ?")->execute([$id]);
    logAdmin($db, 'Payout marked paid', "$type ID: $id, Amount: {$row['amount']}");
    jsonResponse(['success' => true, 'message' => 'Payout marked as paid']);
}

function handleGetTransactions($db) {
    $page = max(1, intval($_POST['page'] ?? 1));
    $perPage = 30;
    $offset = ($page - 1) * $perPage;
    $union = [];
    $union[] = "SELECT o.order_number as ref, u.full_name as party, o.final_amount as amount, 'sale' as tx_type, o.payment_status as status, o.created_at as date FROM orders o JOIN users u ON o.user_id = u.id WHERE o.payment_status = 'completed'";
    $union[] = "SELECT CONCAT('PP-', pp.id) as ref, p.name as party, pp.amount, 'publisher_payout' as tx_type, pp.status as status, pp.created_at as date FROM publisher_payouts pp JOIN publishers p ON pp.publisher_id = p.id";
    $union[] = "SELECT CONCAT('AP-', ap.id) as ref, CONCAT('Affiliate #', a.referral_code) as party, ap.amount, 'affiliate_payout' as tx_type, ap.status as status, ap.created_at as date FROM affiliate_payouts ap JOIN affiliates a ON ap.affiliate_id = a.id";
    $union[] = "SELECT CONCAT('C-', c.id) as ref, CONCAT('Coupon ', c.code) as party, c.value as amount, 'coupon' as tx_type, 'used' as status, c.created_at as date FROM coupons c";
    $sql = "SELECT * FROM (" . implode(" UNION ALL ", $union) . ") t ORDER BY date DESC LIMIT ? OFFSET ?";
    $countSql = "SELECT COUNT(*) as total FROM (" . implode(" UNION ALL ", $union) . ") t";
    $total = (int)$db->query($countSql)->fetchColumn();
    $stmt = $db->prepare($sql);
    $stmt->execute([$perPage, $offset]);
    $rows = $stmt->fetchAll();
    $totalPages = ceil($total / $perPage);
    jsonResponse(['success' => true, 'data' => $rows, 'total' => $total, 'page' => $page, 'pages' => $totalPages]);
}
