<?php
session_start();
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    session_destroy();
    header('Location: /egpbooks/admin/login.php');
    exit;
}
$userName = $_SESSION['full_name'] ?? 'Admin';
$userId = $_SESSION['user_id'];
require_once __DIR__ . '/db.php';
$db = getDB();
