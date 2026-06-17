<?php
$pageTitle = 'Affiliate Dashboard';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'affiliate') {
    header("Location: /egpbooks/pages/login.php");
    exit;
}
$isLoggedIn = true;
$userName = $_SESSION['full_name'] ?? '';
$userRole = $_SESSION['role'] ?? '';
$userId = $_SESSION['user_id'];
$userEmail = $_SESSION['email'] ?? '';
$section = $_GET['section'] ?? 'dashboard';
$affiliateStats = getAffiliateStats($userId);
$hasReader = false;
$hasPublisher = false;
$defaultLanding = '';
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM readers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $hasReader = (bool)$stmt->fetch();
    $stmt = $db->prepare("SELECT id FROM publishers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $hasPublisher = (bool)$stmt->fetch();
    $stmt = $db->prepare("SELECT default_landing FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $defaultLanding = $stmt->fetchColumn() ?: '';
} catch (Exception $e) {}
$otherAccounts = [];
if ($userEmail) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT id, role FROM users WHERE email = ? AND id != ? AND is_active = 1");
        $stmt->execute([$userEmail, $userId]);
        $others = $stmt->fetchAll();
        $roleMap = ['reader' => ['label' => '📚 Reader', 'url' => '/egpbooks/reader/dashboard.php'],
                     'publisher' => ['label' => '📖 Publisher', 'url' => '/egpbooks/publisher/dashboard.php'],
                     'affiliate' => ['label' => '🔗 Affiliate', 'url' => '/egpbooks/affiliate/dashboard.php']];
        foreach ($others as $o) {
            if (isset($roleMap[$o['role']])) {
                $otherAccounts[] = $roleMap[$o['role']];
            }
        }
    } catch (Exception $e) {}
}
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
    <style>
    .multi-account-dropdown {
        position: relative;
        display: inline-block;
    }
    .multi-account-btn {
        background: var(--gold);
        border: none;
        border-radius: 20px;
        padding: 6px 14px;
        font-weight: 700;
        font-size: .85rem;
        cursor: pointer;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .multi-account-btn:hover {
        box-shadow: 0 2px 8px rgba(255,215,0,.4);
    }
    .multi-account-menu {
        display: none;
        position: absolute;
        right: 0;
        top: 100%;
        background: var(--white);
        border-radius: var(--radius-sm);
        box-shadow: var(--shadow-lg);
        min-width: 190px;
        z-index: 9999;
        overflow: hidden;
        margin-top: 6px;
    }
    .multi-account-menu.active {
        display: block;
    }
    .multi-account-menu a {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 12px 16px;
        font-size: .85rem;
        font-weight: 600;
        color: var(--text);
        transition: .15s;
    }
    .multi-account-menu a:hover {
        background: var(--bg);
    }
    .multi-account-menu .current {
        background: rgba(255,215,0,.1);
        color: var(--dark);
        pointer-events: none;
    }
    .multi-account-menu .divider {
        height: 1px;
        background: var(--border);
        margin: 4px 0;
    }
    .header-stats {
        display: flex;
        gap: 20px;
        margin-top: 10px;
        flex-wrap: wrap;
    }
    .header-stat {
        font-size: .85rem;
        color: var(--text-light);
    }
    .header-stat strong {
        color: var(--text);
        font-size: 1rem;
    }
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
            <a href="/egpbooks/affiliate/dashboard.php">Dashboard</a>
            <a href="/egpbooks/affiliate/dashboard.php" class="active">Affiliate</a>
            <a href="#" onclick="logoutUser();return false;" style="color:#e74c3c;">Logout</a>
        </div>
        <?php if ($otherAccounts): ?>
        <div class="multi-account-dropdown">
            <button class="multi-account-btn" onclick="this.nextElementSibling.classList.toggle('active')">
                🔄 Switch Account <span style="font-size:.7rem;">▼</span>
            </button>
            <div class="multi-account-menu" onclick="event.stopPropagation()">
                <div style="padding:10px 16px;font-size:.75rem;color:var(--text-light);font-weight:600;text-transform:uppercase;">Switch to</div>
                <?php foreach ($otherAccounts as $acc): ?>
                <a href="<?= $acc['url'] ?>"><?= $acc['label'] ?></a>
                <?php endforeach; ?>
                <div class="divider"></div>
                <a href="/egpbooks/pages/register.php" style="color:var(--green-dark);">➕ Create New Account</a>
            </div>
        </div>
        <?php endif; ?>
        <button class="sidebar-toggle-nav" id="sidebarToggle" onclick="toggleSidebar()">☰</button>
    </div>
</nav>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<main class="dashboard-layout">
    <aside class="dashboard-sidebar" id="dashboardSidebar">
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?= strtoupper(substr($userName, 0, 1)) ?></div>
            <div><strong><?= htmlspecialchars($userName) ?></strong><span>Affiliate</span></div>
        </div>
        <nav class="sidebar-nav">
            <a href="?section=dashboard" class="<?= $section === 'dashboard' ? 'active' : '' ?>">📊 Dashboard</a>
            <div style="border-top:1px solid var(--border);margin-top:8px;padding-top:12px;padding-left:14px;font-size:.75rem;color:var(--text-light);font-weight:600;text-transform:uppercase;letter-spacing:1px;">📊 Performance</div>
            <a href="?section=books-sold" class="<?= $section === 'books-sold' ? 'active' : '' ?>">📚 Books</a>
            <a href="?section=link-share" class="<?= $section === 'link-share' ? 'active' : '' ?>">🔗 Link Share</a>
            <div style="border-top:1px solid var(--border);margin-top:8px;padding-top:12px;padding-left:14px;font-size:.75rem;color:var(--text-light);font-weight:600;text-transform:uppercase;letter-spacing:1px;">💰 Finance</div>
            <a href="?section=sales" class="<?= $section === 'sales' ? 'active' : '' ?>">📊 Sales</a>
            <a href="?section=transactions" class="<?= $section === 'transactions' ? 'active' : '' ?>">💳 Transactions</a>
            <a href="?section=withdrawal" class="<?= $section === 'withdrawal' ? 'active' : '' ?>">💰 Withdrawal</a>
            <a href="?section=payout" class="<?= $section === 'payout' ? 'active' : '' ?>">💵 Payout</a>
            <a href="?section=profile" class="<?= $section === 'profile' ? 'active' : '' ?>">👤 Profile</a>
            <?php if ($hasReader || $hasPublisher): ?>
            <div style="border-top:1px solid var(--border);margin-top:8px;padding-top:12px;padding-left:14px;font-size:.75rem;color:var(--text-light);font-weight:600;text-transform:uppercase;letter-spacing:1px;">Switch Account</div>
            <?php if ($hasReader): ?><a href="/egpbooks/switch-account.php?role=reader">📚 Reader</a><?php endif; ?>
            <?php if ($hasPublisher): ?><a href="/egpbooks/switch-account.php?role=publisher">📖 Publisher</a><?php endif; ?>
            <?php endif; ?>
            <a href="#" onclick="logoutUser();return false;" style="color:#e74c3c;border-top:1px solid var(--border);margin-top:8px;padding-top:15px;">🚪 Logout</a>
        </nav>
    </aside>
    <div class="dashboard-content">
        <?php if ($section === 'dashboard'):
        $salesChart = [];
        $chartLabels = [];
        $chartData = [];
        try {
            for ($i = 5; $i >= 0; $i--) {
                $month = date('Y-m', strtotime("-{$i} months"));
                $chartLabels[] = date('M', strtotime($month));
                $stmt = $db->prepare("SELECT COALESCE(SUM(ar.commission_amount), 0) as total FROM affiliate_referrals ar JOIN affiliates a ON ar.affiliate_id = a.id WHERE a.user_id = ? AND DATE_FORMAT(ar.created_at, '%Y-%m') = ?");
                $stmt->execute([$userId, $month]);
                $chartData[] = (float)$stmt->fetchColumn();
            }
        } catch (Exception $e) {}
        $recentLinks = [];
        try {
            $stmt = $db->prepare("
                SELECT b.title, b.slug as book_slug, p.slug as publisher_slug, p.name as publisher_name,
                       ar.commission_amount, ar.created_at, a.referral_code
                FROM affiliate_referrals ar
                JOIN affiliates a ON ar.affiliate_id = a.id
                JOIN orders o ON ar.order_id = o.id
                JOIN order_items oi ON o.id = oi.order_id
                JOIN books b ON oi.book_id = b.id
                JOIN publishers p ON b.publisher_id = p.id
                WHERE a.user_id = ?
                ORDER BY ar.created_at DESC LIMIT 4
            ");
            $stmt->execute([$userId]);
            $recentLinks = $stmt->fetchAll();
        } catch (Exception $e) {}
        ?>
        <div class="dashboard-header">
            <h1>Affiliate Dashboard</h1>
            <p>Earn commissions by referring readers and publishers</p>
            <div class="header-stats">
                <span class="header-stat">💰 <strong>₦<?= number_format($affiliateStats['total_earnings'] ?? 0, 2) ?></strong> Total Earnings</span>
                <span class="header-stat">🔗 <strong><?= $affiliateStats['referral_count'] ?? 0 ?></strong> Referrals</span>
                <span class="header-stat">📊 <strong><?= $affiliateStats['commission_rate'] ?? 15 ?>%</strong> Commission</span>
            </div>
        </div>
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-icon gold">💰</div>
                <div class="stat-info"><h3>₦ <?= number_format($affiliateStats['total_earnings'] ?? 0, 2) ?></h3><p>Total Earnings</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon green">💳</div>
                <div class="stat-info"><h3>₦ <?= number_format($affiliateStats['withdrawable_balance'] ?? 0, 2) ?></h3><p>Withdrawable</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon orange">🔗</div>
                <div class="stat-info"><h3><?= $affiliateStats['referral_count'] ?? 0 ?></h3><p>Referrals</p></div>
            </div>
            <div class="stat-card">
                <div class="stat-icon blue">📊</div>
                <div class="stat-info"><h3><?= $affiliateStats['commission_rate'] ?? 15 ?>%</h3><p>Commission Rate</p></div>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:25px;margin-top:30px;">
            <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
                <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">📈 Sales Overview</h3>
                <canvas id="salesChart" style="max-height:260px;"></canvas>
            </div>
            <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
                <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">🔗 Recent Link Shares</h3>
                <?php if ($recentLinks): ?>
                <div style="display:flex;flex-direction:column;gap:12px;">
                    <?php foreach ($recentLinks as $rl): ?>
                    <div style="display:flex;gap:10px;align-items:flex-start;padding:10px 12px;background:var(--bg);border-radius:8px;">
                        <span style="font-size:1.3rem;">📖</span>
                        <div style="flex:1;min-width:0;">
                            <strong style="font-size:.85rem;display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($rl['title']) ?></strong>
                            <span style="font-size:.75rem;color:var(--text-light);"><?= htmlspecialchars($rl['publisher_name']) ?></span>
                            <div style="font-size:.72rem;color:var(--text-light);margin-top:2px;word-break:break-all;">
                                /egpbooks/<?= htmlspecialchars($rl['publisher_slug']) ?>/<?= htmlspecialchars($rl['book_slug']) ?>?ref=<?= htmlspecialchars($rl['referral_code']) ?>
                            </div>
                        </div>
                        <span style="font-size:.78rem;font-weight:700;color:var(--green-dark);white-space:nowrap;">₦<?= number_format($rl['commission_amount'], 2) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p style="color:var(--text-light);font-size:.9rem;">No shares yet. Start sharing your affiliate links!</p>
                <?php endif; ?>
            </div>
        </div>
        <div style="margin-top:30px;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
            <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">Your Referral Link</h3>
            <div style="display:flex;gap:10px;">
                <input type="text" id="referralLink" value="http://localhost/egpbooks/pages/register.php?ref=<?= $affiliateStats['referral_code'] ?? '' ?>" readonly style="flex:1;padding:12px 16px;border:2px solid var(--gold);border-radius:var(--radius-sm);background:var(--bg);font-weight:600;">
                <button onclick="copyReferralLink()" class="btn btn-gold">Copy</button>
            </div>
            <p style="margin-top:12px;font-size:0.85rem;color:var(--text-light);">Share this link with friends. You earn <?= $affiliateStats['commission_rate'] ?? 15 ?>% commission on every purchase!</p>
        </div>
        <div style="margin-top:30px;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
            <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">Payout</h3>
            <div style="display:flex;gap:20px;flex-wrap:wrap;">
                <div style="flex:1;min-width:250px;">
                    <p style="color:var(--text-light);margin-bottom:10px;">Available: <strong>₦ <?= number_format($affiliateStats['withdrawable_balance'] ?? 0, 2) ?></strong></p>
                    <div class="form-group"><label>Amount (₦)</label><input type="number" id="affPayoutAmt" placeholder="Enter amount" min="1000" max="<?= $affiliateStats['withdrawable_balance'] ?? 0 ?>"></div>
                    <div class="form-group"><label>Bank Details</label><textarea id="affPayoutBank" rows="3" placeholder="Bank name, account name, account number"></textarea></div>
                    <button onclick="affiliateRequestPayout()" class="btn btn-primary btn-lg">Request Payout</button>
                    <p style="margin-top:8px;font-size:.8rem;color:var(--text-light);">Minimum payout: ₦ 1,000.00</p>
                </div>
                <div style="flex:1;min-width:250px;">
                    <h4 style="margin-bottom:10px;">Recent Referrals</h4>
                    <p style="color:var(--text-light);font-size:.9rem;"><?= $affiliateStats['referral_count'] ?? 0 ?> referral(s). Share your link to earn more!</p>
                </div>
            </div>
        </div>
        <?php elseif ($section === 'referrals'): ?>
        <div class="dashboard-header">
            <h1>Referrals</h1>
            <p>Track your referred users and earnings</p>
        </div>
        <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
            <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">Your Referral Link</h3>
            <div style="display:flex;gap:10px;">
                <input type="text" id="referralLink2" value="http://localhost/egpbooks/pages/register.php?ref=<?= $affiliateStats['referral_code'] ?? '' ?>" readonly style="flex:1;padding:12px 16px;border:2px solid var(--gold);border-radius:var(--radius-sm);background:var(--bg);font-weight:600;">
                <button onclick="copyReferralLink()" class="btn btn-gold">Copy</button>
            </div>
            <p style="margin-top:15px;color:var(--text-light);font-size:.9rem;">Total Referrals: <strong><?= $affiliateStats['referral_count'] ?? 0 ?></strong></p>
        </div>
        <?php elseif ($section === 'payout'): ?>
        <div class="dashboard-header">
            <h1>Payout</h1>
            <p>Withdraw your earnings</p>
        </div>
        <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;max-width:500px;">
            <p style="margin-bottom:15px;">Available Balance: <strong>₦ <?= number_format($affiliateStats['withdrawable_balance'] ?? 0, 2) ?></strong></p>
            <div class="form-group"><label>Amount (₦)</label><input type="number" id="affPayoutAmt2" placeholder="Enter amount" min="1000" max="<?= $affiliateStats['withdrawable_balance'] ?? 0 ?>"></div>
            <div class="form-group"><label>Bank Details</label><textarea id="affPayoutBank2" rows="3" placeholder="Bank name, account name, account number"></textarea></div>
            <button onclick="affiliateRequestPayout2()" class="btn btn-primary btn-lg">Request Payout</button>
            <p style="margin-top:8px;font-size:.8rem;color:var(--text-light);">Minimum payout: ₦ 1,000.00</p>
        </div>
        <div style="margin-top:25px;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
            <h3 style="font-size:1rem;font-weight:700;margin-bottom:15px;">Payout History</h3>
            <div id="affPayoutHist"><p style="color:var(--text-light);">Loading...</p></div>
        </div>
        <?php elseif ($section === 'books-sold'):
            $affiliateSearch = sanitize($_GET['aff_search'] ?? '');
            $affiliateCategory = (int)($_GET['aff_category'] ?? 0);
            $affiliateCommissionType = sanitize($_GET['aff_commission'] ?? '');
            $affiliatePage = max(1, (int)($_GET['abpage'] ?? 1));
            $affiliateLimit = 12;
            $affiliateOffset = ($affiliatePage - 1) * $affiliateLimit;
            $affiliateBooks = [];
            $affiliateTotal = 0;
            $affiliateCategories = [];
            try {
                $db = getDB();
                $affiliateCategories = $db->query("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name")->fetchAll();

                $where = "b.allow_affiliate = 1 AND b.is_active = 1";
                $params = [];

                if ($affiliateSearch) {
                    $where .= " AND (b.title LIKE ? OR b.author LIKE ?)";
                    $params[] = "%$affiliateSearch%";
                    $params[] = "%$affiliateSearch%";
                }
                if ($affiliateCategory > 0) {
                    $where .= " AND b.id IN (SELECT book_id FROM book_categories WHERE category_id = ?)";
                    $params[] = $affiliateCategory;
                }
                if ($affiliateCommissionType === 'percentage' || $affiliateCommissionType === 'fixed') {
                    $where .= " AND b.commission_type = ?";
                    $params[] = $affiliateCommissionType;
                }

                $countStmt = $db->prepare("SELECT COUNT(DISTINCT b.id) FROM books b WHERE $where");
                $countStmt->execute($params);
                $affiliateTotal = (int)$countStmt->fetchColumn();

                $sql = "SELECT b.id, b.title, b.slug, b.price, b.discount_price, b.cover_image, b.author, b.description, b.language, b.page_count, b.file_format, b.allow_affiliate, b.commission_type, b.commission_value, b.created_at, p.name as publisher_name, p.slug as publisher_slug, COALESCE(AVG(r.rating), 0) as avg_rating, COUNT(DISTINCT r.id) as review_count FROM books b JOIN publishers p ON b.publisher_id = p.id LEFT JOIN reviews r ON b.id = r.book_id WHERE $where GROUP BY b.id ORDER BY b.created_at DESC LIMIT $affiliateLimit OFFSET $affiliateOffset";
                $stmt = $db->prepare($sql);
                $stmt->execute($params);
                $affiliateBooks = $stmt->fetchAll();
            } catch (Exception $e) { error_log($e->getMessage()); }
        ?>
        <div class="dashboard-header">
            <h1>📚 Books</h1>
            <p>Books available for affiliate promotion</p>
        </div>
        <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;margin-bottom:20px;">
            <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
                <input type="hidden" name="section" value="books-sold">
                <div style="flex:2;min-width:180px;">
                    <label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:4px;">Search</label>
                    <input type="text" name="aff_search" value="<?= htmlspecialchars($affiliateSearch) ?>" placeholder="Search by title or author..." style="width:100%;padding:10px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-size:.85rem;">
                </div>
                <div style="flex:1;min-width:140px;">
                    <label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:4px;">Category</label>
                    <select name="aff_category" style="width:100%;padding:10px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-size:.85rem;background:var(--white);">
                        <option value="">All Categories</option>
                        <?php foreach ($affiliateCategories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= $affiliateCategory === (int)$cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="flex:1;min-width:140px;">
                    <label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:4px;">Commission Type</label>
                    <select name="aff_commission" style="width:100%;padding:10px 14px;border:2px solid var(--border);border-radius:var(--radius-sm);font-size:.85rem;background:var(--white);">
                        <option value="">All Types</option>
                        <option value="percentage" <?= $affiliateCommissionType === 'percentage' ? 'selected' : '' ?>>Percentage (%)</option>
                        <option value="fixed" <?= $affiliateCommissionType === 'fixed' ? 'selected' : '' ?>>Fixed (₦)</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" style="padding:10px 20px;">Filter</button>
                <?php if ($affiliateSearch || $affiliateCategory > 0 || $affiliateCommissionType): ?>
                <a href="?section=books-sold" class="btn btn-outline" style="padding:10px 20px;">Clear</a>
                <?php endif; ?>
            </form>
        </div>
        <?php
        $affiliateBooksJson = htmlspecialchars(json_encode($affiliateBooks), ENT_QUOTES, 'UTF-8');
        ?>
        <script>const affiliateBooksData = <?= json_encode($affiliateBooks) ?>;</script>
        <?php if ($affiliateBooks): ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:20px;">
            <?php foreach ($affiliateBooks as $i => $ab):
                $r = round($ab['avg_rating'] * 2) / 2;
                $full = floor($r); $half = ($r - $full) >= 0.5 ? 1 : 0; $empty = 5 - $full - $half;
                $price = $ab['discount_price'] > 0 ? $ab['discount_price'] : $ab['price'];
                $commission = $ab['commission_type'] === 'percentage' ? $ab['commission_value'] . '%' : '₦' . number_format($ab['commission_value'], 2);
                $commissionAmt = $ab['commission_type'] === 'percentage' ? ($price * $ab['commission_value'] / 100) : $ab['commission_value'];
            ?>
            <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);overflow:hidden;transition:.2s;display:flex;flex-direction:column;" onmouseover="this.style.boxShadow='0 6px 20px rgba(0,0,0,.12)'" onmouseout="this.style.boxShadow='var(--shadow)'">
                <div style="aspect-ratio:3/4;background:var(--bg);overflow:hidden;position:relative;">
                    <?php if ($ab['cover_image']): ?>
                    <img src="/egpbooks/<?= htmlspecialchars($ab['cover_image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                    <?php else: ?>
                    <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:3rem;color:var(--text-light);">📖</div>
                    <?php endif; ?>
                    <div style="position:absolute;top:8px;right:8px;background:rgba(255,215,0,.9);color:var(--dark);padding:4px 10px;border-radius:20px;font-size:.75rem;font-weight:700;">
                        <?= $commission ?>
                    </div>
                </div>
                <div style="padding:14px;flex:1;display:flex;flex-direction:column;gap:4px;">
                    <strong style="font-size:.9rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;line-height:1.3;"><?= htmlspecialchars($ab['title']) ?></strong>
                    <span style="font-size:.78rem;color:var(--text-light);">by <?= htmlspecialchars($ab['author']) ?></span>
                    <span style="font-size:.72rem;color:var(--text-light);"><?= htmlspecialchars($ab['publisher_name']) ?></span>
                    <div style="margin:4px 0;font-size:.9rem;letter-spacing:1px;">
                        <?php for ($j = 0; $j < $full; $j++): ?><span style="color:#FFD700;">★</span><?php endfor; ?>
                        <?php if ($half): ?><span style="position:relative;display:inline-block;width:.9rem;overflow:hidden;vertical-align:middle;"><span style="color:#ccc;">★</span><span style="position:absolute;top:0;left:0;width:50%;overflow:hidden;color:#FFD700;">★</span></span><?php endif; ?>
                        <?php for ($j = 0; $j < $empty; $j++): ?><span style="color:#ccc;">★</span><?php endfor; ?>
                        <span style="font-size:.73rem;color:var(--text-light);margin-left:4px;">(<?= number_format($ab['avg_rating'], 1) ?>)</span>
                    </div>
                    <div style="margin-top:auto;display:flex;justify-content:space-between;align-items:center;">
                        <span style="font-weight:700;font-size:1rem;color:var(--green-dark);">₦ <?= number_format($price, 2) ?></span>
                        <?php if ($ab['discount_price'] > 0): ?>
                        <span style="font-size:.78rem;color:var(--text-light);text-decoration:line-through;">₦ <?= number_format($ab['price'], 2) ?></span>
                        <?php endif; ?>
                    </div>
                    <div style="margin-top:4px;background:rgba(34,139,34,.08);padding:6px 10px;border-radius:6px;">
                        <span style="font-size:.78rem;color:var(--green-dark);font-weight:600;">Your commission: ₦ <?= number_format($commissionAmt, 2) ?></span>
                    </div>
                    <button class="btn btn-primary btn-block" style="margin-top:8px;padding:9px;font-size:.85rem;" onclick="showBookDetails(<?= $i ?>)">👁️ View Details</button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php $affiliatePages = max(1, ceil($affiliateTotal / $affiliateLimit)); ?>
        <?php
        $affQueryParams = [];
        if ($affiliateSearch) $affQueryParams['aff_search'] = $affiliateSearch;
        if ($affiliateCategory > 0) $affQueryParams['aff_category'] = $affiliateCategory;
        if ($affiliateCommissionType) $affQueryParams['aff_commission'] = $affiliateCommissionType;
        $affQueryString = $affQueryParams ? '&' . http_build_query($affQueryParams) : '';
        ?>
        <?php if ($affiliatePages > 1): ?>
        <div style="display:flex;justify-content:center;gap:6px;margin-top:25px;flex-wrap:wrap;">
            <?php for ($i = 1; $i <= $affiliatePages; $i++): ?>
            <a href="?section=books-sold&abpage=<?= $i ?><?= $affQueryString ?>" class="btn <?= $i === $affiliatePage ? 'btn-primary' : 'btn-outline' ?>" style="padding:8px 16px;font-size:.85rem;"><?= $i ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>

        <?php else: ?>
        <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
            <div class="empty-state" style="padding:20px;">
                <span class="empty-icon" style="font-size:2rem;">📚</span>
                <h3>No affiliate books available</h3>
                <p style="font-size:.9rem;">There are no books with affiliate promotions enabled yet.</p>
            </div>
        </div>
        <?php endif; ?>

        <div class="modal" id="bookDetailsModal">
            <div class="modal-content" style="max-width:700px;max-height:90vh;overflow-y:auto;">
                <div class="modal-header">
                    <h3 id="modalBookTitle">Book Details</h3>
                    <button class="modal-close" onclick="closeModal('bookDetailsModal')">✕</button>
                </div>
                <div id="modalBookBody" style="padding:20px;"></div>
            </div>
        </div>

        <script>
        function showBookDetails(index) {
            const book = affiliateBooksData[index];
            if (!book) return;
            const body = document.getElementById('modalBookBody');
            const rt = Math.round(book.avg_rating * 2) / 2;
            const full = Math.floor(rt);
            const half = (rt - full) >= 0.5 ? 1 : 0;
            const empty = 5 - full - half;
            let stars = '';
            for (let i = 0; i < full; i++) stars += '<span style="color:#FFD700;">★</span>';
            if (half) stars += '<span style="color:#FFD700;">★</span>';
            for (let i = 0; i < empty; i++) stars += '<span style="color:#ccc;">★</span>';

            const price = book.discount_price > 0 ? parseFloat(book.discount_price) : parseFloat(book.price);
            const commissionAmt = book.commission_type === 'percentage' ? (price * parseFloat(book.commission_value) / 100) : parseFloat(book.commission_value);
            const commissionLabel = book.commission_type === 'percentage' ? book.commission_value + '%' : '₦' + parseFloat(book.commission_value).toFixed(2);
            const refLink = window.location.origin + '/egpbooks/' + book.publisher_slug + '/' + book.slug + '?ref=<?= $affiliateStats['referral_code'] ?? '' ?>';

            function esc(t) { const d = document.createElement('div'); d.textContent = t || ''; return d.innerHTML; }

            body.innerHTML = `
                <div style="display:flex;gap:24px;flex-wrap:wrap;">
                    <div style="width:180px;flex-shrink:0;">
                        <div style="aspect-ratio:3/4;background:var(--bg);border-radius:var(--radius-sm);overflow:hidden;">
                            ${book.cover_image ? '<img src="/egpbooks/' + esc(book.cover_image) + '" style="width:100%;height:100%;object-fit:cover;">' : '<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:3rem;color:var(--text-light);">📖</div>'}
                        </div>
                    </div>
                    <div style="flex:1;min-width:200px;">
                        <h2 style="font-size:1.3rem;font-weight:700;margin-bottom:4px;">${esc(book.title)}</h2>
                        <p style="color:var(--text-light);font-size:.9rem;margin-bottom:8px;">by ${esc(book.author)}</p>
                        <p style="color:var(--text-light);font-size:.82rem;margin-bottom:8px;">Published by ${esc(book.publisher_name || 'Unknown')}</p>
                        <div style="font-size:1.1rem;margin-bottom:10px;">${stars} <span style="font-size:.8rem;color:var(--text-light);margin-left:4px;">(${parseFloat(book.avg_rating).toFixed(1)})</span></div>
                        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:12px;">
                            <span style="font-weight:700;font-size:1.2rem;color:var(--green-dark);">₦${price.toFixed(2)}</span>
                            ${book.discount_price > 0 ? '<span style="font-size:.9rem;color:var(--text-light);text-decoration:line-through;padding-top:4px;">₦' + parseFloat(book.price).toFixed(2) + '</span>' : ''}
                        </div>
                        ${book.description ? '<p style="font-size:.85rem;color:var(--text-light);line-height:1.6;margin-bottom:12px;">' + esc(book.description) + '</p>' : ''}
                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:15px;background:var(--bg);padding:12px;border-radius:var(--radius-sm);">
                            <div><span style="font-size:.75rem;color:var(--text-light);display:block;">Language</span><strong style="font-size:.85rem;">${esc(book.language || 'English')}</strong></div>
                            <div><span style="font-size:.75rem;color:var(--text-light);display:block;">Pages</span><strong style="font-size:.85rem;">${book.page_count || '—'}</strong></div>
                            <div><span style="font-size:.75rem;color:var(--text-light);display:block;">Format</span><strong style="font-size:.85rem;">${esc(book.file_format || 'PDF')}</strong></div>
                            <div><span style="font-size:.75rem;color:var(--text-light);display:block;">Reviews</span><strong style="font-size:.85rem;">${book.review_count || 0}</strong></div>
                        </div>
                        <div style="background:rgba(34,139,34,.08);padding:12px 16px;border-radius:var(--radius-sm);margin-bottom:15px;">
                            <span style="font-size:.82rem;color:var(--green-dark);font-weight:600;">💰 Your commission: </span>
                            <strong style="font-size:1rem;color:var(--green-dark);">₦${commissionAmt.toFixed(2)}</strong>
                            <span style="font-size:.78rem;color:var(--text-light);"> (${commissionLabel})</span>
                        </div>
                        <div style="margin-bottom:12px;">
                            <label style="font-size:.82rem;font-weight:600;display:block;margin-bottom:4px;">🔗 Your Referral Link</label>
                            <div style="display:flex;gap:8px;">
                                <input type="text" id="refLinkInput" value="${esc(refLink)}" readonly style="flex:1;padding:10px 12px;border:2px solid var(--gold);border-radius:var(--radius-sm);background:var(--bg);font-size:.82rem;">
                                <button class="btn btn-gold" onclick="navigator.clipboard.writeText(document.getElementById('refLinkInput').value);showToast('Link copied!','success')">Copy</button>
                            </div>
                        </div>
                        <div style="display:flex;gap:10px;">
                            <a href="/egpbooks/pages/book-details.php?slug=${esc(book.slug)}" class="btn btn-outline" style="flex:1;text-align:center;">📖 Full Details</a>
                            <a href="https://www.facebook.com/sharer/sharer.php?u=${encodeURIComponent(refLink)}" target="_blank" rel="noopener" class="btn btn-outline" style="flex:1;text-align:center;">📘 Share</a>
                            <a href="https://wa.me/?text=${encodeURIComponent('Check out this book: ' + refLink)}" target="_blank" rel="noopener" class="btn btn-outline" style="flex:1;text-align:center;">💬 WhatsApp</a>
                        </div>
                    </div>
                </div>
            `;
            document.getElementById('modalBookTitle').textContent = '📚 ' + book.title;
            openModal('bookDetailsModal');
        }
        </script>
        <?php elseif ($section === 'link-share'): ?>
        <div class="dashboard-header">
            <h1>Link Share</h1>
            <p>Share your referral link to earn commissions</p>
        </div>
        <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
            <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">Your Referral Link</h3>
            <div style="display:flex;gap:10px;">
                <input type="text" id="referralLinkShare" value="http://localhost/egpbooks/pages/register.php?ref=<?= $affiliateStats['referral_code'] ?? '' ?>" readonly style="flex:1;padding:12px 16px;border:2px solid var(--gold);border-radius:var(--radius-sm);background:var(--bg);font-weight:600;">
                <button onclick="copyReferralLink()" class="btn btn-gold">Copy</button>
            </div>
            <p style="margin-top:15px;color:var(--text-light);font-size:.9rem;">Total Referrals: <strong><?= $affiliateStats['referral_count'] ?? 0 ?></strong></p>
        </div>
        <?php elseif ($section === 'sales'):
        $sales = [];
        try {
            $stmt = $db->prepare("
                SELECT ar.id, ar.commission_amount, ar.created_at as sale_date,
                       o.order_number, o.payment_status as order_status,
                       oi.book_id, oi.title as book_title, oi.price as book_price,
                       b.slug as book_slug, b.publisher_id,
                       b.commission_type, b.commission_value,
                       p.name as publisher_name, p.slug as publisher_slug,
                       u.full_name as buyer_name,
                       a.referral_code
                FROM affiliate_referrals ar
                JOIN orders o ON ar.order_id = o.id
                JOIN order_items oi ON o.id = oi.order_id
                JOIN books b ON oi.book_id = b.id
                JOIN publishers p ON b.publisher_id = p.id
                JOIN users u ON ar.referral_id = u.id
                JOIN affiliates a ON ar.affiliate_id = a.id
                WHERE ar.affiliate_id = (SELECT id FROM affiliates WHERE user_id = ?)
                ORDER BY ar.created_at DESC
            ");
            $stmt->execute([$userId]);
            $sales = $stmt->fetchAll();
        } catch (Exception $e) {}
        ?>
        <div class="dashboard-header">
            <h1>📊 Sales</h1>
            <p>Books sold through your affiliate links</p>
        </div>
        <?php if ($sales): ?>
        <div style="overflow-x:auto;">
            <table style="width:100%;border-collapse:collapse;font-size:.85rem;">
                <thead>
                    <tr style="background:var(--bg);text-align:left;">
                        <th style="padding:14px 12px;">Affiliate Link</th>
                        <th style="padding:14px 12px;">Buyer</th>
                        <th style="padding:14px 12px;">Publisher</th>
                        <th style="padding:14px 12px;">Book Price</th>
                        <th style="padding:14px 12px;">Commission</th>
                        <th style="padding:14px 12px;">Commission Type</th>
                        <th style="padding:14px 12px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sales as $sale): ?>
                    <tr style="border-bottom:1px solid var(--border);">
                        <td style="padding:14px 12px;max-width:250px;word-break:break-all;">
                            <code style="font-size:.78rem;background:var(--bg);padding:4px 8px;border-radius:4px;display:inline-block;">
                                /egpbooks/<?= htmlspecialchars($sale['publisher_slug']) ?>/<?= htmlspecialchars($sale['book_slug']) ?>?ref=<?= htmlspecialchars($sale['referral_code']) ?>
                            </code>
                        </td>
                        <td style="padding:14px 12px;"><?= htmlspecialchars($sale['buyer_name']) ?></td>
                        <td style="padding:14px 12px;"><?= htmlspecialchars($sale['publisher_name']) ?></td>
                        <td style="padding:14px 12px;">₦<?= number_format($sale['book_price']) ?></td>
                        <td style="padding:14px 12px;font-weight:700;color:var(--green-dark);">₦<?= number_format($sale['commission_amount'], 2) ?></td>
                        <td style="padding:14px 12px;">
                            <?php if ($sale['commission_type'] === 'fixed'): ?>
                            Fixed Amount (₦<?= number_format($sale['commission_value'], 2) ?>)
                            <?php else: ?>
                            Percentage (<?= $sale['commission_value'] ?>%)
                            <?php endif; ?>
                        </td>
                        <td style="padding:14px 12px;">
                            <?php if ($sale['order_status'] === 'completed'): ?>
                            <span style="color:var(--green-dark);font-weight:700;">Completed</span>
                            <?php elseif ($sale['order_status'] === 'refunded'): ?>
                            <span style="color:#e74c3c;font-weight:700;">Refunded</span>
                            <?php elseif ($sale['order_status'] === 'failed'): ?>
                            <span style="color:#e74c3c;font-weight:700;">Failed</span>
                            <?php else: ?>
                            <span style="color:var(--gold);font-weight:700;">Pending</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:40px;text-align:center;">
            <p style="font-size:1.1rem;color:var(--text-light);">No sales yet. Share your affiliate links to start earning!</p>
        </div>
        <?php endif; ?>
        <?php elseif ($section === 'transactions'): ?>
        <div class="dashboard-header">
            <h1>Transactions</h1>
            <p>Your earnings and commission history</p>
        </div>
        <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
            <p style="color:var(--text-light);">No transactions yet.</p>
        </div>
        <?php elseif ($section === 'withdrawal'): ?>
        <div class="dashboard-header">
            <h1>Withdrawal</h1>
            <p>Withdraw your affiliate earnings</p>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:25px;">
            <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
                <p style="margin-bottom:15px;">Available Balance: <strong>₦ <?= number_format($affiliateStats['withdrawable_balance'] ?? 0, 2) ?></strong></p>
                <div class="form-group"><label>Amount (₦)</label><input type="number" id="affWdAmt" placeholder="Enter amount" min="1000" max="<?= $affiliateStats['withdrawable_balance'] ?? 0 ?>"></div>
                <div class="form-group"><label>Bank Details</label><textarea id="affWdBank" rows="3" placeholder="Bank name, account name, account number"></textarea></div>
                <button onclick="affiliateRequestWithdrawal()" class="btn btn-primary btn-lg">Request Withdrawal</button>
                <p style="margin-top:8px;font-size:.8rem;color:var(--text-light);">Minimum withdrawal: ₦ 1,000.00</p>
            </div>
            <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
                <h3 style="font-size:1rem;font-weight:700;margin-bottom:15px;">Withdrawal History</h3>
                <div id="affWdHist"><p style="color:var(--text-light);">Loading...</p></div>
            </div>
        </div>
        <?php elseif ($section === 'payout'): ?>
        <div class="dashboard-header">
            <h1>Payout</h1>
            <p>Payout history and requests</p>
        </div>
        <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
            <p style="color:var(--text-light);">No payout history yet.</p>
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
                        <p style="color:var(--text-light);"><?= htmlspecialchars($userEmail) ?></p>
                        <span class="store-verified" style="display:inline-block;margin-top:5px;"><?= ucfirst($userRole) ?></span>
                    </div>
                </div>
                <div class="wallet-stats" style="margin-top:20px;">
                    <div><span>Full Name</span><strong><?= htmlspecialchars($userName) ?></strong></div>
                    <div><span>Email</span><strong><?= htmlspecialchars($userEmail) ?></strong></div>
                    <div><span>Role</span><strong><?= ucfirst($userRole) ?></strong></div>
                    <div><span>Referral Code</span><strong><?= htmlspecialchars($affiliateStats['referral_code'] ?? 'Not set') ?></strong></div>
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
                    <?php
                    $accounts = [
                        'reader' => ['label' => 'Reader Account', 'icon' => '📖', 'desc' => 'Browse and purchase books'],
                        'publisher' => ['label' => 'Publisher Account', 'icon' => '📚', 'desc' => 'Publish and sell books'],
                        'affiliate' => ['label' => 'Affiliate Account', 'icon' => '🔗', 'desc' => 'Earn commissions on referrals'],
                    ];
                    $hasAccount = [
                        'reader' => $hasReader,
                        'publisher' => $hasPublisher,
                        'affiliate' => true,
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
                                <?php if ($key !== 'affiliate'): ?>
                                <button class="btn btn-sm btn-outline" style="border-color:#e74c3c;color:#e74c3c;" onclick="deleteAccount('<?= $key ?>', '<?= $defaultLanding ?>')">Delete</button>
                                <?php endif; ?>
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

function copyReferralLink() {
    const input = document.getElementById('referralLink') || document.getElementById('referralLink2') || document.getElementById('referralLinkShare');
    if (!input) return;
    input.select();
    navigator.clipboard.writeText(input.value).then(() => showToast('Referral link copied!', 'success')).catch(() => showToast('Failed to copy', 'error'));
}
function setDefaultLanding(role) {
    fetch('/egpbooks/api/auth.php', { method:'POST', body:new URLSearchParams({ action:'set_default_landing', role }) })
    .then(r => r.json())
    .then(d => { if (d.success) showToast('Default landing updated!', 'success'); else showToast(d.message, 'error'); })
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
function affiliateApiCall(action, data, cb) {
    const fd = new FormData();
    fd.append('action', action);
    Object.keys(data).forEach(k => fd.append(k, data[k]));
    fetch('/egpbooks/api/affiliate.php', { method: 'POST', body: fd })
    .then(r => r.json())
    .then(d => { if (d.success) showToast(d.message, 'success'); else showToast(d.message, 'error'); if (cb) cb(d); })
    .catch(e => showToast('Network error', 'error'));
}
function affiliateRequestPayout() {
    const amt = document.getElementById('affPayoutAmt');
    const bank = document.getElementById('affPayoutBank');
    if (!amt || !bank) return;
    if (!amt.value || amt.value < 1000) { showToast('Minimum payout is ₦1,000', 'error'); return; }
    if (!bank.value.trim()) { showToast('Enter bank details', 'error'); return; }
    affiliateApiCall('request_affiliate_payout', { amount: amt.value, bank_details: bank.value }, d => { if (d.success) location.reload(); });
}
function affiliateRequestPayout2() {
    const amt = document.getElementById('affPayoutAmt2');
    const bank = document.getElementById('affPayoutBank2');
    if (!amt || !bank) return;
    if (!amt.value || amt.value < 1000) { showToast('Minimum payout is ₦1,000', 'error'); return; }
    if (!bank.value.trim()) { showToast('Enter bank details', 'error'); return; }
    affiliateApiCall('request_affiliate_payout', { amount: amt.value, bank_details: bank.value }, d => { if (d.success) location.reload(); });
}
function affiliateRequestWithdrawal() {
    const amt = document.getElementById('affWdAmt');
    const bank = document.getElementById('affWdBank');
    if (!amt || !bank) return;
    if (!amt.value || amt.value < 1000) { showToast('Minimum withdrawal is ₦1,000', 'error'); return; }
    if (!bank.value.trim()) { showToast('Enter bank details', 'error'); return; }
    affiliateApiCall('request_affiliate_payout', { amount: amt.value, bank_details: bank.value }, d => { if (d.success) location.reload(); });
}
function loadAffiliatePayoutHistory() {
    ['affPayoutHist', 'affWdHist'].forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        fetch('/egpbooks/api/affiliate.php', { method: 'POST', body: new URLSearchParams({ action: 'get_affiliate_payout_history' }) })
        .then(r => r.json())
        .then(d => {
            if (!d.success || !d.data.length) { el.innerHTML = '<p style="color:var(--text-light);">No payout history yet.</p>'; return; }
            let html = '<div class="table-wrap"><table class="dashboard-table"><thead><tr><th>#</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody>';
            d.data.forEach(p => {
                html += `<tr><td>${p.id}</td><td>₦${Number(p.amount).toLocaleString()}</td><td><span class="status-badge ${p.status === 'paid' ? 'active' : (p.status === 'pending' ? '' : (p.status === 'cancelled' ? 'inactive' : ''))}">${p.status.charAt(0).toUpperCase() + p.status.slice(1)}</span></td><td>${new Date(p.created_at).toLocaleDateString()}</td></tr>`;
            });
            html += '</tbody></table></div>';
            el.innerHTML = html;
        })
        .catch(() => {});
    });
}
document.addEventListener('DOMContentLoaded', loadAffiliatePayoutHistory);
document.addEventListener('click', function(e) {
    document.querySelectorAll('.multi-account-menu.active').forEach(function(m) {
        if (!m.parentElement.contains(e.target)) m.classList.remove('active');
    });
});
</script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
<script>
<?php if ($section === 'dashboard' && $chartLabels): ?>
var ctx = document.getElementById('salesChart');
if (ctx) {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [{
                label: 'Commission (₦)',
                data: <?= json_encode($chartData) ?>,
                backgroundColor: 'rgba(37, 110, 97, 0.2)',
                borderColor: '#256E61',
                borderWidth: 2,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { callback: function(v) { return '₦' + v.toLocaleString(); } } }
            }
        }
    });
}
<?php endif; ?>
</script>
<script src="/egpbooks/assets/js/main.js"></script>
<script src="/egpbooks/assets/js/ajax.js"></script>
<script src="/egpbooks/assets/js/auth.js"></script>
</body>
</html>
