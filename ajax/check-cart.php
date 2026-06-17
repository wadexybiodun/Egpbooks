<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
session_start();
try {
    if (!isset($_SESSION['user_id'])) jsonResponse(['success' => false, 'ids' => []]);
    $userId = $_SESSION['user_id'];
    $db = getDB();
    $stmt = $db->prepare("SELECT ci.book_id FROM cart_items ci JOIN cart c ON c.id = ci.cart_id WHERE c.user_id = ?");
    $stmt->execute([$userId]);
    $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
    jsonResponse(['success' => true, 'ids' => array_map('intval', $ids)]);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'ids' => []]);
}
