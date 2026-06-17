<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
$bookId = (int)($_GET['book_id'] ?? 0);
$reviews = getBookReviews($bookId);
ob_start();
if ($reviews): ?>
    <div class="reviews-list">
        <?php foreach ($reviews as $review): ?>
            <div class="review-item">
                <div class="review-header">
                    <div style="width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--gold),var(--orange));display:flex;align-items:center;justify-content:center;font-weight:700;color:var(--dark);"><?= strtoupper(substr($review['full_name'], 0, 1)) ?></div>
                    <h5><?= htmlspecialchars($review['full_name']) ?></h5>
                    <span class="stars"><?= str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']) ?></span>
                </div>
                <p><?= nl2br(htmlspecialchars($review['comment'] ?? '')) ?></p>
                <div class="review-date"><?= timeAgo($review['created_at']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?><p style="color:var(--text-light);">No reviews yet.</p><?php endif;
jsonResponse(['html' => ob_get_clean()]);
