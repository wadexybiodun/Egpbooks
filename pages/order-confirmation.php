<?php
$pageTitle = 'Order Confirmation';
require_once __DIR__ . '/../config/database.php';
session_start();
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['full_name'] ?? '';
$userRole = $_SESSION['role'] ?? '';
$userId = $_SESSION['user_id'] ?? 0;
$orderId = intval($_GET['order_id'] ?? 0);
$ref = $_GET['reference'] ?? '';
$order = null;
if ($orderId && $userId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$orderId, $userId]);
    $order = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Confirmed | EGPBooks</title>
    <link rel="stylesheet" href="/egpbooks/assets/css/style.css?v=2">
    <style>
        .confirm-wrap { max-width: 600px; margin: 40px auto; text-align: center; }
        .confirm-icon { font-size: 5rem; display: block; margin-bottom: 16px; }
        .confirm-wrap h1 { font-size: 2rem; font-weight: 900; color: var(--dark); margin: 0 0 8px; }
        .confirm-wrap p { color: var(--text-light); font-size: 1rem; margin: 0 0 6px; }
        .confirm-box { background: var(--white); border-radius: 16px; padding: 30px; border: 1px solid var(--border); margin: 30px 0; }
        .confirm-box .row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #f0f0f0; }
        .confirm-box .row:last-child { border: none; }
        .confirm-box .label { color: var(--text-light); }
        .confirm-box .value { font-weight: 700; }
        .confirm-actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
        @media (max-width: 480px) { .confirm-wrap { padding: 0 16px; } }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<main style="padding-top: 100px; padding-bottom: 60px;">
    <div class="container" style="width:70%;max-width:1200px;margin:0 auto;padding:0 20px;">
        <div class="confirm-wrap">
            <span class="confirm-icon">✅</span>
            <h1>Payment Successful!</h1>
            <p>Your order has been placed and is being processed.</p>
            <?php if ($order): ?>
            <div class="confirm-box">
                <div class="row"><span class="label">Order Number</span><span class="value"><?= htmlspecialchars($order['order_number']) ?></span></div>
                <div class="row"><span class="label">Total Paid</span><span class="value">₦<?= number_format($order['final_amount']) ?></span></div>
                <div class="row"><span class="label">Payment</span><span class="value" style="color:#228B22;">Completed</span></div>
                <div class="row"><span class="label">Reference</span><span class="value" style="font-size:0.8rem;"><?= htmlspecialchars($ref) ?></span></div>
            </div>
            <?php endif; ?>
            <div class="confirm-actions">
                <a href="/egpbooks/index.php" class="btn btn-primary btn-lg">🏠 Back to Home</a>
                <a href="/egpbooks/reader/dashboard.php" class="btn btn-outline btn-lg">📚 My Book Library</a>
            </div>
        </div>
    </div>
</main>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
</body>
</html>
