<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
session_start();
$db = getDB();
$category = $_GET['category'] ?? [];
$minPrice = (float)($_GET['min_price'] ?? 0);
$maxPrice = (float)($_GET['max_price'] ?? 1000);
$sort = $_GET['sort'] ?? 'newest';
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 20;
$offset = ($page - 1) * $limit;
$where = "WHERE b.is_active = 1";
$params = [];
if (!empty($category)) {
    $placeholders = implode(',', array_fill(0, count($category), '?'));
    $where .= " AND c.slug IN ($placeholders)";
    $params = array_merge($params, $category);
}
$orderBy = match($sort) { 'price-low' => 'ORDER BY COALESCE(b.discount_price, b.price) ASC', 'price-high' => 'ORDER BY COALESCE(b.discount_price, b.price) DESC', 'rating' => 'ORDER BY b.avg_rating DESC', 'popular' => 'ORDER BY b.review_count DESC', default => 'ORDER BY b.created_at DESC' };
$sql = "SELECT DISTINCT b.* FROM books b LEFT JOIN book_categories bc ON b.id = bc.book_id LEFT JOIN categories c ON bc.category_id = c.id $where $orderBy LIMIT $limit OFFSET $offset";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$books = $stmt->fetchAll();
$countSql = "SELECT COUNT(DISTINCT b.id) FROM books b LEFT JOIN book_categories bc ON b.id = bc.book_id LEFT JOIN categories c ON bc.category_id = c.id $where";
$countStmt = $db->prepare($countSql);
$countStmt->execute($params);
$total = $countStmt->fetchColumn();
ob_start();
if ($books):
    foreach ($books as $book): ?>
        <div class="book-card">
            <div class="book-image"><div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#f0f0f0,#e0e0e0);font-size:3rem;">📖</div><?php if ($book['discount_price']): ?><span class="book-badge discount">-<?= round((1 - $book['discount_price']/$book['price'])*100) ?>%</span><?php endif; ?><button class="book-wishlist" onclick="toggleWishlist(<?= $book['id'] ?>, this)">♡</button></div>
            <div class="book-info">
                <h3 class="book-title"><?= htmlspecialchars($book['title']) ?></h3>
                <p class="book-author">by <?= htmlspecialchars($book['author']) ?></p>
                <div class="book-rating"><span class="stars"><?= str_repeat('★', min(5, max(0, round($book['avg_rating'])))) . str_repeat('☆', 5 - min(5, max(0, round($book['avg_rating'])))) ?></span><span>(<?= $book['review_count'] ?>)</span></div>
                <div class="book-price"><span class="current">EGP <?= number_format($book['discount_price'] ?? $book['price'], 2) ?></span><?php if ($book['discount_price']): ?><span class="original">EGP <?= number_format($book['price'], 2) ?></span><?php endif; ?></div>
                <div class="book-actions"><a href="/egpbooks/pages/book-details.php?slug=<?= $book['slug'] ?>" class="btn btn-outline btn-sm">Details</a><button onclick="addToCart(<?= $book['id'] ?>)" class="btn btn-primary btn-sm">Add to Cart</button></div>
            </div>
        </div>
    <?php endforeach;
else: ?><div class="empty-state" style="grid-column:1/-1;"><span class="empty-icon">📚</span><h3>No books found</h3><p>Try adjusting your filters.</p></div><?php endif;
$html = ob_get_clean();
jsonResponse(['html' => $html, 'total' => $total]);
