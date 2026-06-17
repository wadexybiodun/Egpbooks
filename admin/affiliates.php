<?php
$pageTitle = 'Manage Affiliates';
require_once 'includes/auth.php';

$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$search = sanitize($_GET['search'] ?? '');
$where = "1=1"; $params = [];
if ($search) { $where .= " AND (u.full_name LIKE ? OR u.email LIKE ? OR a.referral_code LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
$countStmt = $db->prepare("SELECT COUNT(*) FROM affiliates a JOIN users u ON a.user_id = u.id WHERE $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$offset = ($page - 1) * $perPage;
$stmt = $db->prepare("SELECT a.*, u.full_name, u.email FROM affiliates a JOIN users u ON a.user_id = u.id WHERE $where ORDER BY a.created_at DESC LIMIT ? OFFSET ?");
$allParams = array_merge($params, [$perPage, $offset]);
$stmt->execute($allParams);
$affiliates = $stmt->fetchAll();
$totalPages = ceil($total / $perPage);

require_once 'includes/header.php';
?>
<div class="dashboard-header"><h1>Affiliates</h1><p><?= $total ?> affiliate(s) total</p></div>
<div class="filter-bar">
    <form method="GET" class="search-form">
        <div><label>Search</label><input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Name, email, or code..."></div>
        <button type="submit" class="btn btn-sm btn-primary">Search</button>
        <?php if ($search): ?><a href="/egpbooks/admin/affiliates.php" class="btn btn-sm btn-outline">Clear</a><?php endif; ?>
    </form>
</div>
<div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;">
    <?php if ($affiliates): ?>
    <div class="table-wrap">
        <table class="dashboard-table">
            <thead><tr><th>Name</th><th>Email</th><th>Code</th><th>Earnings</th><th>Withdrawable</th><th>Rate</th><th>Referrals</th><th>Status</th></tr></thead>
            <tbody>
                <?php foreach ($affiliates as $a): ?>
                <tr>
                    <td><strong style="font-size:.85rem;"><?= htmlspecialchars($a['full_name']) ?></strong></td>
                    <td style="font-size:.8rem;"><?= htmlspecialchars($a['email']) ?></td>
                    <td style="font-size:.8rem;font-weight:600;"><?= htmlspecialchars($a['referral_code']) ?></td>
                    <td>₦<?= number_format($a['total_earnings'], 2) ?></td>
                    <td>₦<?= number_format($a['withdrawable_balance'], 2) ?></td>
                    <td><?= $a['commission_rate'] ?>%</td>
                    <td><?= $a['referral_count'] ?></td>
                    <td><span class="status-badge <?= $a['is_active'] ? 'active' : 'inactive' ?>"><?= $a['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="pagination"><?php for ($i = 1; $i <= $totalPages; $i++): ?><a href="/egpbooks/admin/affiliates.php?page=<?= $i ?>&search=<?= urlencode($search) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a><?php endfor; ?></div>
    <?php endif; ?>
    <?php else: ?>
    <div class="empty-state"><span class="empty-icon" style="font-size:2rem;">🔗</span><h3>No affiliates found</h3></div>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
