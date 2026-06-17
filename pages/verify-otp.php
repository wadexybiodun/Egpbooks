<?php
$pageTitle = 'Verify Email';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
$email = $_GET['email'] ?? $_SESSION['pending_email'] ?? '';
if (!$email) { header("Location: /egpbooks/pages/register.php"); exit; }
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
<nav class="navbar">
    <div class="container">
        <a href="/EGPBooks/index.php" class="nav-brand"><img src="/egpbooks/logoegp.png" alt="EGPBOOKS" style="height:40px;"> <span style="font-weight:800;font-size:1.4rem;color:var(--dark);">EGPBOOKS</span></a>
        <button class="nav-toggle" onclick="document.querySelector('.nav-links')?.classList.toggle('active')">☰</button>
        <div class="nav-links">
            <a href="/egpbooks/index.php">Home</a>
            <a href="/egpbooks/pages/login.php">Login</a>
        </div>
    </div>
</nav>
<section class="auth-section">
    <div class="auth-card" style="text-align:center;">
        <div class="auth-header">
            <span class="auth-icon">✉️</span>
            <h2>Verify Your Email</h2>
            <p>Enter the 6-digit code sent to <strong><?= htmlspecialchars($email) ?></strong></p>
        </div>
        <form id="otpForm" onsubmit="return verifyOTP(this)">
            <div class="form-group">
                <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
                <input type="text" name="otp" placeholder="000000" maxlength="6" required
                    style="text-align:center;font-size:1.8rem;letter-spacing:8px;font-weight:800;padding:16px;"
                    pattern="[0-9]{6}" inputmode="numeric" autocomplete="one-time-code">
                <span class="error-text"></span>
            </div>
            <button type="submit" class="btn btn-primary btn-lg btn-block">Verify Email</button>
        </form>
        <p style="margin-top:18px;font-size:.9rem;color:var(--text-light);">
            Didn't get the code?
            <a href="#" onclick="resendOTP(); return false;" style="font-weight:700;color:var(--green-dark);">Resend</a>
        </p>
    </div>
</section>
<script>
function verifyOTP(form) {
    var data = Object.fromEntries(new FormData(form));
    data.action = 'verify_otp';
    showLoading('Verifying...');
    fetch('/egpbooks/api/auth.php', { method:'POST', body:new URLSearchParams(data) })
    .then(function(r) { return r.json().catch(function() { return { success: false, message: 'Server error' }; }); })
    .then(function(d) {
        hideLoading();
        if (d.success) {
            showToast('Email verified!', 'success');
            if (d.redirect) { window.location.href = d.redirect; }
        } else {
            showToast(d.message || 'Invalid code', 'error');
        }
    })
    .catch(function(e) { hideLoading(); showToast('Error: ' + e.message, 'error'); });
    return false;
}
function resendOTP() {
    showLoading('Sending new code...');
    fetch('/egpbooks/api/auth.php', { method:'POST', body:new URLSearchParams({ action:'resend_otp', email: '<?= htmlspecialchars($email) ?>' }) })
    .then(function(r) { return r.json(); })
    .then(function(d) {
        hideLoading();
        if (d.success) showToast('New code sent!', 'success');
        else showToast(d.message || 'Failed', 'error');
    })
    .catch(function(e) { hideLoading(); showToast('Error: ' + e.message, 'error'); });
}
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
