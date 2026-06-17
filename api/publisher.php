<?php
ini_set('upload_max_filesize', '128M');
ini_set('post_max_size', '130M');
ini_set('max_execution_time', '300');
ini_set('max_input_time', '300');
ob_start();
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
session_start();
register_shutdown_function(function() {
    $error = error_get_last();
    if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        ob_clean();
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Server error occurred']);
    }
});
if (!isset($_SESSION['user_id'])) jsonResponse(['success' => false, 'message' => 'Not authenticated'], 401);
try {
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    switch ($action) {
        case 'setup_publisher': handleSetupPublisher(); break;
        case 'add_book': handleAddBook(); break;
        case 'update_book': handleUpdateBook(); break;
        case 'delete_book': handleDeleteBook(); break;
        case 'update_store': handleUpdateStore(); break;
        case 'save_bank_details': handleSaveBankDetails(); break;
        case 'request_payout': handleRequestPayout(); break;
        case 'get_payout_history': handleGetPayoutHistory(); break;
        case 'get_banks': handleGetBanks(); break;
        case 'verify_account': handleVerifyAccount(); break;
        case 'create_coupon': handleCreateCoupon(); break;
        case 'toggle_coupon': handleToggleCoupon(); break;
        case 'delete_coupon': handleDeleteCoupon(); break;
        default: jsonResponse(['success' => false, 'message' => 'Invalid action'], 400);
    }
} catch (Exception $e) {
    ob_clean();
    jsonResponse(['success' => false, 'message' => 'Server error: ' . $e->getMessage()], 500);
}
function handleSetupPublisher() {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $name = sanitize($_POST['name'] ?? '');
    $slug = sanitize($_POST['slug'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    if (!$name) jsonResponse(['success' => false, 'message' => 'Publisher name is required']);
    $stmt = $db->prepare("SELECT id FROM publishers WHERE user_id = ? OR slug = ?");
    $stmt->execute([$userId, $slug]);
    if ($stmt->fetch()) jsonResponse(['success' => false, 'message' => 'Store already exists or slug is taken']);
    $stmt = $db->prepare("INSERT INTO publishers (user_id, name, slug, description) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $name, $slug, $description]);
    $publisherId = $db->lastInsertId();
    if (!empty($_FILES['logo']['tmp_name'])) {
        $ext = pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION);
        $logoPath = 'uploads/publishers/' . $publisherId . '/logo.' . $ext;
        $fullDir = __DIR__ . '/../' . dirname($logoPath);
        if (!is_dir($fullDir)) mkdir($fullDir, 0755, true);
        move_uploaded_file($_FILES['logo']['tmp_name'], __DIR__ . '/../' . $logoPath);
        $db->prepare("UPDATE publishers SET logo = ? WHERE id = ?")->execute([$logoPath, $publisherId]);
    }
    $db->prepare("UPDATE users SET role = 'publisher', default_landing = 'publisher' WHERE id = ?")->execute([$userId]);
    $_SESSION['role'] = 'publisher';
    jsonResponse(['success' => true, 'message' => 'Publisher store created!', 'redirect' => '/egpbooks/publisher/dashboard.php']);
}
function handleAddBook() {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    try {
        $db->exec("ALTER TABLE books ADD COLUMN IF NOT EXISTS tags TEXT AFTER description");
        $db->exec("ALTER TABLE books ADD COLUMN IF NOT EXISTS features TEXT AFTER tags");
        $db->exec("ALTER TABLE books ADD COLUMN IF NOT EXISTS access_type ENUM('read_online','download') DEFAULT 'download' AFTER file_url");
        $db->exec("ALTER TABLE books ADD COLUMN IF NOT EXISTS allow_affiliate TINYINT(1) DEFAULT 0 AFTER access_type");
        $db->exec("ALTER TABLE books ADD COLUMN IF NOT EXISTS commission_type ENUM('fixed','percentage') DEFAULT 'percentage' AFTER allow_affiliate");
        $db->exec("ALTER TABLE books ADD COLUMN IF NOT EXISTS commission_value DECIMAL(10,2) DEFAULT 0.00 AFTER commission_type");
        $db->exec("ALTER TABLE books ADD COLUMN IF NOT EXISTS language VARCHAR(100) DEFAULT 'English' AFTER description");
        $db->exec("ALTER TABLE books ADD COLUMN IF NOT EXISTS page_count INT DEFAULT 0 AFTER language");
        $db->exec("ALTER TABLE books ADD COLUMN IF NOT EXISTS discount_price DECIMAL(10,2) DEFAULT 0.00 AFTER price");
    } catch (Exception $e) {}
    $stmt = $db->prepare("SELECT id, name FROM publishers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $publisher = $stmt->fetch();
    if (!$publisher) jsonResponse(['success' => false, 'message' => 'Set up your publisher store first']);
    $title = sanitize($_POST['title'] ?? '');
    if (!$title) jsonResponse(['success' => false, 'message' => 'Title is required']);
    $slug = sanitize($_POST['slug'] ?? '');
    if (!$slug) {
        $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($title));
        $slug = trim($slug, '-') . '-' . substr(md5(uniqid()), 0, 6);
    } else {
        $slug = preg_replace('/[^a-z0-9-]+/', '', strtolower($slug));
    }
    $stmt = $db->prepare("SELECT id FROM books WHERE slug = ?");
    $stmt->execute([$slug]);
    if ($stmt->fetch()) $slug .= '-' . substr(md5(uniqid()), 0, 4);
    $author = sanitize($_POST['author'] ?? $publisher['name']);
    $description = sanitize($_POST['description'] ?? '');
    $language = sanitize($_POST['language'] ?? 'English');
    $pageCount = intval($_POST['page_count'] ?? 0);
    $discountPrice = floatval($_POST['discount_price'] ?? 0);
    $tags = sanitize($_POST['tags'] ?? '');
    $features = isset($_POST['features']) ? (is_array($_POST['features']) ? implode(',', $_POST['features']) : sanitize($_POST['features'])) : '';
    $accessType = sanitize($_POST['access_type'] ?? 'download');
    $price = floatval($_POST['price'] ?? 0);
    if ($price < 0) $price = 0;
    $allowAffiliate = intval($_POST['allow_affiliate'] ?? 0);
    $commissionType = sanitize($_POST['commission_type'] ?? 'percentage');
    $commissionValue = floatval($_POST['commission_value'] ?? 0);
    $fileFormat = '';
    $fileUrl = '';
    $coverImage = '';
    $categoryIds = isset($_POST['categories']) ? $_POST['categories'] : [];
    if (!is_array($categoryIds)) $categoryIds = [$categoryIds];
    if (isset($_FILES['book_file']) && $_FILES['book_file']['tmp_name']) {
        $ext = strtolower(pathinfo($_FILES['book_file']['name'], PATHINFO_EXTENSION));
        $allowedExts = ['pdf', 'mp3', 'mp4', 'epub', 'mobi', 'docx', 'txt', 'wav', 'ogg', 'mov', 'avi'];
        $formatMap = ['pdf' => 'pdf', 'epub' => 'pdf', 'mobi' => 'pdf', 'docx' => 'pdf', 'txt' => 'pdf',
                       'mp3' => 'audio', 'wav' => 'audio', 'ogg' => 'audio',
                       'mp4' => 'video', 'mov' => 'video', 'avi' => 'video'];
        if (!in_array($ext, $allowedExts)) jsonResponse(['success' => false, 'message' => 'Invalid file format. Allowed: ' . implode(', ', $allowedExts)]);
        $fileFormat = $formatMap[$ext] ?? 'pdf';
        $sizeLimits = ['pdf' => 5 * 1024 * 1024, 'audio' => 20 * 1024 * 1024, 'video' => 100 * 1024 * 1024];
        $maxSize = $sizeLimits[$fileFormat] ?? 5 * 1024 * 1024;
        if ($_FILES['book_file']['size'] > $maxSize) {
            $mb = $maxSize / (1024 * 1024);
            jsonResponse(['success' => false, 'message' => "File too large. Maximum {$mb}MB for {$fileFormat} files."]);
        }
        $uploadDir = 'uploads/books/' . $publisher['id'] . '/';
        $fullDir = __DIR__ . '/../' . $uploadDir;
        if (!is_dir($fullDir)) mkdir($fullDir, 0755, true);
        $fileName = $slug . '.' . $ext;
        move_uploaded_file($_FILES['book_file']['tmp_name'], $fullDir . $fileName);
        $fileUrl = $uploadDir . $fileName;
    }
    if (isset($_FILES['book_cover']) && $_FILES['book_cover']['tmp_name']) {
        $ext = strtolower(pathinfo($_FILES['book_cover']['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) jsonResponse(['success' => false, 'message' => 'Cover must be an image (jpg, png, gif, webp)']);
        $uploadDir = 'uploads/books/' . $publisher['id'] . '/';
        $fullDir = __DIR__ . '/../' . $uploadDir;
        if (!is_dir($fullDir)) mkdir($fullDir, 0755, true);
        $coverName = $slug . '-cover.' . $ext;
        move_uploaded_file($_FILES['book_cover']['tmp_name'], $fullDir . $coverName);
        $coverImage = $uploadDir . $coverName;
    }
    $stock = intval($_POST['stock'] ?? 0);
    $stmt = $db->prepare("INSERT INTO books (publisher_id, title, slug, author, description, language, page_count, tags, features, price, discount_price, file_format, file_url, cover_image, access_type, allow_affiliate, commission_type, commission_value, stock) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([$publisher['id'], $title, $slug, $author, $description, $language, $pageCount, $tags, $features, $price, $discountPrice, $fileFormat, $fileUrl, $coverImage, $accessType, $allowAffiliate, $commissionType, $commissionValue, $stock]);
    $bookId = $db->lastInsertId();
    if (!empty($categoryIds)) {
        $catStmt = $db->prepare("INSERT IGNORE INTO book_categories (book_id, category_id) VALUES (?, ?)");
        foreach ($categoryIds as $cid) {
            if (is_numeric($cid)) $catStmt->execute([$bookId, intval($cid)]);
        }
    }
    jsonResponse(['success' => true, 'message' => 'Book published successfully!', 'redirect' => '/egpbooks/publisher/dashboard.php?section=publish-book']);
}
function handleUpdateBook() {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $bookId = intval($_POST['book_id'] ?? 0);
    $stmt = $db->prepare("SELECT id, publisher_id FROM books WHERE id = ?");
    $stmt->execute([$bookId]);
    $book = $stmt->fetch();
    if (!$book) jsonResponse(['success' => false, 'message' => 'Book not found'], 404);
    $stmt = $db->prepare("SELECT id FROM publishers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $publisher = $stmt->fetch();
    if (!$publisher || $book['publisher_id'] != $publisher['id']) jsonResponse(['success' => false, 'message' => 'Unauthorized'], 403);
    $title = sanitize($_POST['title'] ?? '');
    if (!$title) jsonResponse(['success' => false, 'message' => 'Title is required']);
    $slug = sanitize($_POST['slug'] ?? '');
    if (!$slug) {
        $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower($title));
        $slug = trim($slug, '-');
    } else {
        $slug = preg_replace('/[^a-z0-9-]+/', '', strtolower($slug));
    }
    $stmt = $db->prepare("SELECT id FROM books WHERE slug = ? AND id != ?");
    $stmt->execute([$slug, $bookId]);
    if ($stmt->fetch()) $slug .= '-' . $bookId;
    $author = sanitize($_POST['author'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $language = sanitize($_POST['language'] ?? 'English');
    $pageCount = intval($_POST['page_count'] ?? 0);
    $tags = sanitize($_POST['tags'] ?? '');
    $price = floatval($_POST['price'] ?? 0);
    $discountPrice = floatval($_POST['discount_price'] ?? 0);
    $accessType = sanitize($_POST['access_type'] ?? 'download');
    $isActive = intval($_POST['is_active'] ?? 1);
    $stmt = $db->prepare("UPDATE books SET title=?, slug=?, author=?, description=?, language=?, page_count=?, tags=?, price=?, discount_price=?, access_type=?, is_active=? WHERE id=?");
    $stmt->execute([$title, $slug, $author, $description, $language, $pageCount, $tags, $price, $discountPrice, $accessType, $isActive, $bookId]);
    if (isset($_FILES['book_cover']) && $_FILES['book_cover']['tmp_name']) {
        $ext = strtolower(pathinfo($_FILES['book_cover']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $uploadDir = 'uploads/books/' . $publisher['id'] . '/';
            $fullDir = __DIR__ . '/../' . $uploadDir;
            if (!is_dir($fullDir)) mkdir($fullDir, 0755, true);
            $coverName = $slug . '-cover.' . $ext;
            move_uploaded_file($_FILES['book_cover']['tmp_name'], $fullDir . $coverName);
            $db->prepare("UPDATE books SET cover_image=? WHERE id=?")->execute([$uploadDir . $coverName, $bookId]);
        }
    }
    jsonResponse(['success' => true, 'message' => 'Book updated!', 'redirect' => '/egpbooks/publisher/dashboard.php?section=book-details&id=' . $bookId]);
}
function handleDeleteBook() {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $bookId = intval($_POST['book_id'] ?? 0);
    $stmt = $db->prepare("SELECT b.id, b.publisher_id, b.file_url, b.cover_image FROM books b JOIN publishers p ON b.publisher_id = p.id WHERE b.id = ? AND p.user_id = ?");
    $stmt->execute([$bookId, $userId]);
    $book = $stmt->fetch();
    if (!$book) jsonResponse(['success' => false, 'message' => 'Book not found or unauthorized'], 404);
    if ($book['file_url']) {
        $filePath = __DIR__ . '/../' . $book['file_url'];
        if (file_exists($filePath)) unlink($filePath);
    }
    if ($book['cover_image']) {
        $coverPath = __DIR__ . '/../' . $book['cover_image'];
        if (file_exists($coverPath)) unlink($coverPath);
    }
    $db->prepare("DELETE FROM book_categories WHERE book_id = ?")->execute([$bookId]);
    $db->prepare("DELETE FROM cart_items WHERE book_id = ?")->execute([$bookId]);
    $db->prepare("DELETE FROM wishlist WHERE book_id = ?")->execute([$bookId]);
    $db->prepare("DELETE FROM reviews WHERE book_id = ?")->execute([$bookId]);
    $db->prepare("DELETE FROM books WHERE id = ?")->execute([$bookId]);
    jsonResponse(['success' => true, 'message' => 'Book deleted!', 'redirect' => '/egpbooks/publisher/dashboard.php?section=publish-book']);
}
function handleUpdateStore() {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $stmt = $db->prepare("SELECT id FROM publishers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $publisher = $stmt->fetch();
    if (!$publisher) jsonResponse(['success' => false, 'message' => 'Store not found'], 404);
    $publisherId = $publisher['id'];

    $name = sanitize($_POST['name'] ?? '');
    $slug = sanitize($_POST['slug'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $website = sanitize($_POST['website'] ?? '');

    if (!$name) jsonResponse(['success' => false, 'message' => 'Store name is required']);

    // Check if slug is already taken
    if ($slug) {
        $stmt = $db->prepare("SELECT id FROM publishers WHERE slug = ? AND id != ?");
        $stmt->execute([$slug, $publisherId]);
        if ($stmt->fetch()) jsonResponse(['success' => false, 'message' => 'Slug is already taken']);
    }

    // Handle social links
    $socialLinks = [
        'facebook' => sanitize($_POST['social_facebook'] ?? ''),
        'instagram' => sanitize($_POST['social_instagram'] ?? ''),
        'twitter' => sanitize($_POST['social_twitter'] ?? ''),
        'website' => $website
    ];
    $socialLinksJson = json_encode($socialLinks);

    // Update basic info
    $stmt = $db->prepare("UPDATE publishers SET name=?, slug=?, description=?, website=?, social_links=? WHERE id=?");
    $stmt->execute([$name, $slug, $description, $website, $socialLinksJson, $publisherId]);

    // Handle logo upload
    if (isset($_FILES['logo']) && $_FILES['logo']['tmp_name']) {
        $ext = strtolower(pathinfo($_FILES['logo']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $uploadDir = 'uploads/publishers/' . $publisherId . '/';
            $fullDir = __DIR__ . '/../' . $uploadDir;
            if (!is_dir($fullDir)) mkdir($fullDir, 0755, true);
            $logoPath = $uploadDir . 'logo.' . $ext;
            move_uploaded_file($_FILES['logo']['tmp_name'], __DIR__ . '/../' . $logoPath);
            $db->prepare("UPDATE publishers SET logo=? WHERE id=?")->execute([$logoPath, $publisherId]);
        }
    }

    // Handle banner upload
    if (isset($_FILES['banner']) && $_FILES['banner']['tmp_name']) {
        $ext = strtolower(pathinfo($_FILES['banner']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
            $uploadDir = 'uploads/publishers/' . $publisherId . '/';
            $fullDir = __DIR__ . '/../' . $uploadDir;
            if (!is_dir($fullDir)) mkdir($fullDir, 0755, true);
            $bannerPath = $uploadDir . 'banner.' . $ext;
            move_uploaded_file($_FILES['banner']['tmp_name'], __DIR__ . '/../' . $bannerPath);
            $db->prepare("UPDATE publishers SET banner=? WHERE id=?")->execute([$bannerPath, $publisherId]);
        }
    }

    jsonResponse(['success' => true, 'message' => 'Store updated successfully!']);
}
function handleSaveBankDetails() {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $stmt = $db->prepare("SELECT id FROM publishers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $publisher = $stmt->fetch();
    if (!$publisher) jsonResponse(['success' => false, 'message' => 'Publisher not found'], 404);

    $bankName = sanitize($_POST['bank_name'] ?? '');
    $accountName = sanitize($_POST['account_name'] ?? '');
    $accountNumber = sanitize($_POST['account_number'] ?? '');
    $bankCode = sanitize($_POST['bank_code'] ?? '');

    if (!$bankName || !$accountName || !$accountNumber) {
        jsonResponse(['success' => false, 'message' => 'Bank name, account name, and account number are required']);
    }

    $bankDetails = json_encode([
        'bank_name' => $bankName,
        'account_name' => $accountName,
        'account_number' => $accountNumber,
        'bank_code' => $bankCode,
    ]);

    $db->prepare("UPDATE publishers SET bank_details = ? WHERE id = ?")->execute([$bankDetails, $publisher['id']]);
    jsonResponse(['success' => true, 'message' => 'Bank details saved successfully']);
}
function handleRequestPayout() {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $stmt = $db->prepare("SELECT p.id, p.bank_details, p.withdrawable_balance FROM publishers p WHERE p.user_id = ?");
    $stmt->execute([$userId]);
    $publisher = $stmt->fetch();
    if (!$publisher) jsonResponse(['success' => false, 'message' => 'Publisher not found'], 404);

    if (!$publisher['bank_details']) {
        jsonResponse(['success' => false, 'message' => 'Please save your bank details first']);
    }

    $amount = floatval($_POST['amount'] ?? 0);
    if ($amount <= 0) jsonResponse(['success' => false, 'message' => 'Invalid amount']);
    if ($amount < 1000) jsonResponse(['success' => false, 'message' => 'Minimum withdrawal is ₦1,000']);
    if ($amount > $publisher['withdrawable_balance']) jsonResponse(['success' => false, 'message' => 'Insufficient balance']);

    $db->beginTransaction();
    try {
        $db->prepare("UPDATE publishers SET withdrawable_balance = withdrawable_balance - ? WHERE id = ?")->execute([$amount, $publisher['id']]);
        $db->prepare("INSERT INTO publisher_payouts (publisher_id, amount, bank_details) VALUES (?, ?, ?)")->execute([$publisher['id'], $amount, $publisher['bank_details']]);
        $db->commit();
        jsonResponse(['success' => true, 'message' => 'Withdrawal request submitted successfully']);
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(['success' => false, 'message' => 'Failed to process withdrawal: ' . $e->getMessage()], 500);
    }
}
function handleGetPayoutHistory() {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $stmt = $db->prepare("SELECT id FROM publishers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $publisher = $stmt->fetch();
    if (!$publisher) jsonResponse(['success' => false, 'message' => 'Publisher not found'], 404);

    $stmt = $db->prepare("SELECT id, amount, status, created_at, processed_at FROM publisher_payouts WHERE publisher_id = ? ORDER BY created_at DESC");
    $stmt->execute([$publisher['id']]);
    $history = $stmt->fetchAll();
    jsonResponse(['success' => true, 'history' => $history]);
}
function handleGetBanks() {
    $ch = curl_init('https://api.paystack.co/bank?country=nigeria');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . PAYSTACK_SECRET_KEY, 'Content-Type: application/json'],
        CURLOPT_TIMEOUT => 15,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($httpCode !== 200) {
        jsonResponse(['success' => false, 'message' => 'Failed to fetch banks']);
    }
    $data = json_decode($response, true);
    if (!$data || !$data['status']) {
        jsonResponse(['success' => false, 'message' => 'Invalid response from Paystack']);
    }
    jsonResponse(['success' => true, 'banks' => $data['data']]);
}
function handleVerifyAccount() {
    $accountNumber = sanitize($_GET['account_number'] ?? $_POST['account_number'] ?? '');
    $bankCode = sanitize($_GET['bank_code'] ?? $_POST['bank_code'] ?? '');
    if (!$accountNumber || !$bankCode) {
        jsonResponse(['success' => false, 'message' => 'Account number and bank code are required']);
    }
    $url = 'https://api.paystack.co/bank/resolve?account_number=' . urlencode($accountNumber) . '&bank_code=' . urlencode($bankCode);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . PAYSTACK_SECRET_KEY, 'Content-Type: application/json'],
        CURLOPT_TIMEOUT => 15,
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($httpCode !== 200) {
        jsonResponse(['success' => false, 'message' => 'Could not verify account. Check the account number and bank.']);
    }
    $data = json_decode($response, true);
    if (!$data || !$data['status']) {
        jsonResponse(['success' => false, 'message' => $data['message'] ?? 'Account verification failed']);
    }
    jsonResponse(['success' => true, 'account_name' => $data['data']['account_name']]);
}
function handleCreateCoupon() {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $stmt = $db->prepare("SELECT id FROM publishers WHERE user_id = ?");
    $stmt->execute([$userId]);
    $publisher = $stmt->fetch();
    if (!$publisher) jsonResponse(['success' => false, 'message' => 'Publisher not found'], 404);

    $code = strtoupper(sanitize($_POST['code'] ?? ''));
    $type = sanitize($_POST['type'] ?? 'percentage');
    $value = floatval($_POST['value'] ?? 0);
    $minPurchase = floatval($_POST['min_purchase'] ?? 0);
    $maxUses = intval($_POST['max_uses'] ?? 0);
    $expiresAt = sanitize($_POST['expires_at'] ?? '');
    $bookIds = isset($_POST['book_ids']) ? $_POST['book_ids'] : [];

    if (!$code) jsonResponse(['success' => false, 'message' => 'Coupon code is required']);
    if ($value <= 0) jsonResponse(['success' => false, 'message' => 'Value must be greater than 0']);
    if ($type === 'percentage' && $value > 100) jsonResponse(['success' => false, 'message' => 'Percentage cannot exceed 100']);

    $stmt = $db->prepare("SELECT id FROM coupons WHERE code = ?");
    $stmt->execute([$code]);
    if ($stmt->fetch()) jsonResponse(['success' => false, 'message' => 'Coupon code already exists']);

    $db->beginTransaction();
    try {
        $stmt = $db->prepare("INSERT INTO coupons (publisher_id, code, type, value, min_purchase, max_uses, expires_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$publisher['id'], $code, $type, $value, $minPurchase, $maxUses, $expiresAt ?: null]);
        $couponId = $db->lastInsertId();

        if (!empty($bookIds)) {
            $bStmt = $db->prepare("INSERT IGNORE INTO book_coupons (coupon_id, book_id) VALUES (?, ?)");
            foreach ($bookIds as $bid) {
                if (is_numeric($bid)) $bStmt->execute([$couponId, intval($bid)]);
            }
        }

        $db->commit();
        jsonResponse(['success' => true, 'message' => 'Coupon created successfully']);
    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(['success' => false, 'message' => 'Failed to create coupon: ' . $e->getMessage()], 500);
    }
}
function handleToggleCoupon() {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $couponId = intval($_POST['coupon_id'] ?? 0);
    $stmt = $db->prepare("SELECT c.id FROM coupons c JOIN publishers p ON c.publisher_id = p.id WHERE c.id = ? AND p.user_id = ?");
    $stmt->execute([$couponId, $userId]);
    if (!$stmt->fetch()) jsonResponse(['success' => false, 'message' => 'Coupon not found'], 404);

    $db->prepare("UPDATE coupons SET is_active = NOT is_active WHERE id = ?")->execute([$couponId]);
    jsonResponse(['success' => true, 'message' => 'Coupon status updated']);
}
function handleDeleteCoupon() {
    $db = getDB();
    $userId = $_SESSION['user_id'];
    $couponId = intval($_POST['coupon_id'] ?? 0);
    $stmt = $db->prepare("SELECT c.id FROM coupons c JOIN publishers p ON c.publisher_id = p.id WHERE c.id = ? AND p.user_id = ?");
    $stmt->execute([$couponId, $userId]);
    if (!$stmt->fetch()) jsonResponse(['success' => false, 'message' => 'Coupon not found'], 404);

    $db->prepare("DELETE FROM coupons WHERE id = ?")->execute([$couponId]);
    jsonResponse(['success' => true, 'message' => 'Coupon deleted']);
}
