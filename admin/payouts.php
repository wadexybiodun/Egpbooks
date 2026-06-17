<?php
$pageTitle = 'Payout Management';
require_once 'includes/auth.php';

require_once 'includes/header.php';
?>
<div class="dashboard-header"><h1>Payout Management</h1><p>Manage approved payouts and mark them as paid</p></div>

<div class="filter-bar">
    <div><label>Status</label>
        <select id="poStatus" onchange="loadPayouts()">
            <option value="approved">Approved (Pending Payment)</option>
            <option value="paid">Paid</option>
            <option value="pending">Pending</option>
            <option value="cancelled">Cancelled</option>
        </select>
    </div>
    <div><label>Type</label>
        <select id="poType" onchange="loadPayouts()">
            <option value="">All Types</option>
            <option value="publisher">Publishers</option>
            <option value="affiliate">Affiliates</option>
        </select>
    </div>
    <button onclick="loadPayouts()" class="btn btn-sm btn-primary">Refresh</button>
</div>

<div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;">
    <div id="poTableWrap">
        <div class="empty-state"><span class="empty-icon" style="font-size:2rem;">⏳</span><h3>Loading...</h3></div>
    </div>
</div>

<script>
function loadPayouts() {
    const wrap = document.getElementById('poTableWrap');
    wrap.innerHTML = '<div class="empty-state"><span class="empty-icon" style="font-size:2rem;">⏳</span><h3>Loading...</h3></div>';
    const formData = new FormData();
    formData.append('action', 'get_payouts');
    formData.append('status', document.getElementById('poStatus').value);
    formData.append('type', document.getElementById('poType').value);
    fetch('/egpbooks/api/admin.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(d => {
        if (!d.success) { wrap.innerHTML = '<div class="empty-state"><h3>Error loading</h3></div>'; return; }
        if (!d.data.length) { wrap.innerHTML = '<div class="empty-state"><span class="empty-icon" style="font-size:2rem;">✅</span><h3>No payouts found</h3></div>'; return; }
        const totalAmount = d.data.reduce((s, p) => s + Number(p.amount), 0);
        let html = `<p style="font-size:.9rem;margin-bottom:15px;">Showing <strong>${d.data.length}</strong> payout(s) — Total: <strong style="color:var(--green-dark);">₦${totalAmount.toLocaleString()}</strong></p>`;
        html += `<div class="table-wrap"><table class="dashboard-table"><thead><tr><th>ID</th><th>Type</th><th>Entity</th><th>Amount</th><th>Status</th><th>Requested</th><th>Processed</th><th>Actions</th></tr></thead><tbody>`;
        d.data.forEach(p => {
            const isApproved = p.status === 'approved';
            const actionBtn = isApproved
                ? `<button onclick="markPaid(${p.id},'${p.type}')" class="btn btn-sm btn-primary">✓ Mark Paid</button>`
                : `<span style="font-size:.8rem;color:var(--text-light);">-</span>`;
            html += `<tr>
                <td style="font-size:.8rem;">#${p.id}</td>
                <td><span class="role-badge ${p.type}">${p.type === 'publisher' ? '🏪 Publisher' : '🔗 Affiliate'}</span></td>
                <td><strong style="font-size:.85rem;">${escHtml(p.entity_name)}</strong><br><span style="font-size:.75rem;color:var(--text-light);">${escHtml(p.owner_name)}</span></td>
                <td style="font-weight:700;color:var(--green-dark);">₦${Number(p.amount).toLocaleString()}</td>
                <td><span class="status-badge ${p.status === 'paid' ? 'active' : (p.status === 'approved' ? 'active' : (p.status === 'cancelled' ? 'inactive' : ''))}">${ucfirst(p.status)}</span></td>
                <td style="font-size:.8rem;color:var(--text-light);">${p.created_at ? new Date(p.created_at).toLocaleDateString() : '-'}</td>
                <td style="font-size:.8rem;color:var(--text-light);">${p.processed_at ? new Date(p.processed_at).toLocaleDateString() : '-'}</td>
                <td>${actionBtn}</td>
            </tr>`;
        });
        html += '</tbody></table></div>';
        wrap.innerHTML = html;
    })
    .catch(() => { wrap.innerHTML = '<div class="empty-state"><h3>Network error</h3></div>'; });
}
function markPaid(id, type) {
    if (!confirm('Mark this payout as paid?')) return;
    apiCall('mark_payout_paid', { id, type }, d => { if (d.success) loadPayouts(); });
}
document.addEventListener('DOMContentLoaded', loadPayouts);
</script>
<?php require_once 'includes/footer.php'; ?>
