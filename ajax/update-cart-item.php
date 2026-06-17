<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
session_start();
try {
    if (!isset($_SESSION['user_id'])) jsonResponse(['success' => false, 'message' => 'Please login'], 401);
    $itemId = (int)($_POST['item_id'] ?? 0);
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));
    if (!$itemId) jsonResponse(['success' => false, 'message' => 'Invalid item'], 400);
    $db = getDB();
    $stmt = $db->prepare("UPDATE cart_items SET quantity = ? WHERE id = ?");
    $stmt->execute([$quantity, $itemId]);
    jsonResponse(['success' => true]);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Server error'], 500);
}
