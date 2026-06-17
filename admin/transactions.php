<?php
$pageTitle = 'Transactions';
require_once 'includes/auth.php';

require_once 'includes/header.php';
?>
<div class="dashboard-header"><h1>All Transactions</h1><p>View all financial transactions across the platform</p></div>

<div style="margin-bottom:20px;display:flex;gap:15px;flex-wrap:wrap;">
    <button onclick="loadTransactions()" class="btn btn-sm btn-primary">Refresh</button>
    <button onclick="exportTransactions()" class="btn btn-sm btn-outline">📥 Export CSV</button>
</div>

<div style="background:var(--white);border-radius:var(--radius);box-shadow:var(--shadow);padding:20px;">
    <div id="txTableWrap">
        <div class="empty-state"><span class="empty-icon" style="font-size:2rem;">⏳</span><h3>Loading...</h3></div>
    </div>
    <div id="txPagination" class="pagination" style="margin-top:20px;"></div>
</div>

<script>
let txCurrentPage = 1;
function loadTransactions(page) {
    txCurrentPage = page || txCurrentPage;
    const wrap = document.getElementById('txTableWrap');
    wrap.innerHTML = '<div class="empty-state"><span class="empty-icon" style="font-size:2rem;">⏳</span><h3>Loading...</h3></div>';
    const formData = new FormData();
    formData.append('action', 'get_transactions');
    formData.append('page', txCurrentPage);
    fetch('/egpbooks/api/admin.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(d => {
        if (!d.success) { wrap.innerHTML = '<div class="empty-state"><h3>Error loading</h3></div>'; return; }
        if (!d.data.length) { wrap.innerHTML = '<div class="empty-state"><span class="empty-icon" style="font-size:2rem;">📭</span><h3>No transactions found</h3></div>'; return; }
        let total = 0;
        let html = `<p style="font-size:.9rem;margin-bottom:15px;">Showing page <strong>${d.page}</strong> of <strong>${d.pages}</strong> — <strong>${d.total}</strong> transaction(s) total</p>`;
        html += `<div class="table-wrap"><table class="dashboard-table"><thead><tr><th>Ref</th><th>Party</th><th>Type</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody>`;
        d.data.forEach(t => {
            total += Number(t.amount);
            const typeLabels = { sale: '💵 Sale', publisher_payout: '🏪 Publisher Payout', affiliate_payout: '🔗 Affiliate Payout', coupon: '🎟️ Coupon' };
            const typeClass = { sale: 'active', publisher_payout: '', affiliate_payout: '', coupon: '' };
            html += `<tr>
                <td style="font-size:.8rem;"><strong>${escHtml(t.ref)}</strong></td>
                <td style="font-size:.85rem;">${escHtml(t.party || '-')}</td>
                <td><span class="status-badge ${typeClass[t.tx_type] || ''}">${typeLabels[t.tx_type] || t.tx_type}</span></td>
                <td style="font-weight:700;color:var(--green-dark);">₦${Number(t.amount).toLocaleString()}</td>
                <td><span class="status-badge ${t.status === 'completed' || t.status === 'paid' ? 'active' : (t.status === 'pending' ? '' : (t.status === 'cancelled' || t.status === 'failed' ? 'inactive' : ''))}">${ucfirst(t.status)}</span></td>
                <td style="font-size:.8rem;color:var(--text-light);">${t.date ? new Date(t.date).toLocaleDateString() : '-'}</td>
            </tr>`;
        });
        html += `</tbody></table></div>`;
        html += `<p style="text-align:right;font-weight:700;margin-top:15px;font-size:1rem;">Grand Total: ₦${total.toLocaleString()}</p>`;
        wrap.innerHTML = html;
        if (d.pages > 1) {
            let pg = '<div class="pagination">';
            for (let i = 1; i <= d.pages; i++) {
                pg += `<a href="#" onclick="loadTransactions(${i});return false;" class="${i === d.page ? 'active' : ''}">${i}</a>`;
            }
            pg += '</div>';
            document.getElementById('txPagination').innerHTML = pg;
        } else {
            document.getElementById('txPagination').innerHTML = '';
        }
    })
    .catch(() => { wrap.innerHTML = '<div class="empty-state"><h3>Network error</h3></div>'; });
}
function exportTransactions() {
    showLoading('Generating CSV...');
    const formData = new FormData();
    formData.append('action', 'export_csv');
    formData.append('export_type', 'transactions');
    fetch('/egpbooks/api/admin.php', { method: 'POST', body: formData })
    .then(r => {
        if (!r.ok) throw new Error('Export failed');
        return r.blob();
    })
    .then(blob => {
        hideLoading();
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a'); a.href = url; a.download = 'transactions_export.csv'; a.click();
        URL.revokeObjectURL(url);
    })
    .catch(e => { hideLoading(); showToast('Export error: ' + e.message, 'error'); });
}
document.addEventListener('DOMContentLoaded', () => loadTransactions(1));
</script>
<?php require_once 'includes/footer.php'; ?>
