<?php
$siteName = 'EGPBooks';
$siteTagline = 'Egypt\'s Premier Online Bookstore';
$baseUrl = 'http://localhost/egpbooks';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="EGPBooks - Egypt's Premier Online Bookstore. Discover, read, and shop thousands of books across all genres.">
    <meta name="keywords" content="books, bookstore, Egypt, online books, reading, education">
    <meta name="author" content="EGPBooks">
    <meta property="og:title" content="<?= $siteName ?> - <?= $siteTagline ?>">
    <meta property="og:description" content="Egypt's Premier Online Bookstore. Find your next great read.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= $baseUrl ?>">
    <meta name="theme-color" content="#1a1a2e">
    <link rel="canonical" href="<?= $baseUrl . $_SERVER['REQUEST_URI'] ?>">
    <title><?= isset($pageTitle) ? $pageTitle . ' | ' . $siteName : $siteName . ' - ' . $siteTagline ?></title>
    <link rel="stylesheet" href="/egpbooks/assets/css/style.css">
</head>
<body>
<?php require_once __DIR__ . '/../config/database.php'; ?>
<?php require_once __DIR__ . '/functions.php'; ?>
<?php
session_start();
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['full_name'] ?? '';
$userRole = $_SESSION['role'] ?? '';
?>
