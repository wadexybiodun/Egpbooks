<?php
$pageTitle = 'Manage Publishers';
require_once 'includes/auth.php';

$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$search = sanitize($_GET['search'] ?? '');
$verifyFilter = sanitize($_GET['verified'] ?? '');
$where = "1=1"; $params = [];
if ($search) { $where .= " AND (p.name LIKE ? OR u.full_name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($verifyFilter !== '') { $where .= " AND p.is_verified = ?"; $params[] = $verifyFilter === 'yes' ? 1 : 0; }
$countStmt = $db->prepare("SELECT COUNT(*) FROM publishers p LEFT JOIN users u ON p.user_id = u.id WHERE $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$offset = ($page - 1) * $perPage;
$stmt = $db->prepare("SELECT p.*, u.full_name, u.email, (SELECT COUNT(*) FROM books WHERE publisher_id = p.id) as book_count, (SELECT COALESCE(SUM(oi.price * oi.quantity), 0) FROM order_items oi JOIN books b ON oi.book_id = b.id WHERE b.publisher_id = p.id) as total_sales FROM publishers p LEFT JOIN users u ON p.user_id = u.id WHERE $where ORDER BY p.created_at DESC LIMIT ? OFFSET ?");
$allParams = array_merge($params, [$perPage, $offset]);
$stmt->execute($allParams);
$pubs = $stmt->fetchAll();
$totalPages = ceil($total / $perPage);

require_once 'includes/header.php';
?>
<div class="dashboard-header"><h1>Publishers</h1><p><?= $total ?> publisher(s) total</p></div>
<div class="filter-bar">
    <form method="GET" class="search-form">
        <div><label>Search</label><input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Publisher or owner..."></div>
        <div><label>Verified</label><select name="verified"><option value="">All</option><option value="yes" <?= $verifyFilter === 'yes' ? 'selected' : '' ?>>Verified</option><option value="no" <?= $verifyFilter === 'no' ? 'selected' : '' ?>>Unverified</option></select></div>
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        <?php if ($search || $verifyFilter): ?><a href="/egpbooks/admin/publishers.php" class="btn btn-sm btn-outline">Clear</a><?php endif; ?>
    </form>
</div>
<div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;">
    <?php if ($pubs): ?>
    <div class="table-wrap">
        <table class="dashboard-table">
            <thead><tr><th>Store</th><th>Owner</th><th>Email</th><th>Books</th><th>Sales</th><th>Verified</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($pubs as $p): ?>
                <tr>
                    <td><strong style="font-size:.85rem;"><?= htmlspecialchars($p['name']) ?></strong><br><span style="font-size:.75rem;color:var(--text-light);">/<?= htmlspecialchars($p['slug']) ?></span></td>
                    <td><?= htmlspecialchars($p['full_name'] ?? 'N/A') ?></td>
                    <td style="font-size:.8rem;"><?= htmlspecialchars($p['email'] ?? 'N/A') ?></td>
                    <td><?= $p['book_count'] ?></td>
                    <td>₦<?= number_format($p['total_sales'], 2) ?></td>
                    <td><span class="status-badge <?= $p['is_verified'] ? 'active' : 'inactive' ?>"><?= $p['is_verified'] ? 'Verified' : 'Pending' ?></span></td>
                    <td>
                        <a href="/egpbooks/admin/publisher-edit.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                        <button onclick="togglePublisherVerification(<?= $p['id'] ?>, <?= $p['is_verified'] ?>)" class="btn btn-sm <?= $p['is_verified'] ? 'btn-danger' : 'btn-primary' ?>"><?= $p['is_verified'] ? 'Unverify' : 'Verify' ?></button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="pagination"><?php for ($i = 1; $i <= $totalPages; $i++): ?><a href="/egpbooks/admin/publishers.php?page=<?= $i ?>&search=<?= urlencode($search) ?>&verified=<?= $verifyFilter ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a><?php endfor; ?></div>
    <?php endif; ?>
    <?php else: ?>
    <div class="empty-state"><span class="empty-icon" style="font-size:2rem;">🏪</span><h3>No publishers found</h3></div>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
