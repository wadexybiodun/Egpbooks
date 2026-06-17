<?php
$pageTitle = 'Manage Orders';
require_once 'includes/auth.php';

$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$search = sanitize($_GET['search'] ?? '');
$statusFilter = sanitize($_GET['status'] ?? '');
$payFilter = sanitize($_GET['payment'] ?? '');
$where = "1=1"; $params = [];
if ($search) { $where .= " AND (o.order_number LIKE ? OR u.full_name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($statusFilter) { $where .= " AND o.status = ?"; $params[] = $statusFilter; }
if ($payFilter) { $where .= " AND o.payment_status = ?"; $params[] = $payFilter; }
$countStmt = $db->prepare("SELECT COUNT(*) FROM orders o JOIN users u ON o.user_id = u.id WHERE $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$offset = ($page - 1) * $perPage;
$stmt = $db->prepare("SELECT o.*, u.full_name, u.email FROM orders o JOIN users u ON o.user_id = u.id WHERE $where ORDER BY o.created_at DESC LIMIT ? OFFSET ?");
$allParams = array_merge($params, [$perPage, $offset]);
$stmt->execute($allParams);
$orders = $stmt->fetchAll();
$totalPages = ceil($total / $perPage);

require_once 'includes/header.php';
?>
<div class="dashboard-header"><h1>Orders</h1><p><?= $total ?> order(s) total</p></div>
<div class="filter-bar">
    <form method="GET" class="search-form">
        <div><label>Search</label><input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Order # or customer..."></div>
        <div><label>Status</label><select name="status"><option value="">All</option><option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option><option value="processing" <?= $statusFilter === 'processing' ? 'selected' : '' ?>>Processing</option><option value="shipped" <?= $statusFilter === 'shipped' ? 'selected' : '' ?>>Shipped</option><option value="delivered" <?= $statusFilter === 'delivered' ? 'selected' : '' ?>>Delivered</option><option value="cancelled" <?= $statusFilter === 'cancelled' ? 'selected' : '' ?>>Cancelled</option></select></div>
        <div><label>Payment</label><select name="payment"><option value="">All</option><option value="pending" <?= $payFilter === 'pending' ? 'selected' : '' ?>>Pending</option><option value="completed" <?= $payFilter === 'completed' ? 'selected' : '' ?>>Completed</option><option value="failed" <?= $payFilter === 'failed' ? 'selected' : '' ?>>Failed</option><option value="refunded" <?= $payFilter === 'refunded' ? 'selected' : '' ?>>Refunded</option></select></div>
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        <?php if ($search || $statusFilter || $payFilter): ?><a href="/egpbooks/admin/orders.php" class="btn btn-sm btn-outline">Clear</a><?php endif; ?>
    </form>
</div>
<div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;">
    <?php if ($orders): ?>
    <div class="table-wrap">
        <table class="dashboard-table">
            <thead><tr><th>Order #</th><th>Customer</th><th>Total</th><th>Discount</th><th>Final</th><th>Status</th><th>Payment</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td><strong style="font-size:.8rem;"><?= htmlspecialchars($o['order_number']) ?></strong></td>
                    <td style="font-size:.85rem;"><?= htmlspecialchars($o['full_name']) ?><br><span style="font-size:.75rem;color:var(--text-light);"><?= htmlspecialchars($o['email']) ?></span></td>
                    <td>₦<?= number_format($o['total_amount'], 2) ?></td>
                    <td>₦<?= number_format($o['discount_amount'], 2) ?></td>
                    <td><strong>₦<?= number_format($o['final_amount'], 2) ?></strong></td>
                    <td><span class="status-badge <?= $o['status'] === 'delivered' ? 'active' : ($o['status'] === 'cancelled' ? 'inactive' : '') ?>"><?= ucfirst($o['status']) ?></span></td>
                    <td><span class="status-badge <?= $o['payment_status'] === 'completed' ? 'active' : ($o['payment_status'] === 'failed' ? 'inactive' : '') ?>"><?= ucfirst($o['payment_status']) ?></span></td>
                    <td style="font-size:.8rem;color:var(--text-light);"><?= date('M d, Y', strtotime($o['created_at'])) ?></td>
                    <td><a href="/egpbooks/admin/order-detail.php?id=<?= $o['id'] ?>" class="btn btn-sm btn-outline">View</a></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="pagination"><?php for ($i = 1; $i <= $totalPages; $i++): ?><a href="/egpbooks/admin/orders.php?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= $statusFilter ?>&payment=<?= $payFilter ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a><?php endfor; ?></div>
    <?php endif; ?>
    <?php else: ?>
    <div class="empty-state"><span class="empty-icon" style="font-size:2rem;">📦</span><h3>No orders found</h3></div>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
