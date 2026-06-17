<?php
$pageTitle = 'Admin Login';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'admin') {
    header("Location: /egpbooks/admin/index.php");
    exit;
}
if (isset($_SESSION['user_id'])) {
    $_SESSION = [];
    session_destroy();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> | EGPBooks</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: #1a1a2e;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .admin-login-container {
            width: 100%;
            max-width: 420px;
        }
        .admin-login-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .admin-login-header .shield {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, #FFD700, #FF8C00);
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            margin: 0 auto 16px;
            box-shadow: 0 8px 24px rgba(255, 215, 0, 0.25);
        }
        .admin-login-header h1 {
            color: #fff;
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: -0.5px;
        }
        .admin-login-header p {
            color: rgba(255,255,255,0.5);
            font-size: 0.85rem;
            margin-top: 4px;
            font-weight: 500;
        }
        .admin-login-card {
            background: #fff;
            border-radius: 16px;
            padding: 36px 32px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            font-size: 0.78rem;
            font-weight: 700;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }
        .form-group input {
            width: 100%;
            padding: 12px 14px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 0.9rem;
            font-family: 'Poppins', sans-serif;
            transition: all 0.2s;
            outline: none;
        }
        .form-group input:focus {
            border-color: #FFD700;
            box-shadow: 0 0 0 3px rgba(255, 215, 0, 0.12);
        }
        .form-group .error-text {
            font-size: 0.75rem;
            color: #e74c3c;
            margin-top: 4px;
            display: none;
        }
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            padding: 13px 24px;
            border-radius: 10px;
            font-size: 0.9rem;
            font-weight: 700;
            font-family: 'Poppins', sans-serif;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
            width: 100%;
        }
        .btn-primary {
            background: linear-gradient(135deg, #1a1a2e, #2d2d4e);
            color: #FFD700;
        }
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(26, 26, 46, 0.3);
        }
        .btn-primary:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        .admin-login-footer {
            text-align: center;
            margin-top: 20px;
            padding-top: 20px;
            border-top: 1px solid #f0f0f0;
        }
        .admin-login-footer a {
            color: #999;
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            transition: color 0.2s;
        }
        .admin-login-footer a:hover {
            color: #1a1a2e;
        }
        .admin-error {
            background: #fef2f2;
            border: 1px solid #fee2e2;
            border-radius: 10px;
            padding: 12px 14px;
            font-size: 0.82rem;
            color: #dc2626;
            font-weight: 600;
            margin-bottom: 18px;
            display: none;
        }
        .admin-error.show {
            display: block;
        }
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
        .spinner {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 215, 0, 0.3);
            border-top-color: #FFD700;
            border-radius: 50%;
            animation: spin 0.6s linear infinite;
        }
    </style>
</head>
<body>
    <div class="admin-login-container">
        <div class="admin-login-header">
            <div class="shield">🔒</div>
            <h1>Admin Panel</h1>
            <p>EGPBooks Administration</p>
        </div>
        <div class="admin-login-card">
            <div id="errorMessage" class="admin-error"></div>
            <form id="adminLoginForm" onsubmit="return adminLogin(this)">
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="admin@egpbooks.com" required autocomplete="email">
                    <span class="error-text"></span>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                    <span class="error-text"></span>
                </div>
                <button type="submit" class="btn btn-primary" id="loginBtn">Sign In</button>
            </form>
            <div class="admin-login-footer">
                <a href="/egpbooks/index.php">← Back to EGPBooks</a>
            </div>
        </div>
    </div>
    <script>
    function adminLogin(form) {
        var btn = document.getElementById('loginBtn');
        var err = document.getElementById('errorMessage');
        err.classList.remove('show');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span> Signing in...';
        var data = new URLSearchParams();
        data.append('action', 'admin_login');
        data.append('email', form.email.value);
        data.append('password', form.password.value);
        fetch('/egpbooks/api/admin.php', { method: 'POST', body: data })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            btn.disabled = false;
            btn.textContent = 'Sign In';
            if (d.success) {
                window.location.href = d.redirect;
            } else {
                err.textContent = d.message || 'Invalid credentials';
                err.classList.add('show');
            }
        })
        .catch(function() {
            btn.disabled = false;
            btn.textContent = 'Sign In';
            err.textContent = 'Connection error. Please try again.';
            err.classList.add('show');
        });
        return false;
    }
    </script>
</body>
</html>
