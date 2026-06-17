<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
if (!isset($_SESSION['user_id'])) jsonResponse(['success' => false, 'message' => 'Please login'], 401);
$db = getDB();
$userId = $_SESSION['user_id'];
$fullName = sanitize($_POST['full_name'] ?? '');
$email = sanitize($_POST['email'] ?? '');
$phone = sanitize($_POST['phone'] ?? '');
$address = sanitize($_POST['address'] ?? '');
$notes = sanitize($_POST['notes'] ?? '');
$paymentMethod = sanitize($_POST['payment_method'] ?? 'cash');
$cartItems = getUserCart($userId);
$cartTotal = getCartTotal($userId);
if (empty($cartItems) || $cartTotal['count'] == 0) jsonResponse(['success' => false, 'message' => 'Cart is empty']);
$orderNumber = generateOrderNumber();
$shippingAddress = "$fullName, $phone, $address";
$db->beginTransaction();
try {
    $affiliateId = null;
    $affiliateCode = null;
    $refCode = null;
    foreach ($cartItems as $ci) {
        if (!empty($ci['affiliate_ref'])) { $refCode = $ci['affiliate_ref']; break; }
    }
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
        foreach ($cartItems as $ci) {
            if ($ci['affiliate_ref'] === $affiliateCode) {
                $commBookIds[] = $ci['book_id'];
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

    $netAmount = $cartTotal['total'];
    $orderItemsData = [];
    foreach ($cartItems as $ci) {
        $isAffiliate = $affiliateCode !== null && $ci['affiliate_ref'] === $affiliateCode;
        $comm = 0;
        if ($isAffiliate) {
            $cb = $commMap[$ci['book_id']] ?? null;
            if ($cb && (float)$cb['commission_value'] > 0) {
                $comm = $cb['commission_type'] === 'fixed'
                    ? (float)$cb['commission_value'] * (int)$ci['quantity']
                    : (float)$ci['price'] * (float)$cb['commission_value'] / 100 * (int)$ci['quantity'];
                $comm = round($comm, 2);
            }
        }
        $orderItemsData[] = [
            'book_id' => $ci['book_id'],
            'title' => $ci['title'],
            'quantity' => $ci['quantity'],
            'price' => $ci['price'],
            'affiliate_ref' => $ci['affiliate_ref'],
            'item_type' => $isAffiliate ? 'affiliate' : 'direct',
            'commission_amount' => $comm,
        ];
        $netAmount -= $comm;
    }
    if ($netAmount < 0) $netAmount = 0;

    $stmt = $db->prepare("INSERT INTO orders (user_id, order_number, total_amount, final_amount, net_amount, affiliate_id, payment_method, shipping_address, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $orderNumber, $cartTotal['total'], $cartTotal['total'], $netAmount, $affiliateId, $paymentMethod, $shippingAddress, $notes]);
    $orderId = $db->lastInsertId();
    $stmt = $db->prepare("INSERT INTO order_items (order_id, book_id, title, quantity, price, affiliate_ref, item_type, commission_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($orderItemsData as $d) {
        $stmt->execute([$orderId, $d['book_id'], $d['title'], $d['quantity'], $d['price'], $d['affiliate_ref'], $d['item_type'], $d['commission_amount']]);
    }
    $stmt = $db->prepare("DELETE ci FROM cart_items ci JOIN cart c ON ci.cart_id = c.id WHERE c.user_id = ?");
    $stmt->execute([$userId]);
    addNotification($userId, 'Order Placed!', "Order #$orderNumber has been placed successfully.", 'order');

    $totalCommission = 0;
    foreach ($orderItemsData as $d) $totalCommission += $d['commission_amount'];
    $hasAffiliateItems = $affiliateId && $totalCommission > 0;
    if ($hasAffiliateItems) {
        $stmt = $db->prepare("INSERT INTO affiliate_referrals (affiliate_id, referral_id, order_id, commission_amount, status) VALUES (?, ?, ?, ?, 'pending')");
        $stmt->execute([$affiliateId, $userId, $orderId, $totalCommission]);
        $stmt = $db->prepare("UPDATE affiliates SET referral_count = referral_count + 1, total_earnings = total_earnings + ?, withdrawable_balance = withdrawable_balance + ? WHERE id = ?");
        $stmt->execute([$totalCommission, $totalCommission, $affiliateId]);
    }
    $db->commit();
    jsonResponse(['success' => true, 'message' => 'Order placed!', 'redirect' => '/egpbooks/pages/dashboard.php']);
} catch (Exception $e) {
    $db->rollBack();
    jsonResponse(['success' => false, 'message' => 'Checkout failed. Please try again.']);
}
