<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
session_start();
if (!isset($_SESSION['user_id'])) jsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
$db = getDB();
$cartItemId = (int)($_POST['cart_item_id'] ?? 0);
$quantity = max(1, min(99, (int)($_POST['quantity'] ?? 1)));
$stmt = $db->prepare("UPDATE cart_items ci JOIN cart c ON ci.cart_id = c.id SET ci.quantity = ? WHERE ci.id = ? AND c.user_id = ?");
$stmt->execute([$quantity, $cartItemId, $_SESSION['user_id']]);
jsonResponse(['success' => true]);
