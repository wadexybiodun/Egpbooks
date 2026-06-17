<?php
$pageTitle = 'Withdrawal Requests';
require_once 'includes/auth.php';

require_once 'includes/header.php';
?>
<div class="dashboard-header"><h1>Withdrawal Requests</h1><p>Approve or reject withdrawal requests from publishers and affiliates</p></div>

<div class="filter-bar">
    <div><label>Status</label>
        <select id="wdStatus" onchange="loadWithdrawals()">
            <option value="pending">Pending</option>
            <option value="approved">Approved</option>
            <option value="paid">Paid</option>
            <option value="cancelled">Cancelled</option>
        </select>
    </div>
    <div><label>Type</label>
        <select id="wdType" onchange="loadWithdrawals()">
            <option value="">All Types</option>
            <option value="publisher">Publishers</option>
            <option value="affiliate">Affiliates</option>
        </select>
    </div>
    <button onclick="loadWithdrawals()" class="btn btn-sm btn-primary">Refresh</button>
</div>

<div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;">
    <div id="wdTableWrap">
        <div class="empty-state"><span class="empty-icon" style="font-size:2rem;">⏳</span><h3>Loading...</h3></div>
    </div>
</div>

<script>
function loadWithdrawals() {
    const wrap = document.getElementById('wdTableWrap');
    wrap.innerHTML = '<div class="empty-state"><span class="empty-icon" style="font-size:2rem;">⏳</span><h3>Loading...</h3></div>';
    const formData = new FormData();
    formData.append('action', 'get_withdrawals');
    formData.append('status', document.getElementById('wdStatus').value);
    formData.append('type', document.getElementById('wdType').value);
    fetch('/egpbooks/api/admin.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(d => {
        if (!d.success) { wrap.innerHTML = '<div class="empty-state"><h3>Error loading</h3></div>'; return; }
        if (!d.data.length) { wrap.innerHTML = '<div class="empty-state"><span class="empty-icon" style="font-size:2rem;">✅</span><h3>No withdrawals found</h3></div>'; return; }
        let html = `<div class="table-wrap"><table class="dashboard-table"><thead><tr><th>ID</th><th>Type</th><th>Entity</th><th>Owner</th><th>Amount</th><th>Status</th><th>Requested</th><th>Actions</th></tr></thead><tbody>`;
        d.data.forEach(w => {
            const isPending = w.status === 'pending';
            const actionBtns = isPending
                ? `<button onclick="approveWithdrawal(${w.id},'${w.type}')" class="btn btn-sm btn-primary">Approve</button>
                   <button onclick="rejectWithdrawal(${w.id},'${w.type}')" class="btn btn-sm btn-danger">Reject</button>`
                : w.status === 'approved'
                    ? `<span style="font-size:.8rem;color:var(--text-light);">Awaiting payment</span>`
                    : `<span style="font-size:.8rem;color:var(--text-light);">-</span>`;
            html += `<tr>
                <td style="font-size:.8rem;">#${w.id}</td>
                <td><span class="role-badge ${w.type}">${w.type === 'publisher' ? '🏪 Publisher' : '🔗 Affiliate'}</span></td>
                <td><strong style="font-size:.85rem;">${escHtml(w.entity_name)}</strong></td>
                <td style="font-size:.8rem;">${escHtml(w.owner_name)}<br><span style="font-size:.75rem;color:var(--text-light)">${escHtml(w.email)}</span></td>
                <td style="font-weight:700;color:var(--green-dark);">₦${Number(w.amount).toLocaleString()}</td>
                <td><span class="status-badge ${w.status === 'pending' ? '' : (w.status === 'approved' ? 'active' : (w.status === 'paid' ? 'active' : 'inactive'))}">${ucfirst(w.status)}</span></td>
                <td style="font-size:.8rem;color:var(--text-light);">${w.created_at ? new Date(w.created_at).toLocaleDateString() : '-'}</td>
                <td style="display:flex;gap:6px;">${actionBtns}</td>
            </tr>`;
        });
        html += '</tbody></table></div>';
        wrap.innerHTML = html;
    })
    .catch(() => { wrap.innerHTML = '<div class="empty-state"><h3>Network error</h3></div>'; });
}
function approveWithdrawal(id, type) {
    if (!confirm('Approve this withdrawal?')) return;
    apiCall('approve_withdrawal', { id, type }, d => { if (d.success) loadWithdrawals(); });
}
function rejectWithdrawal(id, type) {
    if (!confirm('Reject this withdrawal? This will refund the balance.')) return;
    apiCall('reject_withdrawal', { id, type }, d => { if (d.success) loadWithdrawals(); });
}
document.addEventListener('DOMContentLoaded', loadWithdrawals);
</script>
<?php require_once 'includes/footer.php'; ?>
