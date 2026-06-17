<?php
function addNotification($userId, $title, $message, $type = 'general') {
    $db = getDB();
    $stmt = $db->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$userId, $title, $message, $type]);
}
function getUserOrders($userId, $limit = 5) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->execute([$userId, $limit]);
    return $stmt->fetchAll();
}
function getUserNotifications($userId, $limit = 5) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ?");
    $stmt->execute([$userId, $limit]);
    return $stmt->fetchAll();
}
function getUnreadNotificationCount($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}
function getUserWishlist($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM wishlist WHERE user_id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}
function getUserCart($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT ci.id, ci.book_id, ci.quantity, ci.price, ci.affiliate_ref, b.title, b.author, b.cover_image, b.slug, b.discount_price, b.file_format FROM cart_items ci JOIN cart c ON ci.cart_id = c.id JOIN books b ON ci.book_id = b.id WHERE c.user_id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function getCartTotal($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COALESCE(SUM(ci.quantity), 0) as count, COALESCE(SUM(ci.quantity * ci.price), 0) as total FROM cart c JOIN cart_items ci ON c.id = ci.cart_id WHERE c.user_id = ?");
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: ['count' => 0, 'total' => 0];
}
function getPublisherBooks($publisherId, $search = '', $status = '', $categoryId = '', $page = 0, $perPage = 10) {
    $db = getDB();
    if (!$search && !$status && !$categoryId && !$page) {
        $stmt = $db->prepare("SELECT b.*, COALESCE(AVG(r.rating), 0) as avg_rating FROM books b LEFT JOIN reviews r ON b.id = r.book_id WHERE b.publisher_id = ? GROUP BY b.id");
        $stmt->execute([$publisherId]);
        return $stmt->fetchAll();
    }
    $where = "b.publisher_id = ?";
    $params = [$publisherId];
    if ($search) {
        $where .= " AND (b.title LIKE ? OR b.author LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    if ($status === 'active') {
        $where .= " AND b.is_active = 1";
    } elseif ($status === 'inactive') {
        $where .= " AND b.is_active = 0";
    }
    if ($categoryId) {
        $where .= " AND b.id IN (SELECT book_id FROM book_categories WHERE category_id = ?)";
        $params[] = intval($categoryId);
    }
    $countStmt = $db->prepare("SELECT COUNT(*) FROM books b WHERE $where");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();
    $offset = ($page - 1) * $perPage;
    $stmt = $db->prepare("SELECT b.*, COALESCE(AVG(r.rating), 0) as avg_rating FROM books b LEFT JOIN reviews r ON b.id = r.book_id WHERE $where GROUP BY b.id ORDER BY b.created_at DESC LIMIT ? OFFSET ?");
    $allParams = array_merge($params, [$perPage, $offset]);
    $stmt->execute($allParams);
    return ['books' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'perPage' => $perPage, 'pages' => ceil($total / $perPage)];
}
function getUserPurchases($userId, $limit = 5) {
    $db = getDB();
    $stmt = $db->prepare("SELECT p.*, b.title, b.author, b.cover_image, b.slug, b.avg_rating, b.review_count FROM purchases p JOIN books b ON p.book_id = b.id WHERE p.user_id = ? AND p.id = (SELECT MAX(p2.id) FROM purchases p2 WHERE p2.user_id = ? AND p2.book_id = p.book_id) ORDER BY p.created_at DESC LIMIT ?");
    $stmt->execute([$userId, $userId, $limit]);
    return $stmt->fetchAll();
}
function getPurchaseCount($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(DISTINCT book_id) FROM purchases WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (int)$stmt->fetchColumn();
}
function getAffiliateStats($userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM affiliates WHERE user_id = ?");
    $stmt->execute([$userId]);
    $affiliate = $stmt->fetch();
    if (!$affiliate) return false;
    $stmt = $db->prepare("SELECT COUNT(*) FROM affiliate_referrals WHERE affiliate_id = ?");
    $stmt->execute([$affiliate['id']]);
    $affiliate['referral_count'] = (int)$stmt->fetchColumn();
    return $affiliate;
}

