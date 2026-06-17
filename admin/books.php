<?php
$pageTitle = 'Manage Books';
require_once 'includes/auth.php';

$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$search = sanitize($_GET['search'] ?? '');
$pubFilter = sanitize($_GET['publisher'] ?? '');
$statusFilter = sanitize($_GET['status'] ?? '');
$where = "1=1"; $params = [];
if ($search) { $where .= " AND (b.title LIKE ? OR b.author LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($pubFilter) { $where .= " AND b.publisher_id = ?"; $params[] = intval($pubFilter); }
if ($statusFilter !== '') { $where .= " AND b.is_active = ?"; $params[] = $statusFilter === 'active' ? 1 : 0; }
$countStmt = $db->prepare("SELECT COUNT(*) FROM books b WHERE $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$offset = ($page - 1) * $perPage;
$stmt = $db->prepare("SELECT b.*, COALESCE(p.name, 'Unknown') as publisher_name FROM books b LEFT JOIN publishers p ON b.publisher_id = p.id WHERE $where ORDER BY b.created_at DESC LIMIT ? OFFSET ?");
$allParams = array_merge($params, [$perPage, $offset]);
$stmt->execute($allParams);
$books = $stmt->fetchAll();
$totalPages = ceil($total / $perPage);
$publishers = $db->query("SELECT id, name FROM publishers ORDER BY name")->fetchAll();

require_once 'includes/header.php';
?>
<div class="action-bar">
    <div><h1>Books</h1><p><?= $total ?> book(s) total</p></div>
    <a href="/egpbooks/admin/book-add.php" class="btn btn-primary">+ Add Book</a>
</div>
<div class="filter-bar">
    <form method="GET" class="search-form">
        <div><label>Search</label><input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Title or author..."></div>
        <div><label>Publisher</label><select name="publisher"><option value="">All Publishers</option><?php foreach ($publishers as $p): ?><option value="<?= $p['id'] ?>" <?= $pubFilter == $p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['name']) ?></option><?php endforeach; ?></select></div>
        <div><label>Status</label><select name="status"><option value="">All</option><option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        <?php if ($search || $pubFilter || $statusFilter): ?><a href="/egpbooks/admin/books.php" class="btn btn-sm btn-outline">Clear</a><?php endif; ?>
    </form>
</div>
<div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;">
    <?php if ($books): ?>
    <div class="table-wrap">
        <table class="dashboard-table">
            <thead><tr><th>Cover</th><th>Title</th><th>Author</th><th>Publisher</th><th>Price</th><th>Rating</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($books as $b): ?>
                <tr>
                    <td style="width:40px;"><?php if ($b['cover_image']): ?><img src="/egpbooks/<?= htmlspecialchars($b['cover_image']) ?>" alt="" style="width:35px;height:50px;object-fit:cover;border-radius:4px;"><?php else: ?><div style="width:35px;height:50px;background:var(--bg);border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:1rem;">📖</div><?php endif; ?></td>
                    <td><strong style="font-size:.85rem;"><?= htmlspecialchars($b['title']) ?></strong></td>
                    <td style="font-size:.8rem;"><?= htmlspecialchars($b['author']) ?></td>
                    <td style="font-size:.8rem;"><?= htmlspecialchars($b['publisher_name']) ?></td>
                    <td style="font-weight:700;">₦<?= number_format($b['price']) ?></td>
                    <td><?= number_format($b['avg_rating'], 1) ?> ⭐</td>
                    <td><span class="status-badge <?= $b['is_active'] ? 'active' : 'inactive' ?>"><?= $b['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td>
                        <a href="/egpbooks/admin/book-edit.php?id=<?= $b['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                        <button onclick="toggleBookStatus(<?= $b['id'] ?>, <?= $b['is_active'] ?>)" class="btn btn-sm <?= $b['is_active'] ? 'btn-danger' : 'btn-primary' ?>"><?= $b['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="pagination"><?php for ($i = 1; $i <= $totalPages; $i++): ?><a href="/egpbooks/admin/books.php?page=<?= $i ?>&search=<?= urlencode($search) ?>&publisher=<?= $pubFilter ?>&status=<?= $statusFilter ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a><?php endfor; ?></div>
    <?php endif; ?>
    <?php else: ?>
    <div class="empty-state"><span class="empty-icon" style="font-size:2rem;">📚</span><h3>No books found</h3></div>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
