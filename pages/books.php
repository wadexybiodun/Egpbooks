<?php
$pageTitle = 'Browse Books';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['full_name'] ?? '';
$userRole = $_SESSION['role'] ?? '';
$userId = $_SESSION['user_id'] ?? 0;
$userPublisherId = $_SESSION['publisher_id'] ?? 0;

$category = sanitize($_GET['category'] ?? '');
$search = sanitize($_GET['search'] ?? '');
$rating = intval($_GET['rating'] ?? 0);
$page = max(1, intval($_GET['page'] ?? 1));
$perPage = 12;

$db = getDB();
$books = [];
$bestsellers = [];
$popular = [];
$featured = [];
$categories = [];
$totalBooks = 0;

try {
    // Get categories
    $stmt = $db->query("SELECT id, name FROM categories WHERE is_active = 1 ORDER BY name LIMIT 12");
    $categories = $stmt->fetchAll();
} catch (Exception $e) {}

try {
    // Get featured/trending books
    $stmt = $db->prepare("SELECT b.*, COALESCE(AVG(r.rating), 0) as avg_rating, COUNT(r.id) as review_count, p.name as publisher_name, p.id as publisher_id
                         FROM books b
                         LEFT JOIN reviews r ON b.id = r.book_id
                         LEFT JOIN publishers p ON b.publisher_id = p.id
                         WHERE b.is_active = 1 AND (b.features LIKE ? OR b.discount_price > 0)
                         GROUP BY b.id
                         ORDER BY b.created_at DESC
                         LIMIT 6");
    $stmt->execute(['%new_release%']);
    $featured = $stmt->fetchAll();
} catch (Exception $e) {}

try {
    // Get bestsellers
    $stmt = $db->prepare("SELECT b.*, COALESCE(AVG(r.rating), 0) as avg_rating, COUNT(r.id) as review_count, p.name as publisher_name, p.id as publisher_id
                         FROM books b
                         LEFT JOIN reviews r ON b.id = r.book_id
                         LEFT JOIN publishers p ON b.publisher_id = p.id
                         WHERE b.is_active = 1 AND b.features LIKE ?
                         GROUP BY b.id
                         ORDER BY b.created_at DESC
                         LIMIT 8");
    $stmt->execute(['%bestseller%']);
    $bestsellers = $stmt->fetchAll();
} catch (Exception $e) {}

try {
    // Get popular books (highest rated)
    $stmt = $db->prepare("SELECT b.*, COALESCE(AVG(r.rating), 0) as avg_rating, COUNT(r.id) as review_count, p.name as publisher_name, p.id as publisher_id
                         FROM books b
                         LEFT JOIN reviews r ON b.id = r.book_id
                         LEFT JOIN publishers p ON b.publisher_id = p.id
                         WHERE b.is_active = 1 AND b.features LIKE ?
                         GROUP BY b.id
                         HAVING avg_rating >= 4
                         ORDER BY avg_rating DESC, review_count DESC
                         LIMIT 8");
    $stmt->execute(['%popular%']);
    $popular = $stmt->fetchAll();
} catch (Exception $e) {}

try {
    // Get all books with filters
    $sql = "SELECT b.*, COALESCE(AVG(r.rating), 0) as avg_rating, COUNT(r.id) as review_count, p.name as publisher_name, p.id as publisher_id
            FROM books b
            LEFT JOIN reviews r ON b.id = r.book_id
            LEFT JOIN publishers p ON b.publisher_id = p.id
            WHERE b.is_active = 1";
    $params = [];

    if ($category) {
        $sql .= " AND (b.category = ? OR b.genre = ? OR EXISTS (SELECT 1 FROM book_categories bc WHERE bc.book_id = b.id AND bc.category_id = ?))";
        $params[] = $category;
        $params[] = $category;
        $params[] = intval($category);
    }

    if ($search) {
        $sql .= " AND (b.title LIKE ? OR b.author LIKE ? OR b.description LIKE ?)";
        $s = '%' . $search . '%';
        $params[] = $s;
        $params[] = $s;
        $params[] = $s;
    }

    if ($rating > 0) {
        $sql .= " HAVING avg_rating >= ?";
        $params[] = $rating;
    }

    $sql .= " GROUP BY b.id ORDER BY b.created_at DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $allResults = $stmt->fetchAll();
    $totalBooks = count($allResults);

    // Paginate
    $offset = ($page - 1) * $perPage;
    $books = array_slice($allResults, $offset, $perPage);
} catch (Exception $e) {}

$totalPages = ceil($totalBooks / $perPage);

$wishlistIds = [];
if ($userId) {
    try {
        $stmt = $db->prepare("SELECT book_id FROM wishlist WHERE user_id = ?");
        $stmt->execute([$userId]);
        $wishlistIds = array_column($stmt->fetchAll(), 'book_id');
    } catch (Exception $e) {}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> | EGPBooks</title>
    <link rel="stylesheet" href="/egpbooks/assets/css/style.css?v=2">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        :root {
            --card-radius: 16px;
            --hero-height: 480px;
        }
        * { box-sizing: border-box; }

        /* ===== HERO ===== */
        .book-hero {
            position: relative;
            width: 100%;
            height: var(--hero-height);
            border-radius: 24px;
            overflow: hidden;
            margin-bottom: 50px;
            background: linear-gradient(135deg, #0f0c29, #302b63, #24243e);
        }
        .book-hero::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .book-hero .hero-glow {
            position: absolute;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            filter: blur(120px);
            opacity: 0.3;
        }
        .book-hero .hero-glow:nth-child(1) { top: -150px; right: -100px; background: #667eea; }
        .book-hero .hero-glow:nth-child(2) { bottom: -150px; left: -100px; background: #f093fb; }

        .hero-slider-item {
            position: absolute;
            inset: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 60px;
            opacity: 0;
            transition: opacity 0.8s ease;
            z-index: 2;
        }
        .hero-slider-item.active { opacity: 1; }

        .slider-content {
            text-align: center;
            color: #fff;
            max-width: 700px;
        }
        .slider-content .hero-icon {
            font-size: 4rem;
            margin-bottom: 16px;
            display: block;
        }
        .slider-content h2 {
            font-size: 2.8rem;
            font-weight: 900;
            margin: 0 0 14px;
            line-height: 1.15;
            letter-spacing: -0.5px;
        }
        .slider-content p {
            font-size: 1.15rem;
            opacity: 0.8;
            margin: 0 0 28px;
            line-height: 1.6;
        }
        .slider-content .btn {
            background: rgba(255,255,255,0.15);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255,255,255,0.25);
            color: #fff;
            padding: 14px 36px;
            border-radius: 50px;
            font-weight: 700;
            font-size: 1rem;
            transition: all 0.3s;
            cursor: pointer;
        }
        .slider-content .btn:hover {
            background: rgba(255,255,255,0.25);
            transform: translateY(-2px);
        }

        .slider-dots {
            position: absolute;
            bottom: 28px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 10px;
            z-index: 5;
        }
        .dot {
            width: 10px; height: 10px;
            border-radius: 50%;
            background: rgba(255,255,255,0.35);
            cursor: pointer;
            transition: all 0.3s;
        }
        .dot.active { background: #fff; width: 28px; border-radius: 5px; }

        /* ===== SECTION TITLE ===== */
        .section-title {
            font-size: 1.65rem;
            font-weight: 900;
            margin: 50px 0 28px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .section-title::after {
            content: '';
            flex: 1;
            height: 3px;
            background: linear-gradient(90deg, var(--gold), transparent);
            border-radius: 2px;
        }

        /* ===== FEATURED ROW (horizontal scroll) ===== */
        .featured-scroll {
            display: flex;
            gap: 20px;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 12px;
            margin-bottom: 40px;
            scrollbar-width: thin;
            scrollbar-color: var(--gold) var(--bg);
        }
        .featured-scroll::-webkit-scrollbar { height: 6px; }
        .featured-scroll::-webkit-scrollbar-track { background: var(--bg); border-radius: 3px; }
        .featured-scroll::-webkit-scrollbar-thumb { background: var(--gold); border-radius: 3px; }

        .featured-scroll .book-card {
            min-width: 200px;
            max-width: 200px;
            scroll-snap-align: start;
            flex-shrink: 0;
            background: var(--white);
            border-radius: var(--card-radius);
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            transition: all 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            border: 1px solid var(--border);
            display: flex;
            flex-direction: column;
        }
        .featured-scroll .book-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.12);
            border-color: var(--gold);
        }

        /* ===== BOOK CARD (shared) ===== */
        .book-card {
            background: var(--white);
            border-radius: var(--card-radius);
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            transition: all 0.35s cubic-bezier(0.25, 0.46, 0.45, 0.94);
            border: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            height: 100%;
        }
        .book-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.12);
            border-color: var(--gold);
        }

        .book-cover {
            position: relative;
            width: 100%;
            height: 280px;
            background: linear-gradient(135deg, #e8d5b7, #d4af37);
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
        }
        .book-cover::after {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(180deg, transparent 60%, rgba(0,0,0,0.06));
            pointer-events: none;
        }
        .book-cover img {
            width: 100%; height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }
        .book-card:hover .book-cover img { transform: scale(1.06); }

        .book-badge {
            position: absolute;
            top: 12px; right: 12px;
            z-index: 3;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 800;
            letter-spacing: 0.3px;
            background: var(--gold);
            color: var(--dark);
            box-shadow: 0 4px 12px rgba(255,215,0,0.3);
        }
        .book-badge.discount {
            background: #e74c3c;
            color: #fff;
            box-shadow: 0 4px 12px rgba(231,76,60,0.3);
        }

        .wishlist-btn {
            position: absolute;
            top: 12px; left: 12px;
            z-index: 3;
            width: 38px; height: 38px;
            border-radius: 50%;
            background: rgba(255,255,255,0.9);
            backdrop-filter: blur(8px);
            border: none;
            cursor: pointer;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.12);
            transition: all 0.25s;
        }
        .wishlist-btn:hover { transform: scale(1.12); background: var(--gold); }
        .wishlist-btn.active { background: #e74c3c; color: #fff; }

        .book-info {
            padding: 16px 18px;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .book-title {
            font-size: 0.95rem;
            font-weight: 800;
            color: var(--dark);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.3;
        }
        .book-author {
            font-size: 0.8rem;
            color: var(--text-light);
            font-style: italic;
        }
        .book-price-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: auto;
            padding-top: 8px;
        }
        .book-prices {
            display: flex;
            align-items: baseline;
            gap: 6px;
        }
        .book-current-price {
            font-size: 1.2rem;
            font-weight: 900;
            color: var(--green-dark);
        }
        .book-original-price {
            font-size: 0.8rem;
            color: var(--text-light);
            text-decoration: line-through;
        }
        .book-rating {
            font-size: 0.85rem;
            color: var(--gold);
            font-weight: 700;
        }

        .book-actions {
            display: flex;
            gap: 8px;
            margin-top: 10px;
        }
        .cart-btn {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.85rem;
            cursor: pointer;
            background: var(--gold);
            color: var(--dark);
            transition: all 0.25s;
        }
        .cart-btn:hover:not(:disabled) { background: #ffd700; transform: translateY(-2px); }
        .cart-btn:disabled { background: #ccc; cursor: not-allowed; opacity: 0.6; }
        .cart-btn[data-in-cart="1"]:not(:disabled) { background: #ff4444; color: #fff; }
        .cart-btn[data-in-cart="1"]:not(:disabled):hover { background: #cc0000; }

        /* ===== MAIN GRID ===== */
        .main-layout {
            display: grid;
            grid-template-columns: 280px 1fr;
            gap: 35px;
            margin-bottom: 50px;
        }

        /* ===== SIDEBAR / FILTERS ===== */
        .filter-panel {
            position: sticky;
            top: 100px;
            align-self: start;
        }
        .filter-card {
            background: var(--white);
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            border: 1px solid var(--border);
            margin-bottom: 20px;
        }
        .filter-card:last-child { margin-bottom: 0; }
        .filter-card h4 {
            font-size: 0.85rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--text-light);
            margin: 0 0 16px;
        }
        .filter-card input[type="text"],
        .filter-card select {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid var(--border);
            border-radius: 10px;
            font-size: 0.9rem;
            background: var(--bg);
            transition: all 0.2s;
        }
        .filter-card input[type="text"]:focus,
        .filter-card select:focus {
            outline: none;
            border-color: var(--gold);
            box-shadow: 0 0 0 4px rgba(255,215,0,0.1);
        }
        .filter-card .filter-label {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 10px;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.2s;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .filter-card .filter-label:hover { background: var(--bg); }
        .filter-card .filter-label input[type="checkbox"] {
            accent-color: var(--gold);
            width: 17px; height: 17px;
        }
        .filter-card .btn-filter {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.25s;
            margin-top: 6px;
        }
        .btn-apply { background: var(--gold); color: var(--dark); }
        .btn-apply:hover { background: #ffd700; transform: translateY(-2px); }
        .btn-clear { background: transparent; color: var(--text-light); border: 2px solid var(--border) !important; }
        .btn-clear:hover { border-color: var(--gold); color: var(--dark); }

        /* Bestsellers sidebar */
        .bs-list { display: flex; flex-direction: column; gap: 12px; }
        .bs-item {
            display: flex;
            gap: 12px;
            align-items: center;
            padding: 10px;
            border-radius: 10px;
            transition: all 0.2s;
            cursor: pointer;
            text-decoration: none;
            color: inherit;
            border: 1px solid transparent;
        }
        .bs-item:hover { background: var(--bg); border-color: var(--gold); }
        .bs-thumb {
            width: 42px; height: 58px;
            border-radius: 6px;
            overflow: hidden;
            flex-shrink: 0;
            background: linear-gradient(135deg, var(--gold), var(--orange));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }
        .bs-thumb img { width: 100%; height: 100%; object-fit: cover; }
        .bs-info { flex: 1; min-width: 0; }
        .bs-name { font-size: 0.82rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .bs-price { font-size: 0.75rem; color: var(--green-dark); font-weight: 700; }
        .bs-rating { font-size: 0.7rem; color: var(--gold); }

        /* ===== BOOKS GRID ===== */
        .books-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 28px;
        }
        .books-header h2 {
            font-size: 1.5rem;
            font-weight: 900;
            color: var(--dark);
            margin: 0;
        }
        .books-header .count-badge {
            background: var(--bg);
            color: var(--text-light);
            padding: 6px 18px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.85rem;
        }

        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 24px;
            margin-bottom: 40px;
        }

        /* ===== POPULAR ===== */
        .popular-list { display: flex; flex-direction: column; gap: 20px; margin-bottom: 50px; }
        .popular-card {
            display: flex;
            gap: 24px;
            background: var(--white);
            padding: 24px;
            border-radius: 16px;
            border: 1px solid var(--border);
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
            transition: all 0.3s;
        }
        .popular-card:hover {
            transform: translateX(8px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
            border-color: var(--gold);
        }
        .popular-card .pop-cover {
            width: 130px; height: 170px;
            border-radius: 10px;
            overflow: hidden;
            flex-shrink: 0;
            background: linear-gradient(135deg, var(--gold), var(--orange));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
        }
        .popular-card .pop-cover img { width: 100%; height: 100%; object-fit: cover; }
        .pop-info { flex: 1; }
        .pop-info h3 { font-size: 1.1rem; font-weight: 900; margin: 0 0 4px; color: var(--dark); }
        .pop-info .pop-author { font-size: 0.9rem; color: var(--text-light); margin-bottom: 8px; }
        .pop-info .pop-desc { font-size: 0.85rem; color: var(--text-light); line-height: 1.5; margin-bottom: 12px; }
        .pop-meta { display: flex; gap: 20px; flex-wrap: wrap; align-items: center; }
        .pop-price { font-size: 1.25rem; font-weight: 900; color: var(--green-dark); }
        .pop-rating { font-size: 0.9rem; color: var(--gold); font-weight: 700; }
        .pop-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
            min-width: 150px;
            justify-content: center;
        }

        /* ===== PAGINATION ===== */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            flex-wrap: wrap;
            margin: 40px 0;
        }
        .pagination a {
            padding: 10px 16px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.9rem;
            text-decoration: none;
            transition: all 0.2s;
            border: 2px solid var(--border);
            color: var(--text-light);
        }
        .pagination a:hover { border-color: var(--gold); color: var(--dark); }
        .pagination a.active { background: var(--gold); border-color: var(--gold); color: var(--dark); }

        /* ===== NEWSLETTER ===== */
        .newsletter-modern {
            background: linear-gradient(135deg, #0f0c29, #302b63);
            border-radius: 24px;
            padding: 60px 40px;
            text-align: center;
            color: #fff;
            margin: 60px 0;
            position: relative;
            overflow: hidden;
        }
        .newsletter-modern::before {
            content: '';
            position: absolute;
            width: 400px; height: 400px;
            border-radius: 50%;
            background: rgba(102,126,234,0.2);
            filter: blur(100px);
            top: -150px; right: -100px;
        }
        .newsletter-modern h2 { font-size: 2rem; font-weight: 900; margin: 0 0 10px; position: relative; z-index: 2; }
        .newsletter-modern p { opacity: 0.7; margin: 0 0 30px; font-size: 1.05rem; position: relative; z-index: 2; }
        .newsletter-modern form {
            display: flex;
            gap: 12px;
            max-width: 500px;
            margin: 0 auto;
            position: relative;
            z-index: 2;
        }
        .newsletter-modern input {
            flex: 1;
            padding: 16px 20px;
            border: none;
            border-radius: 12px;
            font-size: 0.95rem;
            background: rgba(255,255,255,0.1);
            color: #fff;
            backdrop-filter: blur(8px);
        }
        .newsletter-modern input::placeholder { color: rgba(255,255,255,0.5); }
        .newsletter-modern button {
            padding: 16px 32px;
            border: none;
            border-radius: 12px;
            background: var(--gold);
            color: var(--dark);
            font-weight: 800;
            font-size: 0.95rem;
            cursor: pointer;
            transition: all 0.25s;
        }
        .newsletter-modern button:hover { background: #ffd700; transform: translateY(-2px); }

        /* ===== FILTER TOGGLE (mobile) ===== */
        .filter-toggle {
            display: none;
            width: 100%;
            padding: 14px;
            border: 2px solid var(--border);
            border-radius: 12px;
            background: var(--white);
            font-weight: 700;
            font-size: 0.95rem;
            cursor: pointer;
            margin-bottom: 20px;
            transition: all 0.2s;
        }
        .filter-toggle:hover { border-color: var(--gold); }

        /* ===== BANNER ===== */
        .promo-banner {
            display: flex;
            align-items: center;
            gap: 30px;
            background: linear-gradient(135deg, #1a1a2e, #302b63);
            border-radius: 20px;
            padding: 40px 50px;
            margin: 40px 0 50px;
            color: #fff;
            position: relative;
            overflow: hidden;
        }
        .promo-banner::before {
            content: '';
            position: absolute;
            width: 300px; height: 300px;
            border-radius: 50%;
            background: rgba(255,215,0,0.08);
            filter: blur(80px);
            top: -100px; right: -80px;
        }
        .promo-banner .banner-icon {
            font-size: 4rem;
            flex-shrink: 0;
            width: 100px; height: 100px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .promo-banner .banner-text { flex: 1; }
        .promo-banner .banner-text h3 {
            font-size: 1.6rem;
            font-weight: 900;
            margin: 0 0 6px;
        }
        .promo-banner .banner-text p {
            opacity: 0.75;
            margin: 0;
            font-size: 1rem;
        }
        .promo-banner .banner-cta {
            flex-shrink: 0;
            padding: 14px 36px;
            border-radius: 50px;
            background: var(--gold);
            color: var(--dark);
            font-weight: 800;
            font-size: 0.95rem;
            border: none;
            cursor: pointer;
            transition: all 0.25s;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .promo-banner .banner-cta:hover {
            background: #ffd700;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(255,215,0,0.3);
        }

        /* ===== FOOTER ===== */
        .footer {
            background: var(--dark);
            color: rgba(255,255,255,0.8);
            padding: 60px 0 0;
            margin-top: 60px;
        }
        .footer .container { margin: 0 auto; }
        .footer-grid {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 40px;
            padding-bottom: 40px;
            border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .footer-brand h3 { font-size: 1.5rem; font-weight: 900; color: #fff; margin: 0 0 14px; }
        .footer-brand p { font-size: 0.88rem; line-height: 1.6; opacity: 0.7; margin: 0 0 20px; }
        .footer-social { display: flex; gap: 10px; }
        .footer-social a {
            width: 40px; height: 40px;
            border-radius: 50%;
            background: rgba(255,255,255,0.06);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            transition: all 0.25s;
            text-decoration: none;
        }
        .footer-social a:hover { background: var(--gold); transform: translateY(-3px); }
        .footer h4 {
            font-size: 0.85rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: var(--gold);
            margin: 0 0 18px;
        }
        .footer-links { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 10px; }
        .footer-links a {
            font-size: 0.88rem;
            color: rgba(255,255,255,0.6);
            transition: all 0.2s;
            text-decoration: none;
        }
        .footer-links a:hover { color: var(--gold); padding-left: 4px; }
        .footer-bottom {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 24px 0;
            font-size: 0.82rem;
            opacity: 0.5;
        }
        .payment-icons { display: flex; gap: 12px; font-size: 1.2rem; }

        @media (max-width: 768px) {
            .footer-grid { grid-template-columns: 1fr 1fr; gap: 30px; }
            .footer-brand { grid-column: 1 / -1; }
            .promo-banner { flex-direction: column; text-align: center; padding: 30px 24px; }
            .promo-banner .banner-text h3 { font-size: 1.3rem; }
            .footer-bottom { flex-direction: column; gap: 10px; text-align: center; }
        }
        @media (max-width: 480px) {
            .footer-grid { grid-template-columns: 1fr; }
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1024px) {
            :root { --hero-height: 400px; }
            .slider-content h2 { font-size: 2.2rem; }
            .main-layout { grid-template-columns: 240px 1fr; gap: 25px; }
            .books-grid { grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); }
        }
        @media (max-width: 768px) {
            :root { --hero-height: 340px; }
            .slider-content h2 { font-size: 1.6rem; }
            .slider-content .hero-icon { font-size: 3rem; }
            .slider-content p { font-size: 0.95rem; }
            .hero-slider-item { padding: 30px 24px; }
            .filter-toggle { display: block; }
            .filter-panel { display: none; }
            .filter-panel.open { display: block; position: fixed; inset: 0; z-index: 1000; background: rgba(0,0,0,0.5); padding: 20px; overflow-y: auto; }
            .filter-panel.open .filter-card { max-width: 400px; margin: 0 auto; }
            .main-layout { grid-template-columns: 1fr; }
            .books-grid { grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 16px; }
            .book-cover { height: 240px; }
            .popular-card { flex-direction: column; }
            .popular-card .pop-cover { width: 100%; height: 200px; }
            .pop-actions { flex-direction: row; min-width: auto; }
            .newsletter-modern form { flex-direction: column; }
            .featured-scroll .book-card { min-width: 160px; max-width: 160px; }
            .section-title { font-size: 1.3rem; }
        }
        @media (max-width: 480px) {
            :root { --hero-height: 280px; }
            .slider-content h2 { font-size: 1.3rem; }
            .slider-content .btn { padding: 12px 24px; font-size: 0.85rem; }
            .books-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .book-cover { height: 180px; }
        }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<main style="padding-top: 90px; padding-bottom: 50px;">
    <div class="container" style="width:70%;max-width:1200px;margin:0 auto;padding:0 20px;">

        <!-- ===== HERO SLIDER ===== -->
        <div class="book-hero">
            <div class="hero-glow"></div>
            <div class="hero-glow"></div>
            <?php $slides = [
                ['icon' => '📚', 'title' => 'Discover Your Next Favorite Book', 'desc' => 'Explore thousands of books from amazing publishers'],
                ['icon' => '🏆', 'title' => 'Bestsellers This Month', 'desc' => 'Check out the most popular books right now'],
                ['icon' => '💰', 'title' => 'Exclusive Deals & Discounts', 'desc' => 'Save big on your favorite reads today'],
            ];
            foreach ($slides as $i => $slide): ?>
            <div class="hero-slider-item <?= $i === 0 ? 'active' : '' ?>">
                <div class="slider-content">
                    <span class="hero-icon"><?= $slide['icon'] ?></span>
                    <h2><?= $slide['title'] ?></h2>
                    <p><?= $slide['desc'] ?></p>
                    <button class="btn" onclick="document.querySelector('.main-layout').scrollIntoView({behavior:'smooth'})">Explore Now →</button>
                </div>
            </div>
            <?php endforeach; ?>
            <div class="slider-dots">
                <?php foreach ($slides as $i => $slide): ?>
                <span class="dot <?= $i === 0 ? 'active' : '' ?>" onclick="changeSlide(<?= $i ?>)"></span>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ===== PROMO BANNER ===== -->
        <div class="promo-banner">
            <div class="banner-icon">📣</div>
            <div class="banner-text">
                <h3>🔥 Summer Sale — Up to 50% Off!</h3>
                <p>Limited time offer on thousands of titles. Grab your favorites before they're gone.</p>
            </div>
            <a href="?discount=1" class="banner-cta">Shop Deals →</a>
        </div>

        <!-- ===== FEATURED BOOKS ===== -->
        <?php if ($featured): ?>
        <h2 class="section-title">✨ Featured & New Releases</h2>
        <div class="featured-scroll">
            <?php foreach ($featured as $book): ?>
            <div class="book-card">
                <a href="/egpbooks/pages/book-details.php?id=<?= $book['id'] ?>" class="book-cover" style="text-decoration:none;color:inherit;">
                    <button class="wishlist-btn" data-book-id="<?= $book['id'] ?>" onclick="event.stopPropagation(); toggleWishlist(<?= $book['id'] ?>, this)">🤍</button>
                    <?php if ($book['cover_image']): ?>
                    <img src="/egpbooks/<?= htmlspecialchars($book['cover_image']) ?>" alt="">
                    <?php else: ?>📖<?php endif; ?>
                    <span class="book-badge">🆕 New</span>
                </a>
                <div class="book-info">
                    <a href="/egpbooks/pages/book-details.php?id=<?= $book['id'] ?>" class="book-title" style="text-decoration:none;color:inherit;"><?= htmlspecialchars(mb_substr($book['title'], 0, 40)) ?></a>
                    <div class="book-author">by <?= htmlspecialchars(mb_substr($book['author'], 0, 25)) ?></div>
                    <div class="book-price-row">
                        <div class="book-prices">
                            <?php if ($book['discount_price'] > 0 && $book['discount_price'] < $book['price']): ?>
                            <span class="book-original-price">₦<?= number_format($book['price']) ?></span>
                            <?php endif; ?>
                            <span class="book-current-price">₦<?= number_format($book['discount_price'] > 0 ? $book['discount_price'] : $book['price']) ?></span>
                        </div>
                        <span class="book-rating">⭐ <?= number_format($book['avg_rating'], 1) ?></span>
                    </div>
                    <div class="book-actions">
                        <button class="cart-btn" data-book-id="<?= $book['id'] ?>" onclick="toggleCart(<?= $book['id'] ?>, '<?= htmlspecialchars($book['title']) ?>', <?= $userId ?>, <?= $book['publisher_id'] ?>, <?= $userRole === 'publisher' ? 1 : 0 ?>, this)">🛒 Add</button>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- ===== MAIN LAYOUT ===== -->
        <div class="main-layout">

            <!-- ===== SIDEBAR ===== -->
            <aside>
                <button class="filter-toggle" onclick="document.querySelector('.filter-panel').classList.toggle('open')">☰ Filters</button>
                <div class="filter-panel" id="filterPanel">
                    <div class="filter-card">
                        <h4>🔍 Search</h4>
                        <form method="GET" style="display:flex;flex-direction:column;gap:14px;">
                            <input type="text" name="search" placeholder="Book title, author..." value="<?= htmlspecialchars($search) ?>">
                            <div style="display:flex;flex-direction:column;gap:4px;">
                                <label class="filter-label"><input type="checkbox" name="rating" value="4" <?= $rating >= 4 ? 'checked' : '' ?>> ⭐⭐⭐⭐ 4+ Stars</label>
                                <label class="filter-label"><input type="checkbox" name="rating" value="3" <?= $rating >= 3 ? 'checked' : '' ?>> ⭐⭐⭐ 3+ Stars</label>
                            </div>
                            <button type="submit" class="btn-filter btn-apply">Apply Filters</button>
                            <a href="?" class="btn-filter btn-clear" style="display:block;text-align:center;text-decoration:none;padding:12px;border-radius:10px;font-weight:700;">Clear</a>
                        </form>
                    </div>
                    <div class="filter-card">
                        <h4>📚 Category</h4>
                        <form method="GET">
                            <select name="category" onchange="this.form.submit()">
                                <option value="">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $category == $cat['id'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </div>
                    <?php if ($bestsellers): ?>
                    <div class="filter-card">
                        <h4>🏆 Best Sellers</h4>
                        <div class="bs-list">
                            <?php foreach (array_slice($bestsellers, 0, 6) as $book): ?>
                            <a href="#book-<?= $book['id'] ?>" class="bs-item">
                                <div class="bs-thumb"><?php if ($book['cover_image']): ?><img src="/egpbooks/<?= htmlspecialchars($book['cover_image']) ?>" alt=""><?php else: ?>📖<?php endif; ?></div>
                                <div class="bs-info">
                                    <div class="bs-name"><?= htmlspecialchars(mb_substr($book['title'], 0, 30)) ?></div>
                                    <div class="bs-price">₦<?= number_format($book['price']) ?></div>
                                    <div class="bs-rating">⭐ <?= number_format($book['avg_rating'], 1) ?></div>
                                </div>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </aside>

            <!-- ===== BOOKS GRID ===== -->
            <div>
                <div class="books-header">
                    <h2><?= $search ? '🔍 Search Results' : ($category ? '📂 Category Books' : '📚 All Books') ?></h2>
                    <span class="count-badge"><?= $totalBooks ?> books</span>
                </div>

                <?php if ($books): ?>
                <div class="books-grid">
                    <?php foreach ($books as $book):
                        $isOwnBook = ($userId === intval($book['publisher_id']) && $userRole === 'publisher');
                    ?>
                    <div id="book-<?= $book['id'] ?>" class="book-card">
                        <a href="/egpbooks/pages/book-details.php?id=<?= $book['id'] ?>" class="book-cover" style="text-decoration:none;color:inherit;">
                            <button class="wishlist-btn" data-book-id="<?= $book['id'] ?>" onclick="event.stopPropagation(); toggleWishlist(<?= $book['id'] ?>, this)">🤍</button>
                            <?php if ($book['cover_image']): ?>
                            <img src="/egpbooks/<?= htmlspecialchars($book['cover_image']) ?>" alt="">
                            <?php else: ?>📖<?php endif; ?>
                            <?php if ($book['discount_price'] > 0 && $book['discount_price'] < $book['price']): ?>
                            <span class="book-badge discount">-<?= round((($book['price'] - $book['discount_price']) / $book['price']) * 100) ?>%</span>
                            <?php endif; ?>
                        </a>
                        <div class="book-info">
                            <a href="/egpbooks/pages/book-details.php?id=<?= $book['id'] ?>" class="book-title" style="text-decoration:none;color:inherit;"><?= htmlspecialchars(mb_substr($book['title'], 0, 40)) ?></a>
                            <div class="book-author">by <?= htmlspecialchars(mb_substr($book['author'], 0, 25)) ?></div>
                            <div class="book-price-row">
                                <div class="book-prices">
                                    <?php if ($book['discount_price'] > 0 && $book['discount_price'] < $book['price']): ?>
                                    <span class="book-original-price">₦<?= number_format($book['price']) ?></span>
                                    <?php endif; ?>
                                    <span class="book-current-price">₦<?= number_format($book['discount_price'] > 0 ? $book['discount_price'] : $book['price']) ?></span>
                                </div>
                                <span class="book-rating">⭐ <?= number_format($book['avg_rating'], 1) ?></span>
                            </div>
                            <div class="book-actions">
                                <button class="cart-btn" data-book-id="<?= $book['id'] ?>"
                                    <?php if ($isOwnBook): ?>
                                        disabled title="You cannot add your own book to cart"
                                        onclick="showToast('❌ You cannot add your own book to cart','error')"
                                    <?php else: ?>
                                        onclick="toggleCart(<?= $book['id'] ?>, '<?= htmlspecialchars($book['title']) ?>', <?= $userId ?>, <?= $book['publisher_id'] ?>, <?= $userRole === 'publisher' ? 1 : 0 ?>, this)"
                                    <?php endif; ?>
                                >🛒 Add</button>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">← Prev</a>
                    <?php endif; ?>
                    <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Next →</a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php else: ?>
                <div style="text-align:center;padding:60px 30px;background:var(--white);border-radius:16px;border:1px solid var(--border);">
                    <div style="font-size:4rem;margin-bottom:16px;">📚</div>
                    <h3 style="font-size:1.4rem;color:var(--dark);margin:0 0 8px;">No books found</h3>
                    <p style="color:var(--text-light);margin-bottom:24px;">Try adjusting your search or filters</p>
                    <a href="?" class="btn btn-primary">View All Books</a>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ===== POPULAR BOOKS ===== -->
        <?php if ($popular): ?>
        <h2 class="section-title">🔥 Popular & Highly Rated</h2>
        <div class="popular-list">
            <?php foreach (array_slice($popular, 0, 6) as $book):
                $isOwnBook = ($userId === intval($book['publisher_id']) && $userRole === 'publisher');
            ?>
            <div class="popular-card">
                <a href="/egpbooks/pages/book-details.php?id=<?= $book['id'] ?>" class="pop-cover" style="text-decoration:none;color:inherit;"><?php if ($book['cover_image']): ?><img src="/egpbooks/<?= htmlspecialchars($book['cover_image']) ?>" alt=""><?php else: ?>📖<?php endif; ?></a>
                <div class="pop-info">
                    <a href="/egpbooks/pages/book-details.php?id=<?= $book['id'] ?>" style="text-decoration:none;color:inherit;"><h3><?= htmlspecialchars($book['title']) ?></h3></a>
                    <div class="pop-author">by <?= htmlspecialchars($book['author']) ?></div>
                    <div class="pop-desc"><?= htmlspecialchars(mb_substr($book['description'] ?? '', 0, 140)) ?>...</div>
                    <div class="pop-meta">
                        <span class="pop-price">₦<?= number_format($book['discount_price'] > 0 ? $book['discount_price'] : $book['price']) ?></span>
                        <span class="pop-rating">⭐ <?= number_format($book['avg_rating'], 1) ?> (<?= $book['review_count'] ?>)</span>
                    </div>
                </div>
                <div class="pop-actions">
                    <button class="cart-btn" data-book-id="<?= $book['id'] ?>" style="padding:12px;width:100%;"
                        <?php if ($isOwnBook): ?>
                            disabled title="You cannot add your own book to cart"
                            onclick="showToast('❌ You cannot add your own book to cart','error')"
                        <?php else: ?>
                            onclick="toggleCart(<?= $book['id'] ?>, '<?= htmlspecialchars($book['title']) ?>', <?= $userId ?>, <?= $book['publisher_id'] ?>, <?= $userRole === 'publisher' ? 1 : 0 ?>, this)"
                        <?php endif; ?>
                    >🛒 Add to Cart</button>
                    <button class="btn btn-outline" style="padding:12px;width:100%;" onclick="toggleWishlist(<?= $book['id'] ?>, this)">❤️ Wishlist</button>
                    <a href="/egpbooks/pages/book-details.php?id=<?= $book['id'] ?>" class="btn btn-outline" style="padding:12px;width:100%;text-align:center;text-decoration:none;border-color:var(--gold);color:var(--gold);">📖 Details</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- ===== NEWSLETTER ===== -->
        <div class="newsletter-modern">
            <h2>📧 Stay in the Loop</h2>
            <p>Get weekly book picks, exclusive deals & early access to new releases</p>
            <form onsubmit="event.preventDefault(); subscribeNewsletter(this)">
                <input type="email" placeholder="Enter your email" required>
                <button type="submit">Subscribe →</button>
            </form>
        </div>

    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script>
let currentSlide = 0;
const slides = document.querySelectorAll('.hero-slider-item');
const dots = document.querySelectorAll('.dot');

function showSlide(n) {
    if (!slides.length) return;
    slides.forEach(s => s.classList.remove('active'));
    dots.forEach(d => d.classList.remove('active'));
    slides[n % slides.length].classList.add('active');
    dots[n % slides.length].classList.add('active');
}
function changeSlide(n) { currentSlide = n; showSlide(currentSlide); }
if (slides.length) setInterval(() => { currentSlide = (currentSlide + 1) % slides.length; showSlide(currentSlide); }, 5000);

var cartItems = new Set();

function loadCartItems() {
    if (!<?= (int)$userId ?>) return;
    fetch('/egpbooks/ajax/check-cart.php').then(r=>r.json()).then(function(d){
        if (d.success) { cartItems = new Set(d.ids); updateCartButtons(); }
    }).catch(function(){});
}

function updateCartButtons() {
    document.querySelectorAll('.cart-btn').forEach(function(btn){
        var id = parseInt(btn.dataset.bookId);
        if (cartItems.has(id)) { btn.dataset.inCart='1'; btn.innerHTML='🗑️ Remove'; }
        else { btn.dataset.inCart='0'; btn.innerHTML='🛒 Add'; }
    });
}

function toggleCart(bookId, bookTitle, userId, publisherId, isPublisher, btn) {
    if (!userId) { showToast('Please login to add books to cart','warning'); window.location.href='/egpbooks/pages/login.php'; return; }
    if (isPublisher && userId === publisherId) { showToast('❌ Publishers cannot add their own books to cart','error'); return; }
    var inCart = btn.dataset.inCart === '1';
    btn.disabled = true;
    btn.innerHTML = '⏳';
    var action = inCart ? 'remove' : 'add';
    fetch('/egpbooks/ajax/add-to-cart.php',{method:'POST',body:new URLSearchParams({book_id:bookId, action:action})})
    .then(r=>r.json()).then(function(d){
        btn.disabled = false;
        if (d.success) {
            if (inCart) {
                if (d.removed !== false) { cartItems.delete(bookId); btn.dataset.inCart='0'; btn.innerHTML='🛒 Add'; showToast(`🗑️ "${bookTitle}" removed from cart`,'info'); }
            } else {
                cartItems.add(bookId); btn.dataset.inCart='1'; btn.innerHTML='🗑️ Remove'; showToast(`✅ "${bookTitle}" added to cart!`,'success');
            }
            updateCartCount();
        } else { btn.innerHTML=inCart?'🗑️ Remove':'🛒 Add'; showToast(d.message||'Failed','error'); }
    })
    .catch(function(){ btn.disabled=false; btn.innerHTML=inCart?'🗑️ Remove':'🛒 Add'; showToast('Network error','error'); });
}
function toggleWishlist(bookId, btn) {
    if (!<?= (int)$userId ?>) { showToast('Please login to use wishlist','warning'); return; }
    fetch('/egpbooks/ajax/wishlist.php',{method:'POST',body:new URLSearchParams({book_id:bookId})})
    .then(r=>r.json()).then(d=>{ if(d.success===false){ showToast(d.message||'Error','error'); return; }
        if(d.added){ btn.classList.add('active'); btn.textContent='❤️'; showToast('Added to wishlist! ❤️','success'); }
        else{ btn.classList.remove('active'); btn.textContent='🤍'; showToast('Removed from wishlist','info'); }
    }).catch(e=>showToast('Network error','error'));
}
function subscribeNewsletter(form) { showToast('✅ Thanks for subscribing!','success'); form.reset(); }
function updateCartCount() {
    fetch('/egpbooks/ajax/cart-count.php').then(r=>r.json()).then(d=>{
        document.querySelectorAll('.cart-count').forEach(function(el){ el.textContent=d.count; el.style.display=d.count>0?'inline':'none'; });
    }).catch(function(){});
}
document.addEventListener('DOMContentLoaded',function(){
    var wids=<?= json_encode($wishlistIds) ?>;
    if(wids.length) document.querySelectorAll('.wishlist-btn').forEach(function(b){ if(wids.includes(parseInt(b.dataset.bookId))){ b.classList.add('active'); b.textContent='❤️'; } });
    if(document.querySelector('.cart-count')) updateCartCount();
    loadCartItems();
    document.querySelector('.filter-panel')?.addEventListener('click',function(e){ if(e.target===this) this.classList.remove('open'); });
});
</script>

</body>
</html>
