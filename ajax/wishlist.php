<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
session_start();
try {
    if (!isset($_SESSION['user_id'])) jsonResponse(['success' => false, 'message' => 'Please login'], 401);
    if (empty($_POST['book_id'])) jsonResponse(['success' => false, 'message' => 'Missing book ID'], 400);
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $bookId = (int)($_POST['book_id']);
    $stmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? AND book_id = ?");
    $stmt->execute([$userId, $bookId]);
    $existing = $stmt->fetch();
    if ($existing) {
        $stmt = $db->prepare("DELETE FROM wishlist WHERE id = ?");
        $stmt->execute([$existing['id']]);
        jsonResponse(['added' => false]);
    } else {
        $stmt = $db->prepare("INSERT INTO wishlist (user_id, book_id) VALUES (?, ?)");
        $stmt->execute([$userId, $bookId]);
        jsonResponse(['added' => true]);
    }
} catch (Exception $e) {
    error_log('Wishlist Error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Server error'], 500);
}
