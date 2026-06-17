<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
$query = $_SERVER['QUERY_STRING'] ?? '';
$separator = $query ? '?' : '';
header("Location: /egpbooks/publisher/dashboard.php{$separator}{$query}");
exit;
