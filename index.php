<?php
$pageTitle = 'EGPBooks – Your Online Bookstore';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';
session_start();
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['full_name'] ?? '';
$userRole = $_SESSION['role'] ?? '';
$featuredBooks = [];
try {
    $db = getDB();
    $stmt = $db->prepare("SELECT b.*, COALESCE(AVG(r.rating), 0) as avg_rating, p.name as publisher_name FROM books b LEFT JOIN reviews r ON b.id = r.book_id LEFT JOIN publishers p ON b.publisher_id = p.id WHERE b.is_active = 1 GROUP BY b.id ORDER BY b.created_at DESC LIMIT 8");
    $stmt->execute();
    $featuredBooks = $stmt->fetchAll();
} catch (Exception $e) { $featuredBooks = []; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="stylesheet" href="/egpbooks/assets/css/style.css">
</head>
<body>
<nav class="navbar">
    <div class="container">
        <a href="/EGPBooks/index.php" class="nav-brand"><img src="/egpbooks/logoegp.png" alt="EGPBOOKS" style="height:40px;"> <span style="font-weight:800;font-size:1.4rem;color:var(--dark);">EGPBOOKS</span></a>
        <button class="nav-toggle" onclick="var l = this.nextElementSibling; if(l) l.classList.toggle('active')"><span></span><span></span><span></span></button>
        <div class="nav-links">
            <a href="/egpbooks/index.php" class="active">Home</a>
            <a href="/egpbooks/pages/books.php">Books</a>
            <a href="/egpbooks/index.php#how-it-works">How It Works</a>
            <?php if ($isLoggedIn): ?>
                <?php
                $dashMap = ['reader' => '/egpbooks/reader/dashboard.php', 'publisher' => '/egpbooks/publisher/dashboard.php', 'affiliate' => '/egpbooks/affiliate/dashboard.php'];
                $dashUrl = $dashMap[$userRole] ?? '/egpbooks/reader/dashboard.php';
                ?>
                <a href="<?= $dashUrl ?>">Dashboard</a>
                <a href="#" onclick="logoutUser();return false;" style="color:#e74c3c;">Logout</a>
            <?php else: ?>
                <a href="/egpbooks/pages/login.php">Login</a>
                <a href="/egpbooks/pages/register.php" style="background:var(--gold);color:var(--dark);padding:8px 20px;border-radius:20px;font-weight:700;">Get Started</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main>
    <section style="padding:120px 20px 60px;background:linear-gradient(135deg,var(--dark),#16213e);color:var(--white);text-align:center;">
        <div class="container">
            <h1 style="font-size:2.5rem;margin-bottom:15px;">Welcome to <span style="color:var(--gold);">EGP</span>Books</h1>
            <p style="font-size:1.1rem;color:rgba(255,255,255,.7);max-width:600px;margin:0 auto 30px;">Discover thousands of books from independent publishers. Read, review, and earn commissions.</p>
            <div style="display:flex;gap:15px;justify-content:center;flex-wrap:wrap;">
                <a href="/egpbooks/pages/books.php" class="btn btn-primary btn-lg">Browse Books</a>
                <?php if (!$isLoggedIn): ?>
                <a href="/egpbooks/pages/register.php" class="btn btn-outline btn-lg" style="border-color:var(--white);color:var(--white);">Join Free</a>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section id="how-it-works" style="padding:60px 20px;">
        <div class="container">
            <h2 style="font-size:1.6rem;margin-bottom:40px;text-align:center;">How It Works</h2>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:25px;">
                <div style="background:var(--white);border-radius:var(--radius);padding:30px;box-shadow:var(--shadow);text-align:center;">
                    <div style="font-size:2.5rem;margin-bottom:15px;">📖</div>
                    <h3 style="font-size:1.2rem;font-weight:700;margin-bottom:10px;">For Readers</h3>
                    <p style="color:var(--text-light);font-size:.9rem;line-height:1.6;">Browse thousands of books, read reviews, purchase your favourites, and build your personal library. Discover new authors and genres.</p>
                    <a href="/egpbooks/pages/register.php" class="btn btn-primary btn-sm" style="margin-top:15px;">Start Reading</a>
                </div>
                <div style="background:var(--white);border-radius:var(--radius);padding:30px;box-shadow:var(--shadow);text-align:center;">
                    <div style="font-size:2.5rem;margin-bottom:15px;">📚</div>
                    <h3 style="font-size:1.2rem;font-weight:700;margin-bottom:10px;">For Publishers</h3>
                    <p style="color:var(--text-light);font-size:.9rem;line-height:1.6;">Publish and sell your books to a growing audience. Set your own prices, track sales, and manage your store with powerful analytics.</p>
                    <a href="/egpbooks/pages/register.php?role=publisher" class="btn btn-primary btn-sm" style="margin-top:15px;">Start Publishing</a>
                </div>
                <div style="background:var(--white);border-radius:var(--radius);padding:30px;box-shadow:var(--shadow);text-align:center;">
                    <div style="font-size:2.5rem;margin-bottom:15px;">🔗</div>
                    <h3 style="font-size:1.2rem;font-weight:700;margin-bottom:10px;">For Affiliates</h3>
                    <p style="color:var(--text-light);font-size:.9rem;line-height:1.6;">Earn commissions by referring readers and publishers. Share your unique referral link and earn on every purchase made through it.</p>
                    <a href="/egpbooks/pages/register.php?role=affiliate" class="btn btn-primary btn-sm" style="margin-top:15px;">Start Earning</a>
                </div>
            </div>
        </div>
    </section>

    <?php if ($isLoggedIn): ?>
    <section style="padding:60px 20px;background:var(--bg);">
        <div class="container">
            <h2 style="font-size:1.6rem;margin-bottom:30px;text-align:center;">Your Dashboard</h2>
            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:25px;">
                <a href="/egpbooks/reader/dashboard.php" style="text-decoration:none;color:inherit;">
                    <div style="background:var(--white);border-radius:var(--radius);padding:30px;box-shadow:var(--shadow);text-align:center;transition:.3s;" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='var(--shadow-lg)'" onmouseout="this.style.transform='';this.style.boxShadow='var(--shadow)'">
                        <div style="font-size:2.5rem;margin-bottom:15px;">📖</div>
                        <h3 style="font-size:1.2rem;font-weight:700;margin-bottom:10px;">Reader Dashboard</h3>
                        <p style="color:var(--text-light);font-size:.9rem;line-height:1.6;">Browse books, manage your cart and wishlist, track orders, and build your personal library.</p>
                        <span class="btn btn-primary btn-sm" style="margin-top:15px;display:inline-block;">Open →</span>
                    </div>
                </a>
                <a href="/egpbooks/publisher/dashboard.php" style="text-decoration:none;color:inherit;">
                    <div style="background:var(--white);border-radius:var(--radius);padding:30px;box-shadow:var(--shadow);text-align:center;transition:.3s;" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='var(--shadow-lg)'" onmouseout="this.style.transform='';this.style.boxShadow='var(--shadow)'">
                        <div style="font-size:2.5rem;margin-bottom:15px;">📚</div>
                        <h3 style="font-size:1.2rem;font-weight:700;margin-bottom:10px;">Publisher Dashboard</h3>
                        <p style="color:var(--text-light);font-size:.9rem;line-height:1.6;">Publish and sell books, manage your store, track sales, and access powerful analytics.</p>
                        <span class="btn btn-primary btn-sm" style="margin-top:15px;display:inline-block;">Open →</span>
                    </div>
                </a>
                <a href="/egpbooks/affiliate/dashboard.php" style="text-decoration:none;color:inherit;">
                    <div style="background:var(--white);border-radius:var(--radius);padding:30px;box-shadow:var(--shadow);text-align:center;transition:.3s;" onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='var(--shadow-lg)'" onmouseout="this.style.transform='';this.style.boxShadow='var(--shadow)'">
                        <div style="font-size:2.5rem;margin-bottom:15px;">🔗</div>
                        <h3 style="font-size:1.2rem;font-weight:700;margin-bottom:10px;">Affiliate Dashboard</h3>
                        <p style="color:var(--text-light);font-size:.9rem;line-height:1.6;">Earn commissions by referring readers and publishers. Track referrals and manage payouts.</p>
                        <span class="btn btn-primary btn-sm" style="margin-top:15px;display:inline-block;">Open →</span>
                    </div>
                </a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section style="padding:60px 20px;background:var(--bg);">
        <div class="container">
            <h2 style="font-size:1.6rem;margin-bottom:30px;text-align:center;">Featured Books</h2>
            <?php if ($featuredBooks): ?>
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:20px;">
                <?php foreach ($featuredBooks as $book): ?>
                <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);overflow:hidden;transition:.2s;"
                     onmouseover="this.style.transform='translateY(-3px)';this.style.boxShadow='var(--shadow-lg)'"
                     onmouseout="this.style.transform='';this.style.boxShadow='var(--shadow)'">
                    <div style="height:160px;background:linear-gradient(135deg,var(--gold),var(--orange));display:flex;align-items:center;justify-content:center;font-size:2.5rem;color:rgba(255,255,255,.5);">📖</div>
                    <div style="padding:15px;">
                        <h3 style="font-size:.95rem;font-weight:700;margin-bottom:3px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;"><?= htmlspecialchars($book['title']) ?></h3>
                        <p style="font-size:.8rem;color:var(--text-light);margin-bottom:6px;">by <?= htmlspecialchars($book['author']) ?></p>
                        <div style="display:flex;justify-content:space-between;align-items:center;">
                            <strong style="color:var(--green-dark);">₦<?= number_format($book['discount_price'] ?: $book['price'], 2) ?></strong>
                            <span style="font-size:.8rem;">⭐ <?= number_format($book['avg_rating'], 1) ?></span>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="text-align:center;margin-top:30px;">
                <a href="/egpbooks/pages/books.php" class="btn btn-outline">View All Books →</a>
            </div>
            <?php else: ?>
            <p style="text-align:center;color:var(--text-light);">No books available yet. Check back soon!</p>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
