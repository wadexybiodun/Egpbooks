<?php
$pageTitle = 'Shopping Cart';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
$isLoggedIn = isset($_SESSION['user_id']);
$userName = $_SESSION['full_name'] ?? '';
$userRole = $_SESSION['role'] ?? '';
$userId = $_SESSION['user_id'] ?? 0;
$cartItems = [];
$cartTotal = 0;
$cartId = 0;
$appliedCoupon = $_SESSION['applied_coupon'] ?? null;
$couponDiscount = 0;
if ($isLoggedIn) {
    try {
        $db = getDB();
        $stmt = $db->prepare("SELECT id as cart_id FROM cart WHERE user_id = ?");
        $stmt->execute([$userId]);
        $cart = $stmt->fetch();
        if ($cart) {
            $cartId = $cart['cart_id'];
            $stmt = $db->prepare("SELECT ci.id, ci.book_id, ci.quantity, ci.price, ci.affiliate_ref, b.title, b.author, b.cover_image, b.slug, b.discount_price FROM cart_items ci JOIN books b ON ci.book_id = b.id WHERE ci.cart_id = ?");
            $stmt->execute([$cartId]);
            $cartItems = $stmt->fetchAll();
            $total = 0;
            foreach ($cartItems as $item) {
                $unitPrice = ($item['discount_price'] && $item['discount_price'] < $item['price']) ? $item['discount_price'] : $item['price'];
                $total += $unitPrice * $item['quantity'];
            }
            $cartTotal = $total;
        }
        if ($appliedCoupon) {
            if ($appliedCoupon['type'] === 'percentage') {
                $couponDiscount = $cartTotal * ($appliedCoupon['value'] / 100);
                if ($couponDiscount > $cartTotal) $couponDiscount = $cartTotal;
            } else {
                $couponDiscount = min($appliedCoupon['value'], $cartTotal);
            }
            $appliedCoupon['discount'] = $couponDiscount;
            $_SESSION['applied_coupon']['discount'] = $couponDiscount;
        }
    } catch (Exception $e) { $cartItems = []; }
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
        * { box-sizing: border-box; }
        .cart-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px; margin-bottom: 30px; }
        .cart-header h1 { font-size: 1.6rem; font-weight: 900; color: var(--dark); margin: 0; }
        .cart-header .count { color: var(--text-light); font-size: 0.9rem; }

        .cart-layout { display: grid; grid-template-columns: 1fr 360px; gap: 30px; align-items: start; }

        .cart-items { display: flex; flex-direction: column; gap: 14px; }
        .cart-item {
            display: flex; gap: 18px; background: var(--white);
            border-radius: 16px; padding: 20px; border: 1px solid var(--border);
            box-shadow: 0 2px 12px rgba(0,0,0,0.04); transition: all 0.25s;
        }
        .cart-item:hover { border-color: var(--gold); box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
        .cart-item-cover {
            width: 90px; height: 120px; border-radius: 10px; overflow: hidden; flex-shrink: 0;
            background: linear-gradient(135deg, #e8d5b7, #d4af37);
            display: flex; align-items: center; justify-content: center; font-size: 2.5rem;
            text-decoration: none;
        }
        .cart-item-cover img { width: 100%; height: 100%; object-fit: cover; }
        .cart-item-info { flex: 1; min-width: 0; display: flex; flex-direction: column; gap: 4px; }
        .cart-item-title {
            font-size: 1rem; font-weight: 800; color: var(--dark);
            text-decoration: none; display: -webkit-box; -webkit-line-clamp: 1; -webkit-box-orient: vertical; overflow: hidden;
        }
        .cart-item-title:hover { color: var(--gold); }
        .cart-item-author { font-size: 0.82rem; color: var(--text-light); font-style: italic; }
        .cart-item-price { font-size: 1.1rem; font-weight: 900; color: var(--green-dark); }
        .cart-item-actions {
            display: flex; align-items: center; gap: 12px; margin-top: 6px;
        }
        .cart-item-actions select {
            padding: 6px 10px; border: 2px solid var(--border); border-radius: 8px;
            font-size: 0.85rem; font-weight: 600; background: var(--white);
        }
        .cart-item-actions select:focus { outline: none; border-color: var(--gold); }
        .cart-item-actions .remove-btn {
            padding: 6px 14px; border-radius: 8px; font-size: 0.8rem; font-weight: 700;
            border: 2px solid #e74c3c; color: #e74c3c; background: transparent;
            cursor: pointer; transition: all 0.2s; margin-left: auto;
        }
        .cart-item-actions .remove-btn:hover { background: #e74c3c; color: #fff; }

        .cart-summary {
            background: var(--white); border-radius: 16px; padding: 28px;
            border: 1px solid var(--border); box-shadow: 0 2px 12px rgba(0,0,0,0.04);
            position: sticky; top: 100px;
        }
        .cart-summary h3 { font-size: 1.15rem; font-weight: 800; margin: 0 0 20px; color: var(--dark); }
        .summary-row {
            display: flex; justify-content: space-between; padding: 10px 0;
            font-size: 0.92rem;
        }
        .summary-row.border { border-bottom: 1px solid #f0f0f0; }
        .summary-row .label { color: var(--text-light); }
        .summary-row .value { font-weight: 700; }
        .summary-total {
            display: flex; justify-content: space-between; padding: 16px 0 0;
            font-size: 1.15rem; margin-top: 4px;
        }
        .summary-total .label { font-weight: 700; }
        .summary-total .value { font-weight: 900; color: var(--green-dark); font-size: 1.3rem; }

        .checkout-btn {
            width: 100%; padding: 16px; border: none; border-radius: 12px;
            font-size: 1rem; font-weight: 800; cursor: pointer;
            background: linear-gradient(135deg, var(--gold), var(--orange));
            color: var(--dark); transition: all 0.25s; margin-top: 20px;
            display: flex; align-items: center; justify-content: center; gap: 8px;
        }
        .checkout-btn:hover { transform: translateY(-2px); box-shadow: 0 8px 25px rgba(255,215,0,0.3); }
        .checkout-btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; box-shadow: none; }

        .cart-empty {
            text-align: center; padding: 80px 20px; background: var(--white);
            border-radius: 16px; border: 1px solid var(--border);
        }
        .cart-empty .empty-icon { font-size: 5rem; display: block; margin-bottom: 16px; }
        .cart-empty h2 { font-size: 1.5rem; font-weight: 800; color: var(--dark); margin: 0 0 8px; }
        .cart-empty p { color: var(--text-light); margin: 0 0 24px; }

        .toast-container {
            position: fixed; bottom: 30px; right: 30px; z-index: 9999;
            display: flex; flex-direction: column; gap: 10px;
        }
        .toast {
            padding: 14px 22px; border-radius: 12px; font-weight: 700; font-size: 0.88rem;
            color: #fff; box-shadow: 0 8px 30px rgba(0,0,0,0.15);
            animation: slideIn 0.3s ease; max-width: 400px;
        }
        .toast.success { background: #228B22; }
        .toast.error { background: #e74c3c; }
        .toast.warning { background: #f39c12; }
        .toast.info { background: #3498db; }
        @keyframes slideIn { from { transform: translateX(100px); opacity: 0; } to { transform: translateX(0); opacity: 1; } }

        .footer {
            background: var(--dark); color: rgba(255,255,255,0.8);
            padding: 60px 0 0; margin-top: 60px;
        }
        .footer-grid {
            display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 40px;
            padding-bottom: 40px; border-bottom: 1px solid rgba(255,255,255,0.08);
        }
        .footer-brand h3 { font-size: 1.5rem; font-weight: 900; color: #fff; margin: 0 0 14px; }
        .footer-brand p { font-size: 0.88rem; line-height: 1.6; opacity: 0.7; margin: 0 0 20px; }
        .footer-social { display: flex; gap: 10px; }
        .footer-social a {
            width: 40px; height: 40px; border-radius: 50%;
            background: rgba(255,255,255,0.06);
            display: flex; align-items: center; justify-content: center;
            font-size: 1.1rem; transition: all 0.25s; text-decoration: none;
        }
        .footer-social a:hover { background: var(--gold); transform: translateY(-3px); }
        .footer h4 {
            font-size: 0.85rem; font-weight: 800; text-transform: uppercase;
            letter-spacing: 1px; color: var(--gold); margin: 0 0 18px;
        }
        .footer-links { list-style: none; padding: 0; margin: 0; display: flex; flex-direction: column; gap: 10px; }
        .footer-links a {
            font-size: 0.88rem; color: rgba(255,255,255,0.6);
            transition: all 0.2s; text-decoration: none;
        }
        .footer-links a:hover { color: var(--gold); padding-left: 4px; }
        .footer-bottom {
            display: flex; justify-content: space-between; align-items: center;
            padding: 24px 0; font-size: 0.82rem; opacity: 0.5;
        }
        .payment-icons { display: flex; gap: 12px; font-size: 1.2rem; }

        @media (max-width: 1024px) { .cart-layout { grid-template-columns: 1fr 300px; gap: 20px; } }
        @media (max-width: 768px) {
            .cart-layout { grid-template-columns: 1fr; }
            .cart-summary { position: static; }
            .cart-item { flex-wrap: wrap; }
            .cart-item-cover { width: 70px; height: 95px; font-size: 2rem; }
            .cart-item-actions { flex-wrap: wrap; }
            .cart-item-actions .remove-btn { margin-left: 0; }
            .footer-grid { grid-template-columns: 1fr 1fr; gap: 30px; }
            .footer-brand { grid-column: 1 / -1; }
            .footer-bottom { flex-direction: column; gap: 10px; text-align: center; }
            .toast-container { left: 20px; right: 20px; bottom: 20px; }
        }
        @media (max-width: 480px) {
            .cart-header h1 { font-size: 1.3rem; }
            .footer-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/../includes/navbar.php'; ?>

<main style="padding-top: 90px; padding-bottom: 50px;">
    <div class="container" style="width:70%;max-width:1200px;margin:0 auto;padding:0 20px;">

        <?php if (!isset($_SESSION['user_id'])): ?>
        <div class="cart-empty">
            <span class="empty-icon">🔒</span>
            <h2>Please log in</h2>
            <p>You need to be logged in to view your cart.</p>
            <a href="/egpbooks/pages/login.php?redirect=cart.php" class="btn btn-primary btn-lg">Log In</a>
        </div>

        <?php elseif (!$cartItems): ?>
        <div class="cart-empty">
            <span class="empty-icon">🛒</span>
            <h2>Your cart is empty</h2>
            <p>Browse our collection and add some books!</p>
            <a href="/egpbooks/pages/books.php" class="btn btn-primary btn-lg">Browse Books</a>
        </div>

        <?php else: ?>
        <div class="cart-header">
            <h1>🛒 Shopping Cart</h1>
            <span class="count"><?= count($cartItems) ?> item<?= count($cartItems) !== 1 ? 's' : '' ?></span>
        </div>

        <div class="cart-layout">
            <div class="cart-items">
                <?php foreach ($cartItems as $item):
                    $unitPrice = ($item['discount_price'] && $item['discount_price'] < $item['price']) ? $item['discount_price'] : $item['price'];
                    $subtotal = $unitPrice * $item['quantity'];
                    $isAffiliateItem = !empty($item['affiliate_ref']);
                ?>
                <div class="cart-item" data-item-id="<?= $item['id'] ?>">
                    <a href="/egpbooks/pages/book-details.php?id=<?= $item['book_id'] ?>" class="cart-item-cover">
                        <?php if ($item['cover_image']): ?>
                        <img src="/egpbooks/<?= htmlspecialchars($item['cover_image']) ?>" alt="">
                        <?php else: ?>📖<?php endif; ?>
                    </a>
                    <div class="cart-item-info">
                        <a href="/egpbooks/pages/book-details.php?id=<?= $item['book_id'] ?>" class="cart-item-title"><?= htmlspecialchars($item['title']) ?></a>
                        <span class="cart-item-author">by <?= htmlspecialchars($item['author']) ?></span>
                        <span class="cart-item-price">₦<?= number_format($subtotal) ?></span>
                        <span style="font-size:0.72rem;<?= $isAffiliateItem ? 'background:rgba(255,215,0,.15);color:#b8960f;' : 'background:rgba(0,0,0,.05);color:var(--text-light);' ?>padding:2px 10px;border-radius:20px;font-weight:600;display:inline-block;width:fit-content;"><?= $isAffiliateItem ? '🔗 Affiliate' : 'Direct' ?></span>
                        <div class="cart-item-actions">
                            <label style="font-size:0.82rem;font-weight:600;">Qty:</label>
                            <select onchange="updateQuantity(<?= $item['id'] ?>, this.value)">
                                <?php for ($i = 1; $i <= 10; $i++): ?>
                                <option value="<?= $i ?>" <?= $i === (int)$item['quantity'] ? 'selected' : '' ?>><?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                            <button class="remove-btn" onclick="removeItem(<?= $item['id'] ?>, this)">✕ Remove</button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="cart-summary">
                <h3>Order Summary</h3>
                <div class="summary-row border">
                    <span class="label">Subtotal</span>
                    <span class="value">₦<?= number_format($cartTotal) ?></span>
                </div>
                <div class="summary-row border">
                    <span class="label">Shipping</span>
                    <span class="value">₦0</span>
                </div>

                <div id="couponSection" style="padding:14px 0;border-bottom:1px solid #f0f0f0;">
                    <?php if ($appliedCoupon): ?>
                    <div style="display:flex;justify-content:space-between;align-items:center;">
                        <div>
                            <span style="font-size:0.8rem;font-weight:700;color:var(--green-dark);">🎟️ <?= htmlspecialchars($appliedCoupon['code']) ?></span>
                            <span style="font-size:0.75rem;color:var(--green);display:block;margin-top:2px;">−₦<?= number_format($couponDiscount) ?></span>
                        </div>
                        <button onclick="removeCoupon()" style="background:none;border:none;color:#e74c3c;cursor:pointer;font-size:0.8rem;font-weight:600;">✕ Remove</button>
                    </div>
                    <?php else: ?>
                    <div style="display:flex;gap:8px;">
                        <input type="text" id="couponCodeInput" placeholder="Coupon code" style="flex:1;padding:10px 12px;border:2px solid var(--border);border-radius:8px;font-size:0.82rem;font-weight:500;text-transform:uppercase;" oninput="this.value=this.value.toUpperCase()">
                        <button onclick="applyCoupon()" id="couponApplyBtn" class="btn btn-sm btn-outline" style="padding:10px 16px;font-size:0.82rem;">Apply</button>
                    </div>
                    <div id="couponMessage" style="font-size:0.78rem;margin-top:6px;display:none;"></div>
                    <?php endif; ?>
                </div>

                <div class="summary-total">
                    <span class="label">Total</span>
                    <span class="value">₦<?= number_format($cartTotal - $couponDiscount) ?></span>
                </div>
                <button class="checkout-btn" id="checkoutBtn" onclick="payWithPaystack()">
                    Pay Now
                </button>
                <p style="font-size:0.75rem;color:var(--text-light);text-align:center;margin:12px 0 0;">Secured by Paystack 🔒</p>
            </div>
        </div>
        <?php endif; ?>

    </div>
</main>

<div class="toast-container" id="toastContainer"></div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

<script src="https://js.paystack.co/v1/inline.js"></script>
<script>
function showToast(msg, type) {
    var c = document.getElementById('toastContainer');
    var t = document.createElement('div');
    t.className = 'toast ' + (type || 'info');
    t.textContent = msg;
    c.appendChild(t);
    setTimeout(function(){ t.style.opacity='0'; t.style.transition='opacity 0.3s'; setTimeout(function(){ t.remove(); }, 300); }, 3000);
}

function updateQuantity(itemId, qty) {
    fetch('/egpbooks/ajax/update-cart-item.php',{method:'POST',body:new URLSearchParams({item_id:itemId, quantity:qty})})
    .then(r=>r.json()).then(d=>{ if(d.success) location.reload(); else showToast(d.message||'Failed','error'); })
    .catch(function(){ showToast('Network error','error'); });
}

function removeItem(itemId, btn) {
    if (!confirm('Remove this item from cart?')) return;
    fetch('/egpbooks/ajax/remove-cart-item.php',{method:'POST',body:new URLSearchParams({item_id:itemId})})
    .then(r=>r.json()).then(d=>{ if(d.success){ btn.closest('.cart-item').remove(); showToast('Item removed','info'); updateCartCount(); if(!document.querySelector('.cart-item')) location.reload(); } else showToast(d.message||'Failed','error'); })
    .catch(function(){ showToast('Network error','error'); });
}

function updateCartCount() {
    fetch('/egpbooks/ajax/cart-count.php').then(r=>r.json()).then(d=>{
        document.querySelectorAll('.cart-count').forEach(function(el){ el.textContent=d.count; el.style.display=d.count>0?'inline':'none'; });
    }).catch(function(){});
}

function payWithPaystack() {
    var btn = document.getElementById('checkoutBtn');
    btn.disabled = true; btn.innerHTML = '⏳ Processing...';
    fetch('/egpbooks/ajax/process-paystack.php',{method:'POST'})
    .then(r=>r.json()).then(function(d){
        if(!d.success){ showToast(d.message||'Failed','error'); btn.disabled=false; btn.innerHTML='Pay Now'; return; }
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
                showToast('Payment cancelled','warning');
                btn.disabled=false; btn.innerHTML='Pay Now';
            }
        });
        handler.openIframe();
    }).catch(function(e){
        showToast('Network error','error');
        btn.disabled=false; btn.innerHTML='Pay Now';
    });
}

function applyCoupon() {
    var code = document.getElementById('couponCodeInput').value.trim();
    var btn = document.getElementById('couponApplyBtn');
    var msg = document.getElementById('couponMessage');
    if (!code) { msg.style.display='block'; msg.style.color='#e74c3c'; msg.textContent='Please enter a coupon code'; return; }
    btn.disabled = true; btn.textContent = '...';
    fetch('/egpbooks/ajax/apply-coupon.php',{method:'POST',body:new URLSearchParams({code:code})})
    .then(function(r){ return r.json(); })
    .then(function(d){
        if (d.success) { showToast(d.message, 'success'); location.reload(); }
        else { msg.style.display='block'; msg.style.color='#e74c3c'; msg.textContent=d.message; }
        btn.disabled = false; btn.textContent = 'Apply';
    })
    .catch(function(){ btn.disabled=false; btn.textContent='Apply'; showToast('Network error','error'); });
}

function removeCoupon() {
    fetch('/egpbooks/ajax/apply-coupon.php',{method:'POST',body:new URLSearchParams({action:'remove'})})
    .then(function(r){ return r.json(); })
    .then(function(d){
        if (d.success) { showToast('Coupon removed', 'info'); location.reload(); }
        else showToast(d.message||'Failed','error');
    })
    .catch(function(){ showToast('Network error','error'); });
}

document.addEventListener('DOMContentLoaded', function(){
    if (document.querySelector('.cart-count')) updateCartCount();
});
</script>

</body>
</html>
