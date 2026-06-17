<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
session_start();
try {
    if (!isset($_SESSION['user_id'])) jsonResponse(['success' => false, 'message' => 'Please login'], 401);
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $user = $db->prepare("SELECT email, full_name FROM users WHERE id = ?");
    $user->execute([$userId]);
    $userData = $user->fetch();
    if (!$userData) jsonResponse(['success' => false, 'message' => 'User not found'], 400);
    $email = $userData['email'];
    $stmt = $db->prepare("SELECT c.id as cart_id, ci.id as item_id, ci.book_id, ci.quantity, ci.price, ci.affiliate_ref, b.title FROM cart c JOIN cart_items ci ON c.id = ci.cart_id JOIN books b ON ci.book_id = b.id WHERE c.user_id = ?");
    $stmt->execute([$userId]);
    $items = $stmt->fetchAll();
    if (!$items) jsonResponse(['success' => false, 'message' => 'Cart is empty'], 400);
    $total = 0;
    foreach ($items as $item) $total += $item['price'] * $item['quantity'];
    if ($total <= 0) jsonResponse(['success' => false, 'message' => 'Invalid total'], 400);
    $discount = 0;
    $couponCode = null;
    if (isset($_SESSION['applied_coupon'])) {
        $c = $_SESSION['applied_coupon'];
        if ($c['type'] === 'percentage') {
            $discount = $total * ($c['value'] / 100);
            if ($discount > $total) $discount = $total;
        } else {
            $discount = min($c['value'], $total);
        }
        $couponCode = $c['code'];
    }

    $affiliateId = null;
    $affiliateCode = null;
    $stmt = $db->prepare("SELECT DISTINCT ci.affiliate_ref FROM cart_items ci JOIN cart c ON ci.cart_id = c.id WHERE c.user_id = ? AND ci.affiliate_ref IS NOT NULL LIMIT 1");
    $stmt->execute([$userId]);
    $refCode = $stmt->fetchColumn();
    if ($refCode) {
        $stmt = $db->prepare("SELECT id, user_id, referral_code, commission_rate FROM affiliates WHERE referral_code = ? AND is_active = 1");
        $stmt->execute([$refCode]);
        $affiliate = $stmt->fetch();
        if ($affiliate && (int)$affiliate['user_id'] !== (int)$userId) {
            $affiliateId = $affiliate['id'];
            $affiliateCode = $affiliate['referral_code'];
        }
    }

    $commBookIds = [];
    if ($affiliateCode !== null) {
        foreach ($items as $item) {
            if ($item['affiliate_ref'] === $affiliateCode) {
                $commBookIds[] = $item['book_id'];
            }
        }
    }
    $commMap = [];
    if ($commBookIds) {
        $ph = implode(',', array_fill(0, count($commBookIds), '?'));
        $stmt = $db->prepare("SELECT id, commission_type, commission_value FROM books WHERE id IN ($ph)");
        $stmt->execute($commBookIds);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) $commMap[$row['id']] = $row;
    }

    $customerAmount = $total - $discount;
    $netAmount = $customerAmount;
    $orderItemsData = [];
    foreach ($items as $item) {
        $isAffiliate = $affiliateCode !== null && $item['affiliate_ref'] === $affiliateCode;
        $comm = 0;
        if ($isAffiliate) {
            $cb = $commMap[$item['book_id']] ?? null;
            if ($cb && (float)$cb['commission_value'] > 0) {
                $comm = $cb['commission_type'] === 'fixed'
                    ? (float)$cb['commission_value'] * (int)$item['quantity']
                    : (float)$item['price'] * (float)$cb['commission_value'] / 100 * (int)$item['quantity'];
                $comm = round($comm, 2);
            }
        }
        $orderItemsData[] = [
            'book_id' => $item['book_id'],
            'title' => $item['title'],
            'quantity' => $item['quantity'],
            'price' => $item['price'],
            'affiliate_ref' => $item['affiliate_ref'],
            'item_type' => $isAffiliate ? 'affiliate' : 'direct',
            'commission_amount' => $comm,
        ];
        $netAmount -= $comm;
    }
    if ($netAmount < 0) $netAmount = 0;

    $pendingKey = bin2hex(random_bytes(8));
    $reference = 'EGP-' . $pendingKey . '-' . time();
    $pending = [
        'user_id' => $userId,
        'order_number' => 'EGP-' . strtoupper(substr(uniqid(), -8)),
        'total_amount' => $total,
        'discount_amount' => $discount,
        'final_amount' => $customerAmount,
        'net_amount' => $netAmount,
        'affiliate_id' => $affiliateId,
        'notes' => $couponCode ? "Coupon: $couponCode" : '',
        'items' => $orderItemsData,
    ];
    $_SESSION['pending_paystack'][$pendingKey] = $pending;
    jsonResponse(['success' => true, 'reference' => $reference, 'amount' => $customerAmount * 100, 'email' => $email]);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
