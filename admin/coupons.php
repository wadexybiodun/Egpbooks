<?php
$pageTitle = 'Manage Coupons';
require_once 'includes/auth.php';

$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 15;
$search = sanitize($_GET['search'] ?? '');
$where = "1=1"; $params = [];
if ($search) { $where .= " AND (c.code LIKE ? OR p.name LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
$countStmt = $db->prepare("SELECT COUNT(*) FROM coupons c LEFT JOIN publishers p ON c.publisher_id = p.id WHERE $where");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$offset = ($page - 1) * $perPage;
$stmt = $db->prepare("SELECT c.*, p.name as publisher_name FROM coupons c LEFT JOIN publishers p ON c.publisher_id = p.id WHERE $where ORDER BY c.created_at DESC LIMIT ? OFFSET ?");
$allParams = array_merge($params, [$perPage, $offset]);
$stmt->execute($allParams);
$coupons = $stmt->fetchAll();
$totalPages = ceil($total / $perPage);
$publishers = $db->query("SELECT id, name FROM publishers ORDER BY name")->fetchAll();

require_once 'includes/header.php';
?>
<div class="action-bar">
    <div><h1>Coupons</h1><p><?= $total ?> coupon(s) total</p></div>
    <button onclick="document.getElementById('addCouponForm').style.display='block'" class="btn btn-primary">+ Add Coupon</button>
</div>
<div id="addCouponForm" style="display:none;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;margin-bottom:20px;">
    <h3 style="font-size:1rem;font-weight:700;margin-bottom:15px;">Add New Coupon</h3>
    <form onsubmit="event.preventDefault(); addCoupon(this)">
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;">
            <div class="form-group"><label>Code</label><input type="text" name="code" placeholder="e.g. SAVE20" required></div>
            <div class="form-group"><label>Type</label><select name="type"><option value="percentage">Percentage (%)</option><option value="fixed">Fixed (₦)</option></select></div>
            <div class="form-group"><label>Value</label><input type="number" name="value" step="0.01" required></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:15px;">
            <div class="form-group"><label>Min Purchase (₦)</label><input type="number" name="min_purchase" step="0.01" value="0"></div>
            <div class="form-group"><label>Max Uses</label><input type="number" name="max_uses" value="100"></div>
            <div class="form-group"><label>Publisher</label><select name="publisher_id"><option value="">All Publishers</option><?php foreach ($publishers as $p): ?><option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option><?php endforeach; ?></select></div>
        </div>
        <div class="form-group"><label>Expires At</label><input type="date" name="expires_at"></div>
        <button type="submit" class="btn btn-primary">Create Coupon</button>
        <button type="button" onclick="document.getElementById('addCouponForm').style.display='none'" class="btn btn-outline">Cancel</button>
    </form>
</div>
<div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;">
    <?php if ($coupons): ?>
    <div class="table-wrap">
        <table class="dashboard-table">
            <thead><tr><th>Code</th><th>Type</th><th>Value</th><th>Min Purchase</th><th>Max Uses</th><th>Publisher</th><th>Expires</th><th>Actions</th></tr></thead>
            <tbody>
                <?php foreach ($coupons as $c): ?>
                <tr>
                    <td><strong style="font-size:.85rem;text-transform:uppercase;"><?= htmlspecialchars($c['code']) ?></strong></td>
                    <td><?= $c['type'] === 'percentage' ? '%' : '₦' ?></td>
                    <td><strong><?= $c['type'] === 'percentage' ? $c['value'] . '%' : '₦' . number_format($c['value'], 2) ?></strong></td>
                    <td>₦<?= number_format($c['min_purchase'], 2) ?></td>
                    <td><?= $c['max_uses'] ?></td>
                    <td style="font-size:.8rem;"><?= htmlspecialchars($c['publisher_name'] ?? 'All') ?></td>
                    <td style="font-size:.8rem;"><?= $c['expires_at'] ? date('M d, Y', strtotime($c['expires_at'])) : 'Never' ?></td>
                    <td><button onclick="deleteCoupon(<?= $c['id'] ?>)" class="btn btn-sm btn-danger">Delete</button></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
    <div class="pagination"><?php for ($i = 1; $i <= $totalPages; $i++): ?><a href="/egpbooks/admin/coupons.php?page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a><?php endfor; ?></div>
    <?php endif; ?>
    <?php else: ?>
    <div class="empty-state"><span class="empty-icon" style="font-size:2rem;">🎟️</span><h3>No coupons found</h3></div>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
