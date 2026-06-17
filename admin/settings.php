<?php
$pageTitle = 'System Settings';
require_once 'includes/auth.php';

$totalUsers = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalBooks = (int)$db->query("SELECT COUNT(*) FROM books")->fetchColumn();
$totalOrders = (int)$db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalRevenue = (float)$db->query("SELECT COALESCE(SUM(final_amount), 0) FROM orders WHERE payment_status = 'completed'")->fetchColumn();
$dbStatus = getDBStatus();

require_once 'includes/header.php';
?>
<div class="dashboard-header"><h1>System Settings</h1><p>Configure platform settings</p></div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:25px;">
    <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
        <h3 style="font-size:1rem;font-weight:700;margin-bottom:15px;">Site Information</h3>
        <div class="detail-grid">
            <div class="field"><label>Site Name</label><span>EGPBooks</span></div>
            <div class="field"><label>Tagline</label><span>Egypt's Premier Online Bookstore</span></div>
            <div class="field"><label>Base URL</label><span><?= BASE_URL ?></span></div>
            <div class="field"><label>Timezone</label><span>Africa/Cairo</span></div>
        </div>
    </div>
    <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
        <h3 style="font-size:1rem;font-weight:700;margin-bottom:15px;">Database</h3>
        <div class="detail-grid">
            <div class="field"><label>Host</label><span><?= htmlspecialchars($dbStatus['host']) ?></span></div>
            <div class="field"><label>Database</label><span><?= htmlspecialchars($dbStatus['database']) ?></span></div>
            <div class="field"><label>Version</label><span><?= htmlspecialchars($dbStatus['server_version'] ?? 'N/A') ?></span></div>
            <div class="field"><label>Status</label><span class="status-badge <?= $dbStatus['connected'] ? 'active' : 'inactive' ?>"><?= $dbStatus['connected'] ? 'Connected' : 'Disconnected' ?></span></div>
        </div>
    </div>
    <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
        <h3 style="font-size:1rem;font-weight:700;margin-bottom:15px;">Payment</h3>
        <div class="detail-grid">
            <div class="field"><label>Gateway</label><span>Paystack</span></div>
            <div class="field"><label>Public Key</label><span style="font-size:.75rem;word-break:break-all;"><?= htmlspecialchars(substr(PAYSTACK_PUBLIC_KEY, 0, 15)) ?>...</span></div>
        </div>
    </div>
    <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
        <h3 style="font-size:1rem;font-weight:700;margin-bottom:15px;">Quick Stats</h3>
        <div class="detail-grid">
            <div class="field"><label>Total Users</label><span><?= $totalUsers ?></span></div>
            <div class="field"><label>Total Books</label><span><?= $totalBooks ?></span></div>
            <div class="field"><label>Total Orders</label><span><?= $totalOrders ?></span></div>
            <div class="field"><label>Total Revenue</label><span>₦<?= number_format($totalRevenue, 2) ?></span></div>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>
