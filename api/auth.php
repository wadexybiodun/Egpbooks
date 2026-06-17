<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/mail.php';
session_start();
try {
    $action = $_POST['action'] ?? '';
    switch ($action) {
        case 'register': handleRegister(); break;
        case 'login': handleLogin(); break;
        case 'logout': handleLogout(); break;
        case 'verify_otp': handleVerifyOTP(); break;
        case 'resend_otp': handleResendOTP(); break;
        case 'forgot_password': handleForgotPassword(); break;
        case 'update_profile': handleUpdateProfile(); break;
        case 'remove_account': handleRemoveAccount(); break;
        case 'delete_my_account': handleDeleteMyAccount(); break;
        case 'set_default_landing': handleSetDefaultLanding(); break;
        default: jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
    }
} catch (Exception $e) {
    error_log('EGPBooks Auth Error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
function handleRegister() {
    $db = getDB();
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $phone = sanitize($_POST['phone'] ?? '');
    $role = sanitize($_POST['role'] ?? 'reader');
    $skipPassword = !empty($_POST['skip_password']);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) jsonResponse(['success' => false, 'message' => 'Invalid email']);
    if (!$skipPassword && strlen($password) < 6) jsonResponse(['success' => false, 'message' => 'Password must be at least 6 characters']);
    if (!in_array($role, ['reader','affiliate'])) $role = 'reader';
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $existing = $stmt->fetch();
    if ($existing) jsonResponse(['success' => false, 'message' => 'Email already registered. Please login or use a different email.']);

    $hashedPassword = $password ? password_hash($password, PASSWORD_DEFAULT) : '';
    $stmt = $db->prepare("INSERT INTO users (full_name, email, password, phone, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$full_name, $email, $hashedPassword, $phone, $role]);
    $userId = $db->lastInsertId();
    $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));
    $stmt = $db->prepare("INSERT INTO otp_verification (user_id, otp, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $otp, $expires]);
    sendOTP($email, $otp);
    $_SESSION['pending_email'] = $email;
    $_SESSION['pending_user_id'] = $userId;
    if ($role === 'reader') {
        $db->prepare("INSERT INTO readers (user_id) VALUES (?)")->execute([$userId]);
    } elseif ($role === 'affiliate') {
        $refCode = strtoupper(bin2hex(random_bytes(4)));
        $db->prepare("INSERT INTO affiliates (user_id, referral_code) VALUES (?, ?)")->execute([$userId, $refCode]);
    }
    if ($role !== 'publisher') {
        $db->prepare("UPDATE users SET default_landing = ? WHERE id = ?")->execute([$role, $userId]);
    }
    jsonResponse(['success' => true, 'message' => 'Account created! Verify your email.', 'redirect' => '/egpbooks/pages/verify-otp.php?email=' . urlencode($email)]);
}
function handleLogin() {
    $db = getDB();
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password'])) jsonResponse(['success' => false, 'message' => 'Invalid email or password']);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['role'] = $user['role'];
    if ($user['role'] === 'reader') {
        $stmt = $db->prepare("SELECT id FROM readers WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        if (!$stmt->fetch()) $db->prepare("INSERT INTO readers (user_id) VALUES (?)")->execute([$user['id']]);
    }
    if ($user['role'] === 'affiliate') {
        $stmt = $db->prepare("SELECT id FROM affiliates WHERE user_id = ?");
        $stmt->execute([$user['id']]);
        if (!$stmt->fetch()) {
            $refCode = strtoupper(bin2hex(random_bytes(4)));
            $db->prepare("INSERT INTO affiliates (user_id, referral_code) VALUES (?, ?)")->execute([$user['id'], $refCode]);
        }
    }
    try { addNotification($user['id'], 'Welcome back!', 'You have successfully logged in.', 'login'); } catch (Exception $e) {}
    $defaultLanding = $user['default_landing'] ?? '';
    if (!$defaultLanding) $defaultLanding = $user['role'];
    $redirects = ['reader' => '/egpbooks/reader/dashboard.php', 'publisher' => '/egpbooks/publisher/dashboard.php', 'affiliate' => '/egpbooks/affiliate/dashboard.php', 'admin' => '/egpbooks/admin/index.php'];
    $redirect = $redirects[$defaultLanding] ?? '/egpbooks/reader/dashboard.php';
    jsonResponse(['success' => true, 'message' => 'Login successful', 'redirect' => $redirect]);
}
function handleLogout() { session_destroy(); jsonResponse(['success' => true, 'message' => 'Logged out']); }
function handleVerifyOTP() {
    $db = getDB();
    $email = sanitize($_POST['email'] ?? '');
    $otp = sanitize($_POST['otp'] ?? '');
    $stmt = $db->prepare("SELECT u.id FROM users u JOIN otp_verification o ON u.id = o.user_id WHERE u.email = ? AND o.otp = ? AND o.is_used = 0 AND o.expires_at > NOW() ORDER BY o.created_at DESC LIMIT 1");
    $stmt->execute([$email, $otp]);
    $user = $stmt->fetch();
    if (!$user) jsonResponse(['success' => false, 'message' => 'Invalid or expired OTP']);
    $db->prepare("UPDATE otp_verification SET is_used = 1 WHERE user_id = ? AND otp = ?")->execute([$user['id'], $otp]);
    $db->prepare("UPDATE users SET email_verified = 1 WHERE id = ?")->execute([$user['id']]);
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$user['id']]);
    $userData = $stmt->fetch();
    $_SESSION['user_id'] = $userData['id'];
    $_SESSION['full_name'] = $userData['full_name'];
    $_SESSION['email'] = $userData['email'];
    $_SESSION['role'] = $userData['role'];
    if ($userData['role'] === 'reader') {
        $stmt = $db->prepare("SELECT id FROM readers WHERE user_id = ?");
        $stmt->execute([$userData['id']]);
        if (!$stmt->fetch()) $db->prepare("INSERT INTO readers (user_id) VALUES (?)")->execute([$userData['id']]);
    }
    if ($userData['role'] === 'affiliate') {
        $stmt = $db->prepare("SELECT id FROM affiliates WHERE user_id = ?");
        $stmt->execute([$userData['id']]);
        if (!$stmt->fetch()) {
            $refCode = strtoupper(bin2hex(random_bytes(4)));
            $db->prepare("INSERT INTO affiliates (user_id, referral_code) VALUES (?, ?)")->execute([$userData['id'], $refCode]);
        }
    }
    $defaultLanding = $userData['default_landing'] ?? '';
    if (!$defaultLanding) $defaultLanding = $userData['role'];
    $redirects = ['reader' => '/egpbooks/reader/dashboard.php', 'publisher' => '/egpbooks/publisher/dashboard.php', 'affiliate' => '/egpbooks/affiliate/dashboard.php', 'admin' => '/egpbooks/admin/index.php'];
    $redirect = $redirects[$defaultLanding] ?? '/egpbooks/reader/dashboard.php';
    jsonResponse(['success' => true, 'message' => 'Email verified!', 'redirect' => $redirect]);
}
function handleResendOTP() {
    $db = getDB();
    $email = sanitize($_POST['email'] ?? '');
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user) jsonResponse(['success' => false, 'message' => 'Email not found']);
    $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));
    $stmt = $db->prepare("INSERT INTO otp_verification (user_id, otp, expires_at) VALUES (?, ?, ?)");
    $stmt->execute([$user['id'], $otp, $expires]);
    sendOTP($email, $otp);
    jsonResponse(['success' => true, 'message' => 'OTP resent']);
}
function handleForgotPassword() {
    $db = getDB();
    $email = sanitize($_POST['email'] ?? '');
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    if (!$user) jsonResponse(['success' => false, 'message' => 'Email not found']);
    $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $expires = date('Y-m-d H:i:s', strtotime('+15 minutes'));
    $stmt = $db->prepare("INSERT INTO otp_verification (user_id, otp, type, expires_at) VALUES (?, ?, 'password_reset', ?)");
    $stmt->execute([$user['id'], $otp, $expires]);
    sendOTP($email, $otp);
    jsonResponse(['success' => true, 'message' => 'Reset code sent to your email']);
}
function handleUpdateProfile() {
    if (!isset($_SESSION['user_id'])) jsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $avatar = null;
    if (!empty($_FILES['avatar']['tmp_name'])) {
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) jsonResponse(['success' => false, 'message' => 'Avatar must be an image (jpg, png, gif, webp)']);
        $uploadDir = 'uploads/avatars/';
        $fullDir = __DIR__ . '/../' . $uploadDir;
        if (!is_dir($fullDir)) mkdir($fullDir, 0755, true);
        $fileName = $userId . '.' . $ext;
        move_uploaded_file($_FILES['avatar']['tmp_name'], $fullDir . $fileName);
        $avatar = $uploadDir . $fileName;
    }
    if ($avatar) {
        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ?, password = ?, avatar = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $hashed, $avatar, $userId]);
        } else {
            $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ?, avatar = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $avatar, $userId]);
        }
        $_SESSION['avatar'] = $avatar;
    } else {
        if (!empty($password)) {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ?, password = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $hashed, $userId]);
        } else {
            $stmt = $db->prepare("UPDATE users SET full_name = ?, email = ? WHERE id = ?");
            $stmt->execute([$full_name, $email, $userId]);
        }
    }
    $_SESSION['full_name'] = $full_name;
    $_SESSION['email'] = $email;
    jsonResponse(['success' => true, 'message' => 'Profile updated']);
}
function handleRemoveAccount() {
    $db = getDB();
    $userId = $_SESSION['user_id'] ?? 0;
    $role = sanitize($_POST['role'] ?? '');
    if (!in_array($role, ['reader', 'publisher', 'affiliate'])) jsonResponse(['success' => false, 'message' => 'Invalid account type'], 400);
    if ($role === 'publisher') {
        $stmt = $db->prepare("DELETE FROM publishers WHERE user_id = ?");
        $stmt->execute([$userId]);
    } elseif ($role === 'affiliate') {
        $stmt = $db->prepare("DELETE FROM affiliates WHERE user_id = ?");
        $stmt->execute([$userId]);
    } elseif ($role === 'reader') {
        $stmt = $db->prepare("UPDATE users SET role = 'publisher' WHERE id = ? AND role = 'reader'");
        $stmt->execute([$userId]);
        if ($stmt->rowCount() === 0) jsonResponse(['success' => false, 'message' => 'Cannot remove primary role']);
    }
    jsonResponse(['success' => true, 'message' => ucfirst($role) . ' account removed']);
}
function handleDeleteMyAccount() {
    if (!isset($_SESSION['user_id'])) jsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $stmt = $db->prepare("UPDATE users SET is_active = 0 WHERE id = ? AND is_active = 1");
    $stmt->execute([$userId]);
    if ($stmt->rowCount() === 0) jsonResponse(['success' => false, 'message' => 'Account not found or already deleted']);
    session_destroy();
    jsonResponse(['success' => true, 'message' => 'Account deleted successfully']);
}
function handleSetDefaultLanding() {
    if (!isset($_SESSION['user_id'])) jsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
    $db = getDB();
    $role = sanitize($_POST['role'] ?? '');
    if (!in_array($role, ['reader', 'publisher', 'affiliate'])) jsonResponse(['success' => false, 'message' => 'Invalid role'], 400);
    $db->prepare("UPDATE users SET default_landing = ?, role = ? WHERE id = ?")->execute([$role, $role, $_SESSION['user_id']]);
    $_SESSION['role'] = $role;
    jsonResponse(['success' => true, 'message' => 'Default landing updated']);
}

