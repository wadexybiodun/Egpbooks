<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
if (!isset($_SESSION['user_id'])) jsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
try {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    switch ($action) {
        case 'setup_affiliate': handleSetupAffiliate(); break;
        case 'save_affiliate_bank': handleSaveAffiliateBank(); break;
        case 'request_affiliate_payout': handleRequestAffiliatePayout(); break;
        case 'get_affiliate_payout_history': handleGetAffiliatePayoutHistory(); break;
        default: jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
    }
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
function handleSetupAffiliate() {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $stmt = $db->prepare("SELECT id FROM affiliates WHERE user_id = ?");
    $stmt->execute([$userId]);
    if ($stmt->fetch()) jsonResponse(['success' => false, 'message' => 'Affiliate account already exists']);
    $referralCode = strtoupper(substr(md5(uniqid()), 0, 8));
    $stmt = $db->prepare("INSERT INTO affiliates (user_id, referral_code) VALUES (?, ?)");
    $stmt->execute([$userId, $referralCode]);
    $db->prepare("UPDATE users SET role = 'affiliate', default_landing = 'affiliate' WHERE id = ?")->execute([$userId]);
    $_SESSION['role'] = 'affiliate';
    jsonResponse(['success' => true, 'message' => 'Affiliate account created!', 'redirect' => '/egpbooks/affiliate/dashboard.php']);
}
function handleSaveAffiliateBank() {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $stmt = $db->prepare("SELECT id FROM affiliates WHERE user_id = ?");
    $stmt->execute([$userId]);
    $affiliate = $stmt->fetch();
    if (!$affiliate) jsonResponse(['success' => false, 'message' => 'Affiliate account not found']);
    $details = json_encode([
        'bank_name' => sanitize($_POST['bank_name'] ?? ''),
        'account_name' => sanitize($_POST['account_name'] ?? ''),
        'account_number' => sanitize($_POST['account_number'] ?? ''),
    ]);
    $db->prepare("UPDATE affiliates SET bank_details = ? WHERE id = ?")->execute([$details, $affiliate['id']]);
    jsonResponse(['success' => true, 'message' => 'Bank details saved']);
}
function handleRequestAffiliatePayout() {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $stmt = $db->prepare("SELECT id, withdrawable_balance FROM affiliates WHERE user_id = ?");
    $stmt->execute([$userId]);
    $affiliate = $stmt->fetch();
    if (!$affiliate) jsonResponse(['success' => false, 'message' => 'Affiliate account not found']);
    $amount = floatval($_POST['amount'] ?? 0);
    if ($amount < 1000) jsonResponse(['success' => false, 'message' => 'Minimum withdrawal is ₦1,000']);
    if ($amount > $affiliate['withdrawable_balance']) jsonResponse(['success' => false, 'message' => 'Insufficient balance']);
    $bankDetails = sanitize($_POST['bank_details'] ?? '');
    if (!$bankDetails) jsonResponse(['success' => false, 'message' => 'Bank details required']);
    $db->beginTransaction();
    $db->prepare("UPDATE affiliates SET withdrawable_balance = withdrawable_balance - ?, bank_details = ? WHERE id = ?")->execute([$amount, $bankDetails, $affiliate['id']]);
    $db->prepare("INSERT INTO affiliate_payouts (affiliate_id, amount, bank_details, status) VALUES (?, ?, ?, 'pending')")->execute([$affiliate['id'], $amount, $bankDetails]);
    $db->commit();
    jsonResponse(['success' => true, 'message' => 'Withdrawal request submitted']);
}
function handleGetAffiliatePayoutHistory() {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $stmt = $db->prepare("SELECT id FROM affiliates WHERE user_id = ?");
    $stmt->execute([$userId]);
    $affiliate = $stmt->fetch();
    if (!$affiliate) jsonResponse(['success' => false, 'data' => []]);
    $payouts = $db->prepare("SELECT * FROM affiliate_payouts WHERE affiliate_id = ? ORDER BY created_at DESC");
    $payouts->execute([$affiliate['id']]);
    jsonResponse(['success' => true, 'data' => $payouts->fetchAll()]);
}
