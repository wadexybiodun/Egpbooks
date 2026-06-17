<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
if (!isset($_SESSION['user_id'])) jsonResponse(['html' => '']);
$notifications = getUserNotifications($_SESSION['user_id']);
ob_start();
if ($notifications):
    foreach ($notifications as $notif): ?>
        <div style="padding:12px 16px;border-bottom:1px solid #f0f0f0;<?= !$notif['is_read'] ? 'border-left:3px solid var(--gold);background:rgba(255,215,0,0.03);' : '' ?>" onclick="markNotificationRead(<?= $notif['id'] ?>)">
            <strong style="font-size:0.85rem;"><?= htmlspecialchars($notif['title']) ?></strong>
            <?php if ($notif['message']): ?><p style="font-size:0.8rem;color:var(--text-light);"><?= htmlspecialchars($notif['message']) ?></p><?php endif; ?>
            <small style="color:var(--text-light);font-size:0.75rem;"><?= timeAgo($notif['created_at']) ?></small>
        </div>
    <?php endforeach;
else: ?><div style="padding:20px;text-align:center;color:var(--text-light);">No notifications</div><?php endif;
jsonResponse(['html' => ob_get_clean()]);
