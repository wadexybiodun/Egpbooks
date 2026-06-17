<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
session_start();
if (!isset($_SESSION['user_id'])) jsonResponse(['count' => 0]);
$db = getDB();
$stmt = $db->prepare("SELECT COALESCE(SUM(ci.quantity), 0) as count FROM cart_items ci JOIN cart c ON ci.cart_id = c.id WHERE c.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$result = $stmt->fetch();
jsonResponse(['count' => (int)$result['count']]);
