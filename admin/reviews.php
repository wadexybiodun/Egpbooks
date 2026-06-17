<?php
$pageTitle = 'Manage Reviews';
require_once 'includes/auth.php';

$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$search = sanitize($_GET['search'] ?? '');
$approveFilter = sanitize($_GET['approved'] ?? '');
$where = "1=1"; $params = [];
if ($search) { $where .= " AND (b.title LIKE ? OR u.full_name LIKE ? OR r.comment LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($approveFilter !== '') { $where .= " AND r.is_approved = ?"; $params[] = $approveFilter === 'yes' ? 1 : 0; }
$countStmt = $db->prepare("SELECT COUNT(*) FROM reviews r JOIN books b ON r.book_id = b.id JOIN users u ON r.user_id = u.id WHERE $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$offset = ($page - 1) * $perPage;
$stmt = $db->prepare("SELECT r.*, b.title as book_title, u.full_name FROM reviews r JOIN books b ON r.book_id = b.id JOIN users u ON r.user_id = u.id WHERE $where ORDER BY r.created_at DESC LIMIT ? OFFSET ?");
$allParams = array_merge($params, [$perPage, $offset]);
$stmt->execute($allParams);
$reviews = $stmt->fetchAll();
$totalPages = ceil($total / $perPage);

require_once 'includes/header.php';
?>
<div class="dashboard-header"><h1>Reviews</h1><p><?= $total ?> review(s) total</p></div>
<div class="filter-bar">
    <form method="GET" class="search-form">
        <div><label>Search</label><input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Book, user, or comment..."></div>
        <div><label>Approved</label><select name="approved"><option value="">All</option><option value="yes" <?= $approveFilter === 'yes' ? 'selected' : '' ?>>Approved</option><option value="no" <?= $approveFilter === 'no' ? 'selected' : '' ?>>Pending</option></select></div>
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        <?php if ($search || $approveFilter): ?><a href="/egpbooks/admin/reviews.php" class="btn btn-sm btn-outline">Clear</a><?php endif; ?>
    </form>
</div>
<div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;">
    <?php if ($reviews): ?>
    <div class="table-wrap">
        <table class="dashboard-table">
            <thead><tr><th>User</th><th>Book</th><th>Rating</th><th>Comment</th><th>Status</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($reviews as $r): ?>
                <tr>
                    <td><strong style="font-size:.85rem;"><?= htmlspecialchars($r['full_name']) ?></strong></td>
                    <td style="font-size:.8rem;"><?= htmlspecialchars($r['book_title']) ?></td>
                    <td style="color:var(--gold);"><?= str_repeat('★', (int)$r['rating']) ?></td>
                    <td style="font-size:.8rem;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?= htmlspecialchars($r['comment'] ?? '-') ?></td>
                    <td><span class="status-badge <?= $r['is_approved'] ? 'active' : 'inactive' ?>"><?= $r['is_approved'] ? 'Approved' : 'Pending' ?></span></td>
                    <td style="font-size:.8rem;"><?= date('M d, Y', strtotime($r['created_at'])) ?></td>
                    <td>
                        <?php if (!$r['is_approved']): ?>
                        <button onclick="approveReview(<?= $r['id'] ?>)" class="btn btn-sm btn-primary">Approve</button>
                        <?php endif; ?>
                        <button onclick="deleteReview(<?= $r['id'] ?>)" class="btn btn-sm btn-danger">Delete</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="pagination"><?php for ($i = 1; $i <= $totalPages; $i++): ?><a href="/egpbooks/admin/reviews.php?page=<?= $i ?>&search=<?= urlencode($search) ?>&approved=<?= $approveFilter ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a><?php endfor; ?></div>
    <?php endif; ?>
    <?php else: ?>
    <div class="empty-state"><span class="empty-icon" style="font-size:2rem;">⭐</span><h3>No reviews found</h3></div>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
