<?php
$pageTitle = 'Checkout';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
if (!isset($_SESSION['user_id'])) {
    $query = $_GET;
    unset($query['user_id']);
    header("Location: /egpbooks/pages/login.php?redirect=" . urlencode('checkout.php?' . http_build_query($query)));
    exit;
}
$isLoggedIn = true;
$userName = $_SESSION['full_name'] ?? '';
$userRole = $_SESSION['role'] ?? '';
$userId = $_SESSION['user_id'];
$userEmail = $_SESSION['email'] ?? '';

$ref = sanitize($_GET['ref'] ?? '');
$buyNowId = (int)($_GET['buy_now'] ?? 0);
if ($buyNowId) {
    $db = getDB();
    $stmt = $db->prepare("SELECT price, discount_price, is_active FROM books WHERE id = ?");
    $stmt->execute([$buyNowId]);
    $book = $stmt->fetch();
    if ($book && $book['is_active']) {
        $stmt = $db->prepare("SELECT id FROM cart WHERE user_id = ?");
        $stmt->execute([$userId]);
        $cart = $stmt->fetch();
        if (!$cart) {
            $stmt = $db->prepare("INSERT INTO cart (user_id) VALUES (?)");
            $stmt->execute([$userId]);
            $cartId = $db->lastInsertId();
        } else $cartId = $cart['id'];
        $price = $book['discount_price'] ?: $book['price'];
        $stmt = $db->prepare("SELECT id, quantity FROM cart_items WHERE cart_id = ? AND book_id = ?");
        $stmt->execute([$cartId, $buyNowId]);
        $existing = $stmt->fetch();
        if ($existing) {
            $stmt = $db->prepare("UPDATE cart_items SET price = ? WHERE id = ?");
            $stmt->execute([$price, $existing['id']]);
        } else {
            $stmt = $db->prepare("INSERT INTO cart_items (cart_id, book_id, quantity, price, affiliate_ref) VALUES (?, ?, 1, ?, ?)");
            $stmt->execute([$cartId, $buyNowId, $price, $ref ?: null]);
        }
    }
}

$cartItems = getUserCart($userId);
$cartTotal = getCartTotal($userId);
if (!$cartItems || $cartTotal['count'] == 0) { header("Location: /egpbooks/pages/cart.php"); exit; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> | EGPBooks</title>
    <link rel="stylesheet" href="/egpbooks/assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        .checkout-header { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px; margin-bottom:30px; }
        .checkout-header h1 { font-size:1.6rem; font-weight:900; color:var(--dark); margin:0; }
        .checkout-header .count { color:var(--text-light); font-size:0.9rem; }
        .checkout-layout { display:grid; grid-template-columns:1fr 400px; gap:30px; align-items:start; }
        .checkout-items { display:flex; flex-direction:column; gap:14px; }
        .checkout-item {
            display:flex; gap:18px; background:var(--white);
            border-radius:16px; padding:20px; border:1px solid var(--border);
            box-shadow:0 2px 12px rgba(0,0,0,0.04); transition:all 0.25s;
        }
        .checkout-item:hover { border-color:var(--gold); box-shadow:0 4px 20px rgba(0,0,0,0.06); }
        .checkout-item-cover {
            width:90px; height:120px; border-radius:10px; overflow:hidden; flex-shrink:0;
            background:linear-gradient(135deg,#e8d5b7,#d4af37);
            display:flex; align-items:center; justify-content:center; font-size:2.5rem;
        }
        .checkout-item-cover img { width:100%; height:100%; object-fit:cover; }
        .checkout-item-info { flex:1; min-width:0; display:flex; flex-direction:column; gap:4px; }
        .checkout-item-title { font-size:1rem; font-weight:800; color:var(--dark); }
        .checkout-item-author { font-size:0.82rem; color:var(--text-light); font-style:italic; }
        .checkout-item-price { font-size:1.1rem; font-weight:900; color:var(--green-dark); }
        .remove-item-btn { background:none; border:1px solid #ddd; border-radius:50%; width:28px; height:28px; font-size:0.8rem; cursor:pointer; color:var(--text-light); align-self:flex-start; margin-top:4px; flex-shrink:0; display:flex; align-items:center; justify-content:center; transition:.2s; }
        .remove-item-btn:hover { background:#ff4444; color:#fff; border-color:#ff4444; }
        .checkout-summary {
            background:var(--white); border-radius:16px; padding:28px;
            border:1px solid var(--border); box-shadow:0 2px 12px rgba(0,0,0,0.04);
            position:sticky; top:100px;
        }
        .checkout-summary h3 { font-size:1.15rem; font-weight:800; margin:0 0 20px; color:var(--dark); }
        .summary-row { display:flex; justify-content:space-between; padding:10px 0; font-size:0.92rem; }
        .summary-row.border { border-bottom:1px solid #f0f0f0; }
        .summary-row .label { color:var(--text-light); }
        .summary-row .value { font-weight:700; }
        .summary-total { display:flex; justify-content:space-between; padding:16px 0 0; font-size:1.15rem; margin-top:4px; }
        .summary-total .label { font-weight:700; }
        .summary-total .value { font-weight:900; color:var(--green-dark); font-size:1.3rem; }
        .buy-now-btn {
            width:100%; padding:16px; border:none; border-radius:12px;
            font-size:1rem; font-weight:800; cursor:pointer;
            background:linear-gradient(135deg,var(--gold),var(--orange));
            color:var(--dark); transition:all 0.25s; margin-top:20px;
        }
        .buy-now-btn:hover { transform:translateY(-2px); box-shadow:0 8px 25px rgba(255,215,0,0.3); }
        .buy-now-btn:disabled { opacity:0.5; cursor:not-allowed; transform:none; box-shadow:none; }
        .toast-container { position:fixed; bottom:30px; right:30px; z-index:9999; display:flex; flex-direction:column; gap:10px; }
        .toast { padding:14px 22px; border-radius:12px; font-weight:700; font-size:0.88rem; color:#fff; box-shadow:0 8px 30px rgba(0,0,0,0.15); animation:slideIn 0.3s ease; max-width:400px; }
        .toast.success { background:#228B22; }
        .toast.error { background:#e74c3c; }
        .toast.warning { background:#f39c12; }
        .toast.info { background:#3498db; }
        @keyframes slideIn { from { transform:translateX(100px); opacity:0; } to { transform:translateX(0); opacity:1; } }
        @media (max-width:1024px) { .checkout-layout { grid-template-columns:1fr 300px; gap:20px; } }
        @media (max-width:768px) {
            .checkout-layout { grid-template-columns:1fr; }
            .checkout-summary { position:static; }
            .checkout-item { flex-wrap:wrap; }
            .checkout-item-cover { width:70px; height:95px; font-size:2rem; }
            .toast-container { left:20px; right:20px; bottom:20px; }
        }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>
<main style="padding-top:90px;padding-bottom:50px;">
    <div class="container" style="width:70%;max-width:1200px;margin:0 auto;padding:0 20px;">
        <div class="checkout-header">
            <h1>⚡ Checkout</h1>
            <span class="count"><?= count($cartItems) ?> item<?= count($cartItems) !== 1 ? 's' : '' ?></span>
        </div>
        <div class="checkout-layout">
            <div class="checkout-items">
                <?php foreach ($cartItems as $item):
                    $unitPrice = ($item['discount_price'] && $item['discount_price'] < $item['price']) ? $item['discount_price'] : $item['price'];
                    $subtotal = $unitPrice * $item['quantity'];
                    $isAffiliateItem = !empty($item['affiliate_ref']);
                ?>
                <div class="checkout-item" id="ci-<?= $item['book_id'] ?>">
                    <div class="checkout-item-cover">
                        <?php if ($item['cover_image']): ?>
                        <img src="/egpbooks/<?= htmlspecialchars($item['cover_image']) ?>" alt="">
                        <?php else: ?>📖<?php endif; ?>
                    </div>
                    <div class="checkout-item-info">
                        <span class="checkout-item-title"><?= htmlspecialchars($item['title']) ?></span>
                        <span class="checkout-item-author">by <?= htmlspecialchars($item['author']) ?></span>
                        <span class="checkout-item-price">₦<?= number_format($subtotal) ?></span>
                        <div style="display:flex;align-items:center;gap:8px;margin-top:4px;">
                            <span style="font-size:0.82rem;color:var(--text-light);">Qty: <?= $item['quantity'] ?></span>
                            <?php if ($isAffiliateItem): ?>
                            <span style="font-size:0.72rem;background:rgba(255,215,0,.15);color:#b8960f;padding:2px 10px;border-radius:20px;font-weight:600;">🔗 Affiliate</span>
                            <?php else: ?>
                            <span style="font-size:0.72rem;background:rgba(0,0,0,.05);color:var(--text-light);padding:2px 10px;border-radius:20px;font-weight:500;">Direct</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <button class="remove-item-btn" onclick="removeCheckoutItem(<?= $item['book_id'] ?>, this)" title="Remove item">✕</button>
                </div>
                <?php endforeach; ?>
            </div>
            <div>
                <div class="checkout-summary">
                    <h3>🧾 Order Summary</h3>
                    <?php foreach ($cartItems as $item):
                        $unitPrice = ($item['discount_price'] && $item['discount_price'] < $item['price']) ? $item['discount_price'] : $item['price'];
                    ?>
                    <div class="summary-row border">
                        <span><?= htmlspecialchars($item['title']) ?> × <?= $item['quantity'] ?></span>
                        <span>₦<?= number_format($unitPrice * $item['quantity']) ?></span>
                    </div>
                    <?php endforeach; ?>
                    <div class="summary-row border">
                        <span class="label">Subtotal</span>
                        <span class="value">₦<?= number_format($cartTotal['total']) ?></span>
                    </div>
                    <div class="summary-total">
                        <span class="label">Total</span>
                        <span class="value">₦<?= number_format($cartTotal['total']) ?></span>
                    </div>
                    <button class="buy-now-btn" id="buyNowBtn" onclick="buyNow()">⚡ Buy Now</button>
                </div>
            </div>
        </div>
    </div>
</main>
<script src="https://js.paystack.co/v1/inline.js"></script>
<script>
var toastContainer = document.createElement('div');
toastContainer.className = 'toast-container';
document.body.appendChild(toastContainer);

function showToast(msg, type) {
    var t = document.createElement('div');
    t.className = 'toast ' + (type || 'info');
    t.textContent = msg;
    toastContainer.appendChild(t);
    setTimeout(function(){ t.style.opacity='0'; t.style.transition='opacity 0.3s'; setTimeout(function(){ t.remove(); },300); }, 3000);
}

function buyNow() {
    var btn = document.getElementById('buyNowBtn');
    btn.disabled = true;
    btn.innerHTML = '⏳ Processing...';
    fetch('/egpbooks/ajax/process-paystack.php', {method:'POST'})
    .then(function(r){ return r.json(); })
    .then(function(d){
        if (!d.success) {
            showToast(d.message || 'Failed', 'error');
            btn.disabled = false;
            btn.innerHTML = '⚡ Buy Now';
            return;
        }
        var handler = PaystackPop.setup({
            key: '<?= PAYSTACK_PUBLIC_KEY ?>',
            email: d.email,
            amount: d.amount,
            ref: d.reference,
            currency: 'NGN',
            callback: function(response){
                window.location.href = '/egpbooks/ajax/verify-paystack.php?reference=' + response.reference;
            },
            onClose: function(){
                showToast('Payment cancelled', 'warning');
                btn.disabled = false;
                btn.innerHTML = '⚡ Buy Now';
            }
        });
        handler.openIframe();
    })
    .catch(function(){
        btn.disabled = false;
        btn.innerHTML = '⚡ Buy Now';
        showToast('Network error', 'error');
    });
}

function removeCheckoutItem(bookId, btn) {
    if (!confirm('Remove this item from cart?')) return;
    btn.disabled = true;
    btn.innerHTML = '⏳';
    fetch('/egpbooks/ajax/add-to-cart.php',{method:'POST',body:new URLSearchParams({book_id:bookId,action:'remove'})})
    .then(function(r){return r.json()})
    .then(function(d){
        if (d.success) {
            var el = document.getElementById('ci-' + bookId);
            if (el) { el.style.transition='opacity 0.3s'; el.style.opacity='0'; setTimeout(function(){ location.reload(); },350); }
        } else { btn.disabled=false; btn.innerHTML='✕'; showToast(d.message||'Failed','error'); }
    })
    .catch(function(){ btn.disabled=false; btn.innerHTML='✕'; showToast('Network error','error'); });
}
</script>
