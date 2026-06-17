<?php
$pageTitle = 'Create Account';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'] ?? 'reader';
    $map = ['reader' => '/egpbooks/reader/dashboard.php', 'publisher' => '/egpbooks/publisher/dashboard.php', 'affiliate' => '/egpbooks/affiliate/dashboard.php'];
    header("Location: " . ($map[$role] ?? '/egpbooks/reader/dashboard.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> | EGPBooks</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/egpbooks/assets/css/style.css?v=<?= time() ?>">
</head>
<body>
<nav class="navbar">
    <div class="container">
        <a href="/EGPBooks/index.php" class="nav-brand"><img src="/egpbooks/logoegp.png" alt="EGPBOOKS" style="height:40px;"> <span style="font-weight:800;font-size:1.4rem;color:var(--dark);">EGPBOOKS</span></a>
        <button class="nav-toggle" onclick="var l = this.nextElementSibling; if(l) l.classList.toggle('active')">☰</button>
        <div class="nav-links">
            <a href="/egpbooks/index.php">Home</a>
            <a href="/egpbooks/pages/books.php">Books</a>
            <a href="/egpbooks/pages/books.php?category=fiction">Categories</a>
            <a href="/egpbooks/pages/login.php">Login</a>
        </div>
    </div>
</nav>
<section class="auth-section">
    <div class="auth-card">
        <div class="auth-header">
            <h2>Join EGPBooks</h2>
            <p>Create your account to get started</p>
        </div>
        <form id="registerForm" onsubmit="return submitRegister(this)">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" name="full_name" placeholder="Your full name" required>
                <span class="error-text"></span>
            </div>
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="your@email.com" required>
                <span class="error-text"></span>
            </div>
            <div class="form-group">
                <label>Password</label>
                <div class="password-wrapper">
                    <input type="password" name="password" placeholder="Minimum 6 characters" required>
                    <button type="button" class="password-toggle" onclick="togglePassword(this)" aria-label="Toggle password">👁️</button>
                </div>
                <span class="error-text"></span>
            </div>
            <div class="form-group">
                <label>Phone (Optional)</label>
                <input type="tel" name="phone" placeholder="+234 80X XXX XXXX">
            </div>
            <div class="form-group">
                <label>I want to join as</label>
                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;">
                    <label class="role-card" style="text-align:center;padding:12px 8px;border:2px solid var(--gold);border-radius:var(--radius-sm);cursor:pointer;background:rgba(255,215,0,.08);">
                        <input type="radio" name="role" value="reader" checked style="display:none;">
                        <div style="font-size:1.5rem;">📖</div>
                        <div style="font-size:.8rem;font-weight:600;margin-top:4px;">Reader</div>
                    </label>
                    <label class="role-card" style="text-align:center;padding:12px 8px;border:2px solid var(--border);border-radius:var(--radius-sm);cursor:pointer;">
                        <input type="radio" name="role" value="publisher" style="display:none;">
                        <div style="font-size:1.5rem;">📚</div>
                        <div style="font-size:.8rem;font-weight:600;margin-top:4px;">Publisher</div>
                    </label>
                    <label class="role-card" style="text-align:center;padding:12px 8px;border:2px solid var(--border);border-radius:var(--radius-sm);cursor:pointer;">
                        <input type="radio" name="role" value="affiliate" style="display:none;">
                        <div style="font-size:1.5rem;">🔗</div>
                        <div style="font-size:.8rem;font-weight:600;margin-top:4px;">Affiliate</div>
                    </label>
                </div>
            </div>
            <div style="margin-bottom:20px;">
                <label style="font-size:.85rem;display:flex;align-items:flex-start;gap:8px;cursor:pointer;">
                    <input type="checkbox" name="agree" checked style="width:16px;height:16px;accent-color:var(--green);margin-top:3px;">
                    I agree to the <a href="#" style="color:var(--green-dark);font-weight:600;">Terms of Service</a>
                </label>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">Create Account</button>
        </form>
        <div class="auth-footer">
            Already have an account? <a href="/egpbooks/pages/login.php">Sign in</a>
        </div>
    </div>
</section>
<script>
document.querySelectorAll('.role-card').forEach(function(card) {
    card.addEventListener('click', function() {
        this.closest('.form-group').querySelectorAll('.role-card').forEach(function(c) {
            c.style.borderColor = 'var(--border)'; c.style.background = 'transparent';
        });
        this.style.borderColor = 'var(--gold)'; this.style.background = 'rgba(255,215,0,.08)';
        this.querySelector('input[type="radio"]').checked = true;
    });
});
function submitRegister(form) {
    var data = Object.fromEntries(new FormData(form));
    data.action = 'register';
    var errs = form.querySelectorAll('.error-text');
    errs.forEach(function(e) { e.textContent = ''; });
    if (!data.full_name || !data.full_name.trim()) { showToast('Please enter your name', 'error'); return false; }
    if (!data.email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(data.email)) { showToast('Please enter a valid email', 'error'); return false; }
    if (!data.password || data.password.length < 6) { showToast('Password must be at least 6 characters', 'error'); return false; }
    showLoading('Creating account...');
    fetch('/egpbooks/api/auth.php', { method:'POST', body:new URLSearchParams(data) })
    .then(function(r) { return r.json().catch(function() { return { success: false, message: 'Server error' }; }); })
    .then(function(d) {
        hideLoading();
        if (d.success) {
            showToast(d.message || 'Account created!', 'success');
            if (d.redirect) { window.location.href = d.redirect; }
        } else {
            showToast(d.message || 'Registration failed', 'error');
        }
    })
    .catch(function(e) { hideLoading(); showToast('Connection error: ' + e.message, 'error'); });
    return false;
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
