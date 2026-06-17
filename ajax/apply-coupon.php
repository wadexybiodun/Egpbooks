<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    jsonResponse(['success' => false, 'message' => 'Please log in first']);
}

$code = strtoupper(sanitize($_POST['code'] ?? ''));
$action = sanitize($_POST['action'] ?? 'apply');

if ($action === 'remove') {
    unset($_SESSION['applied_coupon']);
    jsonResponse(['success' => true, 'message' => 'Coupon removed', 'remove' => true]);
}

if (!$code) {
    jsonResponse(['success' => false, 'message' => 'Please enter a coupon code']);
}

$userId = $_SESSION['user_id'];
$db = getDB();

$stmt = $db->prepare("SELECT * FROM coupons WHERE code = ?");
$stmt->execute([$code]);
$coupon = $stmt->fetch();

if (!$coupon) {
    jsonResponse(['success' => false, 'message' => 'Invalid coupon code']);
}

if (!$coupon['is_active']) {
    jsonResponse(['success' => false, 'message' => 'This coupon is no longer active']);
}

if ($coupon['expires_at'] && strtotime($coupon['expires_at']) < time()) {
    jsonResponse(['success' => false, 'message' => 'This coupon has expired']);
}

if ($coupon['max_uses'] > 0 && (int)$coupon['used_count'] >= (int)$coupon['max_uses']) {
    jsonResponse(['success' => false, 'message' => 'This coupon has reached its usage limit']);
}

$stmt = $db->prepare("SELECT ci.id, ci.book_id, ci.quantity, ci.price, b.discount_price FROM cart_items ci JOIN cart c ON ci.cart_id = c.id JOIN books b ON ci.book_id = b.id WHERE c.user_id = ?");
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

if (!$cartItems) {
    jsonResponse(['success' => false, 'message' => 'Your cart is empty']);
}

$subtotal = 0;
$cartBookIds = [];
foreach ($cartItems as $item) {
    $unitPrice = ($item['discount_price'] && $item['discount_price'] < $item['price']) ? $item['discount_price'] : $item['price'];
    $subtotal += $unitPrice * $item['quantity'];
    $cartBookIds[] = $item['book_id'];
}

if ($coupon['min_purchase'] > 0 && $subtotal < $coupon['min_purchase']) {
    jsonResponse(['success' => false, 'message' => 'Minimum purchase of ₦' . number_format($coupon['min_purchase']) . ' required']);
}

$stmt = $db->prepare("SELECT book_id FROM book_coupons WHERE coupon_id = ?");
$stmt->execute([$coupon['id']]);
$restrictedBooks = $stmt->fetchAll(PDO::FETCH_COLUMN);

if (!empty($restrictedBooks)) {
    $eligible = array_intersect($cartBookIds, $restrictedBooks);
    if (empty($eligible)) {
        jsonResponse(['success' => false, 'message' => 'This coupon does not apply to items in your cart']);
    }
}

if ($coupon['type'] === 'percentage') {
    $discount = $subtotal * ($coupon['value'] / 100);
    if ($discount > $subtotal) $discount = $subtotal;
} else {
    $discount = min($coupon['value'], $subtotal);
}

$totalAfterDiscount = $subtotal - $discount;

$_SESSION['applied_coupon'] = [
    'id' => $coupon['id'],
    'code' => $coupon['code'],
    'type' => $coupon['type'],
    'value' => $coupon['value'],
    'discount' => $discount,
];

jsonResponse([
    'success' => true,
    'message' => 'Coupon applied! You saved ₦' . number_format($discount),
    'code' => $coupon['code'],
    'discount' => $discount,
    'discount_formatted' => $coupon['type'] === 'percentage' ? $coupon['value'] . '%' : '₦' . number_format($coupon['value']),
    'total' => $totalAfterDiscount,
    'total_formatted' => '₦' . number_format($totalAfterDiscount),
]);
