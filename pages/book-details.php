<?php
$pageTitle = 'Book Details';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['full_name'] ?? '';
$userRole = $_SESSION['role'] ?? '';
$userId = $_SESSION['user_id'] ?? 0;

$slug = $_GET['slug'] ?? '';
$bookId = intval($_GET['id'] ?? 0);
$publisherSlug = $_GET['publisher'] ?? '';
$book = null;

$db = getDB();

if ($bookId) {
    $stmt = $db->prepare("SELECT b.*, COALESCE(AVG(r.rating), 0) as avg_rating, COUNT(r.id) as review_count, p.name as publisher_name, p.slug as publisher_slug FROM books b LEFT JOIN reviews r ON b.id = r.book_id LEFT JOIN publishers p ON b.publisher_id = p.id WHERE b.id = ? GROUP BY b.id");
    $stmt->execute([$bookId]);
    $book = $stmt->fetch();
} elseif ($slug && $publisherSlug) {
    $stmt = $db->prepare("SELECT b.*, COALESCE(AVG(r.rating), 0) as avg_rating, COUNT(r.id) as review_count, p.name as publisher_name, p.slug as publisher_slug FROM books b LEFT JOIN reviews r ON b.id = r.book_id LEFT JOIN publishers p ON b.publisher_id = p.id WHERE b.slug = ? AND p.slug = ? GROUP BY b.id");
    $stmt->execute([$slug, $publisherSlug]);
    $book = $stmt->fetch();
} elseif ($slug) {
    $stmt = $db->prepare("SELECT b.*, COALESCE(AVG(r.rating), 0) as avg_rating, COUNT(r.id) as review_count, p.name as publisher_name, p.slug as publisher_slug FROM books b LEFT JOIN reviews r ON b.id = r.book_id LEFT JOIN publishers p ON b.publisher_id = p.id WHERE b.slug = ? GROUP BY b.id");
    $stmt->execute([$slug]);
    $book = $stmt->fetch();
}

if (!$book) { header("HTTP/1.0 404 Not Found"); echo "<h1>Book not found</h1>"; exit; }

$reviews = [];
try {
    $stmt = $db->prepare("SELECT r.*, u.full_name FROM reviews r JOIN users u ON r.user_id = u.id WHERE r.book_id = ? ORDER BY r.created_at DESC LIMIT 10");
    $stmt->execute([$book['id']]);
    $reviews = $stmt->fetchAll();
} catch (Exception $e) {}

$inWishlist = false;
if ($isLoggedIn) {
    try {
        $stmt = $db->prepare("SELECT id FROM wishlist WHERE user_id = ? AND book_id = ?");
        $stmt->execute([$userId, $book['id']]);
        $inWishlist = (bool)$stmt->fetch();
    } catch (Exception $e) {}
}

$relatedBooks = [];
try {
    $stmt = $db->prepare("SELECT b.*, COALESCE(AVG(r.rating), 0) as avg_rating FROM books b LEFT JOIN reviews r ON b.id = r.book_id WHERE b.id != ? AND b.is_active = 1 AND (b.category = ? OR b.genre = ? OR b.id IN (SELECT bc.book_id FROM book_categories bc WHERE bc.category_id IN (SELECT bc2.category_id FROM book_categories bc2 WHERE bc2.book_id = ?))) GROUP BY b.id ORDER BY RAND() LIMIT 6");
    $stmt->execute([$book['id'], $book['category'] ?? '', $book['genre'] ?? '', $book['id']]);
    $relatedBooks = $stmt->fetchAll();
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($book['title']) ?> by <?= htmlspecialchars($book['author']) ?> - Available at EGPBooks">
    <title><?= htmlspecialchars($book['title']) ?> | EGPBooks</title>
    <link rel="stylesheet" href="/egpbooks/assets/css/style.css?v=2">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root { --detail-radius: 20px; }
        * { box-sizing: border-box; }

        .detail-breadcrumb {
            display: flex; align-items: center; gap: 8px;
            font-size: 0.85rem; font-weight: 600; color: var(--text-light);
            margin-bottom: 30px; flex-wrap: wrap;
        }
        .detail-breadcrumb a { color: var(--green-dark); text-decoration: none; }
        .detail-breadcrumb a:hover { color: var(--gold); }
        .detail-breadcrumb span { opacity: 0.4; }

        .detail-hero {
            display: grid; grid-template-columns: 380px 1fr; gap: 40px;
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
            border-radius: 24px; padding: 50px; margin-bottom: 50px;
            position: relative; overflow: hidden; color: #fff;
        }
        .detail-hero::before {
            content: ''; position: absolute;
            width: 500px; height: 500px; border-radius: 50%;
            background: rgba(255,215,0,0.06); filter: blur(100px);
            top: -200px; right: -150px;
        }

        .detail-cover {
            position: relative; z-index: 2;
            width: 100%; aspect-ratio: 3/4; max-height: 450px;
            border-radius: 16px; overflow: hidden;
            background: linear-gradient(135deg, #e8d5b7, #d4af37);
            display: flex; align-items: center; justify-content: center;
            font-size: 5rem; box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            border: 1px solid rgba(255,255,255,0.08);
        }
        .detail-cover img { width: 100%; height: 100%; object-fit: cover; }
        .detail-cover .wishlist-btn {
            position: absolute; top: 14px; left: 14px; z-index: 3;
            width: 40px; height: 40px; border-radius: 50%;
            background: rgba(255,255,255,0.85); backdrop-filter: blur(8px);
            border: none; cursor: pointer; font-size: 1.2rem;
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            transition: all 0.25s;
        }
        .detail-cover .wishlist-btn:hover { transform: scale(1.1); background: var(--gold); }
        .detail-cover .wishlist-btn.active { background: #e74c3c; color: #fff; }

        .detail-info { position: relative; z-index: 2; display: flex; flex-direction: column; gap: 14px; }
        .detail-info .detail-category {
            font-size: 0.8rem; font-weight: 700; text-transform: uppercase;
            letter-spacing: 1.5px; color: var(--gold); margin: 0;
        }
        .detail-info h1 {
            font-size: 2.2rem; font-weight: 900; margin: 0; line-height: 1.2;
            letter-spacing: -0.5px;
        }
        .detail-info .detail-author {
            font-size: 1.05rem; opacity: 0.75; margin: 0;
        }
        .detail-info .detail-author a { color: var(--gold); text-decoration: none; }
        .detail-info .detail-author a:hover { text-decoration: underline; }

        .detail-rating-row {
            display: flex; align-items: center; gap: 12px;
            font-size: 1rem;
        }
        .detail-rating-row .stars { color: var(--gold); font-size: 1.2rem; letter-spacing: 2px; }
        .detail-rating-row .rating-num { font-weight: 800; }
        .detail-rating-row .rating-count { opacity: 0.6; }

        .detail-price-row {
            display: flex; align-items: center; gap: 14px; margin: 6px 0;
        }
        .detail-current-price {
            font-size: 2rem; font-weight: 900; color: var(--gold);
        }
        .detail-original-price {
            font-size: 1.1rem; color: rgba(255,255,255,0.4);
            text-decoration: line-through;
        }
        .detail-discount-badge {
            padding: 5px 14px; border-radius: 20px;
            background: #e74c3c; color: #fff; font-weight: 800; font-size: 0.8rem;
        }
        .detail-save-tag {
            font-size: 0.85rem; color: #2ecc71; font-weight: 700;
        }

        .detail-description {
            line-height: 1.7; opacity: 0.8; font-size: 0.95rem;
            margin: 6px 0; max-height: 120px; overflow: hidden;
            transition: max-height 0.4s ease;
        }
        .detail-description.expanded { max-height: 1000px; }
        .detail-description-toggle {
            background: none; border: none; color: var(--gold);
            cursor: pointer; font-weight: 700; font-size: 0.85rem;
            padding: 0; text-align: left;
        }

        .detail-meta {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 12px; margin: 8px 0;
        }
        .detail-meta-item {
            background: rgba(255,255,255,0.06); border-radius: 10px;
            padding: 12px 14px; border: 1px solid rgba(255,255,255,0.06);
        }
        .detail-meta-item .meta-label { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.8px; opacity: 0.5; font-weight: 700; }
        .detail-meta-item .meta-value { font-size: 0.9rem; font-weight: 700; margin-top: 3px; }

        .detail-actions {
            display: flex; gap: 12px; flex-wrap: wrap; margin-top: 8px;
        }
        .detail-actions .btn {
            padding: 14px 28px; border-radius: 12px; font-weight: 800;
            font-size: 0.95rem; border: none; cursor: pointer;
            transition: all 0.25s; display: inline-flex; align-items: center; gap: 8px;
        }
        .detail-actions .btn-cart {
            background: var(--gold); color: var(--dark); flex: 1; min-width: 160px;
            justify-content: center;
        }
        .detail-actions .btn-cart:hover { background: #ffd700; transform: translateY(-2px); }
        .detail-actions .btn-cart:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
        .detail-actions .btn-wishlist {
            background: rgba(255,255,255,0.1); color: #fff;
            border: 1px solid rgba(255,255,255,0.15); min-width: 48px;
            justify-content: center; font-size: 1.2rem;
        }
        .detail-actions .btn-wishlist:hover { background: rgba(255,255,255,0.2); transform: translateY(-2px); }
        .detail-actions .btn-wishlist.active { background: #e74c3c; border-color: #e74c3c; }

        .detail-stock {
            font-size: 0.85rem; font-weight: 700;
        }
        .detail-stock.in-stock { color: #2ecc71; }
        .detail-stock.out-of-stock { color: #e74c3c; }

        .detail-section-title {
            font-size: 1.4rem; font-weight: 900; margin: 50px 0 24px;
            color: var(--dark); display: flex; align-items: center; gap: 10px;
        }
        .detail-section-title::after {
            content: ''; flex: 1; height: 3px;
            background: linear-gradient(90deg, var(--gold), transparent);
            border-radius: 2px;
        }

        .reviews-list { display: flex; flex-direction: column; gap: 18px; }
        .review-card {
            background: var(--white); border-radius: 16px; padding: 22px 24px;
            border: 1px solid var(--border); box-shadow: 0 2px 12px rgba(0,0,0,0.04);
        }
        .review-header {
            display: flex; align-items: center; gap: 12px; margin-bottom: 10px;
        }
        .review-avatar {
            width: 40px; height: 40px; border-radius: 50%;
            background: linear-gradient(135deg, var(--gold), var(--orange));
            display: flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 1rem; color: var(--dark); flex-shrink: 0;
        }
        .review-name { font-weight: 700; font-size: 0.9rem; color: var(--dark); }
        .review-stars { color: var(--gold); font-size: 0.9rem; margin-left: auto; letter-spacing: 1px; }
        .review-comment { font-size: 0.9rem; color: var(--text); line-height: 1.6; margin: 0; }
        .review-date { font-size: 0.78rem; color: var(--text-light); margin-top: 8px; }

        .review-form-card {
            background: var(--white); border-radius: 16px; padding: 28px;
            border: 1px solid var(--border); box-shadow: 0 2px 12px rgba(0,0,0,0.04);
            margin-top: 24px;
        }
        .review-form-card h3 {
            font-size: 1.1rem; font-weight: 800; margin: 0 0 16px; color: var(--dark);
        }
        .review-form-card .form-group { margin-bottom: 16px; }
        .review-form-card label { font-size: 0.83rem; font-weight: 700; display: block; margin-bottom: 6px; }
        .review-form-card select, .review-form-card textarea {
            width: 100%; padding: 12px 14px; border: 2px solid var(--border);
            border-radius: 10px; font-size: 0.9rem; font-family: var(--font);
            transition: all 0.2s; background: var(--bg);
        }
        .review-form-card select:focus, .review-form-card textarea:focus {
            outline: none; border-color: var(--gold); box-shadow: 0 0 0 4px rgba(255,215,0,0.1);
        }
        .review-form-card textarea { min-height: 100px; resize: vertical; }

        .related-grid {
            display: grid; grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 20px; margin-bottom: 40px;
        }
        .related-card {
            background: var(--white); border-radius: 14px; overflow: hidden;
            box-shadow: 0 4px 16px rgba(0,0,0,0.06); border: 1px solid var(--border);
            transition: all 0.3s; display: flex; flex-direction: column;
        }
        .related-card:hover { transform: translateY(-4px); box-shadow: 0 8px 30px rgba(0,0,0,0.1); border-color: var(--gold); }
        .related-cover {
            width: 100%; height: 200px; overflow: hidden;
            background: linear-gradient(135deg, #e8d5b7, #d4af37);
            display: flex; align-items: center; justify-content: center; font-size: 3rem;
        }
        .related-cover img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.4s; }
        .related-card:hover .related-cover img { transform: scale(1.06); }
        .related-info { padding: 14px 16px; flex: 1; display: flex; flex-direction: column; gap: 4px; }
        .related-title { font-size: 0.88rem; font-weight: 800; color: var(--dark); display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
        .related-author { font-size: 0.78rem; color: var(--text-light); font-style: italic; }
        .related-price { font-size: 1rem; font-weight: 900; color: var(--green-dark); margin-top: auto; padding-top: 6px; }
        .related-rating { font-size: 0.78rem; color: var(--gold); font-weight: 700; }

        .no-reviews {
            text-align: center; padding: 40px; color: var(--text-light);
            background: var(--white); border-radius: 16px; border: 1px solid var(--border);
        }
        .no-reviews .no-icon { font-size: 3rem; margin-bottom: 10px; display: block; }

        .toast-container {
            position: fixed; bottom: 30px; right: 30px; z-index: 9999;
            display: flex; flex-direction: column; gap: 10px;
        }
        .toast {
            padding: 14px 22px; border-radius: 12px; font-weight: 700; font-size: 0.88rem;
            color: #fff; box-shadow: 0 8px 30px rgba(0,0,0,0.15);
            animation: slideIn 0.3s ease; max-width: 400px;
        }
        .toast.success { background: #228B22; }
        .toast.error { background: #e74c3c; }
        .toast.warning { background: #f39c12; }
        .toast.info { background: #3498db; }
        @keyframes slideIn { from { transform: translateX(100px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

        .footer {
            background: var(--dark); color: rgba(255,255,255,0.8);
            padding: 60px 0 0; margin-top: 60px;
        }
        .footer-grid {
            display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 40px;
            padding-bottom: 40px; border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .footer-brand h3 { font-size: 1.5rem; font-weight: 900; color: #fff; margin: 0 0 14px; }
        .footer-brand p { font-size: 0.88rem; line-height: 1.6; opacity: 0.7; margin: 0 0 20px; }
        .footer-social { display: flex; gap: 10px; }
        .footer-social a {
            width: 40px; height: 40px; border-radius: 50%;
            background: rgba(255,255,255,0.06);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem; transition: all 0.25s; text-decoration: none;
        }
        .footer-social a:hover { background: var(--gold); transform: translateY(-3px); }
        .footer h4 {
            font-size: 0.85rem; font-weight: 800; text-transform: uppercase;
            letter-spacing: 1px; color: var(--gold); margin: 0 0 18px;
        }
        .footer-links { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 10px; }
        .footer-links a {
            font-size: 0.88rem; color: rgba(255,255,255,0.6);
            transition: all 0.2s; text-decoration: none;
        }
        .footer-links a:hover { color: var(--gold); padding-left: 4px; }
        .footer-bottom {
            display: flex; justify-content: space-between; align-items: center;
            padding: 24px 0; font-size: 0.82rem; opacity: 0.5;
        }
        .payment-icons { display: flex; gap: 12px; font-size: 1.2rem; }

        @media (max-width: 1024px) {
            .detail-hero { grid-template-columns: 300px 1fr; gap: 30px; padding: 35px; }
            .detail-info h1 { font-size: 1.8rem; }
        }
        @media (max-width: 768px) {
            .detail-hero { grid-template-columns: 1fr; gap: 24px; padding: 28px; text-align: center; }
            .detail-cover { max-width: 280px; margin: 0 auto; }
            .detail-meta { grid-template-columns: repeat(2, 1fr); }
            .detail-actions { flex-direction: column; }
            .detail-actions .btn-cart { min-width: auto; }
            .detail-info h1 { font-size: 1.5rem; }
            .related-grid { grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); }
            .toast-container { left: 20px; right: 20px; bottom: 20px; }
            .footer-grid { grid-template-columns: 1fr 1fr; gap: 30px; }
            .footer-brand { grid-column: 1 / -1; }
            .footer-bottom { flex-direction: column; gap: 10px; text-align: center; }
        }
        @media (max-width: 480px) {
            .detail-hero { padding: 20px; border-radius: 16px; }
            .detail-meta { grid-template-columns: 1fr; }
            .related-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .detail-current-price { font-size: 1.6rem; }
            .footer-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<main style="padding-top: 90px; padding-bottom: 50px;">
    <div class="container" style="width:70%;max-width:1200px;margin:0 auto;padding:0 20px;">

        <div class="detail-breadcrumb">
            <a href="/egpbooks/index.php">Home</a> <span>›</span>
            <a href="/egpbooks/pages/books.php">Books</a> <span>›</span>
            <span style="color:var(--dark);font-weight:700;"><?= htmlspecialchars(mb_substr($book['title'], 0, 50)) ?></span>
        </div>

        <div class="detail-hero">
            <div class="detail-cover">
                <button class="wishlist-btn <?= $inWishlist ? 'active' : '' ?>" data-book-id="<?= $book['id'] ?>" onclick="toggleWishlist(<?= $book['id'] ?>, this)"><?= $inWishlist ? '❤️' : '🤍' ?></button>
                <?php if ($book['cover_image']): ?>
                <img src="/egpbooks/<?= htmlspecialchars($book['cover_image']) ?>" alt="">
                <?php else: ?>📖<?php endif; ?>
            </div>
            <div class="detail-info">
                <div class="detail-category"><?= htmlspecialchars($book['category'] ?? 'General') ?></div>
                <h1><?= htmlspecialchars($book['title']) ?></h1>
                <div class="detail-author">by <?= htmlspecialchars($book['author']) ?></div>

                <div class="detail-rating-row">
                    <span class="stars"><?= str_repeat('★', min(5, max(0, round($book['avg_rating'])))) . str_repeat('☆', 5 - min(5, max(0, round($book['avg_rating'])))) ?></span>
                    <span class="rating-num"><?= number_format($book['avg_rating'], 1) ?></span>
                    <span class="rating-count">(<?= $book['review_count'] ?> reviews)</span>
                </div>

                <div class="detail-price-row">
                    <?php if ($book['discount_price'] > 0 && $book['discount_price'] < $book['price']): ?>
                    <span class="detail-current-price">₦<?= number_format($book['discount_price']) ?></span>
                    <span class="detail-original-price">₦<?= number_format($book['price']) ?></span>
                    <span class="detail-discount-badge">-<?= round((($book['price'] - $book['discount_price']) / $book['price']) * 100) ?>%</span>
                    <span class="detail-save-tag">Save ₦<?= number_format($book['price'] - $book['discount_price']) ?></span>
                    <?php else: ?>
                    <span class="detail-current-price">₦<?= number_format($book['price']) ?></span>
        <?php endif; ?>

        <?php if ($book['publisher_slug']): ?>
        <div style="text-align:center;margin:30px 0;">
            <a href="/egpbooks/pages/books.php?publisher=<?= htmlspecialchars($book['publisher_slug']) ?>" class="btn btn-outline" style="padding:14px 36px;font-weight:700;border-color:var(--gold);color:var(--gold);">📚 See More from <?= htmlspecialchars($book['publisher_name'] ?? 'this Publisher') ?> →</a>
        </div>
        <?php endif; ?>
                </div>

                <?php if ($book['description']): ?>
                <div class="detail-description" id="bookDesc"><?= nl2br(htmlspecialchars($book['description'])) ?></div>
                <button class="detail-description-toggle" onclick="toggleDesc()">Read More ↓</button>
                <?php endif; ?>

                <div class="detail-meta">
                    <div class="detail-meta-item">
                        <div class="meta-label">Publisher</div>
                        <div class="meta-value"><?= htmlspecialchars($book['publisher_name'] ?? 'N/A') ?></div>
                    </div>
                    <div class="detail-meta-item">
                        <div class="meta-label">ISBN</div>
                        <div class="meta-value"><?= htmlspecialchars($book['isbn'] ?? 'N/A') ?></div>
                    </div>
                    <div class="detail-meta-item">
                        <div class="meta-label">Pages</div>
                        <div class="meta-value"><?= $book['pages'] ?? 'N/A' ?></div>
                    </div>
                    <div class="detail-meta-item">
                        <div class="meta-label">Language</div>
                        <div class="meta-value"><?= htmlspecialchars($book['language'] ?? 'English') ?></div>
                    </div>
                    <div class="detail-meta-item">
                        <div class="meta-label">Year</div>
                        <div class="meta-value"><?= $book['publication_year'] ?? 'N/A' ?></div>
                    </div>
                    <div class="detail-meta-item">
                        <div class="meta-label">Format</div>
                        <div class="meta-value"><?= htmlspecialchars($book['file_format'] ?? 'Paperback') ?></div>
                    </div>
                </div>

                <div class="detail-stock <?= ($book['stock'] ?? 0) > 0 ? 'in-stock' : 'out-of-stock' ?>">
                    <?= ($book['stock'] ?? 0) > 0 ? '✓ In Stock' : '✗ Out of Stock' ?>
                </div>

                <div class="detail-actions">
                    <button class="btn btn-cart" onclick="addToCartWithValidation(<?= $book['id'] ?>, '<?= htmlspecialchars($book['title'], ENT_QUOTES) ?>', <?= $userId ?>, <?= (int)($book['publisher_id'] ?? 0) ?>, <?= $userRole === 'publisher' ? 1 : 0 ?>, this)" <?= ($book['stock'] ?? 0) < 1 ? 'disabled' : '' ?>><?= ($book['stock'] ?? 0) > 0 ? '🛒 Add to Cart' : '❌ Unavailable' ?></button>
                    <button class="btn btn-cart" style="background:#2ecc71;color:#fff;" onclick="buyNow(<?= $book['id'] ?>, '<?= htmlspecialchars($book['title'], ENT_QUOTES) ?>', <?= $userId ?>, <?= (int)($book['publisher_id'] ?? 0) ?>, <?= $userRole === 'publisher' ? 1 : 0 ?>)" <?= ($book['stock'] ?? 0) < 1 ? 'disabled' : '' ?>>⚡ Buy Now</button>
                    <button class="btn btn-wishlist <?= $inWishlist ? 'active' : '' ?>" onclick="toggleWishlist(<?= $book['id'] ?>, this)"><?= $inWishlist ? '❤️' : '🤍' ?></button>
                </div>
            </div>
        </div>

        <h2 class="detail-section-title">📝 Customer Reviews</h2>
        <div id="reviewsContainer">
            <?php if ($reviews): ?>
            <div class="reviews-list">
                <?php foreach ($reviews as $review): ?>
                <div class="review-card">
                    <div class="review-header">
                        <div class="review-avatar"><?= strtoupper(substr($review['full_name'], 0, 1)) ?></div>
                        <span class="review-name"><?= htmlspecialchars($review['full_name']) ?></span>
                        <span class="review-stars"><?= str_repeat('★', $review['rating']) . str_repeat('☆', 5 - $review['rating']) ?></span>
                    </div>
                    <p class="review-comment"><?= nl2br(htmlspecialchars($review['comment'] ?? '')) ?></p>
                    <div class="review-date"><?= timeAgo($review['created_at']) ?></div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="no-reviews">
                <span class="no-icon">📖</span>
                <p>No reviews yet. Be the first to share your thoughts!</p>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($isLoggedIn): ?>
        <div class="review-form-card">
            <h3>✍️ Write a Review</h3>
            <form onsubmit="return submitReview(event, this)">
                <input type="hidden" name="book_id" value="<?= $book['id'] ?>">
                <div class="form-group">
                    <label>Rating</label>
                    <select name="rating" required>
                        <option value="5">★★★★★ (Excellent)</option>
                        <option value="4">★★★★☆ (Great)</option>
                        <option value="3">★★★☆☆ (Good)</option>
                        <option value="2">★★☆☆☆ (Fair)</option>
                        <option value="1">★☆☆☆☆ (Poor)</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Your Review</label>
                    <textarea name="comment" placeholder="Share your thoughts about this book..." required></textarea>
                </div>
                <button type="submit" class="btn btn-primary">Submit Review</button>
            </form>
        </div>
        <?php else: ?>
        <div class="no-reviews" style="margin-top:20px;">
            <p><a href="/egpbooks/pages/login.php" style="color:var(--green-dark);font-weight:700;">Login</a> to write a review.</p>
        </div>
        <?php endif; ?>

        <?php if ($relatedBooks): ?>
        <h2 class="detail-section-title">📚 You Might Also Like</h2>
        <div class="related-grid">
            <?php foreach ($relatedBooks as $rb): ?>
            <a href="/egpbooks/pages/book-details.php?id=<?= $rb['id'] ?>" class="related-card" style="text-decoration:none;color:inherit;">
                <div class="related-cover">
                    <?php if ($rb['cover_image']): ?>
                    <img src="/egpbooks/<?= htmlspecialchars($rb['cover_image']) ?>" alt="">
                    <?php else: ?>📖<?php endif; ?>
                </div>
                <div class="related-info">
                    <div class="related-title"><?= htmlspecialchars(mb_substr($rb['title'], 0, 35)) ?></div>
                    <div class="related-author">by <?= htmlspecialchars(mb_substr($rb['author'], 0, 20)) ?></div>
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:auto;padding-top:6px;">
                        <span class="related-price">₦<?= number_format($rb['discount_price'] > 0 ? $rb['discount_price'] : $rb['price']) ?></span>
                        <span class="related-rating">⭐ <?= number_format($rb['avg_rating'] ?? 0, 1) ?></span>
                    </div>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div>
</main>

<div class="toast-container" id="toastContainer"></div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
function showToast(msg, type) {
    var c = document.getElementById('toastContainer');
    var t = document.createElement('div');
    t.className = 'toast ' + (type || 'info');
    t.textContent = msg;
    c.appendChild(t);
    setTimeout(function(){ t.style.opacity='0'; t.style.transition='opacity 0.3s'; setTimeout(function(){ t.remove(); }, 300); }, 3000);
}

function addToCartWithValidation(bookId, bookTitle, userId, publisherId, isPublisher, btn) {
    if (!userId) { showToast('Please login to add books to cart','warning'); window.location.href='/egpbooks/pages/login.php'; return; }
    if (isPublisher && userId === publisherId) { showToast('❌ Publishers cannot add their own books to cart','error'); return; }
    btn.disabled = true;
    var orig = btn.innerHTML;
    btn.innerHTML = '⏳';
    fetch('/egpbooks/ajax/add-to-cart.php',{method:'POST',body:new URLSearchParams({book_id:bookId})})
    .then(r=>r.json()).then(d=>{ if(d.success){ btn.innerHTML='✓ Added to Cart'; showToast('✅ "'+bookTitle+'" added to cart!','success'); updateCartCount(); } else { btn.disabled=false; btn.innerHTML=orig; showToast(d.message||'Failed','error'); } })
    .catch(e=>{ btn.disabled=false; btn.innerHTML=orig; showToast('Network error','error'); });
}

function toggleWishlist(bookId, btn) {
    if (!<?= (int)$userId ?>) { showToast('Please login to use wishlist','warning'); return; }
    fetch('/egpbooks/ajax/wishlist.php',{method:'POST',body:new URLSearchParams({book_id:bookId})})
    .then(r=>r.json()).then(d=>{ if(d.success===false){ showToast(d.message||'Error','error'); return; }
        if(d.added){ btn.classList.add('active'); btn.innerHTML='❤️'; showToast('Added to wishlist! ❤️','success'); }
        else{ btn.classList.remove('active'); btn.innerHTML='🤍'; showToast('Removed from wishlist','info'); }
    }).catch(e=>showToast('Network error','error'));
}

function updateCartCount() {
    fetch('/egpbooks/ajax/cart-count.php').then(r=>r.json()).then(d=>{
        document.querySelectorAll('.cart-count').forEach(function(el){ el.textContent=d.count; el.style.display=d.count>0?'inline':'none'; });
    }).catch(function(){});
}

function buyNow(bookId, bookTitle, userId, publisherId, isPublisher) {
    if (!userId) { showToast('Please login first','warning'); window.location.href='/egpbooks/pages/login.php'; return; }
    if (isPublisher && userId === publisherId) { showToast('❌ Cannot buy your own book','error'); return; }
    fetch('/egpbooks/ajax/add-to-cart.php',{method:'POST',body:new URLSearchParams({book_id:bookId})})
    .then(r=>r.json()).then(d=>{ if(d.success) window.location.href='/egpbooks/pages/cart.php'; else showToast(d.message||'Failed','error'); })
    .catch(e=>showToast('Network error','error'));
}

function toggleDesc() {
    var el = document.getElementById('bookDesc');
    var btn = el.nextElementSibling;
    el.classList.toggle('expanded');
    btn.textContent = el.classList.contains('expanded') ? 'Show Less ↑' : 'Read More ↓';
}

function submitReview(e, form) {
    e.preventDefault();
    var btn = form.querySelector('button[type="submit"]');
    btn.disabled = true; btn.textContent = '⏳';
    fetch('/egpbooks/ajax/submit-review.php',{method:'POST',body:new URLSearchParams(new FormData(form))})
    .then(r=>r.json()).then(d=>{
        if(d.success){ showToast('✅ Review submitted!','success'); form.reset(); location.reload(); }
        else showToast(d.message||'Failed','error');
        btn.disabled=false; btn.textContent='Submit Review';
    }).catch(e=>{ btn.disabled=false; btn.textContent='Submit Review'; showToast('Network error','error'); });
    return false;
}

document.addEventListener('DOMContentLoaded', function(){
    if (document.querySelector('.cart-count')) updateCartCount();
});
</script>

</body>
</html>
