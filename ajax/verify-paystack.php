<?php
require_once __DIR__ . '/../config/database.php';
session_start();
$reference = $_GET['reference'] ?? '';
if (!$reference) { echo "No reference provided"; exit; }
$parts = explode('-', $reference);
$second = $parts[1] ?? '';
if (!$second) { echo "Invalid reference"; exit; }

$url = "https://api.paystack.co/transaction/verify/" . urlencode($reference);
$ch = curl_init($url);
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . PAYSTACK_SECRET_KEY, 'Content-Type: application/json'], CURLOPT_TIMEOUT => 30]);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);
if ($httpCode !== 200) { echo "Verification failed"; exit; }
$data = json_decode($response, true);
if (!$data || !$data['status'] || $data['data']['status'] !== 'success') { echo "Payment not successful"; exit; }

$db = getDB();

if (ctype_digit($second)) {
    $orderId = (int)$second;
    $stmt = $db->prepare("SELECT user_id, affiliate_id FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $orderRow = $stmt->fetch();
    if (!$orderRow) { echo "Order not found"; exit; }
    $orderUserId = $orderRow['user_id'];
    $orderAffiliateId = $orderRow['affiliate_id'];

    $stmt = $db->prepare("UPDATE orders SET payment_status = 'completed', status = 'processing' WHERE id = ? AND payment_status = 'pending'");
    $stmt->execute([$orderId]);

    $stmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
    $stmt->execute([$orderUserId]);

    $stmt = $db->prepare("SELECT book_id, price FROM order_items WHERE order_id = ?");
    $stmt->execute([$orderId]);
    $orderItems = $stmt->fetchAll();
    $stmt = $db->prepare("INSERT IGNORE INTO purchases (user_id, book_id, order_id, price) VALUES (?, ?, ?, ?)");
    foreach ($orderItems as $item) {
        $stmt->execute([$orderUserId, $item['book_id'], $orderId, $item['price']]);
    }

    $stmt = $db->prepare("SELECT notes FROM orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $orderNotes = $stmt->fetchColumn();
    if ($orderNotes && preg_match('/Coupon: (\S+)/', $orderNotes, $m)) {
        $stmt = $db->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE code = ?");
        $stmt->execute([$m[1]]);
    }
    unset($_SESSION['applied_coupon']);

    $stmt = $db->prepare("SELECT COUNT(*) FROM affiliate_referrals WHERE order_id = ?");
    $stmt->execute([$orderId]);
    $alreadyCredited = (int)$stmt->fetchColumn() > 0;

    if (!$alreadyCredited && $orderAffiliateId) {
        $stmt = $db->prepare("SELECT id, referral_code FROM affiliates WHERE id = ?");
        $stmt->execute([$orderAffiliateId]);
        $orderAff = $stmt->fetch();
        if ($orderAff) {
            $stmt = $db->prepare("SELECT SUM(commission_amount) as total_comm FROM order_items WHERE order_id = ? AND item_type = 'affiliate'");
            $stmt->execute([$orderId]);
            $commRow = $stmt->fetch();
            $totalCommission = round((float)($commRow['total_comm'] ?? 0), 2);
            if ($totalCommission > 0) {
                $stmt = $db->prepare("INSERT INTO affiliate_referrals (affiliate_id, referral_id, order_id, commission_amount, status) VALUES (?, ?, ?, ?, 'pending')");
                $stmt->execute([$orderAff['id'], $orderUserId, $orderId, $totalCommission]);
                $stmt = $db->prepare("UPDATE affiliates SET referral_count = referral_count + 1, total_earnings = total_earnings + ?, withdrawable_balance = withdrawable_balance + ? WHERE id = ?");
                $stmt->execute([$totalCommission, $totalCommission, $orderAff['id']]);
            }
        }
    }

    header("Location: /egpbooks/pages/order-confirmation.php?order_id=" . $orderId . "&reference=" . urlencode($reference));
    exit;
}

$pendingKey = $second;
$pending = $_SESSION['pending_paystack'][$pendingKey] ?? null;
if (!$pending) { echo "Session expired. Please try purchasing again."; exit; }

$orderNum = $pending['order_number'];
$notes = $pending['notes'];
$stmt = $db->prepare("INSERT INTO orders (user_id, order_number, total_amount, discount_amount, final_amount, net_amount, affiliate_id, payment_method, payment_status, status, notes) VALUES (?, ?, ?, ?, ?, ?, ?, 'paystack', 'completed', 'processing', ?)");
$stmt->execute([$pending['user_id'], $orderNum, $pending['total_amount'], $pending['discount_amount'], $pending['final_amount'], $pending['net_amount'], $pending['affiliate_id'], $notes]);
$orderId = $db->lastInsertId();
$orderUserId = $pending['user_id'];
$orderAffiliateId = $pending['affiliate_id'];

$stmt = $db->prepare("INSERT INTO order_items (order_id, book_id, title, quantity, price, affiliate_ref, item_type, commission_amount) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
foreach ($pending['items'] as $d) {
    $stmt->execute([$orderId, $d['book_id'], $d['title'], $d['quantity'], $d['price'], $d['affiliate_ref'], $d['item_type'], $d['commission_amount']]);
}

$stmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
$stmt->execute([$orderUserId]);

$stmt = $db->prepare("INSERT IGNORE INTO purchases (user_id, book_id, order_id, price) VALUES (?, ?, ?, ?)");
foreach ($pending['items'] as $d) {
    $stmt->execute([$orderUserId, $d['book_id'], $orderId, $d['price']]);
}

if ($notes && preg_match('/Coupon: (\S+)/', $notes, $m)) {
    $stmt = $db->prepare("UPDATE coupons SET used_count = used_count + 1 WHERE code = ?");
    $stmt->execute([$m[1]]);
}
unset($_SESSION['applied_coupon']);

$stmt = $db->prepare("SELECT COUNT(*) FROM affiliate_referrals WHERE order_id = ?");
$stmt->execute([$orderId]);
$alreadyCredited = (int)$stmt->fetchColumn() > 0;

if (!$alreadyCredited && $orderAffiliateId) {
    $stmt = $db->prepare("SELECT id, referral_code FROM affiliates WHERE id = ?");
    $stmt->execute([$orderAffiliateId]);
    $orderAff = $stmt->fetch();
    if ($orderAff) {
        $totalCommission = 0;
        foreach ($pending['items'] as $d) $totalCommission += $d['commission_amount'];
        $totalCommission = round($totalCommission, 2);
        if ($totalCommission > 0) {
            $stmt = $db->prepare("INSERT INTO affiliate_referrals (affiliate_id, referral_id, order_id, commission_amount, status) VALUES (?, ?, ?, ?, 'pending')");
            $stmt->execute([$orderAff['id'], $orderUserId, $orderId, $totalCommission]);
            $stmt = $db->prepare("UPDATE affiliates SET referral_count = referral_count + 1, total_earnings = total_earnings + ?, withdrawable_balance = withdrawable_balance + ? WHERE id = ?");
            $stmt->execute([$totalCommission, $totalCommission, $orderAff['id']]);
        }
    }
}

unset($_SESSION['pending_paystack'][$pendingKey]);
header("Location: /egpbooks/pages/order-confirmation.php?order_id=" . $orderId . "&reference=" . urlencode($reference));
exit;
