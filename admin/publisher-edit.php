<?php
$pageTitle = 'Edit Publisher';
require_once 'includes/auth.php';

$editId = intval($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT p.*, u.full_name, u.email FROM publishers p LEFT JOIN users u ON p.user_id = u.id WHERE p.id = ?");
$stmt->execute([$editId]);
$editPub = $stmt->fetch();

require_once 'includes/header.php';
if (!$editPub):
?>
<div class="empty-state"><h3>Publisher not found</h3><a href="/egpbooks/admin/publishers.php" class="btn btn-primary">Back</a></div>
<?php else: ?>
<div class="dashboard-header">
    <a href="/egpbooks/admin/publishers.php" style="font-size:.85rem;color:var(--gold);text-decoration:none;font-weight:600;">← Back to Publishers</a>
    <h1 style="margin-top:8px;">Publisher: <?= htmlspecialchars($editPub['name']) ?></h1>
</div>
<div class="form-card" style="max-width:600px;">
    <form onsubmit="event.preventDefault(); updatePublisher(this, <?= $editId ?>)">
        <div class="form-group"><label>Publisher Name</label><input type="text" name="name" value="<?= htmlspecialchars($editPub['name']) ?>" required></div>
        <div class="form-group"><label>Slug</label><input type="text" name="slug" value="<?= htmlspecialchars($editPub['slug']) ?>" required></div>
        <div class="form-group"><label>Description</label><textarea name="description" rows="3"><?= htmlspecialchars($editPub['description'] ?? '') ?></textarea></div>
        <div class="form-group"><label>Commission Rate (%)</label><input type="number" name="commission_rate" step="0.01" value="<?= $editPub['commission_rate'] ?>"></div>
        <div class="form-group"><label>Website</label><input type="text" name="website" value="<?= htmlspecialchars($editPub['website'] ?? '') ?>"></div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
</div>
<?php endif; ?>
<?php require_once 'includes/footer.php'; ?>
