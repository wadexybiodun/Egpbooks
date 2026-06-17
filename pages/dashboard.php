<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
$role = $_SESSION['role'] ?? 'reader';
$map = ['reader' => '/egpbooks/reader/dashboard.php', 'publisher' => '/egpbooks/publisher/dashboard.php', 'affiliate' => '/egpbooks/affiliate/dashboard.php'];
header("Location: " . ($map[$role] ?? '/egpbooks/reader/dashboard.php'));
exit;
