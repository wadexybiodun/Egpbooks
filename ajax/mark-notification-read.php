<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
session_start();
if (!isset($_SESSION['user_id'])) jsonResponse(['success' => false], 401);
$db = getDB();
$id = (int)($_POST['id'] ?? 0);
$stmt = $db->prepare("UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?");
$stmt->execute([$id, $_SESSION['user_id']]);
jsonResponse(['success' => true]);
