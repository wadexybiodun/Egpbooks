<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
session_start();
try {
    if (!isset($_SESSION['user_id'])) jsonResponse(['success' => false, 'message' => 'Please login'], 401);
    $itemId = (int)($_POST['item_id'] ?? 0);
    if (!$itemId) jsonResponse(['success' => false, 'message' => 'Invalid item'], 400);
    $db = getDB();
    $stmt = $db->prepare("DELETE FROM cart_items WHERE id = ?");
    $stmt->execute([$itemId]);
    jsonResponse(['success' => true]);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Server error'], 500);
}
