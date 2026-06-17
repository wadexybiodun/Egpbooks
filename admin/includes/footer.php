    </div>
</main>

<script>
function toggleSidebar() {
    document.getElementById('dashboardSidebar').classList.toggle('open');
    document.getElementById('sidebarOverlay').classList.toggle('show');
}
function showLoading(msg) { const d = document.createElement('div'); d.id='loadingOverlay'; d.style.cssText='position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,.5);display:flex;align-items:center;justify-content:center;z-index:9999;'; d.innerHTML='<div style="background:#fff;padding:30px 40px;border-radius:12px;text-align:center;"><div class="spinner" style="width:32px;height:32px;border:3px solid #f0f0f0;border-top-color:#000;border-radius:50%;animation:spin .8s linear infinite;margin:0 auto 12px;"></div><p style="font-size:.9rem;font-weight:600;">'+(msg||'Loading...')+'</p></div>'; document.body.appendChild(d); }
function hideLoading() { const d = document.getElementById('loadingOverlay'); if (d) d.remove(); }
function showToast(msg, type) {
    const t = document.createElement('div'); t.style.cssText='position:fixed;bottom:20px;right:20px;padding:12px 20px;border-radius:8px;color:#fff;font-weight:600;font-size:.85rem;z-index:99999;box-shadow:0 4px 12px rgba(0,0,0,.2);animation:slideUp .3s ease;background:'+(type==='error'?'#e74c3c':'#228B22')+';'; t.textContent=msg;
    document.body.appendChild(t);
    setTimeout(() => { t.style.opacity='0'; t.style.transition='opacity .3s'; setTimeout(() => t.remove(), 300); }, 3000);
}
function apiCall(action, data, callback) {
    showLoading('Processing...');
    const formData = new FormData();
    formData.append('action', action);
    Object.keys(data).forEach(k => formData.append(k, data[k]));
    fetch('/egpbooks/api/admin.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(d => {
        hideLoading();
        if (d.success) showToast(d.message, 'success');
        else showToast(d.message || 'Error', 'error');
        if (callback) callback(d);
    })
    .catch(e => { hideLoading(); showToast('Network error', 'error'); });
}
function logoutUser() {
    showLoading();
    fetch('/egpbooks/api/auth.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'action=logout' })
    .then(() => { window.location.href = '/egpbooks/admin/login.php'; })
    .catch(() => { window.location.href = '/egpbooks/admin/login.php'; });
}
// Common admin actions
function toggleUserStatus(id, current) {
    if (!confirm('Are you sure you want to ' + (current ? 'suspend' : 'activate') + ' this user?')) return;
    apiCall('toggle_user_status', { user_id: id }, function(d) { if (d.success) location.reload(); });
}
function toggleBookStatus(id, current) {
    if (!confirm('Are you sure you want to ' + (current ? 'deactivate' : 'activate') + ' this book?')) return;
    apiCall('toggle_book_status', { book_id: id }, function(d) { if (d.success) location.reload(); });
}
function toggleCategory(id, current) {
    apiCall('toggle_category', { category_id: id }, function(d) { if (d.success) location.reload(); });
}
function deleteCategory(id) {
    if (!confirm('Delete this category?')) return;
    apiCall('delete_category', { category_id: id }, function(d) { if (d.success) location.reload(); });
}
function togglePublisherVerification(id, current) {
    apiCall('toggle_publisher_verification', { publisher_id: id }, function(d) { if (d.success) location.reload(); });
}
function approveReview(id) {
    apiCall('approve_review', { review_id: id }, function(d) { if (d.success) location.reload(); });
}
function deleteReview(id) {
    if (!confirm('Delete this review?')) return;
    apiCall('delete_review', { review_id: id }, function(d) { if (d.success) location.reload(); });
}
function deleteCoupon(id) {
    if (!confirm('Delete this coupon?')) return;
    apiCall('delete_coupon', { coupon_id: id }, function(d) { if (d.success) location.reload(); });
}
function updateUser(form, id) {
    const data = { user_id: id, full_name: form.full_name.value, email: form.email.value, phone: form.phone.value, role: form.role.value };
    if (form.password.value) data.password = form.password.value;
    apiCall('update_user', data, function(d) { if (d.success) location.reload(); });
}
function updatePublisher(form, id) {
    apiCall('update_publisher', { publisher_id: id, name: form.name.value, slug: form.slug.value, description: form.description.value, commission_rate: form.commission_rate.value, website: form.website.value }, function(d) { if (d.success) location.reload(); });
}
function adminEditBook(form, id) {
    const cats = Array.from(form.querySelectorAll('input[name="categories[]"]:checked')).map(c => c.value);
    apiCall('update_book', { book_id: id, title: form.title.value, author: form.author.value, description: form.description.value, categories: JSON.stringify(cats), price: form.price.value, discount_price: form.discount_price.value || 0, language: form.language.value, stock: form.stock.value, is_featured: form.is_featured.value }, function(d) { if (d.success) location.reload(); });
}
function adminAddBook(form) {
    const cats = Array.from(form.querySelectorAll('input[name="categories[]"]:checked')).map(c => c.value);
    apiCall('add_book', { publisher_id: form.publisher_id.value, title: form.title.value, author: form.author.value, description: form.description.value, categories: JSON.stringify(cats), price: form.price.value, discount_price: form.discount_price.value || 0, language: form.language.value, cover_image: form.cover_image.value, file_url: form.file_url.value, file_format: form.file_format.value, stock: form.stock.value }, function(d) { if (d.success) window.location.href = '/egpbooks/admin/books.php'; });
}
function updateOrderStatus(form, id) {
    apiCall('update_order_status', { order_id: id, status: form.status.value, payment_status: form.payment_status.value }, function(d) { if (d.success) location.reload(); });
}
function addCategory(form) {
    apiCall('add_category', { name: form.name.value, slug: form.slug.value || form.name.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, ''), description: form.description.value }, function(d) { if (d.success) location.reload(); });
}
function addCoupon(form) {
    apiCall('add_coupon', { code: form.code.value, type: form.type.value, value: form.value.value, min_purchase: form.min_purchase.value, max_uses: form.max_uses.value, publisher_id: form.publisher_id.value || 0, expires_at: form.expires_at.value }, function(d) { if (d.success) location.reload(); });
}
function sendBulkNotification(form) {
    apiCall('send_bulk_notification', { target: form.target.value, title: form.title.value, message: form.message.value }, function(d) { if (d.success) { form.reset(); location.reload(); } });
}
function escHtml(s) { return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
function ucfirst(s) { return s.charAt(0).toUpperCase() + s.slice(1); }
function toggleAllCheckboxes(master) {
    document.querySelectorAll('.user-checkbox').forEach(c => c.checked = master.checked);
}
function getSelectedUserIds() {
    return Array.from(document.querySelectorAll('.user-checkbox:checked')).map(c => c.value).join(',');
}
function bulkUserAction(action) {
    const ids = getSelectedUserIds();
    if (!ids) { showToast('Select users first', 'error'); return; }
    const label = { activate: 'activate', suspend: 'suspend', delete: 'delete' }[action];
    if (!confirm('Are you sure you want to ' + label + ' ' + ids.split(',').length + ' user(s)?')) return;
    apiCall('bulk_user_action', { bulk_action: action, user_ids: ids }, function(d) { if (d.success) location.reload(); });
}
function exportCsv(type) {
    showLoading('Exporting...');
    const formData = new FormData();
    formData.append('action', 'export_csv');
    formData.append('export_type', type);
    fetch('/egpbooks/api/admin.php', { method: 'POST', body: formData })
    .then(r => {
        if (!r.ok) throw new Error('Export failed');
        return r.blob();
    })
    .then(blob => {
        hideLoading();
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a'); a.href = url; a.download = type + '_export.csv'; a.click();
        URL.revokeObjectURL(url);
    })
    .catch(e => { hideLoading(); showToast('Export error: ' + e.message, 'error'); });
}
</script>
<script src="/egpbooks/assets/js/main.js?v=<?= time() ?>"></script>
</body>
</html>
