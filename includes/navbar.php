<nav class="navbar" style="background:#FFD700;">
    <div class="container">
        <a href="/EGPBooks/index.php" class="nav-brand">
            <img src="/egpbooks/logoegp.png" alt="EGPBOOKS" style="height:40px;">
            <span style="font-weight:800;font-size:1.4rem;color:var(--dark);">EGPBOOKS</span>
        </a>
        <button class="nav-toggle" aria-label="Toggle navigation menu"
            onclick="var l = this.nextElementSibling; if(l) l.classList.toggle('active')">
            <span></span><span></span><span></span>
        </button>
        <div class="nav-links">
            <a href="/egpbooks/index.php" class="active">Home</a>
            <a href="/egpbooks/pages/books.php">Books</a>
            <a href="/egpbooks/pages/books.php?category=fiction">Categories</a>
            <a href="/egpbooks/index.php#publishers">Publishers</a>
            <?php if ($isLoggedIn): ?>
                <a href="/egpbooks/pages/cart.php">Cart 🛒 <span class="cart-count" style="display:none;background:#e74c3c;color:#fff;font-weight:800;font-size:0.75rem;padding:1px 7px;border-radius:10px;vertical-align:super;margin-left:2px;">0</span></a>
                <?php
                $dashMap = ['reader' => '/egpbooks/reader/dashboard.php', 'publisher' => '/egpbooks/publisher/dashboard.php', 'affiliate' => '/egpbooks/affiliate/dashboard.php'];
                $dashUrl = $dashMap[$userRole] ?? '/egpbooks/reader/dashboard.php';
                ?>
                <a href="<?= $dashUrl ?>">Dashboard</a>
                <a href="<?= $dashUrl ?>" class="nav-cta"><?= htmlspecialchars($userName) ?></a>
            <?php else: ?>
                <a href="/egpbooks/pages/login.php">Login</a>
                <a href="/egpbooks/pages/register.php" class="nav-cta">Get Started</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
