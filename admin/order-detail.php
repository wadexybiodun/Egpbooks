<?php
$pageTitle = 'Order Detail';
require_once 'includes/auth.php';

$orderId = intval($_GET['id'] ?? 0);
$stmt = $db->prepare("SELECT o.*, u.full_name, u.email, u.phone FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
$stmt->execute([$orderId]);
$order = $stmt->fetch();

require_once 'includes/header.php';
if (!$order):
?>
<div class="empty-state"><h3>Order not found</h3><a href="/egpbooks/admin/orders.php" class="btn btn-primary">Back</a></div>
<?php else:
$items = $db->prepare("SELECT * FROM order_items WHERE order_id = ?");
$items->execute([$orderId]);
$orderItems = $items->fetchAll();
?>
<div class="dashboard-header">
    <a href="/egpbooks/admin/orders.php" style="font-size:.85rem;color:var(--gold);text-decoration:none;font-weight:600;">← Back to Orders</a>
    <h1 style="margin-top:8px;">Order #<?= htmlspecialchars($order['order_number']) ?></h1>
</div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:25px;">
    <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
        <h3 style="font-size:1rem;font-weight:700;margin-bottom:15px;">Order Details</h3>
        <div class="detail-grid">
            <div class="field"><label>Order Number</label><span><?= htmlspecialchars($order['order_number']) ?></span></div>
            <div class="field"><label>Status</label><span class="status-badge <?= $order['status'] === 'delivered' ? 'active' : ($order['status'] === 'cancelled' ? 'inactive' : '') ?>"><?= ucfirst($order['status']) ?></span></div>
            <div class="field"><label>Total Amount</label><span>₦<?= number_format($order['total_amount'], 2) ?></span></div>
            <div class="field"><label>Discount</label><span>₦<?= number_format($order['discount_amount'], 2) ?></span></div>
            <div class="field"><label>Final Amount</label><span style="color:var(--green-dark);font-size:1.1rem;">₦<?= number_format($order['final_amount'], 2) ?></span></div>
            <div class="field"><label>Payment</label><span class="status-badge <?= $order['payment_status'] === 'completed' ? 'active' : ($order['payment_status'] === 'failed' ? 'inactive' : '') ?>"><?= ucfirst($order['payment_status']) ?></span></div>
            <div class="field"><label>Payment Method</label><span><?= htmlspecialchars($order['payment_method'] ?? 'N/A') ?></span></div>
            <div class="field"><label>Date</label><span><?= date('F d, Y h:i A', strtotime($order['created_at'])) ?></span></div>
        </div>
    </div>
    <div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
        <h3 style="font-size:1rem;font-weight:700;margin-bottom:15px;">Customer</h3>
        <div class="detail-grid">
            <div class="field"><label>Name</label><span><?= htmlspecialchars($order['full_name']) ?></span></div>
            <div class="field"><label>Email</label><span><?= htmlspecialchars($order['email']) ?></span></div>
            <div class="field"><label>Phone</label><span><?= htmlspecialchars($order['phone'] ?? 'N/A') ?></span></div>
        </div>
        <?php if ($order['shipping_address']): ?>
        <h3 style="font-size:1rem;font-weight:700;margin:20px 0 10px;">Shipping Address</h3>
        <p style="color:var(--text-light);font-size:.9rem;"><?= nl2br(htmlspecialchars($order['shipping_address'])) ?></p>
        <?php endif; ?>
        <?php if ($order['notes']): ?>
        <h3 style="font-size:1rem;font-weight:700;margin:20px 0 10px;">Notes</h3>
        <p style="color:var(--text-light);font-size:.9rem;"><?= nl2br(htmlspecialchars($order['notes'])) ?></p>
        <?php endif; ?>
    </div>
</div>
<div style="margin-top:25px;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
    <h3 style="font-size:1rem;font-weight:700;margin-bottom:15px;">Items</h3>
    <?php if ($orderItems): ?>
    <div class="table-wrap">
        <table class="dashboard-table">
            <thead><tr><th>Book</th><th>Qty</th><th>Price</th><th>Total</th></tr></thead>
            <tbody>
                <?php foreach ($orderItems as $item): ?>
                <tr>
                    <td><?= htmlspecialchars($item['title']) ?></td>
                    <td><?= $item['quantity'] ?></td>
                    <td>₦<?= number_format($item['price'], 2) ?></td>
                    <td><strong>₦<?= number_format($item['price'] * $item['quantity'], 2) ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<div style="margin-top:25px;background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:25px;">
    <h3 style="font-size:1rem;font-weight:700;margin-bottom:15px;">Update Status</h3>
    <form onsubmit="event.preventDefault(); updateOrderStatus(this, <?= $orderId ?>)" style="display:flex;gap:12px;flex-wrap:wrap;align-items:end;">
        <div><label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:4px;">Order Status</label>
            <select name="status" style="padding:8px 12px;border:2px solid var(--border);border-radius:6px;">
                <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                <option value="shipped" <?= $order['status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                <option value="delivered" <?= $order['status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
            </select>
        </div>
        <div><label style="font-size:.8rem;font-weight:600;display:block;margin-bottom:4px;">Payment Status</label>
            <select name="payment_status" style="padding:8px 12px;border:2px solid var(--border);border-radius:6px;">
                <option value="pending" <?= $order['payment_status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="completed" <?= $order['payment_status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                <option value="failed" <?= $order['payment_status'] === 'failed' ? 'selected' : '' ?>>Failed</option>
                <option value="refunded" <?= $order['payment_status'] === 'refunded' ? 'selected' : '' ?>>Refunded</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Update</button>
    </form>
</div>
<?php endif; ?>
<?php require_once 'includes/footer.php'; ?>
