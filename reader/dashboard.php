<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: /egpbooks/pages/login.php?redirect=reader/dashboard.php"); exit; }
try { $db = getDB(); $stmt = $db->prepare("SELECT role FROM users WHERE id = ?"); $stmt->execute([$_SESSION['user_id']]); $userRow = $stmt->fetch(); $dbRole = $userRow['role'] ?? 'reader'; } catch (Exception $e) { $dbRole = $_SESSION['role'] ?? 'reader'; }
$roleRedirects = ['publisher' => '/egpbooks/publisher/dashboard.php', 'affiliate' => '/egpbooks/affiliate/dashboard.php'];
if (isset($roleRedirects[$dbRole]) && ($_SESSION['role'] ?? '') !== 'reader') { header("Location: " . $roleRedirects[$dbRole]); exit; }
$isLoggedIn = true;
$userName = $_SESSION['full_name'] ?? '';
$userRole = $_SESSION['role'] ?? '';
$userId = $_SESSION['user_id'];
$userEmail = $_SESSION['email'] ?? '';

$orders = []; $notifications = []; $unreadCount = 0; $wishlistItems = []; $cartTotal = ['count' => 0, 'total' => 0]; $cartItems = [];
try { $orders = getUserOrders($userId, 5); } catch (Exception $e) { error_log('Orders: ' . $e->getMessage()); }
try { $notifications = getUserNotifications($userId, 5); } catch (Exception $e) { error_log('Notifications: ' . $e->getMessage()); }
try { $unreadCount = getUnreadNotificationCount($userId); } catch (Exception $e) { error_log('Unread: ' . $e->getMessage()); }
try { $wishlistItems = getUserWishlist($userId); } catch (Exception $e) { error_log('Wishlist: ' . $e->getMessage()); }
try { $cartTotal = getCartTotal($userId); } catch (Exception $e) { error_log('Cart: ' . $e->getMessage()); }
try { $cartItems = getUserCart($userId); } catch (Exception $e) { error_log('CartItems: ' . $e->getMessage()); }
$purchasedBooks = []; $purchaseCount = 0; $libraryBooks = []; $categories = [];
try { $purchasedBooks = getUserPurchases($userId, 5); } catch (Exception $e) { error_log('Purchases: ' . $e->getMessage()); }
try { $purchaseCount = getPurchaseCount($userId); } catch (Exception $e) { error_log('PurchaseCount: ' . $e->getMessage()); }
try { $libraryBooks = getUserPurchases($userId, 999); } catch (Exception $e) { error_log('Library: ' . $e->getMessage()); }
try { $db = getDB(); $stmt = $db->query("SELECT id, name, slug FROM categories WHERE is_active = 1 ORDER BY name"); $categories = $stmt->fetchAll(); } catch (Exception $e) { error_log('Categories: ' . $e->getMessage()); }
$totalSpent = 0;
$monthlySpending = [];
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT COALESCE(SUM(price), 0) FROM purchases WHERE user_id = ?");
    $stmt->execute([$userId]);
    $totalSpent = (float)$stmt->fetchColumn();
    $stmt = $db->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(price) as total FROM purchases WHERE user_id = ? GROUP BY month ORDER BY month ASC");
    $stmt->execute([$userId]);
    $monthlySpending = $stmt->fetchAll();
} catch (Exception $e) { error_log('Spending: ' . $e->getMessage()); }
$libCategory = $_GET['category'] ?? '';
$libSearch = $_GET['search'] ?? '';
$bookId = intval($_GET['id'] ?? 0);
$viewBook = null;
$userReview = null;
$reviews = [];
$authorBooks = [];
if ($bookId) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM books WHERE id = ? AND is_active = 1");
        $stmt->execute([$bookId]);
        $viewBook = $stmt->fetch();
        if ($viewBook) {
            $stmt = $db->prepare("SELECT * FROM reviews WHERE user_id = ? AND book_id = ?");
            $stmt->execute([$userId, $bookId]);
            $userReview = $stmt->fetch();
            $stmt = $db->prepare("SELECT r.*, u.full_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.book_id = ? AND r.is_approved = 1 ORDER BY r.created_at DESC");
            $stmt->execute([$bookId]);
            $reviews = $stmt->fetchAll();
            $stmt = $db->prepare("SELECT id, title, slug, cover_image, price, discount_price FROM books WHERE author = ? AND id != ? AND is_active = 1 LIMIT 6");
            $stmt->execute([$viewBook['author'], $bookId]);
            $authorBooks = $stmt->fetchAll();
        }
    } catch (Exception $e) { error_log('Book detail: ' . $e->getMessage()); }
}
if ($libCategory) {
    $filtered = [];
    $db = getDB();
    foreach ($libraryBooks as $b) {
        $bcat = $db->prepare("SELECT COUNT(*) FROM book_categories WHERE book_id = ? AND category_id = ?");
        $bcat->execute([$b['book_id'], $libCategory]);
        if ($bcat->fetchColumn()) $filtered[] = $b;
    }
    $libraryBooks = $filtered;
}
if ($libSearch) {
    $libraryBooks = array_filter($libraryBooks, function($b) use ($libSearch) {
        return stripos($b['title'], $libSearch) !== false || stripos($b['author'], $libSearch) !== false;
    });
}

$hasPublisher = false;
$hasAffiliate = false;
$defaultLanding = '';
$otherAccounts = [];
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM publishers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $hasPublisher = (bool)$stmt->fetch();
    $stmt = $db->prepare("SELECT id FROM affiliates WHERE user_id = ?");
    $stmt->execute([$userId]);
    $hasAffiliate = (bool)$stmt->fetch();
    $stmt = $db->prepare("SELECT default_landing FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $defaultLanding = $stmt->fetchColumn() ?: '';
} catch (Exception $e) {}
$allLinks = [
    'publisher' => ['role' => 'publisher', 'label' => '📖 Publisher', 'url' => '/egpbooks/publisher/dashboard.php', 'has' => $hasPublisher],
    'affiliate' => ['role' => 'affiliate', 'label' => '🔗 Affiliate', 'url' => '/egpbooks/affiliate/dashboard.php', 'has' => $hasAffiliate],
];
foreach ($allLinks as $key => $link) {
    if ($link['has']) $otherAccounts[] = $link;
}

$section = $_GET['section'] ?? 'dashboard';
$allowed = ['dashboard', 'cart', 'wishlist', 'library', 'book', 'notifications', 'profile', 'settings'];
if (!in_array($section, $allowed)) $section = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> | EGPBooks</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/egpbooks/assets/css/style.css?v=<?= time() ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
    <script>pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';</script>
    <style>
        .progress-bar {
            position: fixed;
            top: 0;
            left: 0;
            height: 4px;
            background: #000;
            width: 0%;
            opacity: 0;
            z-index: 9999;
            transition: opacity 0.3s ease;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.4);
        }
        .progress-bar.active {
            opacity: 1;
        }
        @media (max-width: 768px) {
            .dash-book-detail { grid-template-columns: 1fr !important; }
            .dash-review-grid { grid-template-columns: 1fr !important; }
            .dash-book-detail-cover { max-width: 220px; margin: 0 auto; }
            .dash-header h1 { font-size: 1.2rem !important; }
            .dash-header p { font-size: 0.8rem !important; }
            .dash-filter-form { flex-direction: column !important; }
            .dash-filter-form input,
            .dash-filter-form select { width: 100% !important; min-width: unset !important; }
            .stats-row .stat-card { min-width: 140px !important; }
            .dashboard-content { padding: 15px !important; }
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
            <a href="/egpbooks/pages/books.php">Books</a>
            <a href="/egpbooks/pages/cart.php">Cart 🛒</a>
            <a href="/egpbooks/reader/dashboard.php" class="active">Dashboard</a>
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
            <div><strong><?= htmlspecialchars($userName) ?></strong><span>Reader</span></div>
        </div>
        <nav class="sidebar-nav">
            <a href="?section=dashboard" class="<?= $section === 'dashboard' ? 'active' : '' ?>">📊 Dashboard</a>
            <div style="border-top:1px solid var(--border);margin-top:8px;padding-top:12px;padding-left:14px;font-size:.75rem;color:var(--text-light);font-weight:600;text-transform:uppercase;letter-spacing:1px;">📚 My Library</div>
            <a href="?section=cart" class="<?= $section === 'cart' ? 'active' : '' ?>">🛒 Cart</a>
            <a href="?section=wishlist" class="<?= $section === 'wishlist' ? 'active' : '' ?>">❤️ Wishlist</a>
            <a href="?section=library" class="<?= $section === 'library' ? 'active' : '' ?>">📖 Library</a>
            <div style="border-top:1px solid var(--border);margin-top:8px;padding-top:12px;padding-left:14px;font-size:.75rem;color:var(--text-light);font-weight:600;text-transform:uppercase;letter-spacing:1px;">⚙️ Account</div>
            <a href="?section=notifications" class="<?= $section === 'notifications' ? 'active' : '' ?>">🔔 Notifications</a>
            <a href="?section=profile" class="<?= $section === 'profile' ? 'active' : '' ?>">👤 Profile</a>
            <a href="?section=settings" class="<?= $section === 'settings' ? 'active' : '' ?>">⚙️ Settings</a>
            <?php if ($otherAccounts): ?>
            <div style="border-top:1px solid var(--border);margin-top:8px;padding-top:12px;padding-left:14px;font-size:.75rem;color:var(--text-light);font-weight:600;text-transform:uppercase;letter-spacing:1px;">Switch Account</div>
            <?php foreach ($otherAccounts as $acc): ?>
            <a href="/egpbooks/switch-account.php?role=<?= $acc['role'] ?>"><?= $acc['label'] ?></a>
            <?php endforeach; ?>
            <?php endif; ?>
            <a href="#" onclick="logoutUser();return false;" style="color:#e74c3c;border-top:1px solid var(--border);margin-top:8px;padding-top:15px;">🚪 Logout</a>
        </nav>
    </aside>
    <div class="dashboard-content">
        <?php if ($section === 'dashboard'): ?>
        <div class="dashboard-header">
            <h1>Welcome, <?= htmlspecialchars(explode(' ', $userName)[0]) ?>! 👋</h1>
            <p>Here's what's happening with your account</p>
        </div>
        <div class="stats-row">
            <div class="stat-card"><div class="stat-icon gold">📚</div><div class="stat-info"><h3><?= $cartTotal['count'] ?? 0 ?></h3><p>Cart Items</p></div></div>
            <div class="stat-card"><div class="stat-icon green">📚</div><div class="stat-info"><h3><?= $purchaseCount ?></h3><p>My Books</p></div></div>
            <div class="stat-card"><div class="stat-icon orange">❤️</div><div class="stat-info"><h3><?= count($wishlistItems) ?></h3><p>Wishlist</p></div></div>
            <div class="stat-card"><div class="stat-icon blue">🔔</div><div class="stat-info"><h3><?= $unreadCount ?></h3><p>Notifications</p></div></div>
            <div class="stat-card"><div class="stat-icon" style="background:rgba(46,204,113,0.12);">💰</div><div class="stat-info"><h3>₦<?= number_format($totalSpent) ?></h3><p>Total Spent</p></div></div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:25px;">
            <div style="background:var(--white);border-radius:var(--radius);padding:25px;box-shadow:var(--shadow);">
                <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">Recent Books</h3>
                <?php if ($purchasedBooks): ?>
                    <?php foreach (array_slice($purchasedBooks, 0, 3) as $book): ?>
                        <div style="display:flex;justify-content:space-between;align-items:center;padding:12px 0;border-bottom:1px solid #f0f0f0;">
                            <div style="display:flex;align-items:center;gap:12px;">
                                <div style="width:40px;height:55px;background:linear-gradient(135deg,#e8d5b7,#d4af37);border-radius:6px;overflow:hidden;flex-shrink:0;display:flex;align-items:center;justify-content:center;font-size:1.2rem;">
                                    <?php if ($book['cover_image']): ?><img src="/egpbooks/<?= htmlspecialchars($book['cover_image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;"><?php else: ?>📖<?php endif; ?>
                                </div>
                                <div><strong style="font-size:0.85rem;"><?= htmlspecialchars($book['title']) ?></strong><p style="font-size:0.8rem;color:var(--text-light);"><?= htmlspecialchars($book['author']) ?></p></div>
                            </div>
                            <a href="?section=book&id=<?= $book['book_id'] ?>" style="font-size:0.8rem;color:var(--gold);font-weight:600;text-decoration:none;">Read →</a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?><p style="color:var(--text-light);">No books purchased yet. <a href="/egpbooks/pages/books.php" class="btn btn-sm btn-primary" style="margin-top:10px;">Browse Books</a></p><?php endif; ?>
            </div>
            <div style="background:var(--white);border-radius:var(--radius);padding:25px;box-shadow:var(--shadow);">
                <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">Recent Notifications</h3>
                <div id="notificationsContainer">
                    <?php if ($notifications): ?>
                        <?php foreach (array_slice($notifications, 0, 4) as $notif): ?>
                            <div style="padding:10px 0;border-bottom:1px solid #f0f0f0;<?= !$notif['is_read'] ? 'border-left:3px solid var(--gold);padding-left:10px;' : '' ?>"><strong style="font-size:0.85rem;"><?= htmlspecialchars($notif['title']) ?></strong><p style="font-size:0.8rem;color:var(--text-light);"><?= timeAgo($notif['created_at']) ?></p></div>
                        <?php endforeach; ?>
                    <?php else: ?><p style="color:var(--text-light);">No notifications yet.</p><?php endif; ?>
                </div>
            </div>
        </div>
        <?php if ($monthlySpending): ?>
        <div style="margin-top:25px;background:var(--white);border-radius:var(--radius);padding:25px;box-shadow:var(--shadow);">
            <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:20px;">📊 Spending Overview</h3>
            <div style="position:relative;height:280px;">
                <canvas id="spendingChart"></canvas>
            </div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var ctx = document.getElementById('spendingChart').getContext('2d');
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: [<?php foreach ($monthlySpending as $m): ?>'<?= $m['month'] ?>',<?php endforeach; ?>],
                    datasets: [{
                        label: 'Spending (₦)',
                        data: [<?php foreach ($monthlySpending as $m): ?><?= $m['total'] ?>,<?php endforeach; ?>],
                        backgroundColor: 'rgba(212,175,55,0.7)',
                        borderColor: 'rgba(212,175,55,1)',
                        borderWidth: 2,
                        borderRadius: 6,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: function(ctx) { return '₦' + Number(ctx.raw).toLocaleString(); }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(0,0,0,0.05)' },
                            ticks: {
                                callback: function(v) { return '₦' + v.toLocaleString(); }
                            }
                        },
                        x: {
                            grid: { display: false }
                        }
                    }
                }
            });
        });
        </script>
        <?php endif; ?>
        <?php elseif ($section === 'cart'): ?>
        <div class="dashboard-header"><h1>Cart</h1><p>Items in your shopping cart</p></div>
        <?php if ($cartItems): ?>
        <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;margin-bottom:20px;">
            <div style="display:flex;flex-direction:column;gap:15px;">
                <?php foreach ($cartItems as $item):
                    $price = $item['discount_price'] > 0 ? $item['discount_price'] : $item['price'];
                    $subtotal = $price * $item['quantity'];
                ?>
                <div style="display:flex;gap:15px;align-items:center;padding:15px;background:var(--bg);border-radius:var(--radius-sm);">
                    <div style="width:60px;height:80px;background:var(--white);border-radius:6px;overflow:hidden;flex-shrink:0;">
                        <?php if ($item['cover_image']): ?>
                        <img src="/egpbooks/<?= htmlspecialchars($item['cover_image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                        <?php else: ?>
                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:1.5rem;color:var(--text-light);">📖</div>
                        <?php endif; ?>
                    </div>
                    <div style="flex:1;min-width:0;">
                        <strong style="font-size:.9rem;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($item['title']) ?></strong>
                        <span style="font-size:.78rem;color:var(--text-light);display:block;"><?= htmlspecialchars($item['author']) ?></span>
                        <span style="font-size:.78rem;color:var(--text-light);display:block;">Qty: <?= $item['quantity'] ?></span>
                        <?php if (!empty($item['affiliate_ref'])): ?>
                        <span style="display:inline-block;margin-top:3px;font-size:.7rem;background:rgba(255,215,0,.2);color:#b8860b;padding:2px 8px;border-radius:10px;font-weight:600;">🔗 Affiliate</span>
                        <?php else: ?>
                        <span style="display:inline-block;margin-top:3px;font-size:.7rem;background:rgba(34,139,34,.1);color:var(--green-dark);padding:2px 8px;border-radius:10px;font-weight:600;">🛒 Direct</span>
                        <?php endif; ?>
                    </div>
                    <div style="text-align:right;flex-shrink:0;">
                        <strong style="color:var(--green-dark);font-size:1rem;display:block;">₦ <?= number_format($subtotal, 2) ?></strong>
                        <span style="font-size:.72rem;color:var(--text-light);">₦ <?= number_format($price, 2) ?> ea</span>
                    </div>
                    <button class="btn btn-sm btn-outline" style="border-color:#e74c3c;color:#e74c3c;flex-shrink:0;" onclick="removeCartItem(<?= $item['book_id'] ?>, this)">✕</button>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-top:20px;margin-top:20px;border-top:2px solid var(--border);">
                <strong style="font-size:1rem;">Total: <span style="color:var(--green-dark);font-size:1.3rem;">₦ <?= number_format($cartTotal['total'], 2) ?></span></strong>
                <a href="/egpbooks/pages/checkout.php" class="btn btn-primary btn-lg">Proceed to Checkout →</a>
            </div>
        </div>
        <?php else: ?>
        <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:40px;text-align:center;">
            <span style="font-size:3rem;display:block;margin-bottom:10px;">🛒</span>
            <h3 style="margin-bottom:8px;">Your cart is empty</h3>
            <p style="color:var(--text-light);margin-bottom:20px;">Browse books and add items to your cart.</p>
            <a href="/egpbooks/pages/books.php" class="btn btn-primary">Browse Books</a>
        </div>
        <?php endif; ?>
        <?php elseif ($section === 'wishlist'): ?>
        <div class="dashboard-header"><h1>Wishlist</h1><p>Books you've saved for later</p></div>
        <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
            <?php if ($wishlistItems): ?>
            <?php foreach ($wishlistItems as $item): ?>
            <div style="display:flex;align-items:center;gap:15px;padding:15px 0;border-bottom:1px solid #f0f0f0;">
                <div style="width:50px;height:50px;background:var(--bg);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;">📖</div>
                <div><strong>Book #<?= $item['book_id'] ?></strong></div>
            </div>
            <?php endforeach; ?>
            <?php else: ?><p style="color:var(--text-light);">Your wishlist is empty.</p><?php endif; ?>
        </div>
        <?php elseif ($section === 'library'): ?>
        <div class="dashboard-header"><h1>Library</h1><p>Your purchased books</p></div>
        <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;margin-bottom:25px;">
            <form method="GET" class="dash-filter-form" style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
                <input type="hidden" name="section" value="library">
                <input type="text" name="search" placeholder="Search by title or author..." value="<?= htmlspecialchars($libSearch) ?>" style="flex:1;min-width:180px;padding:10px 14px;border:2px solid var(--border);border-radius:10px;font-size:0.85rem;font-weight:500;">
                <select name="category" style="padding:10px 14px;border:2px solid var(--border);border-radius:10px;font-size:0.85rem;font-weight:500;">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $libCategory == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary" style="padding:10px 20px;">Filter</button>
                <?php if ($libCategory || $libSearch): ?>
                <a href="?section=library" class="btn btn-outline" style="padding:10px 20px;">Clear</a>
                <?php endif; ?>
            </form>
        </div>
        <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
            <?php if ($libraryBooks): ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:20px;">
                <?php foreach ($libraryBooks as $book): ?>
                <div style="border:1px solid var(--border);border-radius:12px;overflow:hidden;transition:all 0.25s;display:flex;flex-direction:column;">
                    <a href="?section=book&id=<?= $book['book_id'] ?>" style="height:200px;background:linear-gradient(135deg,#e8d5b7,#d4af37);display:flex;align-items:center;justify-content:center;font-size:3rem;overflow:hidden;">
                        <?php if ($book['cover_image']): ?>
                        <img src="/egpbooks/<?= htmlspecialchars($book['cover_image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                        <?php else: ?>📖<?php endif; ?>
                    </a>
                    <div style="padding:14px;flex:1;display:flex;flex-direction:column;">
                        <a href="?section=book&id=<?= $book['book_id'] ?>" style="font-size:0.9rem;font-weight:700;color:var(--dark);text-decoration:none;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?= htmlspecialchars($book['title']) ?></a>
                        <span style="font-size:0.78rem;color:var(--text-light);margin-top:4px;"><?= htmlspecialchars($book['author']) ?></span>
                        <span style="font-size:0.8rem;color:var(--gold);margin-top:4px;"><?php $ar = round((float)($book['avg_rating'] ?? 0)); ?><?= $ar > 0 ? str_repeat('★', min(5, $ar)) : '☆☆☆☆☆' ?><span style="color:var(--text-light);font-size:0.75rem;"> (<?= $book['review_count'] ?? 0 ?>)</span></span>
                        <a href="?section=book&id=<?= $book['book_id'] ?>" class="btn btn-sm btn-primary" style="margin-top:auto;align-self:flex-start;margin-top:10px;">Read</a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <p style="color:var(--text-light);">No books found. <a href="/egpbooks/pages/books.php" class="btn btn-sm btn-primary" style="margin-top:10px;">Browse Books</a></p>
            <?php endif; ?>
            <div style="text-align:center;margin-top:30px;padding-top:20px;border-top:1px solid var(--border);">
                <a href="/egpbooks/pages/books.php" class="btn btn-primary btn-lg" style="padding:14px 40px;">See More Books →</a>
            </div>
        </div>
        <?php elseif ($section === 'book' && $viewBook): ?>
        <div class="dashboard-header">
            <a href="?section=library" style="font-size:0.85rem;color:var(--gold);text-decoration:none;font-weight:600;">← Back to Library</a>
            <h1 style="margin-top:8px;"><?= htmlspecialchars($viewBook['title']) ?></h1>
            <p>by <?= htmlspecialchars($viewBook['author']) ?></p>
        </div>
        <div class="dash-book-detail" style="display:grid;grid-template-columns:280px 1fr;gap:30px;align-items:start;">
            <div class="dash-book-detail-cover" style="border-radius:12px;overflow:hidden;background:linear-gradient(135deg,#e8d5b7,#d4af37);box-shadow:var(--shadow);">
                <?php if ($viewBook['cover_image']): ?>
                <img src="/egpbooks/<?= htmlspecialchars($viewBook['cover_image']) ?>" alt="" style="width:100%;display:block;">
                <?php else: ?>
                <div style="height:350px;display:flex;align-items:center;justify-content:center;font-size:5rem;">📖</div>
                <?php endif; ?>
            </div>
            <div>
                <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
                    <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">About this Book</h3>
                    <p style="color:var(--text-light);line-height:1.7;"><?= nl2br(htmlspecialchars($viewBook['description'] ?? 'No description available.')) ?></p>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;margin-top:20px;padding-top:20px;border-top:1px solid var(--border);">
                        <div><span style="font-size:0.8rem;color:var(--text-light);">Price</span><br><strong style="color:var(--green-dark);font-size:1.2rem;">₦<?= number_format($viewBook['price']) ?></strong></div>
                        <div><span style="font-size:0.8rem;color:var(--text-light);">Language</span><br><strong><?= htmlspecialchars($viewBook['language'] ?? 'English') ?></strong></div>
                        <div><span style="font-size:0.8rem;color:var(--text-light);">Pages</span><br><strong><?= $viewBook['page_count'] ?? 'N/A' ?></strong></div>
                        <div><span style="font-size:0.8rem;color:var(--text-light);">Format</span><br><strong><?= strtoupper($viewBook['file_format'] ?? 'PDF') ?></strong></div>
                        <div><span style="font-size:0.8rem;color:var(--text-light);">Rating</span><br><strong style="color:var(--gold);"><?= str_repeat('★', min(5, max(0, round((float)($viewBook['avg_rating'] ?? 0))))) ?></strong> <span style="font-size:0.8rem;color:var(--text-light);">(<?= $viewBook['review_count'] ?? 0 ?>)</span></div>
                    </div>
                </div>
                <?php if ($viewBook['file_url']): ?>
                <div style="margin-top:20px;display:flex;gap:12px;flex-wrap:wrap;">
                    <?php
                    $fmt = strtolower($viewBook['file_format'] ?? '');
                    if ($fmt === 'mp3' || $fmt === 'audio'): ?>
                    <button class="btn btn-primary btn-lg" style="flex:1;cursor:pointer;" onclick="openAudioPlayer()">🎧 Listen to Audio</button>
                    <?php elseif ($fmt === 'mp4' || $fmt === 'mov' || $fmt === 'avi' || $fmt === 'mkv' || $fmt === 'webm' || $fmt === 'video'): ?>
                    <button class="btn btn-primary btn-lg" style="flex:1;cursor:pointer;" onclick="openVideoPlayer()">🎬 Watch Video</button>
                    <?php elseif ($fmt === 'pdf'): ?>
                    <button class="btn btn-primary btn-lg" style="flex:1;cursor:pointer;" onclick="openPdfReader()">📖 Read Book</button>
                    <?php else: ?>
                    <a href="/egpbooks/<?= htmlspecialchars($viewBook['file_url']) ?>" class="btn btn-primary btn-lg" target="_blank" style="flex:1;">📖 Read Book</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div id="audioPlayerOverlay" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.85);z-index:9999;justify-content:center;align-items:center;">
            <div style="background:var(--white);border-radius:16px;padding:30px;max-width:500px;width:90%;box-shadow:0 20px 60px rgba(0,0,0,.5);position:relative;">
                <button onclick="closeAudioPlayer()" style="position:absolute;top:12px;right:16px;background:none;border:none;font-size:1.5rem;cursor:pointer;color:var(--text-light);">✕</button>
                <div style="text-align:center;margin-bottom:20px;">
                    <?php if ($viewBook['cover_image']): ?>
                    <img src="/egpbooks/<?= htmlspecialchars($viewBook['cover_image']) ?>" alt="" style="width:120px;height:160px;object-fit:cover;border-radius:12px;box-shadow:0 4px 15px rgba(0,0,0,.2);margin-bottom:12px;">
                    <?php endif; ?>
                    <h3 style="font-size:1.1rem;margin-bottom:4px;"><?= htmlspecialchars($viewBook['title']) ?></h3>
                    <p style="font-size:.85rem;color:var(--text-light);"><?= htmlspecialchars($viewBook['author']) ?></p>
                </div>
                <?php
                $audioUrl = '/egpbooks/' . $viewBook['file_url'];
                $audioExt = strtolower(pathinfo($viewBook['file_url'], PATHINFO_EXTENSION));
                $mimeTypes = ['mp3'=>'audio/mpeg','wav'=>'audio/wav','ogg'=>'audio/ogg','aac'=>'audio/aac','flac'=>'audio/flac'];
                $mime = $mimeTypes[$audioExt] ?? 'audio/mpeg';
                ?>
                <audio controls style="width:100%;" id="audioPlayer">
                    <source src="<?= $audioUrl ?>" type="<?= $mime ?>">
                    Your browser does not support the audio element.
                </audio>
                <div style="margin-top:20px;padding-top:16px;border-top:1px solid var(--border);text-align:center;">
                    <button onclick="closeAudioPlayer();document.getElementById('reviewSection').scrollIntoView({behavior:'smooth'})" class="btn btn-primary" style="padding:10px 24px;">⭐ Rate & Review this Book</button>
                </div>
            </div>
        </div>

        <div id="videoPlayerOverlay" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.9);z-index:9999;justify-content:center;align-items:center;">
            <div style="background:var(--white);border-radius:16px;padding:25px;max-width:800px;width:92%;box-shadow:0 20px 60px rgba(0,0,0,.5);position:relative;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
                    <h3 style="font-size:1rem;"><?= htmlspecialchars($viewBook['title']) ?></h3>
                    <button onclick="closeVideoPlayer()" style="background:none;border:none;font-size:1.5rem;cursor:pointer;color:var(--text-light);">✕</button>
                </div>
                <?php
                $videoUrl = '/egpbooks/' . $viewBook['file_url'];
                $videoExt = strtolower(pathinfo($viewBook['file_url'], PATHINFO_EXTENSION));
                $mimeVideoTypes = ['mp4'=>'video/mp4','mov'=>'video/quicktime','avi'=>'video/x-msvideo','mkv'=>'video/x-matroska','webm'=>'video/webm'];
                $videoMime = $mimeVideoTypes[$videoExt] ?? 'video/mp4';
                ?>
                <div style="border-radius:10px;overflow:hidden;background:#000;">
                    <video controls style="width:100%;display:block;max-height:65vh;" id="videoPlayer">
                        <source src="<?= $videoUrl ?>" type="<?= $videoMime ?>">
                        Your browser does not support the video element.
                    </video>
                </div>
                <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--border);text-align:center;">
                    <button onclick="closeVideoPlayer();document.getElementById('reviewSection').scrollIntoView({behavior:'smooth'})" class="btn btn-primary" style="padding:10px 24px;">✎ Rate & Review this Book</button>
                </div>
            </div>
        </div>

        <div id="pdfReaderOverlay" style="display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.9);z-index:9999;justify-content:center;align-items:center;">
            <div style="background:var(--white);border-radius:16px;padding:20px;max-width:1300px;width:95%;max-height:98vh;box-shadow:0 20px 60px rgba(0,0,0,.5);position:relative;display:flex;flex-direction:column;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;flex-shrink:0;">
                    <h3 style="font-size:1rem;max-width:40%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($viewBook['title']) ?></h3>
                    <div style="display:flex;gap:16px;align-items:center;">
                        <div style="display:flex;gap:4px;align-items:center;font-size:0.8rem;color:var(--text-light);">
                            <button onclick="pdfZoomOut()" title="Zoom out" style="background:none;border:1px solid var(--border);border-radius:4px;cursor:pointer;padding:2px 6px;font-size:0.9rem;">−</button>
                            <span id="pdfZoomLabel" style="min-width:36px;text-align:center;font-weight:600;">100%</span>
                            <button onclick="pdfZoomIn()" title="Zoom in" style="background:none;border:1px solid var(--border);border-radius:4px;cursor:pointer;padding:2px 6px;font-size:0.9rem;">+</button>
                            <button onclick="pdfZoomReset()" title="Reset zoom" style="background:none;border:1px solid var(--border);border-radius:4px;cursor:pointer;padding:2px 6px;margin-left:2px;font-size:0.7rem;">⟲</button>
                        </div>
                        <span id="pdfPageInfo" style="font-size:0.85rem;color:var(--text-light);font-weight:600;">Page 1 / 1</span>
                        <button onclick="closePdfReader()" style="background:none;border:none;font-size:1.5rem;cursor:pointer;color:var(--text-light);padding:0 4px;">✕</button>
                    </div>
                </div>
                <?php
                $pdfUrl = '/egpbooks/' . $viewBook['file_url'];
                ?>
                <div style="flex:1;display:flex;justify-content:center;align-items:center;perspective:2000px;min-height:680px;overflow:hidden;position:relative;background:#f5f0e8;border-radius:8px;padding:10px;" id="pdfBookContainer">
                    <div id="pdfSpread" style="display:flex;gap:6px;transform-style:preserve-3d;">
                        <div class="pdf-page-wrap" data-side="left" style="width:400px;height:680px;overflow:hidden;box-shadow:-2px 2px 15px rgba(0,0,0,.12);border-radius:3px;background:#fff;position:relative;transform-style:preserve-3d;cursor:pointer;">
                            <canvas id="pdfCanvasLeft" style="width:100%;height:100%;"></canvas>
                            <div class="pdf-page-curl left-curl" style="position:absolute;left:0;top:0;bottom:0;width:30px;background:linear-gradient(to right,rgba(0,0,0,.08),transparent);pointer-events:none;"></div>
                            <div style="position:absolute;bottom:8px;left:50%;transform:translateX(-50%);font-size:0.7rem;color:#aaa;pointer-events:none;background:rgba(255,255,255,.85);padding:2px 8px;border-radius:10px;" id="pdfPageLeftLabel"></div>
                        </div>
                        <div class="pdf-page-wrap" data-side="right" style="width:400px;height:680px;overflow:hidden;box-shadow:2px 2px 15px rgba(0,0,0,.12);border-radius:3px;background:#fff;position:relative;transform-style:preserve-3d;cursor:pointer;">
                            <canvas id="pdfCanvasRight" style="width:100%;height:100%;"></canvas>
                            <div class="pdf-page-curl right-curl" style="position:absolute;right:0;top:0;bottom:0;width:30px;background:linear-gradient(to left,rgba(0,0,0,.08),transparent);pointer-events:none;"></div>
                            <div style="position:absolute;bottom:8px;left:50%;transform:translateX(-50%);font-size:0.7rem;color:#aaa;pointer-events:none;background:rgba(255,255,255,.85);padding:2px 8px;border-radius:10px;" id="pdfPageRightLabel"></div>
                        </div>
                    </div>
                    <button onclick="pdfPrevPage()" id="pdfPrevBtn" style="position:absolute;left:8px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.9);border:none;border-radius:50%;width:40px;height:40px;font-size:1.2rem;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,.15);display:flex;align-items:center;justify-content:center;color:var(--dark);opacity:0;transition:opacity 0.3s;">◀</button>
                    <button onclick="pdfNextPage()" id="pdfNextBtn" style="position:absolute;right:8px;top:50%;transform:translateY(-50%);background:rgba(255,255,255,.9);border:none;border-radius:50%;width:40px;height:40px;font-size:1.2rem;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,.15);display:flex;align-items:center;justify-content:center;color:var(--dark);opacity:0;transition:opacity 0.3s;">▶</button>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:10px;padding-top:8px;border-top:1px solid var(--border);flex-shrink:0;">
                    <div style="display:flex;gap:8px;align-items:center;">
                        <button onclick="pdfPrevPage()" class="btn btn-sm btn-outline">◀ Prev</button>
                        <button onclick="pdfNextPage()" class="btn btn-sm btn-outline">Next ▶</button>
                        <span style="display:flex;align-items:center;gap:4px;margin-left:6px;font-size:0.8rem;color:var(--text-light);">
                            <span>Go to:</span>
                            <input type="number" id="pdfGoToPage" min="1" style="width:50px;padding:4px 6px;border:1px solid var(--border);border-radius:6px;font-size:0.8rem;" onkeydown="if(event.key==='Enter')pdfGoTo()">
                        </span>
                    </div>
                    <button onclick="closePdfReader();setTimeout(function(){document.getElementById('reviewSection').scrollIntoView({behavior:'smooth'})},300)" class="btn btn-primary" style="padding:8px 20px;">✎ Rate & Review</button>
                </div>
            </div>
        </div>

        <div class="dash-review-grid" id="reviewSection" style="margin-top:30px;display:grid;grid-template-columns:1fr 1fr;gap:30px;">
            <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
                <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">Rate this Book</h3>
                <form id="reviewForm" onsubmit="submitReview(event, <?= $bookId ?>)">
                    <div style="margin-bottom:15px;">
                        <div class="star-rating" style="display:flex;gap:4px;font-size:2rem;cursor:pointer;flex-direction:row-reverse;justify-content:flex-end;">
                            <?php for ($i = 5; $i >= 1; $i--): ?>
                            <span class="star" data-value="<?= $i ?>" style="color:<?= $userReview && $userReview['rating'] >= $i ? 'var(--gold)' : '#ddd' ?>;transition:color 0.2s;">★</span>
                            <?php endfor; ?>
                        </div>
                        <input type="hidden" name="rating" id="ratingInput" value="<?= $userReview['rating'] ?? 0 ?>">
                    </div>
                    <div class="form-group">
                        <textarea name="comment" id="reviewComment" placeholder="Share your thoughts about this book..." style="width:100%;padding:12px;border:2px solid var(--border);border-radius:10px;font-size:0.85rem;resize:vertical;min-height:100px;"><?= htmlspecialchars($userReview['comment'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary"><?= $userReview ? 'Update Review' : 'Submit Review' ?></button>
                </form>
            </div>
            <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
                <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">Reviews</h3>
                <div id="reviewsContainer">
                    <?php if ($reviews): ?>
                        <?php foreach ($reviews as $rev): ?>
                        <div style="padding:14px 0;border-bottom:1px solid #f0f0f0;">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <strong style="font-size:0.85rem;"><?= htmlspecialchars($rev['full_name']) ?></strong>
                                <span style="color:var(--gold);font-size:0.9rem;"><?= str_repeat('★', (int)$rev['rating']) ?></span>
                            </div>
                            <?php if ($rev['comment']): ?>
                            <p style="font-size:0.85rem;color:var(--text-light);margin-top:6px;"><?= htmlspecialchars($rev['comment']) ?></p>
                            <?php endif; ?>
                            <span style="font-size:0.75rem;color:#bbb;"><?= timeAgo($rev['created_at']) ?></span>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                    <p style="color:var(--text-light);">No reviews yet. Be the first to review!</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php if ($authorBooks): ?>
        <div style="margin-top:30px;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
            <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:20px;">More Books by <?= htmlspecialchars($viewBook['author']) ?></h3>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(150px,1fr));gap:16px;">
                <?php foreach ($authorBooks as $ab): ?>
                <a href="?section=book&id=<?= $ab['id'] ?>" style="text-decoration:none;border:1px solid var(--border);border-radius:10px;overflow:hidden;transition:all 0.25s;">
                    <div style="height:180px;background:linear-gradient(135deg,#e8d5b7,#d4af37);display:flex;align-items:center;justify-content:center;font-size:2.5rem;overflow:hidden;">
                        <?php if ($ab['cover_image']): ?>
                        <img src="/egpbooks/<?= htmlspecialchars($ab['cover_image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                        <?php else: ?>📖<?php endif; ?>
                    </div>
                    <div style="padding:10px;">
                        <div style="font-size:0.8rem;font-weight:700;color:var(--dark);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?= htmlspecialchars($ab['title']) ?></div>
                        <span style="font-size:0.75rem;color:var(--green-dark);font-weight:600;">₦<?= number_format($ab['discount_price'] && $ab['discount_price'] < $ab['price'] ? $ab['discount_price'] : $ab['price']) ?></span>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        <style>
        .star-rating .star:hover,
        .star-rating .star:hover ~ .star { color: var(--gold); }
        .star-rating .star.active { color: var(--gold); }
        .pdf-page-wrap { transition: transform 0.5s cubic-bezier(.4,0,.2,1); }
        .pdf-page-wrap.flip-forward { transform: perspective(1600px) rotateY(-175deg); transform-origin: left center; }
        .pdf-page-wrap.flip-backward { transform: perspective(1600px) rotateY(175deg); transform-origin: right center; }
        #pdfBookContainer:hover #pdfPrevBtn,
        #pdfBookContainer:hover #pdfNextBtn { opacity: 0.7 !important; }
        #pdfBookContainer #pdfPrevBtn:hover,
        #pdfBookContainer #pdfNextBtn:hover { opacity: 1 !important; }
        #pdfGoToPage::-webkit-inner-spin-button,
        #pdfGoToPage::-webkit-outer-spin-button { opacity: 1; }
        </style>
        <script>
        function openAudioPlayer() {
            document.getElementById('audioPlayerOverlay').style.display = 'flex';
            document.body.style.overflow = 'hidden';
            var ap = document.getElementById('audioPlayer');
            if (ap) {
                var src = ap.querySelector('source').src;
                alert('Audio URL: ' + src);
                ap.load(); ap.play().catch(function(){});
            }
        }
        function closeAudioPlayer() {
            document.getElementById('audioPlayerOverlay').style.display = 'none';
            document.body.style.overflow = '';
            var ap = document.getElementById('audioPlayer');
            if (ap) { ap.pause(); ap.currentTime = 0; }
        }
        function openVideoPlayer() {
            document.getElementById('videoPlayerOverlay').style.display = 'flex';
            document.body.style.overflow = 'hidden';
            var vp = document.getElementById('videoPlayer');
            if (vp) { vp.load(); vp.play().catch(function(){}); }
        }
        function closeVideoPlayer() {
            document.getElementById('videoPlayerOverlay').style.display = 'none';
            document.body.style.overflow = '';
            var vp = document.getElementById('videoPlayer');
            if (vp) { vp.pause(); vp.currentTime = 0; }
        }
        document.addEventListener('DOMContentLoaded', function() {
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') { closeAudioPlayer(); closeVideoPlayer(); }
            });
            document.querySelectorAll('.star-rating .star').forEach(function(s) {
                s.addEventListener('click', function() {
                    var val = this.getAttribute('data-value');
                    document.getElementById('ratingInput').value = val;
                    document.querySelectorAll('.star-rating .star').forEach(function(st) {
                        st.style.color = parseInt(st.getAttribute('data-value')) <= parseInt(val) ? 'var(--gold)' : '#ddd';
                    });
                });
            });
        });
        var pdfDoc = null, pdfPageNum = 1, pdfTotalPages = 0, pdfIsFlipping = false, pdfZoom = 1.25;
        function openPdfReader() {
            document.getElementById('pdfReaderOverlay').style.display = 'flex';
            document.body.style.overflow = 'hidden';
            loadPdfDocument();
        }
        function closePdfReader() {
            document.getElementById('pdfReaderOverlay').style.display = 'none';
            document.body.style.overflow = '';
            pdfDoc = null;
        }
        function loadPdfDocument() {
            var url = '<?= $pdfUrl ?>';
            var cl = document.getElementById('pdfCanvasLeft');
            var cr = document.getElementById('pdfCanvasRight');
            var ctxL = cl.getContext('2d');
            var ctxR = cr.getContext('2d');
            var wraps = document.querySelectorAll('.pdf-page-wrap');
            var wl = wraps[0], wr = wraps[1];
            pdfjsLib.getDocument(url).promise.then(function(pdf) {
                pdfDoc = pdf; pdfTotalPages = pdf.numPages; pdfPageNum = 1;
                renderSpread(ctxL, ctxR, cl, cr, wl, wr);
            }).catch(function() { showToast('Failed to load PDF', 'error'); });
        }
        function renderSpread(ctxL, ctxR, cl, cr, wl, wr) {
            if (!pdfDoc) return;
            wl.classList.remove('flip-forward','flip-backward');
            wr.classList.remove('flip-forward','flip-backward');
            var leftNum = pdfPageNum;
            var rightNum = leftNum + 1;
            var vpScale = pdfZoom;
            renderPage(leftNum, ctxL, cl, vpScale);
            if (rightNum <= pdfTotalPages) {
                wr.style.display = '';
                renderPage(rightNum, ctxR, cr, vpScale);
            } else {
                ctxR.clearRect(0, 0, cr.width, cr.height);
                cr.width = 0; cr.height = 0;
                wr.style.display = 'none';
            }
            document.getElementById('pdfPageInfo').textContent = leftNum + '–' + Math.min(rightNum, pdfTotalPages) + ' / ' + pdfTotalPages;
            document.getElementById('pdfPageLeftLabel').textContent = leftNum;
            document.getElementById('pdfPageRightLabel').textContent = rightNum <= pdfTotalPages ? rightNum : '';
            var pe = document.getElementById('pdfPrevBtn'), ne = document.getElementById('pdfNextBtn');
            pe.style.opacity = ''; ne.style.opacity = '';
            pe.disabled = leftNum <= 1; ne.disabled = rightNum >= pdfTotalPages;
            pe.style.cursor = pe.disabled ? 'default' : 'pointer';
            ne.style.cursor = ne.disabled ? 'default' : 'pointer';
        }
        function renderPage(pageNum, ctx, canvas, scale) {
            pdfDoc.getPage(pageNum).then(function(page) {
                var vp = page.getViewport({scale: scale});
                canvas.width = vp.width; canvas.height = vp.height;
                var rctx = {canvasContext: ctx, viewport: vp};
                return page.render(rctx).promise;
            }).catch(function(){});
        }
        function pdfZoomIn() {
            if (!pdfDoc) return;
            pdfZoom = Math.min(pdfZoom + 0.15, 3);
            updateZoom();
        }
        function pdfZoomOut() {
            if (!pdfDoc) return;
            pdfZoom = Math.max(pdfZoom - 0.15, 0.5);
            updateZoom();
        }
        function pdfZoomReset() {
            if (!pdfDoc) return;
            pdfZoom = 1.25;
            updateZoom();
        }
        function updateZoom() {
            document.getElementById('pdfZoomLabel').textContent = Math.round(pdfZoom * 100) + '%';
            var cl = document.getElementById('pdfCanvasLeft');
            var cr = document.getElementById('pdfCanvasRight');
            var ctxL = cl.getContext('2d');
            var ctxR = cr.getContext('2d');
            var wraps = document.querySelectorAll('.pdf-page-wrap');
            renderSpread(ctxL, ctxR, cl, cr, wraps[0], wraps[1]);
        }
        function pdfNextPage() {
            if (!pdfDoc || pdfIsFlipping || pdfPageNum + 1 >= pdfTotalPages) return;
            pdfIsFlipping = true;
            var wraps = document.querySelectorAll('.pdf-page-wrap');
            var wr = wraps[1];
            wr.classList.add('flip-forward');
            setTimeout(function() {
                pdfPageNum += 2;
                if (pdfPageNum > pdfTotalPages) pdfPageNum = pdfTotalPages - 1;
                var cl = document.getElementById('pdfCanvasLeft');
                var cr = document.getElementById('pdfCanvasRight');
                var ctxL = cl.getContext('2d');
                var ctxR = cr.getContext('2d');
                renderSpread(ctxL, ctxR, cl, cr, wraps[0], wraps[1]);
                pdfIsFlipping = false;
            }, 500);
        }
        function pdfPrevPage() {
            if (!pdfDoc || pdfIsFlipping || pdfPageNum <= 1) return;
            pdfIsFlipping = true;
            var wraps = document.querySelectorAll('.pdf-page-wrap');
            var wl = wraps[0];
            wl.classList.add('flip-backward');
            setTimeout(function() {
                pdfPageNum -= 2;
                if (pdfPageNum < 1) pdfPageNum = 1;
                var cl = document.getElementById('pdfCanvasLeft');
                var cr = document.getElementById('pdfCanvasRight');
                var ctxL = cl.getContext('2d');
                var ctxR = cr.getContext('2d');
                renderSpread(ctxL, ctxR, cl, cr, wraps[0], wraps[1]);
                pdfIsFlipping = false;
            }, 500);
        }
        function pdfGoTo() {
            var inp = document.getElementById('pdfGoToPage');
            var n = parseInt(inp.value);
            if (isNaN(n) || n < 1 || n > pdfTotalPages) { showToast('Invalid page', 'error'); return; }
            pdfPageNum = n % 2 === 1 ? n : n - 1;
            if (pdfPageNum < 1) pdfPageNum = 1;
            var cl = document.getElementById('pdfCanvasLeft');
            var cr = document.getElementById('pdfCanvasRight');
            var ctxL = cl.getContext('2d');
            var ctxR = cr.getContext('2d');
            var wraps = document.querySelectorAll('.pdf-page-wrap');
            renderSpread(ctxL, ctxR, cl, cr, wraps[0], wraps[1]);
        }
        document.addEventListener('DOMContentLoaded', function() {
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') { closeAudioPlayer(); closePdfReader(); }
                if (document.getElementById('pdfReaderOverlay').style.display === 'flex') {
                    if (e.key === 'ArrowRight') pdfNextPage();
                    if (e.key === 'ArrowLeft') pdfPrevPage();
                }
            });
        });
        function submitReview(e, bookId) {
            e.preventDefault();
            var rating = document.getElementById('ratingInput').value;
            var comment = document.getElementById('reviewComment').value;
            if (!rating || rating == 0) { showToast('Please select a rating', 'error'); return; }
            fetch('/egpbooks/ajax/submit-review.php', { method:'POST', body:new URLSearchParams({ book_id:bookId, rating, comment }) })
            .then(function(r){ return r.json(); })
            .then(function(d){
                if (d.success) { showToast('Review submitted!', 'success'); location.reload(); }
                else { showToast(d.message || 'Failed', 'error'); }
            })
            .catch(function(){ showToast('Network error', 'error'); });
        }
        </script>
        <?php elseif ($section === 'notifications'): ?>
        <div class="dashboard-header"><h1>Notifications</h1><p>All your notifications</p></div>
        <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
            <?php if ($notifications): ?>
            <?php foreach ($notifications as $notif): ?>
            <div style="padding:12px 0;border-bottom:1px solid #f0f0f0;<?= !$notif['is_read'] ? 'border-left:3px solid var(--gold);padding-left:12px;' : '' ?>">
                <strong style="font-size:0.9rem;"><?= htmlspecialchars($notif['title']) ?></strong>
                <p style="font-size:0.8rem;color:var(--text-light);"><?= htmlspecialchars($notif['message']) ?></p>
                <small style="color:var(--text-light);"><?= timeAgo($notif['created_at']) ?></small>
            </div>
            <?php endforeach; ?>
            <?php else: ?><p style="color:var(--text-light);">No notifications.</p><?php endif; ?>
        </div>
        <?php elseif ($section === 'profile'): ?>
            <div class="dashboard-header"><h1>My Profile</h1><p>Your account information</p></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:25px;">
            <div class="form-card" style="margin:0;">
                <div class="store-profile">
                    <div class="store-logo" style="width:80px;height:80px;font-size:2rem;"><?= strtoupper(substr($userName, 0, 2)) ?></div>
                    <div>
                        <h2><?= htmlspecialchars($userName) ?></h2>
                        <p style="color:var(--text-light);"><?= htmlspecialchars($userEmail) ?></p>
                        <span class="store-verified" style="display:inline-block;margin-top:5px;"><?= ucfirst($userRole) ?></span>
                    </div>
                </div>
                <div class="wallet-stats" style="margin-top:20px;">
                    <div><span>Full Name</span><strong><?= htmlspecialchars($userName) ?></strong></div>
                    <div><span>Email</span><strong><?= htmlspecialchars($userEmail) ?></strong></div>
                    <div><span>Role</span><strong><?= ucfirst($userRole) ?></strong></div>
                </div>
            </div>
            <div class="form-card" style="margin:0;">
                <h3 style="margin-bottom:15px;">🔒 Two-Factor Authentication</h3>
                <p style="color:var(--text-light);font-size:.9rem;margin-bottom:15px;">Add an extra layer of security to your account.</p>
                <button class="btn btn-outline" onclick="showToast('2FA coming soon!', 'info')">Enable 2FA</button>
            </div>
            </div>
            <div class="form-card" style="margin-top:20px;">
                <h3 style="margin-bottom:15px;">🔗 Linked Accounts</h3>
                <p style="color:var(--text-light);font-size:.9rem;margin-bottom:15px;">Accounts linked to your email.</p>
                <div style="display:flex;flex-direction:column;gap:12px;">
                    <?php $accts = ['reader' => ['label' => 'Reader Account', 'icon' => '📖', 'desc' => 'Browse and purchase books'], 'publisher' => ['label' => 'Publisher Account', 'icon' => '📚', 'desc' => 'Publish and sell books'], 'affiliate' => ['label' => 'Affiliate Account', 'icon' => '🔗', 'desc' => 'Earn commissions on referrals']]; $hasAcct = ['reader' => true, 'publisher' => $hasPublisher, 'affiliate' => $hasAffiliate]; foreach ($accts as $k => $info): $has = $hasAcct[$k]; ?>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:15px;background:var(--bg);border-radius:var(--radius-sm);border:1px solid #e0e0e0;">
                        <div style="display:flex;align-items:center;gap:12px;"><span style="font-size:1.5rem;"><?= $info['icon'] ?></span><div><strong style="font-size:.95rem;"><?= $info['label'] ?></strong><p style="font-size:.8rem;color:var(--text-light);"><?= $info['desc'] ?></p></div></div>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <?php if ($has): ?><span style="color:var(--green);font-weight:700;font-size:1.2rem;">✓</span>
                            <?php if ($k !== 'reader'): ?><button class="btn btn-sm btn-outline" style="border-color:#e74c3c;color:#e74c3c;" onclick="deleteAccount('<?= $k ?>', '<?= $defaultLanding ?>')">Delete</button><?php endif; ?>
                            <?php else: ?><a href="/egpbooks/pages/create-<?= $k ?>.php" class="btn btn-sm btn-primary">Create</a><?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php
            $landingUrls = ['reader' => '/egpbooks/reader/dashboard.php', 'publisher' => '/egpbooks/publisher/dashboard.php', 'affiliate' => '/egpbooks/affiliate/dashboard.php'];
            $availableLandings = [];
            foreach ($accts as $key => $info):
                if ($hasAcct[$key]):
                    $availableLandings[$key] = ['label' => $info['label'], 'icon' => $info['icon'], 'url' => $landingUrls[$key]];
                endif;
            endforeach;
            if (!$defaultLanding || !isset($availableLandings[$defaultLanding])) {
                $defaultLanding = $userRole;
            }
            ?>
            <?php if (count($availableLandings) > 1): ?>
            <div class="form-card" style="margin-top:20px;">
                <h3 style="margin-bottom:15px;">🎯 Default Landing Page</h3>
                <p style="color:var(--text-light);font-size:.9rem;margin-bottom:15px;">Choose which dashboard opens when you log in.</p>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <?php foreach ($availableLandings as $key => $landing): ?>
                    <label style="display:flex;align-items:center;gap:12px;padding:14px 18px;background:var(--bg);border-radius:var(--radius-sm);border:2px solid <?= $defaultLanding === $key ? 'var(--gold)' : '#e0e0e0' ?>;cursor:pointer;transition:all 0.2s;">
                        <input type="radio" name="default_landing" value="<?= $key ?>" <?= $defaultLanding === $key ? 'checked' : '' ?> onchange="setDefaultLanding('<?= $key ?>')" style="accent-color:var(--gold);width:18px;height:18px;">
                        <span style="font-size:1.5rem;"><?= $landing['icon'] ?></span>
                        <div>
                            <strong style="font-size:.9rem;"><?= $landing['label'] ?></strong>
                            <p style="font-size:.8rem;color:var(--text-light);"><?= $landing['url'] ?></p>
                        </div>
                        <?php if ($defaultLanding === $key): ?>
                        <span style="margin-left:auto;font-size:.75rem;background:var(--gold);color:var(--dark);padding:3px 12px;border-radius:20px;font-weight:600;">Default</span>
                        <?php endif; ?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="form-card" style="margin-top:20px;border:2px solid #e74c3c;">
                <h3 style="margin-bottom:15px;color:#e74c3c;">⚠️ Delete Account</h3>
                <p style="color:var(--text-light);font-size:.9rem;margin-bottom:15px;">Permanently delete your account and all associated data. This action cannot be undone.</p>
                <button class="btn btn-outline" style="border-color:#e74c3c;color:#e74c3c;padding:12px 24px;" onclick="confirmDeleteAccount()">🗑️ Delete My Account</button>
            </div>

        <?php elseif ($section === 'settings'): ?>
            <div class="dashboard-header"><h1>Settings</h1><p>Manage your account preferences</p></div>
            <div class="form-card" style="max-width:600px;">
                <form onsubmit="event.preventDefault(); showToast('Settings saved!', 'success')">
                    <div class="form-group"><label>Display Name</label><input type="text" value="<?= htmlspecialchars($userName) ?>"></div>
                    <div class="form-group"><label>Notification Email</label><input type="email" value="<?= htmlspecialchars($userEmail) ?>"></div>
                    <button type="submit" class="btn btn-primary btn-lg">Save Settings</button>
                </form>
            </div>
        <?php endif; ?>
        <footer class="footer" style="background:#256E61;margin-top:30px;border-radius:var(--radius);">
            <div class="container" style="width:100%;max-width:1200px;margin:0 auto;padding:20px;">
                <div class="footer-grid" style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr;gap:30px;">
                    <div class="footer-brand">
                        <h3 style="color:#fff;margin-bottom:8px;">📚 EGPBooks</h3>
                        <p style="color:rgba(255,255,255,.7);font-size:.82rem;line-height:1.6;">Egypt's premier online bookstore connecting readers with the best books across all genres. We promote literacy, education, and a love for reading throughout Egypt and beyond.</p>
                        <div class="footer-social" style="margin-top:12px;display:flex;gap:8px;">
                            <a href="#" aria-label="Facebook" style="color:rgba(255,255,255,.7);font-size:1.2rem;">📘</a>
                            <a href="#" aria-label="Twitter" style="color:rgba(255,255,255,.7);font-size:1.2rem;">🐦</a>
                            <a href="#" aria-label="Instagram" style="color:rgba(255,255,255,.7);font-size:1.2rem;">📸</a>
                            <a href="#" aria-label="LinkedIn" style="color:rgba(255,255,255,.7);font-size:1.2rem;">💼</a>
                            <a href="#" aria-label="YouTube" style="color:rgba(255,255,255,.7);font-size:1.2rem;">▶️</a>
                        </div>
                    </div>
                    <div>
                        <h4 style="color:#fff;margin-bottom:10px;font-size:.9rem;">Quick Links</h4>
                        <ul style="list-style:none;padding:0;">
                            <li style="margin-bottom:6px;"><a href="/egpbooks/index.php" style="color:rgba(255,255,255,.7);font-size:.82rem;">Home</a></li>
                            <li style="margin-bottom:6px;"><a href="/egpbooks/pages/books.php" style="color:rgba(255,255,255,.7);font-size:.82rem;">All Books</a></li>
                            <li style="margin-bottom:6px;"><a href="/egpbooks/pages/books.php?category=best-sellers" style="color:rgba(255,255,255,.7);font-size:.82rem;">Best Sellers</a></li>
                            <li style="margin-bottom:6px;"><a href="/egpbooks/pages/books.php?category=new-arrivals" style="color:rgba(255,255,255,.7);font-size:.82rem;">New Arrivals</a></li>
                            <li style="margin-bottom:6px;"><a href="/egpbooks/pages/register.php" style="color:rgba(255,255,255,.7);font-size:.82rem;">Join as Publisher</a></li>
                            <li style="margin-bottom:6px;"><a href="/egpbooks/pages/register.php" style="color:rgba(255,255,255,.7);font-size:.82rem;">Affiliate Program</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 style="color:#fff;margin-bottom:10px;font-size:.9rem;">Categories</h4>
                        <ul style="list-style:none;padding:0;">
                            <li style="margin-bottom:6px;"><a href="/egpbooks/pages/books.php?category=fiction" style="color:rgba(255,255,255,.7);font-size:.82rem;">Fiction</a></li>
                            <li style="margin-bottom:6px;"><a href="/egpbooks/pages/books.php?category=non-fiction" style="color:rgba(255,255,255,.7);font-size:.82rem;">Non-Fiction</a></li>
                            <li style="margin-bottom:6px;"><a href="/egpbooks/pages/books.php?category=science-technology" style="color:rgba(255,255,255,.7);font-size:.82rem;">Science & Tech</a></li>
                            <li style="margin-bottom:6px;"><a href="/egpbooks/pages/books.php?category=education-reference" style="color:rgba(255,255,255,.7);font-size:.82rem;">Education</a></li>
                            <li style="margin-bottom:6px;"><a href="/egpbooks/pages/books.php?category=children" style="color:rgba(255,255,255,.7);font-size:.82rem;">Children's Books</a></li>
                            <li style="margin-bottom:6px;"><a href="/egpbooks/pages/books.php?category=health-wellness" style="color:rgba(255,255,255,.7);font-size:.82rem;">Health & Wellness</a></li>
                        </ul>
                    </div>
                    <div>
                        <h4 style="color:#fff;margin-bottom:10px;font-size:.9rem;">Support</h4>
                        <ul style="list-style:none;padding:0;">
                            <li style="margin-bottom:6px;"><a href="#" style="color:rgba(255,255,255,.7);font-size:.82rem;">Help Center</a></li>
                            <li style="margin-bottom:6px;"><a href="#" style="color:rgba(255,255,255,.7);font-size:.82rem;">Shipping Info</a></li>
                            <li style="margin-bottom:6px;"><a href="#" style="color:rgba(255,255,255,.7);font-size:.82rem;">Returns Policy</a></li>
                            <li style="margin-bottom:6px;"><a href="#" style="color:rgba(255,255,255,.7);font-size:.82rem;">Privacy Policy</a></li>
                            <li style="margin-bottom:6px;"><a href="#" style="color:rgba(255,255,255,.7);font-size:.82rem;">Terms of Service</a></li>
                            <li style="margin-bottom:6px;"><a href="#" style="color:rgba(255,255,255,.7);font-size:.82rem;">Contact Us</a></li>
                        </ul>
                    </div>
                </div>
                <div class="footer-bottom" style="border-top:1px solid rgba(255,255,255,.1);padding-top:15px;margin-top:20px;text-align:center;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                    <span style="color:rgba(255,255,255,.7);font-size:.78rem;">&copy; <?= date('Y') ?> EGPBooks. All rights reserved. Made with ❤️ in Egypt.</span>
                    <div class="payment-icons" style="display:flex;gap:8px;font-size:1.2rem;"><span>💳</span><span>🏦</span><span>📱</span><span>💵</span></div>
                </div>
            </div>
        </footer>
    </div>
</main>
<div class="modal" id="deleteConfirmModal">
    <div class="modal-content" style="max-width:420px;">
        <div class="modal-header">
            <h3>Delete Account</h3>
            <button class="modal-close" onclick="closeModal('deleteConfirmModal')">✕</button>
        </div>
        <p style="color:var(--text-light);margin-bottom:15px;">Are you sure you want to delete your <strong id="deleteRoleName">reader</strong> account? This action cannot be undone.</p>
        <div style="display:flex;gap:10px;justify-content:flex-end;">
            <button class="btn btn-outline btn-sm" onclick="closeModal('deleteConfirmModal')">Cancel</button>
            <button class="btn btn-sm btn-outline" id="confirmDeleteBtn" style="border-color:#e74c3c;color:#e74c3c;">Delete</button>
        </div>
    </div>
</div>
<script>
let progressInterval = null;

function startProgress() {
    const progressBar = document.getElementById('progressBar');
    progressBar.classList.add('active');
    progressBar.style.width = '10%';

    progressInterval = setInterval(() => {
        const currentWidth = parseFloat(progressBar.style.width);
        const increment = Math.random() * (40 - 10) + 10;
        const newWidth = Math.min(currentWidth + increment, 90);
        progressBar.style.width = newWidth + '%';
    }, 300);
}

function completeProgress() {
    const progressBar = document.getElementById('progressBar');
    clearInterval(progressInterval);
    progressBar.style.width = '100%';

    setTimeout(() => {
        progressBar.classList.remove('active');
        progressBar.style.width = '0%';
    }, 500);
}

document.addEventListener('DOMContentLoaded', function() {
    // Track all navigation links
    document.querySelectorAll('a[href*="section="]').forEach(link => {
        link.addEventListener('click', startProgress);
    });

    // Track form submissions
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', startProgress);
    });

    // Complete progress when page is loaded
    window.addEventListener('load', completeProgress);
});

function setDefaultLanding(role) {
    fetch('/egpbooks/api/auth.php', { method:'POST', body:new URLSearchParams({ action:'set_default_landing', role }) })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            showToast('Default landing updated!', 'success');
            setTimeout(() => { window.location.href = '/egpbooks/' + role + '/dashboard.php'; }, 500);
        } else {
            showToast(d.message, 'error');
        }
    })
    .catch(e => showToast(e.message, 'error'));
}
function confirmDeleteAccount() {
    if (!confirm('⚠️ Are you sure you want to permanently delete your account? All your data will be lost. This cannot be undone.')) return;
    showLoading('Deleting account...');
    fetch('/egpbooks/api/auth.php', { method:'POST', body:new URLSearchParams({ action:'delete_my_account' }) })
    .then(r => r.json())
    .then(d => {
        hideLoading();
        if (d.success) { showToast('Account deleted. Redirecting...', 'info'); setTimeout(function(){ window.location.href = '/egpbooks/index.php'; }, 1500); }
        else showToast(d.message || 'Failed', 'error');
    })
    .catch(e => { hideLoading(); showToast(e.message, 'error'); });
}
let pendingDeleteRole = null;
function deleteAccount(role, defaultLanding) {
    if (role === defaultLanding) {
        showToast('Change your default landing page to a different account before deleting this one.', 'error', 5000);
        return;
    }
    document.getElementById('deleteRoleName').textContent = role;
    pendingDeleteRole = role;
    openModal('deleteConfirmModal');
}
document.getElementById('confirmDeleteBtn').addEventListener('click', function() {
    const role = pendingDeleteRole;
    if (!role) return;
    closeModal('deleteConfirmModal');
    showLoading('Deleting account...');
    fetch('/egpbooks/api/auth.php', { method:'POST', body:new URLSearchParams({ action:'remove_account', role }) })
    .then(r => r.json())
    .then(d => {
        hideLoading();
        if (d.success) { showToast('Account removed!', 'success'); location.reload(); }
        else showToast(d.message || 'Failed', 'error');
    })
    .catch(e => { hideLoading(); showToast(e.message, 'error'); });
    pendingDeleteRole = null;
});
function removeCartItem(bookId, btn) {
    showLoading('Removing...');
    fetch('/egpbooks/api/cart.php', { method:'POST', body:new URLSearchParams({ action:'remove', book_id:bookId }) })
    .then(r => r.json())
    .then(d => {
        hideLoading();
        if (d.success) {
            showToast('Item removed', 'success');
            btn.closest('div[style*="display:flex"]').remove();
            if (!document.querySelector('#cartItemsList .btn-outline')) location.reload();
            location.reload();
        } else {
            showToast(d.message || 'Failed', 'error');
        }
    })
    .catch(e => { hideLoading(); showToast(e.message, 'error'); });
}
</script>
<script src="/egpbooks/assets/js/main.js"></script>
<script src="/egpbooks/assets/js/ajax.js"></script>
<script src="/egpbooks/assets/js/auth.js"></script>
</body>
</html>
