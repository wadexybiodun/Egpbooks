<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
try {
    if (!isset($_SESSION['user_id'])) jsonResponse(['success' => false, 'message' => 'Please login first'], 401);
    $userId = $_SESSION['user_id'];
    $bookId = (int)($_POST['book_id'] ?? 0);
    if (!$bookId) jsonResponse(['success' => false, 'message' => 'Invalid book ID'], 400);
    $action = $_POST['action'] ?? 'add';
    $ref = sanitize($_POST['ref'] ?? '');
    $db = getDB();
    if ($action === 'remove') {
        $stmt = $db->prepare("DELETE ci FROM cart_items ci JOIN cart c ON c.id = ci.cart_id WHERE c.user_id = ? AND ci.book_id = ?");
        $stmt->execute([$userId, $bookId]);
        jsonResponse(['success' => true, 'message' => 'Removed from cart', 'removed' => true]);
        exit;
    }
    $stmt = $db->prepare("SELECT id FROM cart WHERE user_id = ?");
    $stmt->execute([$userId]);
    $cart = $stmt->fetch();
    if (!$cart) {
        $stmt = $db->prepare("INSERT INTO cart (user_id) VALUES (?)");
        $stmt->execute([$userId]);
        $cartId = $db->lastInsertId();
    } else $cartId = $cart['id'];
    $stmt = $db->prepare("SELECT id FROM cart_items WHERE cart_id = ? AND book_id = ?");
    $stmt->execute([$cartId, $bookId]);
    $existing = $stmt->fetch();
    $stmt = $db->prepare("SELECT price, discount_price, is_active FROM books WHERE id = ?");
    $stmt->execute([$bookId]);
    $book = $stmt->fetch();
    if (!$book || !$book['is_active']) jsonResponse(['success' => false, 'message' => 'Book not found']);
    if ($existing) {
        jsonResponse(['success' => true, 'message' => 'Already in cart']);
    }
    $price = $book['discount_price'] ?? $book['price'];
    $stmt = $db->prepare("INSERT INTO cart_items (cart_id, book_id, quantity, price, affiliate_ref) VALUES (?, ?, 1, ?, ?)");
    $stmt->execute([$cartId, $bookId, $price, $ref ?: null]);
    jsonResponse(['success' => true, 'message' => 'Added to cart']);
} catch (Exception $e) {
    error_log('Add to cart error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Server error'], 500);
}
