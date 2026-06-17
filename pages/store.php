<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();

$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['full_name'] ?? '';
$userRole = $_SESSION['role'] ?? '';

$slug = sanitize($_GET['slug'] ?? '');
$id = intval($_GET['id'] ?? 0);
$bookSlug = sanitize($_GET['book_slug'] ?? '');
$ref = sanitize($_GET['ref'] ?? '');

if (!$slug && !$id) {
    header("Location: /egpbooks/pages/books.php");
    exit;
}

$db = getDB();
$publisher = null;
$books = [];

if ($slug) {
    $stmt = $db->prepare("SELECT p.*, COALESCE(AVG(r.rating), 0) as avg_rating FROM publishers p LEFT JOIN books b ON p.id = b.publisher_id LEFT JOIN reviews r ON b.id = r.book_id WHERE p.slug = ? GROUP BY p.id");
    $stmt->execute([$slug]);
} else {
    $stmt = $db->prepare("SELECT p.*, COALESCE(AVG(r.rating), 0) as avg_rating FROM publishers p LEFT JOIN books b ON p.id = b.publisher_id LEFT JOIN reviews r ON b.id = r.book_id WHERE p.id = ? GROUP BY p.id");
    $stmt->execute([$id]);
}

$publisher = $stmt->fetch();
if (!$publisher) {
    header("Location: /egpbooks/pages/books.php");
    exit;
}

$stmt = $db->prepare("SELECT * FROM books WHERE publisher_id = ? AND is_active = 1 ORDER BY created_at DESC LIMIT 20");
$stmt->execute([$publisher['id']]);
$books = $stmt->fetchAll();

$featuredBook = null;
if ($bookSlug) {
    $stmt = $db->prepare("SELECT * FROM books WHERE slug = ? AND publisher_id = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$bookSlug, $publisher['id']]);
    $featuredBook = $stmt->fetch();
}

$pageTitle = htmlspecialchars($publisher['name']) . ' Store';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> | EGPBooks</title>
    <link rel="stylesheet" href="/egpbooks/assets/css/style.css">
</head>
<body>
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<main style="padding:40px 20px;">
    <div class="container">
        <!-- Store Header -->
        <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);overflow:hidden;margin-bottom:40px;">
            <!-- Banner -->
            <div style="width:100%;height:250px;background:linear-gradient(135deg, var(--gold), var(--green-dark));position:relative;overflow:hidden;">
                <?php if ($publisher['banner']): ?>
                <img src="/egpbooks/<?= htmlspecialchars($publisher['banner']) ?>" alt="Store Banner" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:4rem;opacity:0.2;">🏪</div>
                <?php endif; ?>
            </div>

            <!-- Store Info -->
            <div style="padding:40px 30px;position:relative;margin-top:-60px;z-index:10;">
                <div style="display:flex;gap:30px;align-items:flex-start;">
                    <!-- Logo -->
                    <div style="width:120px;height:120px;background:var(--white);border:3px solid var(--border);border-radius:var(--radius);overflow:hidden;flex-shrink:0;box-shadow:var(--shadow);">
                        <?php if ($publisher['logo']): ?>
                        <img src="/egpbooks/<?= htmlspecialchars($publisher['logo']) ?>" alt="Logo" style="width:100%;height:100%;object-fit:cover;">
                        <?php else: ?>
                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:3rem;background:var(--bg);">🏢</div>
                        <?php endif; ?>
                    </div>

                    <!-- Store Details -->
                    <div style="flex:1;">
                        <h1 style="margin:0 0 10px 0;font-size:2.5rem;"><?= htmlspecialchars($publisher['name']) ?></h1>
                        <p style="margin:0 0 15px 0;color:var(--text-light);font-size:1rem;">Published <?= count($books) ?> book<?= count($books) !== 1 ? 's' : '' ?></p>

                        <div style="display:flex;gap:20px;margin-bottom:20px;flex-wrap:wrap;">
                            <div>
                                <p style="margin:0;color:var(--text-light);font-size:.9rem;">Store Rating</p>
                                <h3 style="margin:5px 0 0 0;font-size:1.5rem;">
                                    <?= number_format($publisher['avg_rating'], 1) ?> ⭐
                                </h3>
                            </div>
                            <?php if ($publisher['is_verified']): ?>
                            <div style="display:flex;align-items:center;gap:8px;padding:10px 15px;background:rgba(76, 175, 80, 0.1);border-radius:var(--radius);border-left:4px solid var(--green);">
                                <span style="font-size:1.3rem;">✓</span>
                                <span style="color:var(--green);font-weight:600;">Verified Store</span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Description -->
                <?php if ($publisher['description']): ?>
                <div style="margin-top:25px;padding-top:25px;border-top:1px solid var(--border);">
                    <h3 style="margin:0 0 12px 0;">About This Store</h3>
                    <p style="color:var(--text-light);line-height:1.8;margin:0;"><?= nl2br(htmlspecialchars($publisher['description'])) ?></p>
                </div>
                <?php endif; ?>

                <!-- Social Links -->
                <?php
                $socialLinks = [];
                if ($publisher['social_links']) {
                    $socialLinks = json_decode($publisher['social_links'], true) ?? [];
                }
                ?>
                <?php if (!empty(array_filter($socialLinks))): ?>
                <div style="margin-top:25px;padding-top:25px;border-top:1px solid var(--border);">
                    <h3 style="margin:0 0 15px 0;">Connect With Us</h3>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;">
                        <?php if (!empty($socialLinks['facebook'])): ?>
                        <a href="https://facebook.com/<?= htmlspecialchars($socialLinks['facebook']) ?>" target="_blank" class="btn btn-outline">
                            📘 Facebook
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($socialLinks['instagram'])): ?>
                        <a href="https://instagram.com/<?= htmlspecialchars($socialLinks['instagram']) ?>" target="_blank" class="btn btn-outline">
                            📸 Instagram
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($socialLinks['twitter'])): ?>
                        <a href="https://x.com/<?= htmlspecialchars($socialLinks['twitter']) ?>" target="_blank" class="btn btn-outline">
                            🐦 Twitter
                        </a>
                        <?php endif; ?>
                        <?php if (!empty($socialLinks['website'])): ?>
                        <a href="<?= htmlspecialchars($socialLinks['website']) ?>" target="_blank" class="btn btn-outline">
                            🌐 Website
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Books Section -->
        <div>
            <h2 style="margin:0 0 30px 0;font-size:2rem;">📚 Featured Books (<?= count($books) ?>)</h2>

            <?php if ($books): ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:20px;">
                <?php foreach ($books as $book): ?>
                <a href="/egpbooks/<?= htmlspecialchars($publisher['slug']) ?>/<?= htmlspecialchars($book['slug']) ?>" style="text-decoration:none;color:inherit;display:flex;flex-direction:column;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);overflow:hidden;transition:.2s;"
                   onmouseover="this.style.boxShadow='0 6px 20px rgba(0,0,0,.12)'"
                   onmouseout="this.style.boxShadow='var(--shadow)'">
                    <div style="aspect-ratio:3/4;background:var(--bg);overflow:hidden;">
                        <?php if ($book['cover_image']): ?>
                        <img src="/egpbooks/<?= htmlspecialchars($book['cover_image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                        <?php else: ?>
                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:3rem;color:var(--text-light);">📖</div>
                        <?php endif; ?>
                    </div>
                    <div style="padding:15px;flex:1;display:flex;flex-direction:column;gap:6px;">
                        <strong style="font-size:.9rem;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?= htmlspecialchars($book['title']) ?></strong>
                        <span style="font-size:.8rem;color:var(--text-light);">by <?= htmlspecialchars($book['author']) ?></span>
                        <div style="margin-top:auto;display:flex;justify-content:space-between;align-items:center;">
                            <span style="font-weight:700;font-size:.95rem;color:var(--green-dark);">
                                ₦<?= number_format($book['discount_price'] > 0 ? $book['discount_price'] : $book['price']) ?>
                            </span>
                            <span style="font-size:.8rem;color:var(--gold);">
                                <?= number_format($book['avg_rating'] ?? 0, 1) ?> ⭐
                            </span>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon">📚</span>
                <h3>No books published yet</h3>
                <p>This store hasn't published any books yet. Check back soon!</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<div class="modal" id="bookModal">
    <div class="modal-content" style="max-width:650px;max-height:90vh;overflow-y:auto;">
        <div class="modal-header">
            <h3 id="bookModalTitle">Book Details</h3>
            <button class="modal-close" onclick="closeModal('bookModal')">✕</button>
        </div>
        <div id="bookModalBody" style="padding:5px 0;">
<?php if ($featuredBook):
    $fb = $featuredBook;
    $fbPrice = $fb['discount_price'] > 0 ? $fb['discount_price'] : $fb['price'];
    $refUrl = $ref ? "?ref=$ref" : '';
?>
            <div style="display:flex;gap:20px;flex-wrap:wrap;">
                <div style="width:160px;flex-shrink:0;">
                    <div style="aspect-ratio:3/4;background:var(--bg);border-radius:var(--radius-sm);overflow:hidden;">
                        <?php if ($fb['cover_image']): ?>
                        <img src="/egpbooks/<?= htmlspecialchars($fb['cover_image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                        <?php else: ?>
                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:3rem;color:var(--text-light);">📖</div>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="flex:1;min-width:200px;">
                    <h2 style="font-size:1.2rem;font-weight:700;margin:0 0 6px;"><?= htmlspecialchars($fb['title']) ?></h2>
                    <p style="color:var(--text-light);font-size:.9rem;margin:0 0 4px;">by <?= htmlspecialchars($fb['author']) ?></p>
                    <div style="font-size:.95rem;margin:8px 0;">
                        <?php
                        $r = round($fb['avg_rating'] * 2) / 2;
                        for ($i = 0; $i < floor($r); $i++) echo '<span style="color:#FFD700;">★</span>';
                        if (($r - floor($r)) >= 0.5) echo '<span style="color:#FFD700;">★</span>';
                        for ($i = 0; $i < 5 - ceil($r); $i++) echo '<span style="color:#ccc;">★</span>';
                        ?>
                        <span style="font-size:.78rem;color:var(--text-light);margin-left:4px;">(<?= number_format($fb['avg_rating'], 1) ?>)</span>
                    </div>
                    <div style="display:flex;gap:10px;align-items:center;margin:10px 0;">
                        <span style="font-weight:700;font-size:1.2rem;color:var(--green-dark);">₦<?= number_format($fbPrice, 2) ?></span>
                        <?php if ($fb['discount_price'] > 0): ?>
                        <span style="font-size:.85rem;color:var(--text-light);text-decoration:line-through;">₦<?= number_format($fb['price'], 2) ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($fb['description']): ?>
                    <p style="font-size:.85rem;color:var(--text-light);line-height:1.6;margin:10px 0;"><?= nl2br(htmlspecialchars(mb_substr($fb['description'], 0, 300))) ?><?= mb_strlen($fb['description']) > 300 ? '...' : '' ?></p>
                    <?php endif; ?>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;background:var(--bg);padding:12px;border-radius:var(--radius-sm);margin:12px 0;">
                        <div><span style="font-size:.75rem;color:var(--text-light);display:block;">Language</span><strong style="font-size:.85rem;"><?= htmlspecialchars($fb['language'] ?? 'English') ?></strong></div>
                        <div><span style="font-size:.75rem;color:var(--text-light);display:block;">Pages</span><strong style="font-size:.85rem;"><?= $fb['page_count'] ?: '&mdash;' ?></strong></div>
                        <div><span style="font-size:.75rem;color:var(--text-light);display:block;">Format</span><strong style="font-size:.85rem;"><?= htmlspecialchars($fb['file_format'] ?? 'PDF') ?></strong></div>
                        <div><span style="font-size:.75rem;color:var(--text-light);display:block;">Reviews</span><strong style="font-size:.85rem;"><?= $fb['review_count'] ?? 0 ?></strong></div>
                    </div>
                    <div style="display:flex;gap:10px;margin-top:15px;">
                        <button class="btn btn-primary cart-btn" data-book-id="<?= $fb['id'] ?>" data-in-cart="0" style="flex:1;" onclick="toggleStoreCart(<?= $fb['id'] ?>, this, '<?= htmlspecialchars($ref) ?>')">🛒 Add to Cart</button>
                        <a href="/egpbooks/pages/cart.php" class="btn btn-gold" style="flex:1;text-align:center;">🛒 Go to Cart</a>
                        <a href="/egpbooks/pages/book-details.php?slug=<?= htmlspecialchars($fb['slug']) ?>&publisher=<?= htmlspecialchars($publisher['slug']) ?>" class="btn btn-outline" style="flex:1;text-align:center;">📖 Full Details</a>
                    </div>
                </div>
            </div>
<?php endif; ?>
        </div>
    </div>
</div>

<script>
function toggleStoreCart(bookId, btn, ref) {
    <?php if (!$isLoggedIn): ?>
    showToast('Please login first','warning');
    window.location.href='/egpbooks/pages/login.php';
    return;
    <?php endif; ?>
    var inCart = btn.dataset.inCart === '1';
    btn.disabled = true;
    btn.innerHTML = '⏳';
    var action = inCart ? 'remove' : 'add';
    var params = new URLSearchParams({book_id:bookId, action:action});
    if (ref && !inCart) params.append('ref', ref);
    fetch('/egpbooks/ajax/add-to-cart.php',{method:'POST',body:params})
    .then(function(r){return r.json()})
    .then(function(d){
        btn.disabled = false;
        if (d.success) {
            if (inCart) {
                btn.dataset.inCart='0'; btn.innerHTML='🛒 Add to Cart';
                showToast('🗑️ Removed from cart','info');
            } else {
                btn.dataset.inCart='1'; btn.innerHTML='🗑️ Remove';
                showToast('✅ Added to cart!','success');
            }
            updateCartCount();
        } else { btn.innerHTML=inCart?'🗑️ Remove':'🛒 Add to Cart'; showToast(d.message||'Failed','error'); }
    })
    .catch(function(){ btn.disabled=false; btn.innerHTML=inCart?'🗑️ Remove':'🛒 Add to Cart'; showToast('Network error','error'); });
}

function buyNow(bookId, ref) {
    var url = '/egpbooks/pages/checkout.php?buy_now=' + bookId;
    if (ref) url += '&ref=' + encodeURIComponent(ref);
    window.location.href = url;
}

<?php if ($featuredBook): ?>
(function pollOpen(){
    if(typeof openModal==='function'){ openModal('bookModal'); }
    else { setTimeout(pollOpen,100); }
})();
<?php endif; ?>

document.addEventListener('DOMContentLoaded', function() {
    <?php if ($isLoggedIn && $featuredBook): ?>
    fetch('/egpbooks/ajax/check-cart.php').then(function(r){return r.json()}).then(function(d){
        if (d.success && d.ids.includes(<?= $fb['id'] ?>)) {
            var btn = document.querySelector('.cart-btn[data-book-id="<?= $fb['id'] ?>"]');
            if (btn) { btn.dataset.inCart='1'; btn.innerHTML='🗑️ Remove'; }
        }
    }).catch(function(){});
    <?php endif; ?>
    if (document.querySelector('.cart-count')) updateCartCount();
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
