function showToast(message, type, duration) {
    var container = document.getElementById('toastContainer');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toastContainer';
        container.style.cssText = 'position:fixed;top:20px;right:20px;z-index:10000;display:flex;flex-direction:column;gap:10px';
        document.body.appendChild(container);
    }
    var toast = document.createElement('div');
    var bg = type === 'success' ? '#32CD32' : type === 'error' ? '#e74c3c' : '#333';
    toast.style.cssText = 'padding:14px 20px;border-radius:8px;font-size:.9rem;font-weight:600;box-shadow:0 4px 15px rgba(0,0,0,.15);color:#fff;min-width:280px;animation:slideIn .3s ease;background:' + bg;
    toast.textContent = message;
    container.appendChild(toast);
    setTimeout(function() {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity .3s';
        setTimeout(function() { toast.remove(); }, 300);
    }, duration || 3000);
}

function togglePassword(btn) {
    var input = btn.previousElementSibling;
    if (input.type === 'password') { input.type = 'text'; btn.textContent = '🙈'; }
    else { input.type = 'password'; btn.textContent = '👁️'; }
}

function openModal(id) { var m = document.getElementById(id); if (m) m.style.display = 'flex'; }
function closeModal(id) { var m = document.getElementById(id); if (m) m.style.display = 'none'; }

function showLoading(msg) {
    var overlay = document.createElement('div');
    overlay.id = 'loadingOverlay';
    overlay.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.5);display:flex;align-items:center;justify-content:center;z-index:9999';
    overlay.innerHTML = '<div style="background:#fff;padding:30px 40px;border-radius:12px;text-align:center;font-size:1.1rem;font-weight:600;box-shadow:0 10px 30px rgba(0,0,0,.2)"><div style="border:3px solid #f3f3f3;border-top:3px solid #FFD700;border-radius:50%;width:30px;height:30px;animation:spin .8s linear infinite;margin:0 auto 15px"></div>' + (msg || 'Loading...') + '</div>';
    document.body.appendChild(overlay);
}
function hideLoading() { var o = document.getElementById('loadingOverlay'); if (o) o.remove(); }

function logoutUser() {
    showLoading('Logging out...');
    fetch('/egpbooks/api/auth.php', { method:'POST', body:new URLSearchParams({ action:'logout' }) })
    .then(function(r) { return r.json(); })
    .then(function(d) { hideLoading(); window.location.href = '/egpbooks/pages/login.php'; })
    .catch(function(e) { hideLoading(); window.location.href = '/egpbooks/pages/login.php'; });
}

function toggleSidebar() {
    document.getElementById('dashboardSidebar')?.classList.toggle('active');
    document.getElementById('sidebarOverlay')?.classList.toggle('active');
}

function updateCartCount() {
    fetch('/egpbooks/ajax/cart-count.php')
    .then(function(r) { return r.json(); })
    .then(function(d) {
        var badges = document.querySelectorAll('.cart-count');
        for (var i = 0; i < badges.length; i++) {
            badges[i].textContent = d.count;
            badges[i].style.display = d.count > 0 ? 'inline' : 'none';
        }
    })
    .catch(function() {});
}

document.addEventListener('DOMContentLoaded', function() {
    if (document.querySelector('.cart-count')) {
        updateCartCount();
    }
});

var style = document.createElement('style');
style.textContent = '@keyframes slideIn{from{transform:translateX(100%);opacity:0}to{transform:translateX(0);opacity:1}}@keyframes spin{from{transform:rotate(0deg)}to{transform:rotate(360deg)}}';
document.head.appendChild(style);
