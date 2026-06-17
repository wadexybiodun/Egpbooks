<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
if (!isset($_SESSION['user_id'])) jsonResponse(['html' => '']);
$userId = $_SESSION['user_id'];
$total = getCartTotal($userId);
ob_start(); ?>
<h3>Order Summary</h3>
<div class="cart-summary-row"><span>Subtotal (<?= $total['count'] ?> items)</span><span>EGP <?= number_format($total['total'], 2) ?></span></div>
<div class="cart-summary-row"><span>Shipping</span><span style="color:var(--green-dark);">Free</span></div>
<div style="margin:15px 0;"><div style="display:flex;gap:8px;"><input type="text" id="couponCode" placeholder="Coupon code" style="flex:1;padding:10px 14px;border:2px solid #e0e0e0;border-radius:var(--radius-sm);"><button onclick="applyCoupon()" class="btn btn-sm btn-outline">Apply</button></div></div>
<div class="cart-summary-row total"><span>Total</span><span>EGP <?= number_format($total['total'], 2) ?></span></div>
<a href="/egpbooks/pages/checkout.php" class="btn btn-primary btn-lg btn-block" style="margin-top:20px;">Proceed to Checkout</a>
<?php jsonResponse(['html' => ob_get_clean()]);
