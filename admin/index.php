<?php
$pageTitle = 'Admin Dashboard';
require_once 'includes/auth.php';

// Stats for dashboard
$totalUsers = 0; $totalBooks = 0; $totalOrders = 0; $totalRevenue = 0;
$totalPublishers = 0; $totalAffiliates = 0; $pendingReviews = 0; $pendingPayouts = 0;
$monthlyRevenue = []; $recentOrders = []; $userGrowth = [];
try {
    $totalUsers = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalBooks = (int)$db->query("SELECT COUNT(*) FROM books")->fetchColumn();
    $totalOrders = (int)$db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $totalRevenue = (float)$db->query("SELECT COALESCE(SUM(final_amount), 0) FROM orders WHERE payment_status = 'completed'")->fetchColumn();
    $totalPublishers = (int)$db->query("SELECT COUNT(*) FROM publishers")->fetchColumn();
    $totalAffiliates = (int)$db->query("SELECT COUNT(*) FROM affiliates")->fetchColumn();
    $pendingReviews = (int)$db->query("SELECT COUNT(*) FROM reviews WHERE is_approved = 0")->fetchColumn();
    $pendingPayouts = (int)$db->query("SELECT COUNT(*) FROM publisher_payouts WHERE status = 'pending'")->fetchColumn();
    $monthlyRevenue = $db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, SUM(final_amount) as total FROM orders WHERE payment_status = 'completed' AND created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) GROUP BY month ORDER BY month ASC")->fetchAll();
    $recentOrders = $db->query("SELECT o.*, u.full_name FROM orders o JOIN users u ON o.user_id = u.id ORDER BY o.created_at DESC LIMIT 5")->fetchAll();
    $userGrowth = $db->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as total FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 12 MONTH) GROUP BY month ORDER BY month ASC")->fetchAll();
} catch (Exception $e) { error_log('Admin stats: ' . $e->getMessage()); }

require_once 'includes/header.php';
?>
<div class="dashboard-header">
    <h1>Admin Dashboard</h1>
    <p>Welcome back, <?= htmlspecialchars($userName) ?>! Here's your platform overview.</p>
</div>
<div class="stats-row">
    <div class="stat-card"><div class="stat-icon gold">👤</div><div class="stat-info"><h3><?= $totalUsers ?></h3><p>Total Users</p></div></div>
    <div class="stat-card"><div class="stat-icon green">📚</div><div class="stat-info"><h3><?= $totalBooks ?></h3><p>Total Books</p></div></div>
    <div class="stat-card"><div class="stat-icon orange">🛒</div><div class="stat-info"><h3><?= $totalOrders ?></h3><p>Orders</p></div></div>
    <div class="stat-card"><div class="stat-icon blue">💰</div><div class="stat-info"><h3>₦<?= number_format($totalRevenue) ?></h3><p>Revenue</p></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:rgba(66,133,244,.15);">🏪</div><div class="stat-info"><h3><?= $totalPublishers ?></h3><p>Publishers</p></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:rgba(255,140,0,.15);">🔗</div><div class="stat-info"><h3><?= $totalAffiliates ?></h3><p>Affiliates</p></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:rgba(231,76,60,.15);">⭐</div><div class="stat-info"><h3><?= $pendingReviews ?></h3><p>Pending Reviews</p></div></div>
    <div class="stat-card"><div class="stat-icon" style="background:rgba(50,205,50,.15);">💳</div><div class="stat-info"><h3><?= $pendingPayouts ?></h3><p>Pending Payouts</p></div></div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:25px;margin-bottom:30px;">
    <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
        <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">📈 Revenue Overview (12 Months)</h3>
        <canvas id="revenueChart" height="220"></canvas>
    </div>
    <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
        <h3 style="font-size:1.1rem;font-weight:700;margin-bottom:15px;">👥 User Growth</h3>
        <canvas id="userChart" height="220"></canvas>
    </div>
</div>

<div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
        <h3 style="font-size:1.1rem;font-weight:700;">🕐 Recent Orders</h3>
        <a href="/egpbooks/admin/orders.php" class="btn btn-sm btn-outline">View All</a>
    </div>
    <?php if ($recentOrders): ?>
    <div class="table-wrap">
        <table class="dashboard-table">
            <thead><tr><th>Order #</th><th>Customer</th><th>Amount</th><th>Status</th><th>Payment</th><th>Date</th></tr></thead>
            <tbody>
                <?php foreach ($recentOrders as $ro): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($ro['order_number']) ?></strong></td>
                    <td><?= htmlspecialchars($ro['full_name']) ?></td>
                    <td>₦<?= number_format($ro['final_amount'], 2) ?></td>
                    <td><span class="status-badge <?= $ro['status'] === 'delivered' ? 'active' : ($ro['status'] === 'cancelled' ? 'inactive' : '') ?>"><?= ucfirst($ro['status']) ?></span></td>
                    <td><span class="status-badge <?= $ro['payment_status'] === 'completed' ? 'active' : ($ro['payment_status'] === 'failed' ? 'inactive' : '') ?>"><?= ucfirst($ro['payment_status']) ?></span></td>
                    <td style="font-size:.85rem;color:var(--text-light);"><?= date('M d, Y', strtotime($ro['created_at'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?>
    <div class="empty-state"><span class="empty-icon" style="font-size:2rem;">📦</span><h3>No orders yet</h3></div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    try {
        new Chart(document.getElementById('revenueChart'), {
            type: 'bar',
            data: {
                labels: [<?php foreach ($monthlyRevenue as $m): ?>'<?= $m['month'] ?>',<?php endforeach; ?>],
                datasets: [{
                    label: 'Revenue (₦)',
                    data: [<?php foreach ($monthlyRevenue as $m): ?><?= $m['total'] ?>,<?php endforeach; ?>],
                    backgroundColor: 'rgba(255,215,0,.7)',
                    borderColor: '#FFD700',
                    borderWidth: 2,
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,.05)' }, ticks: { callback: function(v) { return '₦' + v.toLocaleString(); } } },
                    x: { grid: { display: false } }
                }
            }
        });
    } catch(e) {}
    try {
        new Chart(document.getElementById('userChart'), {
            type: 'line',
            data: {
                labels: [<?php foreach ($userGrowth as $m): ?>'<?= $m['month'] ?>',<?php endforeach; ?>],
                datasets: [{
                    label: 'New Users',
                    data: [<?php foreach ($userGrowth as $m): ?><?= $m['total'] ?>,<?php endforeach; ?>],
                    borderColor: '#228B22',
                    backgroundColor: 'rgba(34,139,34,.1)',
                    fill: true,
                    tension: .3,
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,.05)' } },
                    x: { grid: { display: false } }
                }
            }
        });
    } catch(e) {}
});
</script>
<?php require_once 'includes/footer.php'; ?>
