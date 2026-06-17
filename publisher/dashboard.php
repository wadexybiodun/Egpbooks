<?php
$pageTitle = 'Publisher Dashboard';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'publisher') {
    header("Location: /egpbooks/pages/login.php");
    exit;
}
$isLoggedIn = true;
$userName = $_SESSION['full_name'] ?? '';
$userRole = $_SESSION['role'] ?? '';
$userId = $_SESSION['user_id'];

$publisher = null;
$books = [];
$totalSales = 0;
$hasReader = false;
$hasAffiliate = false;
$db = getDB();
$stmt = $db->prepare("SELECT p.*, COALESCE(AVG(r.rating), 0) as avg_rating FROM publishers p LEFT JOIN books b ON p.id = b.publisher_id LEFT JOIN reviews r ON b.id = r.book_id WHERE p.user_id = ? GROUP BY p.id");
$stmt->execute([$userId]);
$publisher = $stmt->fetch();
if ($publisher) {
    $books = getPublisherBooks($publisher['id']) ?: [];
    $stmt = $db->prepare("SELECT COALESCE(COUNT(*), 0) FROM order_items oi JOIN books b ON oi.book_id = b.id JOIN orders o ON oi.order_id = o.id WHERE b.publisher_id = ? AND o.payment_status = 'completed'");
    $stmt->execute([$publisher['id']]);
    $totalSales = (int)$stmt->fetchColumn();
}

$stmt = $db->prepare("SELECT id FROM readers WHERE user_id = ?");
$stmt->execute([$userId]);
$hasReader = (bool)$stmt->fetch();
$stmt = $db->prepare("SELECT id FROM affiliates WHERE user_id = ?");
$stmt->execute([$userId]);
$hasAffiliate = (bool)$stmt->fetch();
$stmt = $db->prepare("SELECT default_landing FROM users WHERE id = ?");
$stmt->execute([$userId]);
$defaultLanding = $stmt->fetchColumn() ?: '';

$section = $_GET['section'] ?? 'dashboard';
$allowed = ['dashboard', 'publish-book', 'book-details', 'my-store', 'transactions', 'wallet', 'payout', 'profile', 'coupons'];
if (!in_array($section, $allowed)) $section = 'dashboard';
if (!$publisher && $section !== 'setup') $section = 'setup';
$hasStore = (bool)$publisher;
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
            <a href="/egpbooks/publisher/dashboard.php">Dashboard</a>
            <a href="/egpbooks/publisher/dashboard.php" class="active">My Store</a>
            <a href="#" onclick="logoutUser();return false;" style="color:#e74c3c;">Logout</a>
        </div>
        <button class="sidebar-toggle-nav" id="sidebarToggle" onclick="toggleSidebar()">☰</button>
    </div>
</nav>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<?php if (!$hasStore): ?>
<div class="setup-page">
    <div class="setup-card" style="max-width:600px;">
        <span class="setup-icon">🏪</span>
        <h2>Welcome! Set Up Your Publisher Store</h2>
        <p>Create your publisher profile to start selling books on EGPBooks.</p>
        <form onsubmit="event.preventDefault(); setupPublisher(this)" style="text-align:left;" enctype="multipart/form-data">
            <div class="form-group">
                <label>Publisher Name *</label>
                <input type="text" name="name" placeholder="e.g. Horizon Publishers" required>
            </div>
            <div class="form-group">
                <label>Store URL</label>
                    <div style="display:flex;align-items:center;border:2px solid #e0e0e0;border-radius:var(--radius-sm);overflow:hidden;">
                        <span style="padding:12px 14px;background:var(--bg);font-size:.85rem;color:var(--text-light);border-right:2px solid #e0e0e0;white-space:nowrap;">https://egpbooks.co/</span>
                        <input type="text" name="slug" placeholder="your-store-name" style="border:none;border-radius:0;flex:1;padding:12px 14px;font-size:.95rem;" required>
                    </div>
            </div>
            <div class="form-group">
                <label>Store Logo</label>
                <input type="file" name="logo" accept="image/*" style="padding:10px;">
            </div>
            <div class="form-group">
                <label>Store Banner</label>
                <input type="file" name="banner" accept="image/*" style="padding:10px;">
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" placeholder="Tell readers about your publishing house" rows="3"></textarea>
            </div>
            <div class="form-group">
                <label>Social Media Handles</label>
                <div style="display:flex;flex-direction:column;gap:10px;">
                    <div style="display:flex;align-items:center;border:2px solid #e0e0e0;border-radius:var(--radius-sm);overflow:hidden;">
                        <span style="padding:10px 14px;background:var(--bg);font-size:.9rem;border-right:2px solid #e0e0e0;">📘 facebook.com/</span>
                        <input type="text" name="social_fb" placeholder="YourPage" style="border:none;border-radius:0;flex:1;padding:10px 14px;font-size:.9rem;">
                    </div>
                    <div style="display:flex;align-items:center;border:2px solid #e0e0e0;border-radius:var(--radius-sm);overflow:hidden;">
                        <span style="padding:10px 14px;background:var(--bg);font-size:.9rem;border-right:2px solid #e0e0e0;">📸 instagram.com/</span>
                        <input type="text" name="social_ig" placeholder="YourHandle" style="border:none;border-radius:0;flex:1;padding:10px 14px;font-size:.9rem;">
                    </div>
                    <div style="display:flex;align-items:center;border:2px solid #e0e0e0;border-radius:var(--radius-sm);overflow:hidden;">
                        <span style="padding:10px 14px;background:var(--bg);font-size:.9rem;border-right:2px solid #e0e0e0;">🐦 x.com/</span>
                        <input type="text" name="social_x" placeholder="YourHandle" style="border:none;border-radius:0;flex:1;padding:10px 14px;font-size:.9rem;">
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:10px;">Create Publisher Store</button>
        </form>
    </div>
</div>
<?php else: ?>
<main class="dashboard-layout">
    <aside class="dashboard-sidebar" id="dashboardSidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar" style="overflow:hidden;">
                <?php
                $publisherAvatar = $_SESSION['avatar'] ?? '';
                if ($publisherAvatar && file_exists(__DIR__ . '/../' . $publisherAvatar)):
                ?>
                <img src="/egpbooks/<?= $publisherAvatar ?>" alt="Avatar" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                <?= strtoupper(substr($userName, 0, 1)) ?>
                <?php endif; ?>
            </div>
            <div><strong><?= htmlspecialchars($userName) ?></strong><span>Publisher</span></div>
        </div>
        <nav class="sidebar-nav">
            <a href="?section=dashboard" class="<?= $section === 'dashboard' ? 'active' : '' ?>">📊 Dashboard</a>
            <div style="border-top:1px solid var(--border);margin-top:8px;padding-top:12px;padding-left:14px;font-size:.75rem;color:var(--text-light);font-weight:600;text-transform:uppercase;letter-spacing:1px;">📖 Book Store</div>
            <a href="?section=publish-book" class="<?= $section === 'publish-book' ? 'active' : '' ?>">📚 My Books</a>
            <a href="?section=publish-book&action=add" class="<?= $section === 'publish-book' && isset($_GET['action']) && $_GET['action'] === 'add' ? 'active' : '' ?>">📖 Publish Book</a>
            <a href="?section=my-store" class="<?= $section === 'my-store' ? 'active' : '' ?>">🏪 Store</a>
            <a href="?section=coupons" class="<?= $section === 'coupons' ? 'active' : '' ?>">🎟️ Coupons</a>
            <div style="border-top:1px solid var(--border);margin-top:8px;padding-top:12px;padding-left:14px;font-size:.75rem;color:var(--text-light);font-weight:600;text-transform:uppercase;letter-spacing:1px;">💰 Finance</div>
            <a href="?section=wallet" class="<?= $section === 'wallet' ? 'active' : '' ?>">💰 Sales</a>
            <a href="?section=transactions" class="<?= $section === 'transactions' ? 'active' : '' ?>">💳 Transaction</a>
            <a href="?section=payout" class="<?= $section === 'payout' ? 'active' : '' ?>">🏦 Withdrawal</a>
            <a href="?section=profile" class="<?= $section === 'profile' ? 'active' : '' ?>">👤 Profile</a>
            <?php if ($hasReader || $hasAffiliate): ?>
            <div style="border-top:1px solid var(--border);margin-top:8px;padding-top:12px;padding-left:14px;font-size:.75rem;color:var(--text-light);font-weight:600;text-transform:uppercase;letter-spacing:1px;">Switch Account</div>
            <?php if ($hasReader): ?><a href="/egpbooks/switch-account.php?role=reader">📚 Reader</a><?php endif; ?>
            <?php if ($hasAffiliate): ?><a href="/egpbooks/switch-account.php?role=affiliate">🔗 Affiliate</a><?php endif; ?>
            <?php endif; ?>
            <a href="#" onclick="logoutUser();return false;" style="color:#e74c3c;border-top:1px solid var(--border);margin-top:8px;padding-top:15px;">🚪 Logout</a>
        </nav>
    </aside>
    <div class="dashboard-content">
        <?php if ($section === 'dashboard'):
            $totalSales = 0;
            $totalEarnings = 0;
            $salesChart = [];
            $activeBooks = 0;
            $categoriesDist = [];
            $recentOrders = [];
            try {
                $db = getDB();
                $stmt = $db->prepare("SELECT COUNT(*) as total, COALESCE(SUM(oi.price - oi.commission_amount), 0) as earnings FROM order_items oi JOIN books b ON oi.book_id = b.id WHERE b.publisher_id = ?");
                $stmt->execute([$publisher['id']]);
                $salesStats = $stmt->fetch();
                $totalSales = (int)$salesStats['total'];
                $totalEarnings = (float)$salesStats['earnings'];

                $stmt = $db->prepare("SELECT COUNT(*) FROM books WHERE publisher_id = ? AND is_active = 1");
                $stmt->execute([$publisher['id']]);
                $activeBooks = (int)$stmt->fetchColumn();

                $stmt = $db->prepare("SELECT DATE_FORMAT(o.created_at, '%Y-%m') as month, COUNT(*) as count, COALESCE(SUM(oi.price - oi.commission_amount), 0) as earnings FROM order_items oi JOIN books b ON oi.book_id = b.id JOIN orders o ON oi.order_id = o.id WHERE b.publisher_id = ? AND o.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH) GROUP BY month ORDER BY month ASC");
                $stmt->execute([$publisher['id']]);
                $salesChart = $stmt->fetchAll();

                $stmt = $db->prepare("SELECT c.name, COUNT(bc.book_id) as count FROM book_categories bc JOIN categories c ON bc.category_id = c.id JOIN books b ON bc.book_id = b.id WHERE b.publisher_id = ? GROUP BY c.id ORDER BY count DESC LIMIT 6");
                $stmt->execute([$publisher['id']]);
                $categoriesDist = $stmt->fetchAll();

                $stmt = $db->prepare("SELECT o.order_number, o.final_amount, o.status, o.created_at, oi.title as book_title FROM orders o JOIN order_items oi ON o.id = oi.order_id JOIN books b ON oi.book_id = b.id WHERE b.publisher_id = ? ORDER BY o.created_at DESC LIMIT 5");
                $stmt->execute([$publisher['id']]);
                $recentOrders = $stmt->fetchAll();
            } catch (Exception $e) { error_log($e->getMessage()); }
        ?>
            <div class="dashboard-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h1>Publisher Dashboard</h1>
                    <p>Welcome back, <?= htmlspecialchars($userName) ?>!</p>
                </div>
                <a href="?section=publish-book&action=add" class="btn btn-primary">📖 Publish New Book</a>
            </div>

            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-icon green">📚</div>
                    <div class="stat-info"><h3><?= count($books) ?></h3><p>Published Books</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon blue">🛒</div>
                    <div class="stat-info"><h3><?= $totalSales ?></h3><p>Total Sales</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon gold">⭐</div>
                    <div class="stat-info"><h3><?= $publisher['is_verified'] ? 'Verified' : 'Pending' ?></h3><p>Status</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange">💰</div>
                    <div class="stat-info"><h3>₦ <?= number_format($totalEarnings, 2) ?></h3><p>Total Earnings</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon" style="background:rgba(50,205,50,.15);">📊</div>
                    <div class="stat-info"><h3><?= $activeBooks ?> / <?= count($books) ?></h3><p>Active Books</p></div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:2fr 1fr;gap:25px;margin-bottom:30px;">
                <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
                    <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">📈 Sales Overview (6 Months)</h3>
                    <canvas id="salesChart" height="220"></canvas>
                </div>
                <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
                    <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">📊 Books by Category</h3>
                    <canvas id="categoryChart" height="220"></canvas>
                </div>
            </div>

            <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;margin-bottom:30px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
                    <h3 style="font-size:1.1rem;font-weight:700;">🕐 Recent Orders</h3>
                    <a href="?section=transactions" class="btn btn-sm btn-outline">View All</a>
                </div>
                <?php if ($recentOrders): ?>
                <div class="table-wrap">
                    <table class="dashboard-table">
                        <thead>
                            <tr><th>Order</th><th>Book</th><th>Amount</th><th>Status</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $ro): ?>
                            <tr>
                                <td><strong><?= htmlspecialchars($ro['order_number']) ?></strong></td>
                                <td><?= htmlspecialchars($ro['book_title']) ?></td>
                                <td>₦ <?= number_format($ro['final_amount'], 2) ?></td>
                                <td><span class="status-badge <?= $ro['status'] === 'delivered' ? 'active' : ($ro['status'] === 'cancelled' ? 'inactive' : '') ?>"><?= ucfirst($ro['status']) ?></span></td>
                                <td style="font-size:.85rem;color:var(--text-light);"><?= date('M d, Y', strtotime($ro['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state" style="padding:20px;">
                    <span class="empty-icon" style="font-size:2rem;">📦</span>
                    <h3>No sales yet</h3>
                    <p style="font-size:.9rem;">Share your books to start making sales!</p>
                </div>
                <?php endif; ?>
            </div>

            <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
                    <h3 style="font-size:1.1rem;font-weight:700;">📚 Recent Books</h3>
                    <a href="?section=publish-book" class="btn btn-sm btn-outline">Manage Books</a>
                </div>
                <?php if ($books): ?>
                <div class="table-wrap">
                    <table class="dashboard-table">
                        <thead>
                            <tr><th>Cover</th><th>Book</th><th>Price</th><th>Rating</th><th>Status</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($books, 0, 5) as $book): ?>
                            <tr>
                                <td style="width:50px;text-align:center;">
                                    <?php if ($book['cover_image']): ?>
                                    <img src="/egpbooks/<?= htmlspecialchars($book['cover_image']) ?>" alt="" style="width:40px;height:55px;object-fit:cover;border-radius:4px;">
                                    <?php else: ?>
                                    <div style="width:40px;height:55px;background:var(--bg);border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:1.2rem;">📖</div>
                                    <?php endif; ?>
                                </td>
                                <td><strong style="font-size:.9rem;"><?= htmlspecialchars($book['title']) ?></strong><p style="font-size:.8rem;color:var(--text-light);">by <?= htmlspecialchars($book['author']) ?></p></td>
                                <td style="font-weight:700;">₦ <?= number_format($book['discount_price'] ?? $book['price'], 2) ?></td>
                                <td><?= number_format($book['avg_rating'], 1) ?> ⭐</td>
                                <td><span class="status-badge <?= $book['is_active'] ? 'active' : 'inactive' ?>"><?= $book['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                                <td><a href="?section=book-details&id=<?= $book['id'] ?>" class="btn btn-sm btn-outline">Edit</a></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state" style="padding:20px;">
                    <span class="empty-icon" style="font-size:2rem;">📝</span>
                    <h3>No books yet</h3>
                    <p style="font-size:.9rem;">Publish your first book to start selling!</p>
                </div>
                <?php endif; ?>
            </div>

            <script>
            document.addEventListener('DOMContentLoaded', function() {
                try {
                    new Chart(document.getElementById('salesChart'), {
                        type: 'bar',
                        data: {
                            labels: [<?php foreach ($salesChart as $s): ?>'<?= htmlspecialchars($s['month']) ?>',<?php endforeach; ?>],
                            datasets: [{
                                label: 'Sales',
                                data: [<?php foreach ($salesChart as $s): ?><?= $s['count'] ?>,<?php endforeach; ?>],
                                backgroundColor: 'rgba(255,215,0,.7)',
                                borderColor: '#FFD700',
                                borderWidth: 2,
                                borderRadius: 6
                            },{
                                label: 'Earnings (₦)',
                                data: [<?php foreach ($salesChart as $s): ?><?= $s['earnings'] ?>,<?php endforeach; ?>],
                                backgroundColor: 'rgba(34,139,34,.6)',
                                borderColor: '#228B22',
                                borderWidth: 2,
                                borderRadius: 6,
                                yAxisID: 'y1'
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: { legend: { position: 'top', labels: { font: { family: 'Poppins', size: 12 } } } },
                            scales: {
                                y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,.05)' } },
                                y1: { beginAtZero: true, position: 'right', grid: { display: false }, ticks: { callback: function(v) { return '₦' + v; } } }
                            }
                        }
                    });
                } catch(e) { console.log('Sales chart error:', e); }

                try {
                    new Chart(document.getElementById('categoryChart'), {
                        type: 'doughnut',
                        data: {
                            labels: [<?php foreach ($categoriesDist as $c): ?>'<?= htmlspecialchars($c['name']) ?>',<?php endforeach; ?>],
                            datasets: [{
                                data: [<?php foreach ($categoriesDist as $c): ?><?= $c['count'] ?>,<?php endforeach; ?>],
                                backgroundColor: ['#FFD700','#228B22','#FF8C00','#32CD32','#9ACD32','#1a1a2e'],
                                borderWidth: 2,
                                borderColor: '#fff'
                            }]
                        },
                        options: {
                            responsive: true,
                            plugins: {
                                legend: { position: 'bottom', labels: { font: { family: 'Poppins', size: 11 }, padding: 12 } }
                            }
                        }
                    });
                } catch(e) { console.log('Category chart error:', e); }
            });
            </script>

        <?php elseif ($section === 'publish-book'): ?>
            <?php if (isset($_GET['action']) && $_GET['action'] === 'add'): ?>
            <?php
            $categories = [];
            try {
                $db = getDB();
                $stmt = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name");
                $categories = $stmt->fetchAll();
            } catch (Exception $e) {}
            ?>
            <div class="dashboard-header">
                <h1>Publish a Book</h1>
                <p>Add a new book to your catalog</p>
            </div>
            <div class="form-card" style="max-width:850px;margin:0 auto;">
                <form id="publishBookForm" onsubmit="event.preventDefault(); addBook(this)" enctype="multipart/form-data">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Book Title *</label>
                            <input type="text" name="title" id="bookTitle" required onkeyup="var s=this.value.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'');document.getElementById('autoSlug').value=s;document.getElementById('slugPreview').textContent=s||'your-book-link'">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Book Link / Slug</label>
                            <input type="text" name="slug" id="autoSlug" placeholder="Auto-generated" style="color:var(--text-light);font-size:.85rem;">
                            <small style="color:var(--text-light);font-size:.7rem;display:block;margin-top:4px;">https://egpbooks.co/books/<span id="slugPreview">your-book-link</span></small>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Author *</label>
                        <input type="text" name="author" value="<?= htmlspecialchars($publisher['name'] ?? $userName) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" rows="5" placeholder="Write a compelling description of your book..." style="min-height:120px;"></textarea>
                    </div>
                    <div class="form-group">
                        <label>Categories</label>
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;">
                            <?php foreach ($categories as $cat): ?>
                            <label style="display:flex;align-items:center;gap:8px;padding:8px 12px;background:var(--bg);border-radius:6px;border:1px solid var(--border);cursor:pointer;font-size:.85rem;font-weight:500;transition:.15s;"
                                   onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--border)'">
                                <input type="checkbox" name="categories[]" value="<?= $cat['id'] ?>" style="width:16px;height:16px;accent-color:var(--gold);">
                                <?= htmlspecialchars($cat['name']) ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Tags</label>
                        <input type="text" name="tags" placeholder="fiction, romance, adventure, mystery">
                        <small style="color:var(--text-light);font-size:.75rem;">Separate with commas</small>
                    </div>

                    <div style="margin:25px 0;border-top:1px solid var(--border);padding-top:20px;">
                        <label style="font-weight:700;display:block;margin-bottom:12px;font-size:1rem;">Book File Type *</label>
                        <div style="display:flex;gap:10px;margin-bottom:15px;">
                            <label style="flex:1;text-align:center;padding:12px 8px;border:2px solid var(--gold);border-radius:var(--radius-sm);cursor:pointer;font-weight:700;font-size:.85rem;transition:.15s;background:rgba(255,215,0,.1);"
                                   id="fileTypePdf"
                                   onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--gold)'">
                                <input type="radio" name="file_type_selector" value="pdf" checked style="display:none;" onchange="selectFileType('pdf')">
                                <span style="display:block;font-size:1.5rem;margin-bottom:4px;">📄</span>
                                PDF / Document
                            </label>
                            <label style="flex:1;text-align:center;padding:12px 8px;border:2px solid var(--border);border-radius:var(--radius-sm);cursor:pointer;font-weight:600;font-size:.85rem;transition:.15s;background:var(--bg);"
                                   id="fileTypeAudio"
                                   onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--border)'">
                                <input type="radio" name="file_type_selector" value="audio" style="display:none;" onchange="selectFileType('audio')">
                                <span style="display:block;font-size:1.5rem;margin-bottom:4px;">🎵</span>
                                Audio Book
                            </label>
                            <label style="flex:1;text-align:center;padding:12px 8px;border:2px solid var(--border);border-radius:var(--radius-sm);cursor:pointer;font-weight:600;font-size:.85rem;transition:.15s;background:var(--bg);"
                                   id="fileTypeVideo"
                                   onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--border)'">
                                <input type="radio" name="file_type_selector" value="video" style="display:none;" onchange="selectFileType('video')">
                                <span style="display:block;font-size:1.5rem;margin-bottom:4px;">🎬</span>
                                Video Book
                            </label>
                        </div>

                        <input type="hidden" name="action" value="add_book">
                        <div class="form-group">
                            <label style="font-weight:700;display:block;margin-bottom:8px;">Upload File *</label>
                            <div class="upload-dropzone" id="fileDropzone" data-max-size="5242880">
                                <span class="dropzone-icon">📄</span>
                                <span class="dropzone-text">Drop your book file here</span>
                                <span class="dropzone-hint" id="fileTypeHint">or click to browse (PDF max 5MB, Audio 20MB, Video 100MB)</span>
                                <input type="file" name="book_file" id="bookFile" accept=".pdf,.epub,.mobi,.docx,.txt" required onchange="handleFileSelect(this,'fileDropzone')">
                            </div>
                            <input type="hidden" name="file_format" id="fileFormatInput" value="pdf">
                        </div>
                        <div class="form-group">
                            <label style="font-weight:700;display:block;margin-bottom:8px;">Book Cover</label>
                            <div class="upload-dropzone" id="coverDropzone" style="padding:20px;">
                                <div style="display:flex;align-items:center;gap:15px;">
                                    <div id="coverPreview" style="width:70px;height:90px;background:var(--bg);border-radius:6px;display:flex;align-items:center;justify-content:center;font-size:2rem;color:var(--text-light);border:1px solid var(--border);flex-shrink:0;overflow:hidden;">📖</div>
                                    <div style="text-align:left;">
                                        <span class="dropzone-text" style="font-size:.85rem;">Upload Cover Image</span>
                                        <span class="dropzone-hint" style="font-size:.75rem;">JPG, PNG, WebP</span>
                                    </div>
                                </div>
                                <input type="file" name="book_cover" accept="image/*" onchange="handleCoverSelect(this)">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label style="font-weight:700;display:block;margin-bottom:8px;">Book Access Type *</label>
                        <div style="display:flex;gap:10px;">
                            <label style="flex:1;text-align:center;padding:12px;border:2px solid var(--gold);border-radius:var(--radius-sm);cursor:pointer;font-weight:700;font-size:.9rem;transition:.15s;background:rgba(255,215,0,.1);"
                                   id="accessDownload"
                                   onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--gold)'">
                                <input type="radio" name="access_type" value="download" checked style="display:none;" onchange="selectAccessType('download')">
                                <span style="display:block;font-size:1.3rem;margin-bottom:4px;">⬇️</span>
                                Download
                            </label>
                            <label style="flex:1;text-align:center;padding:12px;border:2px solid var(--border);border-radius:var(--radius-sm);cursor:pointer;font-weight:600;font-size:.9rem;transition:.15s;background:var(--bg);"
                                   id="accessOnline"
                                   onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--border)'">
                                <input type="radio" name="access_type" value="read_online" style="display:none;" onchange="selectAccessType('read_online')">
                                <span style="display:block;font-size:1.3rem;margin-bottom:4px;">🌐</span>
                                Read Online
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label style="font-weight:700;display:block;margin-bottom:8px;">Price (₦) *</label>
                        <div style="display:flex;gap:10px;margin-bottom:10px;">
                            <label style="flex:1;text-align:center;padding:10px;border:2px solid var(--border);border-radius:var(--radius-sm);cursor:pointer;font-weight:600;font-size:.9rem;transition:.15s;background:var(--bg);"
                                   id="priceFree"
                                   onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--border)'">
                                <input type="radio" name="price_option" value="free" style="display:none;" onchange="setPriceOption('free')"> 🆓 Free
                            </label>
                            <label style="flex:1;text-align:center;padding:10px;border:2px solid var(--gold);border-radius:var(--radius-sm);cursor:pointer;font-weight:700;font-size:.9rem;transition:.15s;background:rgba(255,215,0,.1);"
                                   id="pricePaid"
                                   onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--gold)'">
                                <input type="radio" name="price_option" value="paid" checked style="display:none;" onchange="setPriceOption('paid')"> 💰 Paid
                            </label>
                        </div>
                        <input type="number" name="price" id="priceInput" step="0.01" min="0" value="0" placeholder="Enter price" style="max-width:300px;">
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;margin-bottom:18px;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Language</label>
                            <select name="language" style="width:100%;padding:12px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-size:.9rem;background:var(--white);">
                                <option value="English">English</option>
                                <option value="French">French</option>
                                <option value="Spanish">Spanish</option>
                                <option value="Arabic">Arabic</option>
                                <option value="Portuguese">Portuguese</option>
                                <option value="German">German</option>
                                <option value="Chinese">Chinese</option>
                                <option value="Japanese">Japanese</option>
                                <option value="Russian">Russian</option>
                                <option value="Italian">Italian</option>
                                <option value="Dutch">Dutch</option>
                                <option value="Polish">Polish</option>
                                <option value="Turkish">Turkish</option>
                                <option value="Hausa">Hausa</option>
                                <option value="Yoruba">Yoruba</option>
                                <option value="Igbo">Igbo</option>
                                <option value="Swahili">Swahili</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Page Count</label>
                            <input type="number" name="page_count" min="0" placeholder="e.g. 250" style="width:100%;padding:12px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-size:.9rem;">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Discount Price (₦)</label>
                            <input type="number" name="discount_price" step="0.01" min="0" placeholder="e.g. 500.00" style="width:100%;padding:12px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-size:.9rem;">
                        </div>
                    </div>

                    <div class="form-group" style="border:2px solid var(--border);border-radius:var(--radius-sm);padding:15px;margin-bottom:18px;">
                        <label style="font-weight:700;display:block;margin-bottom:10px;">🏷️ Features / Badges</label>
                        <div style="display:flex;flex-wrap:wrap;gap:10px;">
                            <label style="display:flex;align-items:center;gap:6px;padding:8px 14px;background:var(--bg);border-radius:20px;border:1px solid var(--border);cursor:pointer;font-size:.85rem;font-weight:500;transition:.15s;"
                                   onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--border)'">
                                <input type="checkbox" name="features[]" value="bestseller" style="width:16px;height:16px;accent-color:var(--gold);"> 🏆 Best Seller
                            </label>
                            <label style="display:flex;align-items:center;gap:6px;padding:8px 14px;background:var(--bg);border-radius:20px;border:1px solid var(--border);cursor:pointer;font-size:.85rem;font-weight:500;transition:.15s;"
                                   onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--border)'">
                                <input type="checkbox" name="features[]" value="popular" style="width:16px;height:16px;accent-color:var(--gold);"> 🔥 Popular
                            </label>
                            <label style="display:flex;align-items:center;gap:6px;padding:8px 14px;background:var(--bg);border-radius:20px;border:1px solid var(--border);cursor:pointer;font-size:.85rem;font-weight:500;transition:.15s;"
                                   onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--border)'">
                                <input type="checkbox" name="features[]" value="new_release" style="width:16px;height:16px;accent-color:var(--gold);"> 🆕 New Release
                            </label>
                            <label style="display:flex;align-items:center;gap:6px;padding:8px 14px;background:var(--bg);border-radius:20px;border:1px solid var(--border);cursor:pointer;font-size:.85rem;font-weight:500;transition:.15s;"
                                   onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--border)'">
                                <input type="checkbox" name="features[]" value="editor_pick" style="width:16px;height:16px;accent-color:var(--gold);"> ⭐ Editor's Pick
                            </label>
                            <label style="display:flex;align-items:center;gap:6px;padding:8px 14px;background:var(--bg);border-radius:20px;border:1px solid var(--border);cursor:pointer;font-size:.85rem;font-weight:500;transition:.15s;"
                                   onmouseover="this.style.borderColor='var(--gold)'" onmouseout="this.style.borderColor='var(--border)'">
                                <input type="checkbox" name="features[]" value="coming_soon" style="width:16px;height:16px;accent-color:var(--gold);"> 📅 Coming Soon
                            </label>
                        </div>
                    </div>

                    <div class="form-group" style="border:2px solid var(--border);border-radius:var(--radius-sm);padding:15px;">
                        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-weight:600;">
                            <input type="checkbox" name="allow_affiliate" value="1" onchange="document.getElementById('commissionSection').style.display=this.checked?'block':'none'" style="width:18px;height:18px;accent-color:var(--gold);">
                            Allow affiliates to promote this book
                        </label>
                        <div id="commissionSection" style="display:none;margin-top:12px;padding:12px;background:var(--bg);border-radius:var(--radius-sm);">
                            <div class="form-row">
                                <div class="form-group">
                                    <label>Commission Type</label>
                                    <select name="commission_type">
                                        <option value="percentage">Percentage (%)</option>
                                        <option value="fixed">Fixed Price (₦)</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>Commission Value</label>
                                    <input type="number" name="commission_value" step="0.01" min="0" value="10">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group" style="border:2px solid var(--border);border-radius:var(--radius-sm);padding:15px;margin-bottom:18px;">
                        <label style="display:flex;align-items:center;gap:10px;cursor:pointer;font-weight:600;">
                            <input type="checkbox" name="is_limited_edition" value="1" onchange="document.getElementById('limitedStockSection').style.display=this.checked?'block':'none'" style="width:18px;height:18px;accent-color:var(--gold);">
                            🏆 Limited Edition
                        </label>
                        <div id="limitedStockSection" style="display:none;margin-top:12px;padding:12px;background:var(--bg);border-radius:var(--radius-sm);">
                            <div class="form-group" style="margin-bottom:0;">
                                <label>Stock Quantity *</label>
                                <input type="number" name="stock" min="1" value="1" placeholder="Number of copies available" style="width:100%;padding:12px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-size:.9rem;">
                                <small style="color:var(--text-light);font-size:.75rem;display:block;margin-top:4px;">Set the total number of copies for this limited edition run.</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-group" style="margin-top:20px;">
                        <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;font-size:.85rem;">
                            <input type="checkbox" name="agree_terms" required style="width:18px;height:18px;accent-color:var(--gold);margin-top:2px;">
                            I confirm that I have the rights to publish this book and agree to the <a href="#" style="color:var(--green-dark);font-weight:600;">Terms of Service</a>
                        </label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg btn-block" style="margin-top:10px;">📖 Publish Book</button>
                </form>
            </div>
            <?php else: ?>
            <?php
            $search = sanitize($_GET['search'] ?? '');
            $statusFilter = sanitize($_GET['status'] ?? '');
            $catFilter = sanitize($_GET['category'] ?? '');
            $page = max(1, intval($_GET['page'] ?? 1));
            $result = getPublisherBooks($publisher['id'], $search, $statusFilter, $catFilter, $page, 10);
            $myBooks = $result['books'];
            $totalPages = $result['pages'];
            $currentPage = $result['page'];
            $allCategories = [];
            try {
                $db = getDB();
                $allCategories = $db->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY name")->fetchAll();
            } catch (Exception $e) {}
            ?>
            <div class="dashboard-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h1>My Books</h1>
                    <p><?= $result['total'] ?> book(s) published</p>
                </div>
                <a href="?section=publish-book&action=add" class="btn btn-primary">+ Publish New Book</a>
            </div>
            <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;margin-bottom:20px;">
                <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
                    <input type="hidden" name="section" value="publish-book">
                    <div style="flex:2;min-width:180px;">
                        <label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:4px;">Search</label>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search by title or author..." style="width:100%;padding:10px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-size:.85rem;">
                    </div>
                    <div style="flex:1;min-width:140px;">
                        <label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:4px;">Status</label>
                        <select name="status" style="width:100%;padding:10px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-size:.85rem;background:var(--white);">
                            <option value="">All</option>
                            <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div style="flex:1;min-width:140px;">
                        <label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:4px;">Category</label>
                        <select name="category" style="width:100%;padding:10px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-size:.85rem;background:var(--white);">
                            <option value="">All Categories</option>
                            <?php foreach ($allCategories as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= $catFilter == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" style="padding:10px 20px;">Filter</button>
                    <?php if ($search || $statusFilter || $catFilter): ?>
                    <a href="?section=publish-book" class="btn btn-outline" style="padding:10px 20px;">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
            <?php if ($myBooks): ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:18px;">
                <?php foreach ($myBooks as $book):
                $r = round($book['avg_rating'] * 2) / 2;
                $full = floor($r); $half = ($r - $full) >= 0.5 ? 1 : 0; $empty = 5 - $full - $half;
                ?>
                <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);overflow:hidden;transition:.2s;display:flex;flex-direction:column;" onmouseover="this.style.boxShadow='0 6px 20px rgba(0,0,0,.12)'" onmouseout="this.style.boxShadow='var(--shadow)'">
                    <a href="?section=book-details&id=<?= $book['id'] ?>" style="text-decoration:none;color:inherit;">
                        <div style="aspect-ratio:3/4;background:var(--bg);overflow:hidden;">
                            <?php if ($book['cover_image']): ?>
                            <img src="/egpbooks/<?= htmlspecialchars($book['cover_image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                            <?php else: ?>
                            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:3rem;color:var(--text-light);">📖</div>
                            <?php endif; ?>
                        </div>
                        <div style="padding:12px;flex:1;display:flex;flex-direction:column;gap:4px;">
                            <strong style="font-size:.85rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?= htmlspecialchars($book['title']) ?></strong>
                            <span style="font-size:.75rem;color:var(--text-light);">by <?= htmlspecialchars($book['author']) ?></span>
                            <div style="margin:4px 0;font-size:.85rem;letter-spacing:1px;">
                                <?php for ($i = 0; $i < $full; $i++): ?><span style="color:#FFD700;">★</span><?php endfor; ?>
                                <?php if ($half): ?><span style="position:relative;display:inline-block;width:.85rem;overflow:hidden;vertical-align:middle;"><span style="color:#ccc;">★</span><span style="position:absolute;top:0;left:0;width:50%;overflow:hidden;color:#FFD700;">★</span></span><?php endif; ?>
                                <?php for ($i = 0; $i < $empty; $i++): ?><span style="color:#ccc;">★</span><?php endfor; ?>
                                <span style="font-size:.7rem;color:var(--text-light);margin-left:4px;">(<?= number_format($book['avg_rating'], 1) ?>)</span>
                            </div>
                            <div style="margin-top:auto;display:flex;justify-content:space-between;align-items:center;">
                                <span style="font-weight:700;font-size:.9rem;color:var(--green-dark);">
                                    <?php if ($book['discount_price'] > 0): ?>
                                    ₦<?= number_format($book['discount_price']) ?>
                                    <?php else: ?>
                                    ₦<?= number_format($book['price']) ?>
                                    <?php endif; ?>
                                </span>
                                <span class="status-badge <?= $book['is_active'] ? 'active' : 'inactive' ?>" style="font-size:.7rem;"><?= $book['is_active'] ? 'Active' : 'Inactive' ?></span>
                            </div>
                        </div>
                    </a>
                    <div style="padding:8px 12px 10px;border-top:1px solid var(--border);display:flex;gap:8px;">
                        <a href="?section=book-details&id=<?= $book['id'] ?>" class="btn btn-sm btn-outline" style="flex:1;text-align:center;font-size:.75rem;padding:6px;">✏️ Edit</a>
                        <button class="btn btn-sm btn-outline" style="flex:1;text-align:center;font-size:.75rem;padding:6px;color:var(--danger);border-color:var(--danger);" onclick="if(confirm('Delete this book?')){fetch('/egpbooks/api/publisher.php',{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=delete_book&book_id=<?= $book['id'] ?>'}).then(r=>r.json()).then(d=>{if(d.success)window.location.href='?section=publish-book';else alert(d.message)});}">🗑️</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php if ($totalPages > 1): ?>
            <div style="display:flex;justify-content:center;gap:6px;margin-top:25px;flex-wrap:wrap;">
                <?php if ($currentPage > 1): ?>
                <a href="?section=publish-book&search=<?= urlencode($search) ?>&status=<?= urlencode($statusFilter) ?>&category=<?= urlencode($catFilter) ?>&page=<?= $currentPage - 1 ?>" class="btn btn-outline" style="padding:8px 14px;font-size:.85rem;">← Prev</a>
                <?php endif; ?>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?section=publish-book&search=<?= urlencode($search) ?>&status=<?= urlencode($statusFilter) ?>&category=<?= urlencode($catFilter) ?>&page=<?= $i ?>" class="btn <?= $i === $currentPage ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 14px;font-size:.85rem;<?= $i === $currentPage ? '' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
                <?php if ($currentPage < $totalPages): ?>
                <a href="?section=publish-book&search=<?= urlencode($search) ?>&status=<?= urlencode($statusFilter) ?>&category=<?= urlencode($catFilter) ?>&page=<?= $currentPage + 1 ?>" class="btn btn-outline" style="padding:8px 14px;font-size:.85rem;">Next →</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon">📝</span>
                <h3>No books yet</h3>
                <p>Publish your first book to start selling on EGPBooks!</p>
                <a href="?section=publish-book&action=add" class="btn btn-primary" style="margin-top:10px;">Publish Your First Book</a>
            </div>
            <?php endif; ?>
            <?php endif; ?>

        <?php elseif ($section === 'book-details'): ?>
            <?php
            $bookId = intval($_GET['id'] ?? 0);
            $book = null;
            $bookCategories = [];
            try {
                $db = getDB();
                $stmt = $db->prepare("SELECT b.*, COALESCE(AVG(r.rating), 0) as avg_rating FROM books b LEFT JOIN reviews r ON b.id = r.book_id WHERE b.id = ? AND b.publisher_id = ? GROUP BY b.id");
                $stmt->execute([$bookId, $publisher['id']]);
                $book = $stmt->fetch();
                if ($book) {
                    $catStmt = $db->prepare("SELECT category_id FROM book_categories WHERE book_id = ?");
                    $catStmt->execute([$bookId]);
                    $bookCategories = array_column($catStmt->fetchAll(), 'category_id');
                }
            } catch (Exception $e) {}
            if (!$book): ?>
            <div class="empty-state">
                <span class="empty-icon">🔍</span>
                <h3>Book not found</h3>
                <a href="?section=publish-book" class="btn btn-primary">← Back to My Books</a>
            </div>
            <?php else: ?>
            <div class="dashboard-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <div>
                    <h1><?= htmlspecialchars($book['title']) ?></h1>
                    <p>by <?= htmlspecialchars($book['author']) ?></p>
                </div>
                <div style="display:flex;gap:8px;">
                    <button class="btn btn-primary" id="editBookBtn" onclick="document.getElementById('editBookForm').style.display='block';this.style.display='none'">✏️ Edit Book</button>
                    <button class="btn btn-danger" onclick="deleteBook(<?= $book['id'] ?>)">🗑️ Delete</button>
                    <a href="?section=publish-book" class="btn btn-outline">← Back</a>
                </div>
            </div>
            <div style="display:grid;grid-template-columns:200px 1fr;gap:25px;margin-top:20px;">
                <div>
                    <?php if ($book['cover_image']): ?>
                    <img src="/egpbooks/<?= htmlspecialchars($book['cover_image']) ?>" alt="" style="width:100%;border-radius:var(--radius);box-shadow:var(--shadow);">
                    <?php else: ?>
                    <div style="width:100%;aspect-ratio:3/4;background:var(--bg);border-radius:var(--radius);display:flex;align-items:center;justify-content:center;font-size:4rem;">📖</div>
                    <?php endif; ?>
                </div>
                <div>
                    <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                            <div><strong>Price:</strong> ₦<?= number_format($book['price'], 2) ?></div>
                            <div><strong>Discount:</strong> <?= $book['discount_price'] > 0 ? '₦'.number_format($book['discount_price'], 2) : 'None' ?></div>
                            <div><strong>Status:</strong> <span class="status-badge <?= $book['is_active'] ? 'active' : 'inactive' ?>"><?= $book['is_active'] ? 'Active' : 'Inactive' ?></span></div>
                            <div><strong>Rating:</strong> <?= number_format($book['avg_rating'], 1) ?> ⭐</div>
                            <div><strong>Language:</strong> <?= htmlspecialchars($book['language'] ?? 'English') ?></div>
                            <div><strong>Pages:</strong> <?= $book['page_count'] ?: 'N/A' ?></div>
                            <div><strong>Access:</strong> <?= $book['access_type'] === 'download' ? 'Download' : 'Read Online' ?></div>
                            <div><strong>File:</strong> <?= strtoupper($book['file_format'] ?? 'PDF') ?></div>
                        </div>
                        <?php if ($book['description']): ?>
                        <div style="margin-top:15px;padding-top:15px;border-top:1px solid var(--border);">
                            <strong>Description</strong>
                            <p style="margin-top:6px;color:var(--text-light);font-size:.9rem;"><?= nl2br(htmlspecialchars($book['description'])) ?></p>
                        </div>
                        <?php endif; ?>
                        <?php if ($book['tags']): ?>
                        <div style="margin-top:15px;padding-top:15px;border-top:1px solid var(--border);">
                            <strong>Tags:</strong>
                            <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:6px;">
                                <?php foreach (explode(',', $book['tags']) as $tag): ?>
                                <span style="padding:3px 10px;background:var(--bg);border-radius:12px;font-size:.8rem;"><?= htmlspecialchars(trim($tag)) ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>

                    <div id="editBookForm" style="display:none;margin-top:25px;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
                        <h3 style="margin-bottom:15px;">✏️ Edit Book</h3>
                        <form onsubmit="event.preventDefault(); updateBook(this)">
                            <input type="hidden" name="action" value="update_book">
                            <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                                <div class="form-group"><label>Title *</label><input type="text" name="title" value="<?= htmlspecialchars($book['title']) ?>" required></div>
                                <div class="form-group"><label>Author *</label><input type="text" name="author" value="<?= htmlspecialchars($book['author']) ?>" required></div>
                                <div class="form-group"><label>Slug</label><input type="text" name="slug" value="<?= htmlspecialchars($book['slug']) ?>"></div>
                                <div class="form-group"><label>Language</label>
                                    <select name="language">
                                        <option value="English" <?= ($book['language']??'English')==='English'?'selected':'' ?>>English</option>
                                        <option value="French" <?= ($book['language']??'')==='French'?'selected':'' ?>>French</option>
                                        <option value="Spanish" <?= ($book['language']??'')==='Spanish'?'selected':'' ?>>Spanish</option>
                                        <option value="Arabic" <?= ($book['language']??'')==='Arabic'?'selected':'' ?>>Arabic</option>
                                        <option value="Portuguese" <?= ($book['language']??'')==='Portuguese'?'selected':'' ?>>Portuguese</option>
                                        <option value="German" <?= ($book['language']??'')==='German'?'selected':'' ?>>German</option>
                                        <option value="Other" <?= ($book['language']??'')==='Other'?'selected':'' ?>>Other</option>
                                    </select>
                                </div>
                                <div class="form-group"><label>Price (₦)</label><input type="number" name="price" step="0.01" min="0" value="<?= $book['price'] ?>"></div>
                                <div class="form-group"><label>Discount Price (₦)</label><input type="number" name="discount_price" step="0.01" min="0" value="<?= $book['discount_price'] ?>"></div>
                                <div class="form-group"><label>Page Count</label><input type="number" name="page_count" min="0" value="<?= $book['page_count'] ?>"></div>
                                <div class="form-group"><label>Access Type</label>
                                    <select name="access_type">
                                        <option value="download" <?= $book['access_type']==='download'?'selected':'' ?>>Download</option>
                                        <option value="read_online" <?= $book['access_type']==='read_online'?'selected':'' ?>>Read Online</option>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group"><label>Tags</label><input type="text" name="tags" value="<?= htmlspecialchars($book['tags'] ?? '') ?>" placeholder="comma, separated"></div>
                            <div class="form-group"><label>Description</label><textarea name="description" rows="4"><?= htmlspecialchars($book['description'] ?? '') ?></textarea></div>
                            <div class="form-group"><label>Status</label>
                                <select name="is_active">
                                    <option value="1" <?= $book['is_active']?'selected':'' ?>>Active</option>
                                    <option value="0" <?= !$book['is_active']?'selected':'' ?>>Inactive</option>
                                </select>
                            </div>
                            <div style="display:flex;gap:10px;margin-top:10px;">
                                <button type="submit" class="btn btn-primary">💾 Save Changes</button>
                                <button type="button" class="btn btn-outline" onclick="document.getElementById('editBookForm').style.display='none';document.getElementById('editBookBtn').style.display=''">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        <?php elseif ($section === 'my-store'): ?>
            <div class="dashboard-header">
                <h1>My Store</h1>
                <p>Your publisher storefront</p>
            </div>

            <!-- Store Banner Section -->
            <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);overflow:hidden;margin-bottom:25px;">
                <!-- Banner -->
                <div style="width:100%;height:200px;background:linear-gradient(135deg, var(--gold), var(--green-dark));position:relative;overflow:hidden;">
                    <?php if ($publisher['banner']): ?>
                    <img src="/egpbooks/<?= htmlspecialchars($publisher['banner']) ?>" alt="Store Banner" style="width:100%;height:100%;object-fit:cover;">
                    <?php else: ?>
                    <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:3rem;opacity:0.3;">🏪</div>
                    <?php endif; ?>
                </div>

                <!-- Store Info -->
                <div style="padding:30px;position:relative;margin-top:-50px;z-index:10;">
                    <div style="display:flex;gap:20px;align-items:flex-start;">
                        <!-- Logo -->
                        <div style="width:100px;height:100px;background:var(--white);border:3px solid var(--border);border-radius:var(--radius);overflow:hidden;flex-shrink:0;box-shadow:var(--shadow);">
                            <?php if ($publisher['logo']): ?>
                            <img src="/egpbooks/<?= htmlspecialchars($publisher['logo']) ?>" alt="Logo" style="width:100%;height:100%;object-fit:cover;">
                            <?php else: ?>
                            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:2.5rem;background:var(--bg);">🏢</div>
                            <?php endif; ?>
                        </div>

                        <!-- Store Details -->
                        <div style="flex:1;">
                            <div style="display:flex;justify-content:space-between;align-items:start;gap:15px;flex-wrap:wrap;">
                                <div>
                                    <h1 style="margin:0 0 5px 0;font-size:2rem;"><?= htmlspecialchars($publisher['name']) ?></h1>
                                    <p style="margin:0 0 10px 0;color:var(--text-light);font-size:.95rem;">https://egpbooks.co/<?= htmlspecialchars($publisher['slug'] ?? 'store') ?></p>
                                    <span class="status-badge <?= $publisher['is_verified'] ? 'active' : 'inactive' ?>" style="font-size:.85rem;">
                                        <?= $publisher['is_verified'] ? '✓ Verified Store' : '⏳ Pending Verification' ?>
                                    </span>
                                </div>
                                <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;">
                                    <button class="btn btn-primary" onclick="document.getElementById('editStoreModal').style.display='flex'">✏️ Edit Store</button>
                                    <button class="btn btn-outline" onclick="copyStoreLink()">📤 Share Store</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <?php if ($publisher['description']): ?>
                    <div style="margin-top:20px;padding-top:20px;border-top:1px solid var(--border);">
                        <h3 style="margin:0 0 10px 0;">About Store</h3>
                        <p style="color:var(--text-light);line-height:1.6;margin:0;"><?= htmlspecialchars($publisher['description']) ?></p>
                    </div>
                    <?php endif; ?>

                    <!-- Social Links -->
                    <?php
                    $socialLinks = [];
                    if ($publisher['social_links']) {
                        $socialLinks = json_decode($publisher['social_links'], true) ?? [];
                    }
                    ?>
                    <?php if (!empty($socialLinks)): ?>
                    <div style="margin-top:20px;padding-top:20px;border-top:1px solid var(--border);">
                        <h3 style="margin:0 0 15px 0;">Connect With Us</h3>
                        <div style="display:flex;gap:10px;flex-wrap:wrap;">
                            <?php if (!empty($socialLinks['facebook'])): ?>
                            <a href="https://facebook.com/<?= htmlspecialchars($socialLinks['facebook']) ?>" target="_blank" class="btn btn-outline" style="gap:6px;">
                                <span>📘</span> Facebook
                            </a>
                            <?php endif; ?>
                            <?php if (!empty($socialLinks['instagram'])): ?>
                            <a href="https://instagram.com/<?= htmlspecialchars($socialLinks['instagram']) ?>" target="_blank" class="btn btn-outline" style="gap:6px;">
                                <span>📸</span> Instagram
                            </a>
                            <?php endif; ?>
                            <?php if (!empty($socialLinks['twitter'])): ?>
                            <a href="https://x.com/<?= htmlspecialchars($socialLinks['twitter']) ?>" target="_blank" class="btn btn-outline" style="gap:6px;">
                                <span>🐦</span> Twitter
                            </a>
                            <?php endif; ?>
                            <?php if (!empty($socialLinks['website'])): ?>
                            <a href="<?= htmlspecialchars($socialLinks['website']) ?>" target="_blank" class="btn btn-outline" style="gap:6px;">
                                <span>🌐</span> Website
                            </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Stats -->
                    <div style="margin-top:20px;padding-top:20px;border-top:1px solid var(--border);">
                        <div class="stats-row">
                            <div class="stat-card">
                                <div class="stat-icon green">📚</div>
                                <div class="stat-info">
                                    <h3><?= count($books) ?></h3>
                                    <p>Books Published</p>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon gold">⭐</div>
                                <div class="stat-info">
                                    <h3><?= isset($publisher['avg_rating']) ? number_format($publisher['avg_rating'], 1) : '0' ?></h3>
                                    <p>Store Rating</p>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon orange">💰</div>
                                <div class="stat-info">
                                    <h3><?= $publisher['commission_rate'] ?? 0 ?>%</h3>
                                    <p>Commission Rate</p>
                                </div>
                            </div>
                            <div class="stat-card">
                                <div class="stat-icon blue">📈</div>
                                <div class="stat-info">
                                    <h3><?= $totalSales ?></h3>
                                    <p>Total Sales</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- View Store Button -->
            <div style="text-align:center;margin-bottom:25px;">
                <a href="/egpbooks/<?= htmlspecialchars($publisher['slug'] ?? $publisher['id']) ?>" class="btn btn-primary btn-lg">
                    👁️ View Public Store
                </a>
            </div>

        <?php elseif ($section === 'my-store-old'): ?>

        <?php elseif ($section === 'transactions'):
            $txEarned = 0;
            $txWithdrawn = 0;
            $txPendingPayout = 0;
            $txBalance = 0;
            $txSales = [];
            $txPayouts = [];
            $txTotalSales = 0;
            try {
                $db = getDB();
                $stmt = $db->prepare("SELECT COALESCE(SUM(oi.price - oi.commission_amount), 0) FROM order_items oi JOIN books b ON oi.book_id = b.id JOIN orders o ON oi.order_id = o.id WHERE b.publisher_id = ? AND o.payment_status = 'completed'");
                $stmt->execute([$publisher['id']]);
                $txEarned = (float)$stmt->fetchColumn();

                $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM publisher_payouts WHERE publisher_id = ? AND status IN ('approved','paid')");
                $stmt->execute([$publisher['id']]);
                $txWithdrawn = (float)$stmt->fetchColumn();

                $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM publisher_payouts WHERE publisher_id = ? AND status = 'pending'");
                $stmt->execute([$publisher['id']]);
                $txPendingPayout = (float)$stmt->fetchColumn();

                $txBalance = $txEarned - $txWithdrawn;

                $stmt = $db->prepare("SELECT oi.id, oi.price, o.created_at, b.title as book_title, b.cover_image, oi.item_type, oi.commission_amount, o.order_number, o.payment_status, u.full_name as buyer_name FROM order_items oi JOIN books b ON oi.book_id = b.id JOIN orders o ON oi.order_id = o.id JOIN users u ON o.user_id = u.id WHERE b.publisher_id = ? ORDER BY o.created_at DESC LIMIT 50");
                $stmt->execute([$publisher['id']]);
                $txSales = $stmt->fetchAll();
                $txTotalSales = count($txSales);

                $stmt = $db->prepare("SELECT id, amount, status, created_at, processed_at FROM publisher_payouts WHERE publisher_id = ? ORDER BY created_at DESC LIMIT 50");
                $stmt->execute([$publisher['id']]);
                $txPayouts = $stmt->fetchAll();
            } catch (Exception $e) { error_log($e->getMessage()); }
        ?>
            <div class="dashboard-header">
                <h1>💳 Transactions</h1>
                <p>Sales and withdrawal history</p>
            </div>

            <div class="stats-row" style="margin-bottom:25px;">
                <div class="stat-card">
                    <div class="stat-icon green">💰</div>
                    <div class="stat-info"><h3>₦ <?= number_format($txEarned, 2) ?></h3><p>Total Sales</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange">🏦</div>
                    <div class="stat-info"><h3>₦ <?= number_format($txWithdrawn, 2) ?></h3><p>Withdrawn</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon blue">⏳</div>
                    <div class="stat-info"><h3>₦ <?= number_format($txPendingPayout, 2) ?></h3><p>Pending Withdrawals</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon gold">💵</div>
                    <div class="stat-info"><h3>₦ <?= number_format($txBalance, 2) ?></h3><p>Available Balance</p></div>
                </div>
            </div>

            <div class="tabs-container" style="margin-bottom:25px;">
                <div style="display:flex;gap:0;border-bottom:2px solid var(--border);">
                    <button class="tab-btn active" id="tabSalesBtn" onclick="switchTxTab('sales')" style="padding:12px 24px;border:none;background:none;font-weight:600;font-size:.9rem;cursor:pointer;color:var(--gold);border-bottom:2px solid var(--gold);margin-bottom:-2px;transition:.15s;">📚 Sales (<?= $txTotalSales ?>)</button>
                    <button class="tab-btn" id="tabPayoutsBtn" onclick="switchTxTab('payouts')" style="padding:12px 24px;border:none;background:none;font-weight:600;font-size:.9rem;cursor:pointer;color:var(--text-light);border-bottom:2px solid transparent;margin-bottom:-2px;transition:.15s;">🏦 Withdrawals (<?= count($txPayouts) ?>)</button>
                </div>
            </div>

            <div id="txSalesSection">
                <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
                    <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">📋 Sales History</h3>
                    <?php if ($txSales): ?>
                    <div class="table-wrap">
                        <table class="dashboard-table">
                            <thead>
                                <tr><th>Order</th><th>Book</th><th>Buyer</th><th>Amount</th><th>Status</th><th>Date</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($txSales as $s): 
                                    $netPrice = $s['price'] - (float)($s['commission_amount'] ?? 0);
                                ?>
                                <tr>
                                    <td><strong style="font-size:.85rem;">#<?= htmlspecialchars($s['order_number']) ?></strong></td>
                                    <td>
                                        <div style="display:flex;align-items:center;gap:10px;">
                                            <?php if ($s['cover_image']): ?>
                                            <img src="/egpbooks/<?= htmlspecialchars($s['cover_image']) ?>" alt="" style="width:32px;height:42px;object-fit:cover;border-radius:3px;">
                                            <?php endif; ?>
                                            <span style="font-size:.85rem;font-weight:600;"><?= htmlspecialchars($s['book_title']) ?></span>
                                        </div>
                                    </td>
                                    <td style="font-size:.85rem;"><?= htmlspecialchars($s['buyer_name']) ?></td>
                                    <td style="font-weight:700;">₦ <?= number_format($netPrice, 2) ?></td>
                                    <td><span class="status-badge <?= $s['payment_status'] === 'completed' ? 'active' : ($s['payment_status'] === 'failed' ? 'inactive' : '') ?>" style="font-size:.75rem;"><?= ucfirst($s['payment_status']) ?></span></td>
                                    <td style="font-size:.83rem;color:var(--text-light);"><?= date('M d, Y', strtotime($s['created_at'])) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="empty-state" style="padding:20px;">
                        <span class="empty-icon" style="font-size:2rem;">📦</span>
                        <h3>No sales yet</h3>
                        <p style="font-size:.9rem;">Sales will appear here once customers purchase your books.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <div id="txPayoutsSection" style="display:none;">
                <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
                    <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">🏦 Withdrawal History</h3>
                    <?php if ($txPayouts): ?>
                    <div class="table-wrap">
                        <table class="dashboard-table">
                            <thead>
                                <tr><th>#</th><th>Amount</th><th>Status</th><th>Requested</th><th>Processed</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($txPayouts as $i => $ph): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><strong>₦ <?= number_format($ph['amount'], 2) ?></strong></td>
                                    <td>
                                        <span class="status-badge <?= $ph['status'] === 'paid' || $ph['status'] === 'approved' ? 'active' : ($ph['status'] === 'cancelled' ? 'inactive' : '') ?>">
                                            <?= ucfirst($ph['status']) ?>
                                        </span>
                                    </td>
                                    <td style="font-size:.83rem;"><?= date('M d, Y', strtotime($ph['created_at'])) ?></td>
                                    <td style="font-size:.83rem;color:var(--text-light);"><?= $ph['processed_at'] ? date('M d, Y', strtotime($ph['processed_at'])) : '—' ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <div class="empty-state" style="padding:20px;">
                        <span class="empty-icon" style="font-size:2rem;">🏦</span>
                        <h3>No withdrawals yet</h3>
                        <p style="font-size:.9rem;">Withdrawals will appear here once you request a payout.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <script>
            function switchTxTab(tab) {
                const salesBtn = document.getElementById('tabSalesBtn');
                const payoutsBtn = document.getElementById('tabPayoutsBtn');
                const salesSection = document.getElementById('txSalesSection');
                const payoutsSection = document.getElementById('txPayoutsSection');
                if (tab === 'sales') {
                    salesBtn.style.color = 'var(--gold)';
                    salesBtn.style.borderBottomColor = 'var(--gold)';
                    payoutsBtn.style.color = 'var(--text-light)';
                    payoutsBtn.style.borderBottomColor = 'transparent';
                    salesSection.style.display = 'block';
                    payoutsSection.style.display = 'none';
                } else {
                    payoutsBtn.style.color = 'var(--gold)';
                    payoutsBtn.style.borderBottomColor = 'var(--gold)';
                    salesBtn.style.color = 'var(--text-light)';
                    salesBtn.style.borderBottomColor = 'transparent';
                    salesSection.style.display = 'none';
                    payoutsSection.style.display = 'block';
                }
            }
            </script>

        <?php elseif ($section === 'wallet'):
            $filterStatus = sanitize($_GET['filter_status'] ?? '');
            $filterRange = sanitize($_GET['filter_range'] ?? 'all');
            $filterBook = (int)($_GET['filter_book'] ?? 0);
            $walletPage = max(1, (int)($_GET['wpage'] ?? 1));
            $walletLimit = 15;
            $walletOffset = ($walletPage - 1) * $walletLimit;

            $totalEarned = 0;
            $totalWithdrawn = 0;
            $totalPending = 0;
            $walletSales = [];
            $walletTotalRows = 0;

            $rangeWhere = '';
            if ($filterRange === '7days') $rangeWhere = 'AND o.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)';
            elseif ($filterRange === '30days') $rangeWhere = 'AND o.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
            elseif ($filterRange === '90days') $rangeWhere = 'AND o.created_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)';

            $statusWhere = '';
            if ($filterStatus === 'completed') $statusWhere = "AND o.payment_status = 'completed'";
            elseif ($filterStatus === 'pending') $statusWhere = "AND o.payment_status = 'pending'";
            elseif ($filterStatus === 'failed') $statusWhere = "AND o.payment_status = 'failed'";

            $bookWhere = '';
            if ($filterBook > 0) $bookWhere = 'AND oi.book_id = ' . $filterBook;

            try {
                $db = getDB();
                $stmt = $db->prepare("SELECT COALESCE(SUM(oi.price - oi.commission_amount), 0) FROM order_items oi JOIN books b ON oi.book_id = b.id JOIN orders o ON oi.order_id = o.id WHERE b.publisher_id = ? $rangeWhere $statusWhere $bookWhere AND o.payment_status = 'completed'");
                $stmt->execute([$publisher['id']]);
                $totalEarned = (float)$stmt->fetchColumn();

                $stmt = $db->prepare("SELECT COALESCE(SUM(oi.price - oi.commission_amount), 0) FROM order_items oi JOIN books b ON oi.book_id = b.id JOIN orders o ON oi.order_id = o.id WHERE b.publisher_id = ? $rangeWhere $statusWhere $bookWhere AND o.payment_status IN ('pending','processing')");
                $stmt->execute([$publisher['id']]);
                $totalPending = (float)$stmt->fetchColumn();

                $countSql = "SELECT COUNT(*) FROM order_items oi JOIN books b ON oi.book_id = b.id JOIN orders o ON oi.order_id = o.id WHERE b.publisher_id = ? $rangeWhere $statusWhere $bookWhere";
                $stmt = $db->prepare($countSql);
                $stmt->execute([$publisher['id']]);
                $walletTotalRows = (int)$stmt->fetchColumn();

                $dataSql = "SELECT oi.id, oi.price, o.created_at, b.id as book_id, b.title as book_title, b.cover_image, oi.item_type, oi.commission_amount, o.order_number, o.payment_status, u.full_name as buyer_name FROM order_items oi JOIN books b ON oi.book_id = b.id JOIN orders o ON oi.order_id = o.id JOIN users u ON o.user_id = u.id WHERE b.publisher_id = ? $rangeWhere $statusWhere $bookWhere ORDER BY o.created_at DESC LIMIT $walletLimit OFFSET $walletOffset";
                $stmt = $db->prepare($dataSql);
                $stmt->execute([$publisher['id']]);
                $walletSales = $stmt->fetchAll();
            } catch (Exception $e) { error_log($e->getMessage()); }
        ?>
            <div class="dashboard-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h1>💰 Sales</h1>
                    <p>Track your book sales and earnings</p>
                </div>
            </div>

            <div class="stats-row">
                <div class="stat-card">
                    <div class="stat-icon green">💰</div>
                    <div class="stat-info"><h3>₦ <?= number_format($totalEarned, 2) ?></h3><p>Total Earned</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon orange">⏳</div>
                    <div class="stat-info"><h3>₦ <?= number_format($totalPending, 2) ?></h3><p>Pending</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon blue">📊</div>
                    <div class="stat-info"><h3><?= $walletTotalRows ?></h3><p>Total Transactions</p></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon gold">🏦</div>
                    <div class="stat-info"><h3>₦ <?= number_format($totalEarned - $totalWithdrawn, 2) ?></h3><p>Available</p></div>
                </div>
            </div>

            <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;margin-bottom:25px;">
                <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
                    <input type="hidden" name="section" value="wallet">
                    <div style="flex:1;min-width:140px;">
                        <label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:4px;">Period</label>
                        <select name="filter_range" style="width:100%;padding:10px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-size:.85rem;background:var(--white);">
                            <option value="all" <?= $filterRange === 'all' ? 'selected' : '' ?>>All Time</option>
                            <option value="7days" <?= $filterRange === '7days' ? 'selected' : '' ?>>Last 7 Days</option>
                            <option value="30days" <?= $filterRange === '30days' ? 'selected' : '' ?>>Last 30 Days</option>
                            <option value="90days" <?= $filterRange === '90days' ? 'selected' : '' ?>>Last 90 Days</option>
                        </select>
                    </div>
                    <div style="flex:1;min-width:140px;">
                        <label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:4px;">Status</label>
                        <select name="filter_status" style="width:100%;padding:10px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-size:.85rem;background:var(--white);">
                            <option value="" <?= !$filterStatus ? 'selected' : '' ?>>All Status</option>
                            <option value="completed" <?= $filterStatus === 'completed' ? 'selected' : '' ?>>Completed</option>
                            <option value="pending" <?= $filterStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="failed" <?= $filterStatus === 'failed' ? 'selected' : '' ?>>Failed</option>
                        </select>
                    </div>
                    <div style="flex:1;min-width:160px;">
                        <label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:4px;">Book</label>
                        <select name="filter_book" style="width:100%;padding:10px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-size:.85rem;background:var(--white);">
                            <option value="0" <?= !$filterBook ? 'selected' : '' ?>>All Books</option>
                            <?php foreach ($books as $bk): ?>
                            <option value="<?= $bk['id'] ?>" <?= $filterBook === (int)$bk['id'] ? 'selected' : '' ?>><?= htmlspecialchars($bk['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-primary" style="padding:10px 20px;">Filter</button>
                    <?php if ($filterStatus || $filterRange !== 'all' || $filterBook): ?>
                    <a href="?section=wallet" class="btn btn-outline" style="padding:10px 20px;">Clear</a>
                    <?php endif; ?>
                </form>
            </div>

            <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
                <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">📋 Sales History</h3>
                <?php if ($walletSales): ?>
                <div class="table-wrap">
                    <table class="dashboard-table">
                        <thead>
                            <tr><th>Order</th><th>Book</th><th>Buyer</th><th>Amount</th><th>Type</th><th>Commission</th><th>Status</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($walletSales as $ws): 
                                $isAffiliate = $ws['item_type'] === 'affiliate';
                                $netPrice = $ws['price'] - (float)($ws['commission_amount'] ?? 0);
                                $commissionLabel = '';
                                if ($isAffiliate) {
                                    $commissionLabel = '₦' . number_format((float)$ws['commission_amount'], 2);
                                }
                            ?>
                            <tr>
                                <td><strong style="font-size:.85rem;">#<?= htmlspecialchars($ws['order_number']) ?></strong></td>
                                <td>
                                    <div style="display:flex;align-items:center;gap:10px;">
                                        <?php if ($ws['cover_image']): ?>
                                        <img src="/egpbooks/<?= htmlspecialchars($ws['cover_image']) ?>" alt="" style="width:32px;height:42px;object-fit:cover;border-radius:3px;">
                                        <?php endif; ?>
                                        <span style="font-size:.85rem;font-weight:600;"><?= htmlspecialchars($ws['book_title']) ?></span>
                                    </div>
                                </td>
                                <td style="font-size:.85rem;"><?= htmlspecialchars($ws['buyer_name']) ?></td>
                                <td style="font-weight:700;">₦ <?= number_format($netPrice, 2) ?></td>
                                <td><?= $isAffiliate ? '<span style="color:var(--gold);font-weight:600;">Affiliate</span>' : '<span style="color:var(--text-light);">Direct</span>' ?></td>
                                <td style="font-size:.8rem;"><?= $isAffiliate ? $commissionLabel : '<span style="color:var(--text-light);">—</span>' ?></td>
                                <td><span class="status-badge <?= $ws['payment_status'] === 'completed' ? 'active' : ($ws['payment_status'] === 'failed' ? 'inactive' : '') ?>" style="font-size:.75rem;"><?= ucfirst($ws['payment_status']) ?></span></td>
                                <td style="font-size:.83rem;color:var(--text-light);"><?= date('M d, Y', strtotime($ws['created_at'])) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php $walletTotalPages = max(1, ceil($walletTotalRows / $walletLimit)); ?>
                <?php if ($walletTotalPages > 1): ?>
                <div style="display:flex;justify-content:center;gap:6px;margin-top:20px;flex-wrap:wrap;">
                    <?php for ($i = 1; $i <= $walletTotalPages; $i++): ?>
                    <a href="?section=wallet&wpage=<?= $i ?>&filter_range=<?= urlencode($filterRange) ?>&filter_status=<?= urlencode($filterStatus) ?>&filter_book=<?= $filterBook ?>" class="btn <?= $i === $walletPage ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 14px;font-size:.85rem;"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>
                <?php else: ?>
                <div class="empty-state" style="padding:20px;">
                    <span class="empty-icon" style="font-size:2rem;">📦</span>
                    <h3>No sales yet</h3>
                    <p style="font-size:.9rem;">Sales will appear here once customers purchase your books.</p>
                </div>
                <?php endif; ?>
            </div>

        <?php elseif ($section === 'payout'):
            $payoutEarned = 0;
            $payoutWithdrawn = 0;
            $payoutBalance = 0;
            $bankDetails = null;
            $banksData = [];
            try {
                $ch = curl_init('https://api.paystack.co/bank?country=nigeria');
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . PAYSTACK_SECRET_KEY, 'Content-Type: application/json'],
                    CURLOPT_TIMEOUT => 15,
                ]);
                $resp = curl_exec($ch);
                $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                if ($http === 200) {
                    $data = json_decode($resp, true);
                    if ($data && $data['status'] && !empty($data['data'])) {
                        $banksData = $data['data'];
                    }
                }
            } catch (Exception $e) { error_log($e->getMessage()); }
            $bankOptsHtml = '';
            foreach ($banksData as $b) {
                $bankOptsHtml .= '<option value="' . htmlspecialchars($b['code']) . '">' . htmlspecialchars($b['name']) . '</option>';
            }
            $hasBankDetails = false;
            $payoutHistory = [];
            try {
                $db = getDB();
                $stmt = $db->prepare("SELECT COALESCE(SUM(oi.price - oi.commission_amount), 0) FROM order_items oi JOIN books b ON oi.book_id = b.id JOIN orders o ON oi.order_id = o.id WHERE b.publisher_id = ? AND o.payment_status = 'completed'");
                $stmt->execute([$publisher['id']]);
                $payoutEarned = (float)$stmt->fetchColumn();

                $stmt = $db->prepare("SELECT COALESCE(SUM(amount), 0) FROM publisher_payouts WHERE publisher_id = ? AND status IN ('approved','paid')");
                $stmt->execute([$publisher['id']]);
                $payoutWithdrawn = (float)$stmt->fetchColumn();

                $payoutBalance = $payoutEarned - $payoutWithdrawn;

                $stmt = $db->prepare("SELECT bank_details FROM publishers WHERE id = ?");
                $stmt->execute([$publisher['id']]);
                $bd = $stmt->fetchColumn();
                if ($bd) {
                    $bankDetails = json_decode($bd, true);
                    $hasBankDetails = !empty($bankDetails);
                }

                $stmt = $db->prepare("SELECT id, amount, status, created_at, processed_at FROM publisher_payouts WHERE publisher_id = ? ORDER BY created_at DESC LIMIT 20");
                $stmt->execute([$publisher['id']]);
                $payoutHistory = $stmt->fetchAll();

                $db->prepare("UPDATE publishers SET total_earnings = ?, withdrawable_balance = ? WHERE id = ?")->execute([$payoutEarned, $payoutBalance, $publisher['id']]);
            } catch (Exception $e) { error_log($e->getMessage()); }
        ?>
            <div class="dashboard-header">
                <h1>🏦 Withdrawal</h1>
                <p>Withdraw your earnings to your bank account</p>
            </div>

            <div style="width:100%;">
                <div class="stats-row" style="margin-bottom:25px;">
                    <div class="stat-card">
                        <div class="stat-icon green">💰</div>
                        <div class="stat-info"><h3>₦ <?= number_format($payoutEarned, 2) ?></h3><p>Total Sales</p></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon orange">🏦</div>
                        <div class="stat-info"><h3>₦ <?= number_format($payoutWithdrawn, 2) ?></h3><p>Withdrawn</p></div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon gold">💵</div>
                        <div class="stat-info"><h3>₦ <?= number_format($payoutBalance, 2) ?></h3><p>Available</p></div>
                    </div>
                </div>

                <?php if (!$hasBankDetails): ?>
                <div class="form-card" style="width:100%;margin-bottom:25px;">
                    <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">🏦 Add Bank Details</h3>
                    <p style="color:var(--text-light);font-size:.9rem;margin-bottom:15px;">Enter your account number and select your bank to verify with Paystack.</p>
                    <div id="bankVerifyStatus" style="display:none;padding:12px 16px;border-radius:var(--radius-sm);margin-bottom:15px;font-weight:600;"></div>
                    <form id="bankDetailsForm" onsubmit="event.preventDefault(); saveBankDetails(this)">
                        <div class="form-group">
                            <label>Bank *</label>
                            <select name="bank_code" id="bankSelect" required onchange="clearAccountVerification()">
                                <option value="">— Select Bank —</option>
                                <?= $bankOptsHtml ?>
                            </select>
                            <small style="color:var(--text-light);font-size:.75rem;"><?= count($banksData) . ' banks loaded' ?></small>
                        </div>
                        <div class="form-group">
                            <label>Account Number *</label>
                            <div style="display:flex;gap:8px;">
                                <input type="text" name="account_number" id="acctNumInput" placeholder="Enter your 10-digit account number" required pattern="\d{10}" maxlength="10" style="flex:1;" oninput="autoVerifyAccount()">
                                <button type="button" id="verifyBtn" class="btn btn-outline" onclick="verifyAccount()" disabled>Verify</button>
                            </div>
                            <small style="color:var(--text-light);font-size:.75rem;display:block;margin-top:4px;">Enter 10 digits then click Verify</small>
                        </div>
                        <div class="form-group">
                            <label>Account Name *</label>
                            <input type="text" name="account_name" id="acctNameInput" placeholder="Will auto-fill after verification" required readonly style="background:var(--bg);">
                            <input type="hidden" name="bank_name" id="bankNameHidden">
                        </div>
                        <button type="submit" class="btn btn-primary" id="saveBankBtn" disabled>💾 Save Bank Details</button>
                    </form>
                </div>
                <?php else: ?>
                <div class="form-card" style="width:100%;margin-bottom:25px;">
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
                        <h3 style="font-size:1.1rem;font-weight:700;">🏦 Your Bank Account</h3>
                        <button class="btn btn-sm btn-outline" onclick="showEditBankForm()">✏️ Edit</button>
                    </div>
                    <div style="background:var(--bg);border-radius:var(--radius-sm);padding:15px;margin-bottom:20px;">
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                            <div><span style="font-size:.8rem;color:var(--text-light);display:block;">Bank</span><strong><?= htmlspecialchars($bankDetails['bank_name'] ?? '') ?></strong></div>
                            <div><span style="font-size:.8rem;color:var(--text-light);display:block;">Account Name</span><strong><?= htmlspecialchars($bankDetails['account_name'] ?? '') ?></strong></div>
                            <div><span style="font-size:.8rem;color:var(--text-light);display:block;">Account Number</span><strong><?= htmlspecialchars($bankDetails['account_number'] ?? '') ?></strong></div>
                            <?php if (!empty($bankDetails['bank_code'])): ?>
                            <div><span style="font-size:.8rem;color:var(--text-light);display:block;">Bank Code</span><strong><?= htmlspecialchars($bankDetails['bank_code']) ?></strong></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <form id="withdrawalForm" onsubmit="event.preventDefault(); requestPayout(this)">
                        <div class="form-group">
                            <label>Amount (₦) *</label>
                            <input type="number" name="amount" step="0.01" min="1000" max="<?= $payoutBalance ?>" placeholder="Enter amount to withdraw" required>
                            <small style="color:var(--text-light);font-size:.75rem;display:block;margin-top:4px;">Minimum: ₦1,000.00 | Available: ₦<?= number_format($payoutBalance, 2) ?></small>
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg btn-block" <?= $payoutBalance < 1000 ? 'disabled' : '' ?>>
                            <?= $payoutBalance < 1000 ? 'Insufficient Balance' : '🏦 Request Withdrawal' ?>
                        </button>
                    </form>
                </div>

                <div id="editBankFormContainer" class="form-card" style="display:none;width:100%;margin-bottom:25px;">
                    <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">✏️ Edit Bank Details</h3>
                    <div id="editBankVerifyStatus" style="display:none;padding:12px 16px;border-radius:var(--radius-sm);margin-bottom:15px;font-weight:600;"></div>
                    <form id="editBankForm" onsubmit="event.preventDefault(); saveBankDetails(this)">
                        <div class="form-group">
                            <label>Bank *</label>
                            <select name="bank_code" id="editBankSelect" required onchange="clearEditAccountVerification()">
                                <option value="">— Select Bank —</option>
                                <?php
                                $ec = htmlspecialchars($bankDetails['bank_code'] ?? '');
                                foreach ($banksData as $b):
                                    $sel = $b['code'] === $bankDetails['bank_code'] ? ' selected' : '';
                                ?>
                                <option value="<?= htmlspecialchars($b['code']) ?>"<?= $sel ?>><?= htmlspecialchars($b['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <small style="color:var(--text-light);font-size:.75rem;"><?= count($banksData) . ' banks loaded' ?></small>
                        </div>
                        <div class="form-group">
                            <label>Account Number *</label>
                            <div style="display:flex;gap:8px;">
                                <input type="text" name="account_number" id="editAcctNumInput" placeholder="Enter your 10-digit account number" required pattern="\d{10}" maxlength="10" style="flex:1;" oninput="autoEditVerifyAccount()" value="<?= htmlspecialchars($bankDetails['account_number'] ?? '') ?>">
                                <button type="button" id="editVerifyBtn" class="btn btn-outline" onclick="editVerifyAccount()" <?= !empty($bankDetails['account_number']) ? '' : 'disabled' ?>>Verify</button>
                            </div>
                            <small style="color:var(--text-light);font-size:.75rem;display:block;margin-top:4px;">Enter 10 digits then click Verify</small>
                        </div>
                        <div class="form-group">
                            <label>Account Name *</label>
                            <input type="text" name="account_name" id="editAcctNameInput" placeholder="Will auto-fill after verification" required readonly style="background:var(--bg);" value="<?= htmlspecialchars($bankDetails['account_name'] ?? '') ?>">
                            <input type="hidden" name="bank_name" id="editBankNameHidden" value="<?= htmlspecialchars($bankDetails['bank_name'] ?? '') ?>">
                        </div>
                        <div style="display:flex;gap:10px;">
                            <button type="submit" class="btn btn-primary" id="editSaveBankBtn">💾 Save</button>
                            <button type="button" class="btn btn-outline" onclick="hideEditBankForm()">Cancel</button>
                        </div>
                    </form>
                </div>
                <?php endif; ?>

                <?php if ($payoutHistory): ?>
                <div class="form-card" style="width:100%;">
                    <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">📋 Withdrawal History</h3>
                    <div class="table-wrap">
                        <table class="dashboard-table">
                            <thead>
                                <tr><th>#</th><th>Amount</th><th>Status</th><th>Requested</th><th>Processed</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payoutHistory as $i => $ph): ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td><strong>₦ <?= number_format($ph['amount'], 2) ?></strong></td>
                                    <td>
                                        <span class="status-badge <?= $ph['status'] === 'paid' || $ph['status'] === 'approved' ? 'active' : ($ph['status'] === 'cancelled' ? 'inactive' : '') ?>">
                                            <?= ucfirst($ph['status']) ?>
                                        </span>
                                    </td>
                                    <td style="font-size:.83rem;"><?= date('M d, Y', strtotime($ph['created_at'])) ?></td>
                                    <td style="font-size:.83rem;color:var(--text-light);"><?= $ph['processed_at'] ? date('M d, Y', strtotime($ph['processed_at'])) : '—' ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
            </div>

        <?php elseif ($section === 'coupons'):
            $coupons = [];
            try {
                $db = getDB();
                $stmt = $db->prepare("SELECT c.*, GROUP_CONCAT(b.title SEPARATOR ', ') as book_titles FROM coupons c LEFT JOIN book_coupons bc ON c.id = bc.coupon_id LEFT JOIN books b ON bc.book_id = b.id WHERE c.publisher_id = ? GROUP BY c.id ORDER BY c.created_at DESC");
                $stmt->execute([$publisher['id']]);
                $coupons = $stmt->fetchAll();
            } catch (Exception $e) { error_log($e->getMessage()); }
        ?>
            <div class="dashboard-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:15px;">
                <div>
                    <h1>🎟️ Coupons</h1>
                    <p>Create and manage discount coupons for your books</p>
                </div>
                <button class="btn btn-primary" onclick="document.getElementById('newCouponForm').style.display='block'">+ New Coupon</button>
            </div>

            <div id="newCouponForm" style="display:none;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;margin-bottom:25px;">
                <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">✨ Create New Coupon</h3>
                <form onsubmit="event.preventDefault(); createCoupon(this)">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:15px;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Coupon Code *</label>
                            <div style="display:flex;gap:8px;">
                                <input type="text" name="code" id="couponCodeInput" placeholder="e.g. SUMMER20" required style="text-transform:uppercase;flex:1;" oninput="this.value=this.value.toUpperCase()">
                                <button type="button" class="btn btn-outline" onclick="generateCouponCode()">🎲 Generate</button>
                            </div>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Discount Type</label>
                            <select name="type" style="width:100%;padding:12px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-size:.9rem;background:var(--white);">
                                <option value="percentage">Percentage (%)</option>
                                <option value="fixed">Fixed Amount (₦)</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Discount Value *</label>
                            <input type="number" name="value" step="0.01" min="1" placeholder="e.g. 20" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Min Purchase (₦)</label>
                            <input type="number" name="min_purchase" step="0.01" min="0" value="0" placeholder="0 = no minimum">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Max Uses</label>
                            <input type="number" name="max_uses" min="0" value="0" placeholder="0 = unlimited">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Expires At</label>
                            <input type="date" name="expires_at">
                        </div>
                    </div>
                    <div class="form-group" style="margin-top:15px;">
                        <label>Applicable Books</label>
                        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px;max-height:150px;overflow-y:auto;padding:8px;background:var(--bg);border-radius:var(--radius-sm);border:1px solid var(--border);">
                            <?php if ($books): ?>
                                <?php foreach ($books as $bk): ?>
                                <label style="display:flex;align-items:center;gap:6px;padding:6px 8px;background:var(--white);border-radius:4px;cursor:pointer;font-size:.82rem;font-weight:500;">
                                    <input type="checkbox" name="book_ids[]" value="<?= $bk['id'] ?>" style="accent-color:var(--gold);">
                                    <?= htmlspecialchars($bk['title']) ?>
                                </label>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span style="font-size:.85rem;color:var(--text-light);padding:8px;">No books available. Publish a book first.</span>
                            <?php endif; ?>
                        </div>
                        <small style="color:var(--text-light);font-size:.75rem;display:block;margin-top:4px;">Leave all unchecked to apply to all books</small>
                    </div>
                    <div style="display:flex;gap:10px;margin-top:18px;">
                        <button type="submit" class="btn btn-primary">🎟️ Create Coupon</button>
                        <button type="button" class="btn btn-outline" onclick="document.getElementById('newCouponForm').style.display='none'">Cancel</button>
                    </div>
                </form>
            </div>

            <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
                <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">📋 Your Coupons</h3>
                <?php if ($coupons): ?>
                <div class="table-wrap">
                    <table class="dashboard-table">
                        <thead>
                            <tr><th>Code</th><th>Discount</th><th>Usage</th><th>Expires</th><th>Books</th><th>Status</th><th>Actions</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($coupons as $c): ?>
                            <tr>
                                <td><strong style="font-size:.9rem;letter-spacing:1px;"><?= htmlspecialchars($c['code']) ?></strong></td>
                                <td>
                                    <?php if ($c['type'] === 'percentage'): ?>
                                        <?= number_format($c['value'], 0) ?>%
                                    <?php else: ?>
                                        ₦ <?= number_format($c['value'], 2) ?>
                                    <?php endif; ?>
                                    <?php if ($c['min_purchase'] > 0): ?>
                                    <p style="font-size:.72rem;color:var(--text-light);margin-top:2px;">Min: ₦<?= number_format($c['min_purchase'], 2) ?></p>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:.85rem;"><?= (int)$c['used_count'] ?> / <?= (int)$c['max_uses'] > 0 ? (int)$c['max_uses'] : '∞' ?></td>
                                <td style="font-size:.85rem;"><?= $c['expires_at'] ? date('M d, Y', strtotime($c['expires_at'])) : '—' ?></td>
                                <td style="font-size:.82rem;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($c['book_titles'] ?? 'All books') ?>"><?= htmlspecialchars($c['book_titles'] ?? 'All books') ?></td>
                                <td>
                                    <span class="status-badge <?= $c['is_active'] ? 'active' : 'inactive' ?>">
                                        <?= $c['is_active'] ? 'Active' : 'Inactive' ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px;">
                                        <button class="btn btn-sm btn-outline" onclick="toggleCoupon(<?= $c['id'] ?>)">
                                            <?= $c['is_active'] ? 'Disable' : 'Enable' ?>
                                        </button>
                                        <button class="btn btn-sm btn-outline" style="border-color:#e74c3c;color:#e74c3c;" onclick="deleteCoupon(<?= $c['id'] ?>)">🗑️</button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state" style="padding:20px;">
                    <span class="empty-icon" style="font-size:2rem;">🎟️</span>
                    <h3>No coupons yet</h3>
                    <p style="font-size:.9rem;">Create your first coupon to offer discounts on your books.</p>
                </div>
                <?php endif; ?>
            </div>

        <?php elseif ($section === 'profile'): ?>
            <div class="dashboard-header">
                <h1>My Profile</h1>
                <p>Your account information</p>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:25px;">
            <div class="form-card" style="margin:0;">
                <div class="store-profile">
                    <div class="store-logo" style="width:80px;height:80px;font-size:2rem;"><?= strtoupper(substr($userName, 0, 2)) ?></div>
                    <div>
                        <h2><?= htmlspecialchars($userName) ?></h2>
                        <p style="color:var(--text-light);"><?= htmlspecialchars($_SESSION['email'] ?? '') ?></p>
                        <span class="store-verified" style="display:inline-block;margin-top:5px;"><?= ucfirst($userRole) ?></span>
                    </div>
                </div>
                <form onsubmit="event.preventDefault(); updateProfile(this)" style="margin-top:20px;" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Profile Picture</label>
                        <div style="display:flex;align-items:center;gap:15px;">
                            <div class="store-logo" style="width:60px;height:60px;font-size:1.2rem;background:var(--bg);border-radius:50%;overflow:hidden;border:2px solid var(--border);">
                                <?php
                                $avatarSrc = $_SESSION['avatar'] ?? '';
                                if ($avatarSrc && file_exists(__DIR__ . '/../' . $avatarSrc)):
                                ?>
                                <img src="/egpbooks/<?= $avatarSrc ?>" alt="Avatar" style="width:100%;height:100%;object-fit:cover;">
                                <?php else: ?>
                                <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:1.2rem;color:var(--text-light);"><?= strtoupper(substr($userName, 0, 2)) ?></div>
                                <?php endif; ?>
                            </div>
                            <input type="file" name="avatar" accept="image/*" style="font-size:.85rem;">
                        </div>
                    </div>
                    <div class="form-group"><label>Full Name</label><input type="text" name="full_name" value="<?= htmlspecialchars($userName) ?>" required></div>
                    <div class="form-group"><label>Email Address</label><input type="email" name="email" value="<?= htmlspecialchars($_SESSION['email'] ?? '') ?>" required></div>
                    <div class="form-group"><label>New Password (leave blank to keep current)</label><input type="password" name="password" placeholder="Enter new password"></div>
                    <button type="submit" class="btn btn-primary">Save Changes</button>
                </form>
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
                    <?php
                    $accounts = [
                        'reader' => ['label' => 'Reader Account', 'icon' => '📖', 'desc' => 'Browse and purchase books'],
                        'publisher' => ['label' => 'Publisher Account', 'icon' => '📚', 'desc' => 'Publish and sell books'],
                        'affiliate' => ['label' => 'Affiliate Account', 'icon' => '🔗', 'desc' => 'Earn commissions on referrals'],
                    ];
                    $hasAccount = [
                        'reader' => $hasReader,
                        'publisher' => (bool)$publisher,
                        'affiliate' => $hasAffiliate,
                    ];
                    foreach ($accounts as $key => $info):
                        $has = $hasAccount[$key];
                    ?>
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:15px;background:var(--bg);border-radius:var(--radius-sm);border:1px solid #e0e0e0;">
                        <div style="display:flex;align-items:center;gap:12px;">
                            <span style="font-size:1.5rem;"><?= $info['icon'] ?></span>
                            <div>
                                <strong style="font-size:.95rem;"><?= $info['label'] ?></strong>
                                <p style="font-size:.8rem;color:var(--text-light);"><?= $info['desc'] ?></p>
                            </div>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <?php if ($has): ?>
                                <span style="color:var(--green);font-weight:700;font-size:1.2rem;">✓</span>
                                <button class="btn btn-sm btn-outline" style="border-color:#e74c3c;color:#e74c3c;" onclick="deleteAccount('<?= $key ?>', '<?= $defaultLanding ?>')">Delete</button>
                            <?php else: ?>
                                <a href="/egpbooks/pages/create-<?= $key ?>.php" class="btn btn-sm btn-primary">Create</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php
            $landingUrls = ['reader' => '/egpbooks/reader/dashboard.php', 'publisher' => '/egpbooks/publisher/dashboard.php', 'affiliate' => '/egpbooks/affiliate/dashboard.php'];
            $availableLandings = [];
            foreach ($accounts as $key => $info):
                if ($hasAccount[$key]):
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
            <div class="dashboard-header">
                <h1>Settings</h1>
                <p>Manage your account preferences</p>
            </div>
            <div class="form-card" style="max-width:600px;">
                <form onsubmit="event.preventDefault(); showToast('Settings saved!', 'success')">
                    <div class="form-group"><label>Display Name</label><input type="text" value="<?= htmlspecialchars($publisher['name'] ?? $userName) ?>"></div>
                    <div class="form-group"><label>Store Description</label><textarea rows="3"><?= htmlspecialchars($publisher['description'] ?? '') ?></textarea></div>
                    <div class="form-group"><label>Notification Email</label><input type="email" value="<?= htmlspecialchars($_SESSION['email'] ?? '') ?>"></div>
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
<?php endif; ?>

<div class="modal" id="addBookModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Add New Book</h3>
            <button class="modal-close" onclick="closeModal('addBookModal')">✕</button>
        </div>
        <form onsubmit="event.preventDefault(); addBook(this)">
            <div class="form-group"><label>Book Title</label><input type="text" name="title" required></div>
            <div class="form-group"><label>Author</label><input type="text" name="author" required></div>
            <div class="form-group"><label>ISBN</label><input type="text" name="isbn"></div>
            <div class="form-group"><label>Description</label><textarea name="description"></textarea></div>
            <div class="form-row">
                <div class="form-group"><label>Price (₦)</label><input type="number" name="price" step="0.01" required></div>
                <div class="form-group"><label>Discount Price</label><input type="number" name="discount_price" step="0.01"></div>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Pages</label><input type="number" name="pages"></div>
                <div class="form-group"><label>Stock</label><input type="number" name="stock" value="1"></div>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">Publish Book</button>
        </form>
    </div>
</div>

<div class="modal" id="editStoreModal" style="display:none;">
    <div class="modal-content" style="max-width:700px;max-height:90vh;overflow-y:auto;">
        <div class="modal-header">
            <h3>✏️ Edit Store Details</h3>
            <button class="modal-close" onclick="closeModal('editStoreModal')">✕</button>
        </div>
        <form onsubmit="event.preventDefault(); updateStore(this)" enctype="multipart/form-data" style="padding:20px;">
            <div class="form-group">
                <label>Store Name *</label>
                <input type="text" name="name" value="<?= htmlspecialchars($publisher['name']) ?>" required>
            </div>
            <div class="form-group">
                <label>Store Slug / URL</label>
                <div style="display:flex;align-items:center;border:2px solid #e0e0e0;border-radius:var(--radius-sm);overflow:hidden;">
                    <span style="padding:12px 14px;background:var(--bg);font-size:.85rem;color:var(--text-light);border-right:2px solid #e0e0e0;white-space:nowrap;">https://egpbooks.co/</span>
                    <input type="text" name="slug" value="<?= htmlspecialchars($publisher['slug'] ?? '') ?>" style="border:none;border-radius:0;flex:1;padding:12px 14px;font-size:.9rem;">
                </div>
            </div>
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="4" placeholder="Tell readers about your publishing house"><?= htmlspecialchars($publisher['description'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>Store Logo</label>
                <input type="file" name="logo" accept="image/*" style="padding:10px;">
                <small style="color:var(--text-light);font-size:.75rem;">Max 2MB, JPG/PNG/WebP</small>
            </div>
            <div class="form-group">
                <label>Store Banner</label>
                <input type="file" name="banner" accept="image/*" style="padding:10px;">
                <small style="color:var(--text-light);font-size:.75rem;">Max 5MB, JPG/PNG/WebP</small>
            </div>
            <div class="form-group">
                <label>Website URL</label>
                <input type="url" name="website" placeholder="https://your-website.com">
            </div>
            <div class="form-group">
                <label>Social Media Handles</label>
                <div style="display:flex;flex-direction:column;gap:10px;">
                    <?php
                    $socialLinks = [];
                    if ($publisher['social_links']) {
                        $socialLinks = json_decode($publisher['social_links'], true) ?? [];
                    }
                    ?>
                    <div style="display:flex;align-items:center;border:2px solid #e0e0e0;border-radius:var(--radius-sm);overflow:hidden;">
                        <span style="padding:10px 14px;background:var(--bg);font-size:.9rem;border-right:2px solid #e0e0e0;">📘 facebook.com/</span>
                        <input type="text" name="social_facebook" placeholder="YourPage" value="<?= htmlspecialchars($socialLinks['facebook'] ?? '') ?>" style="border:none;border-radius:0;flex:1;padding:10px 14px;font-size:.9rem;">
                    </div>
                    <div style="display:flex;align-items:center;border:2px solid #e0e0e0;border-radius:var(--radius-sm);overflow:hidden;">
                        <span style="padding:10px 14px;background:var(--bg);font-size:.9rem;border-right:2px solid #e0e0e0;">📸 instagram.com/</span>
                        <input type="text" name="social_instagram" placeholder="YourHandle" value="<?= htmlspecialchars($socialLinks['instagram'] ?? '') ?>" style="border:none;border-radius:0;flex:1;padding:10px 14px;font-size:.9rem;">
                    </div>
                    <div style="display:flex;align-items:center;border:2px solid #e0e0e0;border-radius:var(--radius-sm);overflow:hidden;">
                        <span style="padding:10px 14px;background:var(--bg);font-size:.9rem;border-right:2px solid #e0e0e0;">🐦 x.com/</span>
                        <input type="text" name="social_twitter" placeholder="YourHandle" value="<?= htmlspecialchars($socialLinks['twitter'] ?? '') ?>" style="border:none;border-radius:0;flex:1;padding:10px 14px;font-size:.9rem;">
                    </div>
                </div>
            </div>
            <div style="display:flex;gap:10px;margin-top:20px;">
                <button type="submit" class="btn btn-primary">💾 Save Changes</button>
                <button type="button" class="btn btn-outline" onclick="closeModal('editStoreModal')">Cancel</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="deleteConfirmModal">
    <div class="modal-content" style="max-width:420px;">
        <div class="modal-header">
            <h3>🗑️ Delete Account</h3>
            <button class="modal-close" onclick="closeModal('deleteConfirmModal')">✕</button>
        </div>
        <p style="margin:15px 0;font-size:.95rem;">Are you sure you want to delete your <strong id="deleteRoleName">reader</strong> account? This action cannot be undone.</p>
        <div style="display:flex;gap:10px;justify-content:flex-end;">
            <button class="btn btn-sm btn-outline" onclick="closeModal('deleteConfirmModal')">Cancel</button>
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

function toggleSidebar() {
    document.getElementById('dashboardSidebar').classList.toggle('active');
    document.getElementById('sidebarOverlay').classList.toggle('active');
}

<?php if ($publisher): ?>
function copyStoreLink() {
    const storeUrl = 'https://localhost/egpbooks/<?= htmlspecialchars($publisher['slug'] ?? $publisher['id']) ?>';
    navigator.clipboard.writeText(storeUrl).then(() => {
        showToast('Store link copied to clipboard!', 'success');
    }).catch(() => {
        showToast('Failed to copy link', 'error');
    });
}
<?php endif; ?>

function updateStore(form) {
    showLoading('Updating store...');
    const formData = new FormData(form);
    formData.append('action', 'update_store');
    fetch('/egpbooks/api/publisher.php', { method:'POST', body:formData })
    .then(r => r.json())
    .then(d => {
        hideLoading();
        if (d.success) {
            showToast('Store updated successfully!', 'success');
            closeModal('editStoreModal');
            setTimeout(() => location.reload(), 800);
        }
        else showToast(d.message || 'Failed to update', 'error');
    })
    .catch(e => {
        hideLoading();
        showToast(e.message, 'error');
    });
}

function setDefaultLanding(role) {
    fetch('/egpbooks/api/auth.php', { method:'POST', body:new URLSearchParams({ action:'set_default_landing', role }) })
    .then(r => r.json())
    .then(d => { if (d.success) showToast('Default landing updated!', 'success'); else showToast(d.message, 'error'); })
    .catch(e => showToast(e.message, 'error'));
}
function updateProfile(form) {
    showLoading('Updating profile...');
    const data = new FormData(form);
    data.append('action', 'update_profile');
    fetch('/egpbooks/api/auth.php', { method:'POST', body:data })
    .then(r => r.json())
    .then(d => {
        hideLoading();
        if (d.success) { showToast('Profile updated!', 'success'); setTimeout(function(){ location.reload(); }, 1000); }
        else showToast(d.message || 'Failed', 'error');
    })
    .catch(e => { hideLoading(); showToast(e.message, 'error'); });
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
function setupPublisher(form) {
    showLoading('Setting up your store...');
    const data = new FormData(form);
    data.append('action', 'setup_publisher');
    fetch('/egpbooks/api/publisher.php', { method:'POST', body:data })
    .then(r => r.json())
    .then(d => {
        hideLoading();
        if (d.success) { showToast('Store created!', 'success'); location.reload(); }
        else showToast(d.message || 'Failed', 'error');
    })
    .catch(e => { hideLoading(); showToast(e.message, 'error'); });
}
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.upload-dropzone').forEach(function(dz) {
        ['dragenter','dragover'].forEach(function(e) {
            dz.addEventListener(e, function(ev) { ev.preventDefault(); dz.classList.add('dragover'); });
        });
        ['dragleave','drop'].forEach(function(e) {
            dz.addEventListener(e, function(ev) { ev.preventDefault(); dz.classList.remove('dragover'); });
        });
    });
});
function addBook(form) {
    var file = document.getElementById('bookFile').files[0];
    if (file) {
        var limits = { pdf: 5 * 1024 * 1024, audio: 20 * 1024 * 1024, video: 100 * 1024 * 1024 };
        var fmt = document.getElementById('fileFormatInput').value;
        if (file.size > (limits[fmt] || limits.pdf)) {
            showToast('File exceeds the maximum size limit for ' + fmt + ' files.', 'error');
            return;
        }
    }
    showLoading('Publishing book...');
    const formData = new FormData(form);
    fetch('/egpbooks/api/publisher.php', { method:'POST', body:formData })
    .then(r => r.json())
    .then(d => {
        hideLoading();
        if (d.success) { showToast('Book published!', 'success'); window.location.href = d.redirect || '?section=publish-book'; }
        else showToast(d.message || 'Failed', 'error');
    })
    .catch(e => { hideLoading(); showToast(e.message, 'error'); });
}
function handleFileSelect(input, dropzoneId) {
    const dz = document.getElementById(dropzoneId);
    const file = input.files[0];
    if (!file) return;
    const limits = { pdf: 5 * 1024 * 1024, audio: 20 * 1024 * 1024, video: 100 * 1024 * 1024 };
    const ext = file.name.split('.').pop().toLowerCase();
    const audio = ['mp3','wav','ogg','aac','flac'];
    const video = ['mp4','mov','avi','mkv','webm'];
    const doc = ['pdf','epub','mobi','docx','txt','doc'];
    let fmt = 'pdf';
    if (audio.includes(ext)) fmt = 'audio';
    else if (video.includes(ext)) fmt = 'video';
    if (file.size > limits[fmt]) {
        const mb = (limits[fmt] / (1024 * 1024));
        showToast('File too large. Maximum ' + mb + 'MB for ' + fmt + ' files.', 'error');
        input.value = '';
        return;
    }
    dz.classList.add('has-file');
    const hint = dz.querySelector('.dropzone-hint');
    const icon = dz.querySelector('.dropzone-icon');
    const fmtInput = document.getElementById('fileFormatInput');
    if (fmt === 'audio') { icon.textContent='🎵'; hint.textContent='Audio: '+file.name; fmtInput.value='audio'; }
    else if (fmt === 'video') { icon.textContent='🎬'; hint.textContent='Video: '+file.name; fmtInput.value='video'; }
    else { icon.textContent='📄'; hint.textContent='Document: '+file.name; fmtInput.value='pdf'; }
    dz.querySelector('.dropzone-text').textContent = 'File selected';
}
function handleCoverSelect(input) {
    const file = input.files[0];
    if (!file) return;
    const dz = document.getElementById('coverDropzone');
    dz.classList.add('has-file');
    const reader = new FileReader();
    reader.onload = function(e) {
        const preview = document.getElementById('coverPreview');
        preview.innerHTML = '<img src="'+e.target.result+'" style="width:100%;height:100%;object-fit:cover;border-radius:6px;">';
    };
    reader.readAsDataURL(file);
    dz.querySelector('.dropzone-text').textContent = file.name;
}
function selectFileType(type) {
    var limits = { pdf: 5, audio: 20, video: 100 };
    var types = { pdf: { accept: '.pdf,.epub,.mobi,.docx,.txt', hint: 'PDF, EPUB, DOCX, TXT (max ' + limits.pdf + 'MB)', icon: '📄', label: 'Document selected' },
                  audio: { accept: '.mp3,.wav,.ogg,.aac,.flac', hint: 'MP3, WAV, OGG, AAC (max ' + limits.audio + 'MB)', icon: '🎵', label: 'Audio file selected' },
                  video: { accept: '.mp4,.mov,.avi,.mkv,.webm', hint: 'MP4, MOV, AVI, MKV (max ' + limits.video + 'MB)', icon: '🎬', label: 'Video file selected' } };
    var t = types[type] || types.pdf;
    document.getElementById('bookFile').setAttribute('accept', t.accept);
    document.getElementById('fileTypeHint').textContent = 'or click to browse (' + t.hint + ')';
    document.getElementById('fileFormatInput').value = type;
    var dz = document.getElementById('fileDropzone');
    dz.querySelector('.dropzone-icon').textContent = t.icon;
    dz.querySelector('.dropzone-text').textContent = 'Drop your file here';
    dz.classList.remove('has-file');
    dz.dataset.maxSize = limits[type] * 1024 * 1024;
    ['Pdf','Audio','Video'].forEach(function(ft) {
        var el = document.getElementById('fileType' + ft);
        var isActive = ft.toLowerCase() === type;
        el.style.borderColor = isActive ? 'var(--gold)' : 'var(--border)';
        el.style.background = isActive ? 'rgba(255,215,0,.1)' : 'var(--bg)';
        el.style.fontWeight = isActive ? '700' : '600';
    });
}
function selectAccessType(type) {
    document.getElementById('accessDownload').style.borderColor = type==='download' ? 'var(--gold)' : 'var(--border)';
    document.getElementById('accessDownload').style.background = type==='download' ? 'rgba(255,215,0,.1)' : 'var(--bg)';
    document.getElementById('accessOnline').style.borderColor = type==='read_online' ? 'var(--gold)' : 'var(--border)';
    document.getElementById('accessOnline').style.background = type==='read_online' ? 'rgba(255,215,0,.1)' : 'var(--bg)';
}
function setPriceOption(type) {
    document.getElementById('priceFree').style.borderColor = type==='free' ? 'var(--gold)' : 'var(--border)';
    document.getElementById('priceFree').style.background = type==='free' ? 'rgba(255,215,0,.1)' : 'var(--bg)';
    document.getElementById('pricePaid').style.borderColor = type==='paid' ? 'var(--gold)' : 'var(--border)';
    document.getElementById('pricePaid').style.background = type==='paid' ? 'rgba(255,215,0,.1)' : 'var(--bg)';
    document.getElementById('priceInput').disabled = type==='free';
    if (type==='free') document.getElementById('priceInput').value = 0;
}
function updateBook(form) {
    showLoading('Saving changes...');
    const formData = new FormData(form);
    fetch('/egpbooks/api/publisher.php', { method:'POST', body:formData })
    .then(r => r.json())
    .then(d => {
        hideLoading();
        if (d.success) { showToast('Book updated!', 'success'); window.location.href = d.redirect || '?section=book-details&id=' + form.querySelector('[name=book_id]').value; }
        else showToast(d.message || 'Failed', 'error');
    })
    .catch(e => { hideLoading(); showToast(e.message, 'error'); });
}
function deleteBook(bookId) {
    if (!confirm('Are you sure you want to delete this book? This action cannot be undone.')) return;
    showLoading('Deleting book...');
    fetch('/egpbooks/api/publisher.php', { method:'POST', body:new URLSearchParams({ action:'delete_book', book_id:bookId }) })
    .then(r => r.json())
    .then(d => {
        hideLoading();
        if (d.success) { showToast('Book deleted!', 'success'); window.location.href = d.redirect || '?section=publish-book'; }
        else showToast(d.message || 'Failed', 'error');
    })
    .catch(e => { hideLoading(); showToast(e.message, 'error'); });
}
function saveBankDetails(form) {
    showLoading('Saving bank details...');
    const formData = new FormData(form);
    formData.append('action', 'save_bank_details');
    fetch('/egpbooks/api/publisher.php', { method:'POST', body:formData })
    .then(r => r.json())
    .then(d => {
        hideLoading();
        if (d.success) { showToast('Bank details saved!', 'success'); setTimeout(() => location.reload(), 800); }
        else showToast(d.message || 'Failed', 'error');
    })
    .catch(e => { hideLoading(); showToast(e.message, 'error'); });
}
function requestPayout(form) {
    const amt = parseFloat(form.amount.value);
    if (!amt || amt < 1000) { showToast('Minimum withdrawal amount is ₦1,000', 'error'); return; }
    if (!confirm('Request withdrawal of ₦' + amt.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',') + '?')) return;
    showLoading('Processing withdrawal...');
    const formData = new FormData(form);
    formData.append('action', 'request_payout');
    fetch('/egpbooks/api/publisher.php', { method:'POST', body:formData })
    .then(r => r.json())
    .then(d => {
        hideLoading();
        if (d.success) { showToast('Withdrawal request submitted!', 'success'); setTimeout(() => location.reload(), 800); }
        else showToast(d.message || 'Failed', 'error');
    })
    .catch(e => { hideLoading(); showToast(e.message, 'error'); });
}
function showEditBankForm() {
    document.getElementById('editBankFormContainer').style.display = 'block';
}
function hideEditBankForm() {
    document.getElementById('editBankFormContainer').style.display = 'none';
}
function generateCouponCode() {
    const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    let code = '';
    for (let i = 0; i < 8; i++) {
        code += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    document.getElementById('couponCodeInput').value = code;
}
function createCoupon(form) {
    const formData = new FormData(form);
    formData.append('action', 'create_coupon');
    showLoading('Creating coupon...');
    fetch('/egpbooks/api/publisher.php', { method:'POST', body:formData })
    .then(r => r.json())
    .then(d => {
        hideLoading();
        if (d.success) { showToast('Coupon created!', 'success'); setTimeout(() => location.reload(), 800); }
        else showToast(d.message || 'Failed', 'error');
    })
    .catch(e => { hideLoading(); showToast(e.message, 'error'); });
}
function toggleCoupon(id) {
    showLoading('Updating coupon...');
    fetch('/egpbooks/api/publisher.php', { method:'POST', body:new URLSearchParams({ action:'toggle_coupon', coupon_id:id }) })
    .then(r => r.json())
    .then(d => {
        hideLoading();
        if (d.success) { showToast('Coupon updated!', 'success'); setTimeout(() => location.reload(), 800); }
        else showToast(d.message || 'Failed', 'error');
    })
    .catch(e => { hideLoading(); showToast(e.message, 'error'); });
}
function deleteCoupon(id) {
    if (!confirm('Delete this coupon?')) return;
    showLoading('Deleting coupon...');
    fetch('/egpbooks/api/publisher.php', { method:'POST', body:new URLSearchParams({ action:'delete_coupon', coupon_id:id }) })
    .then(r => r.json())
    .then(d => {
        hideLoading();
        if (d.success) { showToast('Coupon deleted!', 'success'); setTimeout(() => location.reload(), 800); }
        else showToast(d.message || 'Failed', 'error');
    })
    .catch(e => { hideLoading(); showToast(e.message, 'error'); });
}
function getSelectedBankName(selectId) {
    const sel = document.getElementById(selectId);
    return sel.options[sel.selectedIndex]?.text || '';
}
let verifyTimeout = null;
function autoVerifyAccount() {
    clearTimeout(verifyTimeout);
    const inp = document.getElementById('acctNumInput');
    const btn = document.getElementById('verifyBtn');
    btn.disabled = inp.value.length !== 10;
    if (inp.value.length === 10) {
        verifyTimeout = setTimeout(verifyAccount, 600);
    } else {
        document.getElementById('bankVerifyStatus').style.display = 'none';
        document.getElementById('acctNameInput').value = '';
        document.getElementById('saveBankBtn').disabled = true;
    }
}
function verifyAccount() {
    const acct = document.getElementById('acctNumInput').value;
    const bankCode = document.getElementById('bankSelect').value;
    const statusEl = document.getElementById('bankVerifyStatus');
    const nameInput = document.getElementById('acctNameInput');
    const saveBtn = document.getElementById('saveBankBtn');
    if (!acct || acct.length !== 10) { showToast('Enter a valid 10-digit account number', 'error'); return; }
    if (!bankCode) { showToast('Select a bank', 'error'); return; }
    statusEl.style.display = 'block';
    statusEl.className = '';
    statusEl.style.background = 'rgba(255,215,0,.15)';
    statusEl.style.color = 'var(--dark)';
    statusEl.textContent = '⏳ Verifying account...';
    fetch('/egpbooks/api/publisher.php?action=verify_account&account_number=' + acct + '&bank_code=' + bankCode)
    .then(r => r.json())
    .then(d => {
        if (d.success && d.account_name) {
            statusEl.style.background = 'rgba(34,139,34,.12)';
            statusEl.style.color = 'var(--green-dark)';
            statusEl.textContent = '✅ Account verified: ' + d.account_name;
            nameInput.value = d.account_name;
            const bankSel = document.getElementById('bankSelect');
            const bankName = bankSel.options[bankSel.selectedIndex]?.text || '';
            document.getElementById('bankNameHidden').value = bankName;
            saveBtn.disabled = false;
        } else {
            statusEl.style.background = 'rgba(231,76,60,.1)';
            statusEl.style.color = '#e74c3c';
            statusEl.textContent = '❌ ' + (d.message || 'Verification failed');
            nameInput.value = '';
            saveBtn.disabled = true;
        }
    })
    .catch(() => {
        statusEl.style.background = 'rgba(231,76,60,.1)';
        statusEl.style.color = '#e74c3c';
        statusEl.textContent = '❌ Could not verify account. Try again.';
        saveBtn.disabled = true;
    });
}
function clearAccountVerification() {
    document.getElementById('bankVerifyStatus').style.display = 'none';
    document.getElementById('acctNameInput').value = '';
    document.getElementById('saveBankBtn').disabled = true;
    document.getElementById('verifyBtn').disabled = true;
}
function autoEditVerifyAccount() {
    clearTimeout(verifyTimeout);
    const inp = document.getElementById('editAcctNumInput');
    const btn = document.getElementById('editVerifyBtn');
    btn.disabled = inp.value.length !== 10;
    if (inp.value.length === 10) {
        verifyTimeout = setTimeout(editVerifyAccount, 600);
    } else {
        document.getElementById('editBankVerifyStatus').style.display = 'none';
    }
}
function editVerifyAccount() {
    const acct = document.getElementById('editAcctNumInput').value;
    const bankCode = document.getElementById('editBankSelect').value;
    const statusEl = document.getElementById('editBankVerifyStatus');
    const nameInput = document.getElementById('editAcctNameInput');
    if (!acct || acct.length !== 10) { showToast('Enter a valid 10-digit account number', 'error'); return; }
    if (!bankCode) { showToast('Select a bank', 'error'); return; }
    statusEl.style.display = 'block';
    statusEl.className = '';
    statusEl.style.background = 'rgba(255,215,0,.15)';
    statusEl.style.color = 'var(--dark)';
    statusEl.textContent = '⏳ Verifying account...';
    fetch('/egpbooks/api/publisher.php?action=verify_account&account_number=' + acct + '&bank_code=' + bankCode)
    .then(r => r.json())
    .then(d => {
        if (d.success && d.account_name) {
            statusEl.style.background = 'rgba(34,139,34,.12)';
            statusEl.style.color = 'var(--green-dark)';
            statusEl.textContent = '✅ Account verified: ' + d.account_name;
            nameInput.value = d.account_name;
            const bankSel = document.getElementById('editBankSelect');
            const bankName = bankSel.options[bankSel.selectedIndex]?.text || '';
            document.getElementById('editBankNameHidden').value = bankName;
        } else {
            statusEl.style.background = 'rgba(231,76,60,.1)';
            statusEl.style.color = '#e74c3c';
            statusEl.textContent = '❌ ' + (d.message || 'Verification failed');
            nameInput.value = '';
        }
    })
    .catch(() => {
        statusEl.style.background = 'rgba(231,76,60,.1)';
        statusEl.style.color = '#e74c3c';
        statusEl.textContent = '❌ Could not verify account. Try again.';
    });
}
function clearEditAccountVerification() {
    document.getElementById('editBankVerifyStatus').style.display = 'none';
    document.getElementById('editAcctNameInput').value = '';
}
</script>

<script src="/egpbooks/assets/js/main.js"></script>
<script src="/egpbooks/assets/js/ajax.js"></script>
<script src="/egpbooks/assets/js/auth.js"></script>
</body>
</html>
