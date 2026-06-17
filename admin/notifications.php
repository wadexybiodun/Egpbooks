<?php
$pageTitle = 'Send Notifications';
require_once 'includes/auth.php';

$recentNotifs = $db->query("SELECT n.*, u.full_name FROM notifications n JOIN users u ON n.user_id = u.id ORDER BY n.created_at DESC LIMIT 20")->fetchAll();

require_once 'includes/header.php';
?>
<div class="dashboard-header"><h1>Send Notification</h1><p>Send notifications to platform users</p></div>
<div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;max-width:600px;">
    <form onsubmit="event.preventDefault(); sendBulkNotification(this)">
        <div class="form-group"><label>Send To</label>
            <select name="target" required>
                <option value="all">All Users</option>
                <option value="readers">All Readers</option>
                <option value="publishers">All Publishers</option>
                <option value="affiliates">All Affiliates</option>
            </select>
        </div>
        <div class="form-group"><label>Title</label><input type="text" name="title" placeholder="Notification title" required></div>
        <div class="form-group"><label>Message</label><textarea name="message" rows="4" placeholder="Write your notification message..." required></textarea></div>
        <button type="submit" class="btn btn-primary">Send Notification</button>
    </form>
</div>
<div style="margin-top:30px;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
    <h3 style="font-size:1rem;font-weight:700;margin-bottom:15px;">Recent Notifications</h3>
    <?php if ($recentNotifs): ?>
    <div style="display:flex;flex-direction:column;gap:8px;">
        <?php foreach ($recentNotifs as $n): ?>
        <div style="padding:10px 14px;background:var(--bg);border-radius:8px;border-left:3px solid <?= $n['is_read'] ? 'var(--border)' : 'var(--gold)' ?>;">
            <div style="display:flex;justify-content:space-between;align-items:center;">
                <strong style="font-size:.85rem;"><?= htmlspecialchars($n['title']) ?></strong>
                <span style="font-size:.75rem;color:var(--text-light);"><?= htmlspecialchars($n['full_name']) ?> • <?= timeAgo($n['created_at']) ?></span>
            </div>
            <p style="font-size:.8rem;color:var(--text-light);margin-top:4px;"><?= htmlspecialchars($n['message']) ?></p>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <p style="color:var(--text-light);">No notifications sent yet.</p>
    <?php endif; ?>
</div>
<?php require_once 'includes/footer.php'; ?>
