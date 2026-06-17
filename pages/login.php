<?php
$pageTitle = 'Login';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'] ?? 'reader';
    $map = ['reader' => '/egpbooks/reader/dashboard.php', 'publisher' => '/egpbooks/publisher/dashboard.php', 'affiliate' => '/egpbooks/affiliate/dashboard.php', 'admin' => '/egpbooks/admin/index.php'];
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
        <button class="nav-toggle" onclick="var l = document.querySelector('.nav-links'); if(l) l.classList.toggle('active')">☰</button>
        <div class="nav-links">
            <a href="/egpbooks/index.php">Home</a>
            <a href="/egpbooks/pages/books.php">Books</a>
            <a href="/egpbooks/pages/books.php?category=fiction">Categories</a>
            <a href="/egpbooks/index.php#publishers">Publishers</a>
        </div>
    </div>
</nav>

<section class="auth-section">
    <div class="auth-card">
        <div class="auth-header">
            <h2>Welcome Back</h2>
            <p>Sign in to your EGPBooks account</p>
        </div>
        <form id="loginForm" onsubmit="return loginUser(this)">
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="your@email.com" required>
                <span class="error-text"></span>
            </div>
            <div class="form-group">
                <label>Password</label>
                <div class="password-wrapper">
                    <input type="password" name="password" placeholder="Enter your password" required>
                    <button type="button" class="password-toggle" onclick="togglePassword(this)" aria-label="Toggle password visibility">👁️</button>
                </div>
                <span class="error-text"></span>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
                <label style="font-size:0.9rem;display:flex;align-items:center;gap:6px;cursor:pointer;">
                    <input type="checkbox" name="remember" style="width:16px;height:16px;accent-color:var(--green);"> Remember me
                </label>
                <a href="#" style="font-size:0.85rem;color:var(--green-dark);font-weight:600;">Forgot password?</a>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">Sign In</button>
        </form>
        <div class="auth-divider">or continue with</div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
            <button class="btn btn-outline btn-sm" style="border-color:#ddd;" onclick="showToast('Google login coming soon!', 'info')">Google</button>
            <button class="btn btn-outline btn-sm" style="border-color:#ddd;" onclick="showToast('Facebook login coming soon!', 'info')">Facebook</button>
        </div>
        <div class="auth-footer">
            Don't have an account? <a href="/egpbooks/pages/register.php">Create one</a>
        </div>
    </div>
</section>

<script>
function loginUser(form) {
    showLoading('Signing in...');
    const data = Object.fromEntries(new FormData(form));
    data.action = 'login';
    fetch('/egpbooks/api/auth.php', { method:'POST', body:new URLSearchParams(data) })
    .then(r => r.json().catch(() => ({ success: false, message: 'Server error' })))
    .then(d => {
        hideLoading();
        if (d.success) {
            window.location.href = d.redirect;
        } else {
            showToast(d.message || 'Login failed', 'error');
        }
    })
    .catch(e => {
        hideLoading();
        showToast('Connection error: ' + e.message, 'error');
    });
    return false;
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
