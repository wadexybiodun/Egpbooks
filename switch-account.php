<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
session_start();
$role = $_GET['role'] ?? '';
$dashboards = ['reader' => '/egpbooks/reader/dashboard.php', 'publisher' => '/egpbooks/publisher/dashboard.php', 'affiliate' => '/egpbooks/affiliate/dashboard.php'];
if (!isset($_SESSION['user_id']) || !isset($dashboards[$role])) {
    header("Location: /egpbooks/pages/login.php");
    exit;
}
$db = getDB();
$stmt = $db->prepare("SELECT id, full_name, email FROM users WHERE email = (SELECT email FROM users WHERE id = ?) AND role = ? AND is_active = 1 LIMIT 1");
$stmt->execute([$_SESSION['user_id'], $role]);
$targetUser = $stmt->fetch();
if ($targetUser) {
    $_SESSION['user_id'] = $targetUser['id'];
    $_SESSION['full_name'] = $targetUser['full_name'];
    $_SESSION['email'] = $targetUser['email'];
}
$_SESSION['role'] = $role;
header("Location: " . $dashboards[$role]);
exit;
