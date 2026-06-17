<?php
$pageTitle = 'Create Publisher Account';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
$name = $_SESSION['full_name'] ?? '';
$email = $_SESSION['email'] ?? '';
if (!isset($_SESSION['user_id'])) { header("Location: /egpbooks/pages/login.php"); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> | EGPBooks</title>
    <link rel="stylesheet" href="/egpbooks/assets/css/style.css">
    <style>
        .countdown-text{text-align:center;font-size:3rem;font-weight:800;color:var(--gold);margin:20px 0}
        .countdown-label{text-align:center;color:var(--text-light);font-size:.9rem}
    </style>
</head>
<body>
<nav class="navbar">
    <div class="container">
        <a href="/EGPBooks/index.php" class="nav-brand"><img src="/egpbooks/logoegp.png" alt="EGPBOOKS" style="height:40px;"> <span style="font-weight:800;font-size:1.4rem;color:var(--dark);">EGPBOOKS</span></a>
        <button class="nav-toggle"><span></span><span></span><span></span></button>
        <div class="nav-links">
            <a href="/egpbooks/index.php">Home</a>
            <a href="/egpbooks/pages/books.php">Books</a>
            <a href="/egpbooks/reader/dashboard.php">Dashboard</a>
        </div>
    </div>
</nav>
<section class="auth-section">
    <div class="auth-card">
        <div class="auth-header"><span class="auth-icon">📚</span><h2>Create Publisher Account</h2></div>
        <p style="color:var(--text-light);font-size:.9rem;margin-bottom:20px;line-height:1.6;">As a Publisher, you can upload and sell your books to thousands of readers, manage your catalog, track sales, and grow your publishing business.</p>
        <form id="createForm" onsubmit="return false;">
            <div class="form-group"><label>Full Name</label><input type="text" value="<?= htmlspecialchars($name) ?>" disabled><span class="error-text"></span></div>
            <div class="form-group"><label>Email Address</label><input type="email" value="<?= htmlspecialchars($email) ?>" disabled><span class="error-text"></span></div>
            <div class="form-group"><label>Phone Number (Optional)</label><input type="tel" name="phone" placeholder="+234 80X XXX XXXX" disabled></div>
            <input type="hidden" name="full_name" value="<?= htmlspecialchars($name) ?>">
            <input type="hidden" name="name" value="<?= htmlspecialchars($name) ?>">
            <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
            <input type="hidden" name="slug" value="">
            <input type="hidden" name="role" value="publisher">
            <input type="hidden" name="skip_password" value="1">
            <div style="margin-bottom:20px;"><label style="font-size:.85rem;display:flex;align-items:flex-start;gap:8px;cursor:pointer;"><input type="checkbox" name="agree" checked disabled style="width:16px;height:16px;accent-color:var(--green);margin-top:3px;"> I agree to the <a href="#" style="color:var(--green-dark);font-weight:600;">Terms of Service</a> and <a href="#" style="color:var(--green-dark);font-weight:600;">Privacy Policy</a></label></div>
            <button type="submit" class="btn btn-primary btn-lg btn-block" disabled id="createBtn">Creating in <span id="countdown">3</span>s...</button>
        </form>
    </div>
</section>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
<script>
let seconds = 3;
const cd = document.getElementById('countdown');
const btn = document.getElementById('createBtn');
const interval = setInterval(() => {
    seconds--;
    cd.textContent = seconds;
    if (seconds <= 0) {
        clearInterval(interval);
        btn.textContent = 'Creating...';
        const form = document.getElementById('createForm');
        const data = Object.fromEntries(new FormData(form));
        data.action = 'setup_publisher';
        data.slug = data.name.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '-' + Math.random().toString(36).substr(2, 6);
        fetch('/egpbooks/api/publisher.php', { method:'POST', body:new URLSearchParams(data) })
        .then(r => r.json())
        .then(d => {
            if (d.success) { showToast('Publisher account created!', 'success'); window.location.href = '/egpbooks/publisher/dashboard.php?section=profile'; }
            else { showToast(d.message || 'Failed', 'error'); btn.disabled = false; btn.textContent = 'Try Again'; }
        })
        .catch(e => { showToast(e.message, 'error'); btn.disabled = false; btn.textContent = 'Try Again'; });
    }
}, 1000);
</script>
</body>
</html>
