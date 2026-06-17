<?php
$pageTitle = 'Edit User';
require_once 'includes/auth.php';

$editId = intval($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$editId]);
$editUser = $stmt->fetch();

require_once 'includes/header.php';
if (!$editUser):
?>
<div class="empty-state"><h3>User not found</h3><a href="/egpbooks/admin/users.php" class="btn btn-primary">Back</a></div>
<?php else: ?>
<div class="dashboard-header">
    <a href="/egpbooks/admin/users.php" style="font-size:.85rem;color:var(--gold);text-decoration:none;font-weight:600;">← Back to Users</a>
    <h1 style="margin-top:8px;">Edit User: <?= htmlspecialchars($editUser['full_name']) ?></h1>
</div>
<div class="form-card" style="max-width:600px;">
    <form onsubmit="event.preventDefault(); updateUser(this, <?= $editId ?>)">
        <div class="form-group"><label>Full Name</label><input type="text" name="full_name" value="<?= htmlspecialchars($editUser['full_name']) ?>" required></div>
        <div class="form-group"><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($editUser['email']) ?>" required></div>
        <div class="form-group"><label>Phone</label><input type="text" name="phone" value="<?= htmlspecialchars($editUser['phone'] ?? '') ?>"></div>
        <div class="form-group"><label>Role</label>
            <select name="role">
                <option value="reader" <?= $editUser['role'] === 'reader' ? 'selected' : '' ?>>Reader</option>
                <option value="publisher" <?= $editUser['role'] === 'publisher' ? 'selected' : '' ?>>Publisher</option>
                <option value="affiliate" <?= $editUser['role'] === 'affiliate' ? 'selected' : '' ?>>Affiliate</option>
                <option value="admin" <?= $editUser['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
        </div>
        <div class="form-group"><label>New Password (leave blank to keep)</label><input type="password" name="password" placeholder="Enter new password"></div>
        <button type="submit" class="btn btn-primary">Save Changes</button>
    </form>
</div>
<?php endif; ?>
<?php require_once 'includes/footer.php'; ?>
