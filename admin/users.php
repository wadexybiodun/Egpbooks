<?php
$pageTitle = 'Manage Users';
require_once 'includes/auth.php';

$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$search = sanitize($_GET['search'] ?? '');
$roleFilter = sanitize($_GET['role'] ?? '');
$statusFilter = sanitize($_GET['status'] ?? '');
$where = "1=1"; $params = [];
if ($search) { $where .= " AND (full_name LIKE ? OR email LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($roleFilter) { $where .= " AND role = ?"; $params[] = $roleFilter; }
if ($statusFilter !== '') { $where .= " AND is_active = ?"; $params[] = $statusFilter === 'active' ? 1 : 0; }
$countStmt = $db->prepare("SELECT COUNT(*) FROM users WHERE $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$offset = ($page - 1) * $perPage;
$stmt = $db->prepare("SELECT * FROM users WHERE $where ORDER BY created_at DESC LIMIT ? OFFSET ?");
$allParams = array_merge($params, [$perPage, $offset]);
$stmt->execute($allParams);
$users = $stmt->fetchAll();
$totalPages = ceil($total / $perPage);

require_once 'includes/header.php';
?>
<div class="dashboard-header"><h1>Users</h1><p>Manage all platform users (<?= $total ?> total)</p></div>
<div class="action-bar" style="justify-content:flex-end;">
    <button onclick="exportCsv('users')" class="btn btn-sm btn-outline">📥 Export CSV</button>
    <div style="display:flex;gap:8px;">
        <button onclick="bulkUserAction('activate')" class="btn btn-sm btn-primary">Bulk Activate</button>
        <button onclick="bulkUserAction('suspend')" class="btn btn-sm btn-warning">Bulk Suspend</button>
        <button onclick="bulkUserAction('delete')" class="btn btn-sm btn-danger">Bulk Delete</button>
    </div>
</div>
<div class="filter-bar">
    <form method="GET" class="search-form">
        <div><label>Search</label><input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Name or email..."></div>
        <div><label>Role</label><select name="role"><option value="">All Roles</option><option value="reader" <?= $roleFilter === 'reader' ? 'selected' : '' ?>>Reader</option><option value="publisher" <?= $roleFilter === 'publisher' ? 'selected' : '' ?>>Publisher</option><option value="affiliate" <?= $roleFilter === 'affiliate' ? 'selected' : '' ?>>Affiliate</option><option value="admin" <?= $roleFilter === 'admin' ? 'selected' : '' ?>>Admin</option></select></div>
        <div><label>Status</label><select name="status"><option value="">All</option><option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option><option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option></select></div>
        <button type="submit" class="btn btn-sm btn-primary">Filter</button>
        <?php if ($search || $roleFilter || $statusFilter): ?><a href="/egpbooks/admin/users.php" class="btn btn-sm btn-outline">Clear</a><?php endif; ?>
    </form>
</div>
<div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;">
    <?php if ($users): ?>
    <div class="table-wrap">
        <table class="dashboard-table">
            <thead><tr>            <th style="width:30px;"><input type="checkbox" id="selectAll" onchange="toggleAllCheckboxes(this)"></th>
            <th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Verified</th><th>Status</th><th>Joined</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                <tr>
                    <td><input type="checkbox" class="user-checkbox" value="<?= $u['id'] ?>"></td>
                    <td style="font-size:.8rem;color:var(--text-light);">#<?= $u['id'] ?></td>
                    <td><strong style="font-size:.85rem;"><?= htmlspecialchars($u['full_name']) ?></strong></td>
                    <td style="font-size:.8rem;color:var(--text-light);"><?= htmlspecialchars($u['email']) ?></td>
                    <td><span class="role-badge <?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
                    <td><?= $u['email_verified'] ? '✅' : '❌' ?></td>
                    <td><span class="status-badge <?= $u['is_active'] ? 'active' : 'inactive' ?>"><?= $u['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                    <td style="font-size:.8rem;color:var(--text-light);"><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                    <td>
                        <a href="/egpbooks/admin/user-edit.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
                        <button onclick="toggleUserStatus(<?= $u['id'] ?>, <?= $u['is_active'] ?>)" class="btn btn-sm <?= $u['is_active'] ? 'btn-danger' : 'btn-primary' ?>"><?= $u['is_active'] ? 'Suspend' : 'Activate' ?></button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <a href="/egpbooks/admin/users.php?page=<?= $i ?>&search=<?= urlencode($search) ?>&role=<?= $roleFilter ?>&status=<?= $statusFilter ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php endfor; ?>
    </div>
    <?php endif; ?>
    <?php else: ?>
    <div class="empty-state"><span class="empty-icon" style="font-size:2rem;">👤</span><h3>No users found</h3></div>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
