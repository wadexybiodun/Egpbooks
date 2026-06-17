<?php
if (!isset($pageTitle)) $pageTitle = 'Admin';
$activeSection = $activeSection ?? '';
// Detect current file for sidebar highlighting
$currentFile = basename($_SERVER['PHP_SELF']);
$sectionMap = [
    'index.php' => 'dashboard',
    'users.php' => 'users',
    'user-edit.php' => 'users',
    'books.php' => 'books',
    'book-edit.php' => 'books',
    'book-add.php' => 'books',
    'categories.php' => 'categories',
    'orders.php' => 'orders',
    'order-detail.php' => 'orders',
    'publishers.php' => 'publishers',
    'publisher-edit.php' => 'publishers',
    'affiliates.php' => 'affiliates',
    'reviews.php' => 'reviews',
    'coupons.php' => 'coupons',
    'withdrawals.php' => 'withdrawals',
    'payouts.php' => 'payouts',
    'transactions.php' => 'transactions',
    'notifications.php' => 'notifications',
    'settings.php' => 'settings',
];
if (!$activeSection) $activeSection = $sectionMap[$currentFile] ?? 'dashboard';
function navItem($file, $icon, $label, $group = '') {
    global $activeSection;
    $isActive = $activeSection === ($group ?: preg_replace('/\.php$/', '', $file));
    return '<a href="/egpbooks/admin/' . $file . '" class="' . ($isActive ? 'active' : '') . '">' . $icon . ' ' . $label . '</a>';
}
function navHeader($label) {
    return '<div style="border-top:1px solid var(--border);margin-top:8px;padding-top:12px;padding-left:14px;font-size:.75rem;color:var(--text-light);font-weight:600;text-transform:uppercase;letter-spacing:1px;">' . $label . '</div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> | EGPBooks Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/egpbooks/assets/css/style.css?v=<?= time() ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <style>
        .progress-bar { position:fixed; top:0; left:0; height:4px; background:#000; width:0%; opacity:0; z-index:9999; transition:opacity 0.3s ease; box-shadow:0 0 10px rgba(0,0,0,0.4); }
        .progress-bar.active { opacity:1; }
        .admin-badge { background:var(--gold); color:var(--dark); padding:2px 10px; border-radius:20px; font-size:.7rem; font-weight:700; }
        .role-badge { font-size:.7rem; padding:2px 10px; border-radius:20px; font-weight:600; display:inline-block; }
        .role-badge.admin { background:#e74c3c; color:#fff; }
        .role-badge.publisher { background:var(--green-light); color:var(--green-dark); }
        .role-badge.reader { background:rgba(66,133,244,.15); color:#4285f4; }
        .role-badge.affiliate { background:rgba(255,140,0,.15); color:var(--orange); }
        .action-bar { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:15px; margin-bottom:20px; }
        .action-bar h2 { font-size:1.2rem; }
        .search-form { display:flex; gap:10px; flex-wrap:wrap; align-items:end; }
        .search-form input, .search-form select { padding:8px 12px; border:2px solid var(--border); border-radius:var(--radius-sm); font-size:.85rem; }
        .pagination { display:flex; gap:6px; justify-content:center; margin-top:20px; flex-wrap:wrap; }
        .pagination a, .pagination span { padding:8px 14px; border:1px solid var(--border); border-radius:6px; font-size:.85rem; font-weight:600; text-decoration:none; color:var(--text); }
        .pagination a:hover { border-color:var(--gold); }
        .pagination .active { background:var(--gold); border-color:var(--gold); color:var(--dark); }
        .filter-bar { display:flex; gap:12px; flex-wrap:wrap; align-items:end; margin-bottom:20px; padding:15px; background:var(--white); border-radius:var(--radius); box-shadow:var(--shadow); }
        .filter-bar label { font-size:.78rem; font-weight:600; display:block; margin-bottom:3px; }
        .detail-grid { display:grid; grid-template-columns:1fr 1fr; gap:15px; }
        .detail-grid .field { padding:10px 0; border-bottom:1px solid #f0f0f0; }
        .detail-grid .field label { font-size:.78rem; color:var(--text-light); display:block; }
        .detail-grid .field span { font-weight:600; font-size:.9rem; }
        .inline-form { display:inline; }
        .btn-icon { padding:6px 10px; font-size:.8rem; }
        .badge-count { display:inline-flex; align-items:center; justify-content:center; min-width:20px; height:20px; background:var(--gold); color:var(--dark); border-radius:10px; font-size:.65rem; font-weight:700; padding:0 6px; }
        @media (max-width:768px) {
            .detail-grid { grid-template-columns:1fr; }
            .search-form { flex-direction:column; }
            .search-form input, .search-form select { width:100%; }
            .action-bar { flex-direction:column; align-items:stretch; }
        }
    </style>
</head>
<body>
<div id="progressBar" class="progress-bar"></div>
<nav class="navbar">
    <div class="container">
        <a href="/EGPBooks/index.php" class="nav-brand"><img src="/egpbooks/logoegp.png" alt="EGPBOOKS" style="height:40px;"> <span style="font-weight:800;font-size:1.4rem;color:var(--dark);">EGPBOOKS</span></a>
        <div class="nav-links">
            <a href="/egpbooks/index.php">Home</a>
            <a href="/egpbooks/admin/index.php" class="active">Admin</a>
            <a href="#" onclick="logoutUser();return false;" style="color:#e74c3c;">Logout</a>
        </div>
        <button class="sidebar-toggle-nav" id="sidebarToggle" onclick="toggleSidebar()">☰</button>
    </div>
</nav>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<main class="dashboard-layout">
    <aside class="dashboard-sidebar" id="dashboardSidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?= strtoupper(substr($userName, 0, 1)) ?></div>
            <div><strong><?= htmlspecialchars($userName) ?></strong><span class="admin-badge">Admin</span></div>
        </div>
        <nav class="sidebar-nav">
            <?= navItem('index.php', '📊', 'Dashboard') ?>
            <?= navHeader('👥 Management') ?>
            <?= navItem('users.php', '👤', 'Users') ?>
            <?= navItem('publishers.php', '🏪', 'Publishers') ?>
            <?= navItem('affiliates.php', '🔗', 'Affiliates') ?>
            <?= navHeader('📚 Content') ?>
            <?= navItem('books.php', '📖', 'Books') ?>
            <?= navItem('categories.php', '🏷️', 'Categories') ?>
            <?= navItem('reviews.php', '⭐', 'Reviews') ?>
            <?= navHeader('💰 Sales') ?>
            <?= navItem('orders.php', '🛒', 'Orders') ?>
            <?= navItem('withdrawals.php', '💸', 'Withdrawals') ?>
            <?= navItem('payouts.php', '💰', 'Payouts') ?>
            <?= navItem('transactions.php', '🧾', 'Transactions') ?>
            <?= navItem('coupons.php', '🎟️', 'Coupons') ?>
            <?= navHeader('⚙️ System') ?>
            <?= navItem('notifications.php', '🔔', 'Notifications') ?>
            <?= navItem('settings.php', '⚙️', 'Settings') ?>
            <a href="#" onclick="logoutUser();return false;" style="color:#e74c3c;border-top:1px solid var(--border);margin-top:8px;padding-top:15px;">🚪 Logout</a>
        </nav>
    </aside>
    <div class="dashboard-content">
