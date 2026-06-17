<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
session_start();
if (!isset($_SESSION['user_id'])) jsonResponse(['success' => false, 'message' => 'Please login'], 401);
$userId = $_SESSION['user_id'];
$bookId = intval($_POST['book_id'] ?? 0);
$rating = intval($_POST['rating'] ?? 0);
$comment = trim($_POST['comment'] ?? '');
if (!$bookId || $rating < 1 || $rating > 5) jsonResponse(['success' => false, 'message' => 'Invalid data'], 400);
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM purchases WHERE user_id = ? AND book_id = ?");
    $stmt->execute([$userId, $bookId]);
    if (!$stmt->fetchColumn()) jsonResponse(['success' => false, 'message' => 'You must purchase this book before reviewing'], 403);
    $stmt = $db->prepare("INSERT INTO reviews (user_id, book_id, rating, comment, is_approved) VALUES (?, ?, ?, ?, 1) ON DUPLICATE KEY UPDATE rating = VALUES(rating), comment = VALUES(comment), is_approved = 1");
    $stmt->execute([$userId, $bookId, $rating, $comment]);
    $stmt = $db->prepare("UPDATE books SET avg_rating = (SELECT COALESCE(AVG(rating), 0) FROM reviews WHERE book_id = ?), review_count = (SELECT COUNT(*) FROM reviews WHERE book_id = ?) WHERE id = ?");
    $stmt->execute([$bookId, $bookId, $bookId]);
    jsonResponse(['success' => true, 'message' => 'Review submitted successfully']);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
